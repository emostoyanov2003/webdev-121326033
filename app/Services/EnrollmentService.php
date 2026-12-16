<?php
namespace App\Services;

use App\Models\{EnglishChild,EnglishEnrollmentRequest,EnglishKindergartens,EnglishUser};
use App\Notifications\EnglishEnrollmentRequestDecision;
use Illuminate\Support\Facades\{DB,Log,Validator};
use Illuminate\Validation\ValidationException;
use Throwable;

final class EnrollmentService
{
    public function __construct(private AccessService $access) {}

    public function submit(EnglishUser $parent,string $year,array $input):EnglishEnrollmentRequest
    {
        $this->access->requireRole($parent,'user');
        $validated=Validator::make($input,[
            'name'=>'required|string|max:150','surname'=>'required|string|max:150','last_name'=>'required|string|max:150',
            'kindergarten'=>'required|string|max:255','group'=>'required|string|max:255',
        ])->validate();
        return DB::transaction(function()use($validated,$parent,$year,$input) {
            $parent=EnglishUser::whereKey($parent->id)->lockForUpdate()->firstOrFail();
            if (strlen((string) $parent->phone) < 10) {
                throw ValidationException::withMessages(['profile' => 'Попълнете телефон в настройките на профила.']);
            }

            if ($parent->terms_accepted_at === null) {
                Validator::make($input, ['terms' => 'accepted'], [
                    'terms.accepted' => 'Приемете общите условия и политиката за поверителност, за да изпратите заявката.',
                ])->validate();
                $parent->update(['terms_accepted_at' => now()]);
            }

            $names=array_intersect_key($validated,array_flip(['name','surname','last_name']));
            if(EnglishChild::where('user_id',$parent->id)->forAcademicYear($year)->where($names)->exists()||
                EnglishEnrollmentRequest::where('user_id',$parent->id)->where('academic_year',$year)->where($names)->where('status','pending')->exists())
                throw ValidationException::withMessages(['name'=>'Вече има запис или чакаща заявка за това дете.']);
            return EnglishEnrollmentRequest::create($names+[
                'requested_kindergarten'=>$validated['kindergarten'],'group'=>$validated['group'],'academic_year'=>$year,
                'parent_name'=>$parent->name,'parent_surname'=>$parent->surname,'parent_last_name'=>$parent->last_name,
                'phone'=>$parent->phone,'email'=>$parent->email,'user_id'=>$parent->id,'status'=>'pending',
            ]);
        });
    }

    public function cancel(EnglishUser $parent,int $id,string $year):void
    {
        $this->access->requireRole($parent,'user');
        DB::transaction(function()use($parent,$id,$year){
            $application=EnglishEnrollmentRequest::whereKey($id)->where('user_id',$parent->id)->where('academic_year',$year)->lockForUpdate()->firstOrFail();
            if($application->status!=='pending')throw ValidationException::withMessages(['application'=>'Само чакаща заявка може да бъде отменена.']);
            $application->delete();
        });
    }

    public function approve(EnglishUser $admin,int $id,string $year,array $input):EnglishChild
    {
        $this->access->requireRole($admin,'admin');
        $data=Validator::make($input,['kindergarten'=>'required|string|exists:english_kindergartens,name','group'=>'required|string|max:255'])->validate();
        $kg=EnglishKindergartens::where('name',$data['kindergarten'])->firstOrFail();
        if(!$kg->groups()->where('name',$data['group'])->exists())throw ValidationException::withMessages(['group'=>'Групата не принадлежи към избраната детска градина.']);
        [$application,$child]=DB::transaction(function()use($admin,$id,$year,$data){
            $application=EnglishEnrollmentRequest::whereKey($id)->where('academic_year',$year)->lockForUpdate()->firstOrFail();
            if($application->status!=='pending')throw ValidationException::withMessages(['request'=>'Тази заявка вече е обработена.']);
            $parent=EnglishUser::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            $names=['name'=>$application->name,'surname'=>$application->surname,'last_name'=>$application->last_name];
            if(EnglishChild::where('user_id',$parent->id)->forAcademicYear($year)->where($names)->exists())
                throw ValidationException::withMessages(['request'=>'Това дете вече е записано за учебната година.']);
            $child=EnglishChild::create($names+[
                'kindergarten'=>$data['kindergarten'],'group'=>$data['group'],'academic_year'=>$year,
                'parent_name'=>$parent->name,'parent_surname'=>$parent->surname,'parent_last_name'=>$parent->last_name,
                'phone'=>$parent->phone,'email'=>$parent->email,'money_to_pay'=>0,'discount'=>0,'status'=>0,'user_id'=>$parent->id,
            ]);
            $application->update(['status'=>'approved','reviewed_by_user_id'=>$admin->id,'reviewed_at'=>now(),'rejection_reason'=>null,'child_id'=>$child->id]);
            return [$application,$child];
        });
        $this->notify($application,true,$child);
        return $child;
    }

    public function reject(EnglishUser $admin,int $id,string $year,array $input):void
    {
        $this->access->requireRole($admin,'admin');
        $data=Validator::make($input,['rejection_reason'=>'nullable|string|max:500'])->validate();
        $application=DB::transaction(function()use($admin,$id,$year,$data){
            $a=EnglishEnrollmentRequest::whereKey($id)->where('academic_year',$year)->lockForUpdate()->firstOrFail();
            if($a->status!=='pending')throw ValidationException::withMessages(['request'=>'Тази заявка вече е обработена.']);
            $a->update(['status'=>'rejected','reviewed_by_user_id'=>$admin->id,'reviewed_at'=>now(),'rejection_reason'=>$data['rejection_reason']??null,'child_id'=>null]);
            return $a;
        });
        $this->notify($application,false,null);
    }

    private function notify(EnglishEnrollmentRequest $a,bool $approved,?EnglishChild $child):void
    {
        try { EnglishUser::findOrFail($a->user_id)->notify(new EnglishEnrollmentRequestDecision($a,$approved,$child)); }
        catch(Throwable $e){Log::warning('Enrollment notification failed.',['request_id'=>$a->id,'type'=>get_class($e)]);}
    }
}
