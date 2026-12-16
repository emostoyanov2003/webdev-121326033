<?php
namespace App\Services;
use App\Models\{EnglishChild,EnglishUser,EnglishVisit,EnglishVisitDeletionRequest};
use App\Support\AcademicYear;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;

final class VisitService
{
    public function __construct(private AccessService $access,private MonthlyFeeService $fees){}
    private function dateRules(string $year):string
    {
        [$start,$end]=AcademicYear::range($year);
        return 'date_format:Y-m-d|after_or_equal:'.$start->toDateString().'|before_or_equal:'.$end->toDateString().'|before_or_equal:'.Carbon::today('Europe/Sofia')->toDateString();
    }
    public function editable(EnglishUser $actor,EnglishVisit $visit):void
    {
        $this->access->requireRole($actor,'admin','teacher');
        $this->access->child($actor,(int)$visit->child_id);
        abort_unless($actor->role==='admin'||((int)$visit->teacher_id===(int)$actor->id&&$visit->created_at&&now()->lte($visit->created_at->copy()->addMinutes(20))),403,'Срокът за редакция е изтекъл или посещението е записано от друг преподавател.');
        $this->fees->assertVisitOpen($visit->child_id,$visit->date->toDateString());
    }
    public function store(EnglishUser $actor,int $childId,string $year,array $input):int
    {
        $this->access->requireRole($actor,'admin','teacher');
        $this->access->child($actor,$childId,$year);
        $rules=[];
        for($i=1;$i<=8;$i++){
            $rules["date_$i"]='nullable|'.$this->dateRules($year);$rules["visit_type_$i"]='nullable|in:standard,double';
        }
        $data=Validator::make($input,$rules)->validate();
        return DB::transaction(function()use($actor,$childId,$year,$data){
            $row=EnglishChild::visibleTo($actor)->forAcademicYear($year)->whereKey($childId)->lockForUpdate()->firstOrFail();
            if($row->status!==0)throw ValidationException::withMessages(['date'=>'Детето е отписано.']);
            $created=0;
            for($i=1;$i<=8;$i++){
                if(empty($data["date_$i"]))continue;
                $date=$data["date_$i"];$this->fees->assertVisitOpen($row->id,$date);
                if($row->visits()->whereDate('date',$date)->exists())continue;
                $type=$data["visit_type_$i"]??'standard';
                $row->visits()->create(['date'=>$date,'present'=>true,'visit_type'=>$type,'visit_units'=>$type==='double'?2:1,'teacher_id'=>$actor->id]);$created++;
            }
            return $created;
        });
    }
    public function update(EnglishUser $actor,int $childId,int $visitId,string $year,array $input):void
    {
        $this->access->requireRole($actor,'admin','teacher');
        $data=Validator::make($input,['date'=>'required|'.$this->dateRules($year),'visit_type'=>'required|in:standard,double'])->validate();
        DB::transaction(function()use($actor,$childId,$visitId,$year,$data){
            $row=EnglishChild::visibleTo($actor)->forAcademicYear($year)->whereKey($childId)->lockForUpdate()->firstOrFail();
            $visit=$row->visits()->lockForUpdate()->findOrFail($visitId);
            $this->editable($actor,$visit);
            $this->fees->assertVisitOpen($row->id,$data['date']);
            if($row->visits()->whereDate('date',$data['date'])->whereKeyNot($visit->id)->exists())
                throw ValidationException::withMessages(['date'=>'За тази дата вече има отчет.']);
            $visit->update($data+['visit_units'=>$data['visit_type']==='double'?2:1]);
        });
    }
    public function destroy(EnglishUser $actor,int $childId,int $visitId,string $year):void
    {
        $this->access->requireRole($actor,'admin');
        DB::transaction(function()use($actor,$childId,$visitId,$year){
            $row=EnglishChild::visibleTo($actor)->forAcademicYear($year)->whereKey($childId)->lockForUpdate()->firstOrFail();
            $visit=$row->visits()->lockForUpdate()->findOrFail($visitId);
            $this->fees->assertVisitOpen($row->id,$visit->date->toDateString());
            EnglishVisitDeletionRequest::where('visit_id',$visit->id)->where('status','pending')->update(['status'=>'approved','pending_key'=>null,'reviewed_by_user_id'=>$actor->id,'reviewed_at'=>now(),'updated_at'=>now()]);
            $visit->delete();
        });
    }
}
