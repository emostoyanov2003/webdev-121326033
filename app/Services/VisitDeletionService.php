<?php
namespace App\Services;
use App\Models\{EnglishChild,EnglishUser,EnglishVisitDeletionRequest,EnglishVisit};
use App\Notifications\EnglishVisitDeletionRequestDecision;
use Illuminate\Support\Facades\{DB,Validator,Log};
use Illuminate\Validation\ValidationException;
use Throwable;

final class VisitDeletionService
{
    public function __construct(private AccessService $access,private MonthlyFeeService $fees){}
    public function target(EnglishUser $teacher,int $childId,int $visitId,string $year):array
    {
        $this->access->requireRole($teacher,'teacher');
        $child=$this->access->child($teacher,$childId,$year);
        $visit=$child->visits()->where('present',true)->findOrFail($visitId);
        $this->fees->assertVisitOpen($childId,$visit->date->toDateString());
        return [$child,$visit];
    }
    public function submit(EnglishUser $teacher,int $childId,int $visitId,string $year,array $input):void
    {
        $data=Validator::make($input,['reason'=>'nullable|string|max:1000'])->validate();
        DB::transaction(function()use($teacher,$childId,$visitId,$year,$data){
            [$child,$visit]=$this->target($teacher,$childId,$visitId,$year);
            EnglishChild::whereKey($childId)->lockForUpdate()->firstOrFail();
            $visit=EnglishVisit::whereKey($visitId)->lockForUpdate()->firstOrFail();
            $this->fees->assertVisitOpen($childId,$visit->date->toDateString());
            if(EnglishVisitDeletionRequest::where('visit_id',$visitId)->where('status','pending')->exists())
                throw ValidationException::withMessages(['request'=>'Има чакаща заявка за това посещение.']);
            EnglishVisitDeletionRequest::create([
                'visit_id'=>$visitId,'pending_key'=>$visitId,'child_id'=>$childId,
                'child_name'=>$child->name,'child_surname'=>$child->surname,'child_last_name'=>$child->last_name,
                'kindergarten'=>$child->kindergarten,'group'=>$child->group,'visit_date'=>$visit->date,
                'visit_type'=>$visit->visit_type,'visit_units'=>$visit->visit_units,'teacher_id'=>$teacher->id,
                'academic_year'=>$year,'reason'=>$data['reason']??null,'status'=>'pending',
            ]);
        });
    }
    public function decide(EnglishUser $admin,int $id,string $year,bool $approve):void
    {
        $this->access->requireRole($admin,'admin');
        $request=DB::transaction(function()use($admin,$id,$year,$approve){
            $r=EnglishVisitDeletionRequest::whereKey($id)->where('academic_year',$year)->lockForUpdate()->firstOrFail();
            if($r->status!=='pending')throw ValidationException::withMessages(['request'=>'Тази заявка вече е обработена.']);
            if($approve){
                EnglishChild::whereKey($r->child_id)->lockForUpdate()->firstOrFail();
                $visit=EnglishVisit::whereKey($r->visit_id)->where('child_id',$r->child_id)->lockForUpdate()->first();
                if($visit){$this->fees->assertVisitOpen($r->child_id,$visit->date->toDateString());$visit->delete();}
            }
            $r->update(['status'=>$approve?'approved':'rejected','pending_key'=>null,'reviewed_by_user_id'=>$admin->id,'reviewed_at'=>now(),'rejection_reason'=>null]);
            return $r;
        });
        try{EnglishUser::findOrFail($request->teacher_id)->notify(new EnglishVisitDeletionRequestDecision($request,$approve));}
        catch(Throwable $e){Log::warning('Visit decision mail unavailable.',['type'=>get_class($e)]);}
    }
}
