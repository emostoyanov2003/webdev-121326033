<?php
namespace App\Services;
use App\Models\{EnglishChild,EnglishUser,EnglishVisitDeletionRequest};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;

final class ChildService
{
    public function __construct(private AccessService $access){}
    public function update(EnglishUser $actor,int $id,string $year,array $input):EnglishChild
    {
        $rules=['name'=>'required|string|max:150','surname'=>'required|string|max:150','last_name'=>'required|string|max:150'];
        if($actor->role==='admin')$rules+=['kindergarten'=>'required|string|exists:english_kindergartens,name','group'=>'required|string|max:255'];
        $data=Validator::make($input,$rules)->validate();
        return DB::transaction(function()use($actor,$id,$year,$data){
            $row=$this->access->child($actor,$id,$year);$this->access->editChild($actor,$row);
            $row=EnglishChild::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->access->editChild($actor,$row);
            if(EnglishChild::where('user_id',$row->user_id)->forAcademicYear($row->academic_year)->whereKeyNot($row->id)->where(array_intersect_key($data,array_flip(['name','surname','last_name'])))->exists())
                throw ValidationException::withMessages(['name'=>'Вече има дете с тези имена за учебната година.']);
            $row->update($data);return $row;
        });
    }
    public function discount(EnglishUser $actor,int $id,string $year,array $input):void
    {
        $this->access->requireRole($actor,'admin');
        $data=Validator::make($input,['discount'=>'required|integer|min:0|max:100'])->validate();
        $this->access->child($actor,$id,$year)->update($data);
    }
    public function status(EnglishUser $actor,int $id,string $year,int $status):void
    {
        $this->access->requireRole($actor,'admin');
        if(!in_array($status,[0,1],true))throw ValidationException::withMessages(['status'=>'Невалиден статус.']);
        $this->access->child($actor,$id,$year)->update(['status'=>$status]);
    }
    public function delete(EnglishUser $actor,int $id,string $year):void
    {
        $this->access->requireRole($actor,'admin');
        DB::transaction(function()use($actor,$id,$year){
            $child=$this->access->child($actor,$id,$year);
            $row=EnglishChild::whereKey($child->id)->lockForUpdate()->firstOrFail();
            if($row->visits()->exists()||$row->monthlyFees()->exists()||$row->payments()->exists()||$row->paymentOrders()->exists()||EnglishVisitDeletionRequest::where('child_id',$row->id)->exists())
                throw ValidationException::withMessages(['child'=>'Дете с отчетна или финансова история не може да бъде изтрито. Използвайте отписване.']);
            $row->delete();
        });
    }
}
