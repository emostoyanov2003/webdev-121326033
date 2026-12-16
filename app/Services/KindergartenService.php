<?php
namespace App\Services;
use App\Models\{EnglishKindergartens,EnglishChild,EnglishUser};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\{Rule,ValidationException};
final class KindergartenService
{
    private function validateKindergarten(array $input,?int $id=null): array
    {
        return Validator::make($input,[
            'name'=>['required','string','max:255',Rule::unique('english_kindergartens','name')->ignore($id)],
            'groups'=>'required|array|min:1|max:100','groups.*.id'=>'nullable|integer',
            'groups.*.name'=>'required|string|max:255|distinct:ignore_case',
            'groups.*.tax'=>'required|numeric|decimal:0,2|min:0|max:99999999.99',
            'teacher_ids'=>'required|array|min:1','teacher_ids.*'=>['integer',Rule::exists('english_users','id')->where('role','teacher')],
        ])->validate();
    }

    public function store(EnglishUser $actor,array $input):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        $data=$this->validateKindergarten($input);
        DB::transaction(function()use($data) {
            $kg=EnglishKindergartens::create(['name'=>$data['name']]);
            foreach($data['groups'] as $i=>$group) $kg->groups()->create(['name'=>$group['name'],'tax'=>$group['tax'],'sort_order'=>$i+1]);
            $kg->teachers()->sync(array_unique($data['teacher_ids']));
        });
    }
    public function update(EnglishUser $actor,int $id,array $input):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        $data=$this->validateKindergarten($input,$id);
        DB::transaction(function()use($id,$data) {
            $kg=EnglishKindergartens::whereKey($id)->lockForUpdate()->firstOrFail();
            $existing=$kg->groups()->get()->keyBy('id');
            $submitted=collect($data['groups'])->pluck('id')->filter()->map(fn($v)=>(int)$v)->values();
            if($submitted->duplicates()->isNotEmpty()||$submitted->diff($existing->keys())->isNotEmpty())
                throw ValidationException::withMessages(['groups'=>'Невалидна група.']);
            foreach($existing as $group) {
                if(!$submitted->contains((int)$group->id)) {
                    if(EnglishChild::where('kindergarten_group_id',$group->id)->exists())
                        throw ValidationException::withMessages(['groups'=>'Група с регистрирани деца не може да бъде изтрита.']);
                    $group->delete();
                }
            }
            foreach($data['groups'] as $i=>$groupData) {
                $groupId=(int)($groupData['id']??0);
                $name=$groupData['name'];
                if($kg->groups()->where('name',$name)->when($groupId,fn($q)=>$q->whereKeyNot($groupId))->exists())
                    throw ValidationException::withMessages(['groups'=>'Името на групата вече се използва.']);
                $fields=['name'=>$name,'tax'=>$groupData['tax'],'sort_order'=>$i+1];
                if($groupId) {
                    $existing[$groupId]->update($fields);
                    EnglishChild::where('kindergarten_group_id',$groupId)->update(['group'=>$name]);
                }else $kg->groups()->create($fields);
            }
            if($kg->name!==$data['name']) EnglishChild::where('kindergarten_id',$id)->update(['kindergarten'=>$data['name']]);
            $kg->update(['name'=>$data['name']]);
            $kg->teachers()->sync(array_unique($data['teacher_ids']));
        });
    }
    public function destroy(EnglishUser $actor,int $id):void
    {
        app(AccessService::class)->requireRole($actor,'admin');
        DB::transaction(function()use($id){
            $kg=EnglishKindergartens::whereKey($id)->lockForUpdate()->firstOrFail();
            if($kg->children()->exists()) throw ValidationException::withMessages(['kindergarten'=>'Детска градина с регистрирани деца не може да бъде изтрита.']);
            $kg->delete();
        });
    }
}
