<?php
namespace App\Http\Controllers;
use App\Models\{EnglishChild,EnglishKindergartens,EnglishMonthlyFee,EnglishVisit};
use App\Services\MonthlyFeeService;
use App\Support\AcademicYear;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnglishAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['kindergarten'=>'nullable|string|max:255','group'=>'nullable|string|max:255','date'=>'nullable|date_format:Y-m-d']);
        $academicYear=AcademicYear::selected('english');
        [$academicYearStart,$academicYearEnd]=AcademicYear::range($academicYear);
        $date=$request->input('date',AcademicYear::defaultDateInSelectedRange('english'));
        if(!AcademicYear::contains($academicYear,$date)) $date=AcademicYear::defaultDateInSelectedRange('english');
        $kindergarten=(string)$request->input('kindergarten','');$group=(string)$request->input('group','');
        $kgModels=EnglishKindergartens::forTeacher($request->user()->id)->with('groups')->orderBy('name')->get();
        $kindergartens=$kgModels->pluck('name');
        $groupsByKindergarten=$kgModels->mapWithKeys(fn($kg)=>[$kg->name=>$kg->groups->pluck('name')->values()->all()]);
        $groups=collect($groupsByKindergarten->get($kindergarten,[]));
        $children=collect();$checkedIds=collect();$existingVisits=collect();$chargedChildIds=collect();
        if($kindergarten!==''&&$group!==''){
            $children=app(\App\Services\AttendanceService::class)->cohort($request->user(),$academicYear,$kindergarten,$group)->orderBy('surname')->orderBy('name')->get();
            $existingVisits=EnglishVisit::whereIn('child_id',$children->pluck('id'))->whereDate('date',$date)->get()->keyBy('child_id');
            $checkedIds=$existingVisits->filter(fn($v)=>(bool)$v->present)->keys();
            $chargedChildIds=EnglishMonthlyFee::whereIn('child_id',$children->pluck('id'))->whereDate('period',substr($date,0,7).'-01')->pluck('child_id');
        }
        return view('english.attendance.index',compact('children','checkedIds','existingVisits','kindergartens','groups','groupsByKindergarten','kindergarten','group','date','chargedChildIds','academicYearStart','academicYearEnd'));
    }
    public function store(Request $request,\App\Services\AttendanceService $service)
    {
        $count=$service->store($request->user(),AcademicYear::selected('english'),$request->all());
        return back()->with('success',"Отчетени/актуализирани записи: {$count}. Заключените записи са запазени.");
    }
}
