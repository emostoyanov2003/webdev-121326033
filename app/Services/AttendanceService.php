<?php
namespace App\Services;
use App\Models\{EnglishChild,EnglishKindergartens,EnglishMonthlyFee,EnglishVisit,EnglishUser};
use App\Support\AcademicYear;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;
final class AttendanceService
{
    public function cohort(EnglishUser $actor,string $year,string $kindergarten,string $group)
    {
        app(AccessService::class)->requireRole($actor,'teacher');
        $kg=EnglishKindergartens::forTeacher($actor->id)->where('name',$kindergarten)->firstOrFail();
        $kgGroup=$kg->groups()->where('name',$group)->firstOrFail();
        return EnglishChild::visibleTo($actor)->forAcademicYear($year)->where('kindergarten_id',$kg->id)->where('kindergarten_group_id',$kgGroup->id)->where('status',0);
    }
    public function store(EnglishUser $actor,string $year,array $input):int
    {
        app(AccessService::class)->requireRole($actor,'teacher');
        [$start,$end]=AcademicYear::range($year);
        $data=Validator::make($input,[
            'date'=>'required|date_format:Y-m-d|after_or_equal:'.$start->toDateString().'|before_or_equal:'.$end->toDateString().'|before_or_equal:'.Carbon::today('Europe/Sofia')->toDateString(),
            'kindergarten'=>'required|string|max:255','group'=>'required|string|max:255','child_ids'=>'nullable|array','child_ids.*'=>'integer','visit_types'=>'nullable|array','visit_types.*'=>'in:standard,double',
        ])->validate();
        $teacherId=$actor->id;
        $updated=DB::transaction(function()use($actor,$year,$data,$teacherId){
            $children=$this->cohort($actor,$year,$data['kindergarten'],$data['group'])->orderBy('id')->lockForUpdate()->get();
            $checked=collect($data['child_ids']??[])->map(fn($id)=>(int)$id)->unique();
            if($checked->diff($children->pluck('id'))->isNotEmpty())throw ValidationException::withMessages(['child_ids'=>'Избрано е дете извън достъпната група.']);
            $visits=EnglishVisit::whereIn('child_id',$children->pluck('id'))->whereDate('date',$data['date'])->get()->keyBy('child_id');
            $charged=EnglishMonthlyFee::whereIn('child_id',$children->pluck('id'))->whereDate('period',substr($data['date'],0,7).'-01')->pluck('child_id');
            $updated=0;
            foreach($children as $child) {
                if($charged->contains($child->id))continue;
                $existing=$visits->get($child->id);
                if($existing&&((int)$existing->teacher_id!==(int)$teacherId||!$existing->created_at||now()->gt($existing->created_at->copy()->addMinutes(20))))continue;
                $present=$checked->contains($child->id);
                $type=$present?($data['visit_types'][$child->id]??$existing?->visit_type??'standard'):'standard';
                $fields=['present'=>$present,'visit_type'=>$type,'visit_units'=>$type==='double'?2:1,'teacher_id'=>$teacherId];
                if($existing)$existing->update($fields);else $child->visits()->create(['date'=>$data['date']]+$fields);
                $updated++;
            }
            return $updated;
        },3);
        return $updated;
    }
}
