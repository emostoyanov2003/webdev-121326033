<?php
namespace App\Services;
use App\Models\{EnglishUser,EnglishChild,EnglishKindergartens,EnglishVisit,EnglishEnrollmentRequest,EnglishVisitDeletionRequest};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\{Rule,ValidationException};
final class UserService
{
    public function store(EnglishUser $actor,array $input):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        if(is_string($input['email']??null))$input['email']=mb_strtolower(trim($input['email']));
        $data=Validator::make($input,[
            'name'=>'required|string|max:150','surname'=>'required|string|max:150','last_name'=>'required|string|max:150','email'=>'required|email|max:255|unique:english_users,email','phone'=>'required|string|min:10|max:30','password'=>'required|string|min:8|confirmed','role'=>'required|in:admin,teacher,user',
            'kindergarten_ids'=>'nullable|array','kindergarten_ids.*'=>'integer|exists:english_kindergartens,id',
        ])->validate();
        $data['email']=mb_strtolower($data['email']);
        $user=DB::transaction(function()use($data) {
            $user=EnglishUser::create(array_intersect_key($data,array_flip(['name','surname','last_name','email','phone','password','role'])));
            if($user->role==='teacher')$user->kindergartens()->sync($data['kindergarten_ids']??[]);
            return $user;
        });
    }
    public function roleUpdate(EnglishUser $actor,int $id,array $input):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        $data=Validator::make($input,['role'=>'required|in:admin,teacher,user','kindergarten_ids'=>'nullable|array','kindergarten_ids.*'=>'integer|exists:english_kindergartens,id'])->validate();
        DB::transaction(function()use($actor,$id,$data) {
            $user=EnglishUser::whereKey($id)->lockForUpdate()->firstOrFail();
            if($user->id===$actor->id && $data['role']!=='admin')
                throw ValidationException::withMessages(['role'=>'Не можете да премахнете собствената си администраторска роля.']);
            if($user->role==='user'&&$data['role']!=='user'&&($user->children()->exists()||EnglishEnrollmentRequest::where('user_id',$id)->exists()))
                throw ValidationException::withMessages(['role'=>'Родител със записани деца или заявления не може да бъде преобразуван в друга роля.']);
            $newIds=$data['role']==='teacher'?collect($data['kindergarten_ids']??[])->map(fn($v)=>(int)$v)->unique():collect();
            $removed=$user->kindergartens()->pluck('english_kindergartens.id')->diff($newIds);
            if(EnglishKindergartens::whereIn('id',$removed)->withCount('teachers')->get()->contains(fn($kg)=>$kg->teachers_count<=1))
                throw ValidationException::withMessages(['kindergarten_ids'=>'Във всяка детска градина трябва да остане поне един преподавател.']);
            $user->update(['role'=>$data['role']]);
            \App\Models\EnglishApiSession::where('user_id',$id)->delete();
            $user->kindergartens()->sync($newIds->all());
        });
    }
    public function destroy(EnglishUser $actor,int $id):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        DB::transaction(function()use($actor,$id){
            $user=EnglishUser::whereKey($id)->lockForUpdate()->firstOrFail();
            if($user->id===$actor->id||$user->kindergartens()->exists()||$user->children()->exists()||EnglishVisit::where('teacher_id',$id)->exists()||EnglishEnrollmentRequest::where('user_id',$id)->exists()||EnglishVisitDeletionRequest::where('teacher_id',$id)->exists())
                throw ValidationException::withMessages(['user'=>'Потребителят има активни връзки или история и не може да бъде изтрит.']);
            $user->delete();
        });
    }
    public function update(EnglishUser $user,array $input):void
    {
        $input['email']=is_string($input['email']??null)?mb_strtolower($input['email']):($input['email']??null);
        $data=Validator::make($input,[
            'name'=>'required|string|max:150','surname'=>'required|string|max:150','last_name'=>'required|string|max:150',
            'email'=>['required','email','max:255',Rule::unique('english_users','email')->ignore($user->id)],
            'phone'=>'required|string|min:10|max:30','password'=>'nullable|string|min:8|confirmed',
        ])->validate();
        if(empty($data['password'])) unset($data['password']);
        else \App\Models\EnglishApiSession::where('user_id',$user->id)->delete();
        if($user->google_subject && $data['email']!==$user->email)throw ValidationException::withMessages(['email'=>'Имейлът на свързан Google профил не се променя от тази форма.']);
        if($data['email']!==$user->email)$data['email_verified_at']=null;
        DB::transaction(function()use($user,$data) {
            $user->update($data);
            if($user->role==='user')$user->children()->update(['parent_name'=>$user->name,'parent_surname'=>$user->surname,'parent_last_name'=>$user->last_name,'phone'=>$user->phone,'email'=>$user->email]);
        });
    }
}
