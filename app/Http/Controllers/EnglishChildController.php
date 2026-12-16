<?php
namespace App\Http\Controllers;

use App\Models\{EnglishChild,EnglishEnrollmentRequest,EnglishKindergartens,EnglishVisitDeletionRequest};
use App\Services\{MonthlyFeeService,AccessService,ChildService,EnrollmentService,CourseRecordsService};
use App\Support\AcademicYear;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnglishChildController extends Controller
{
    private function findChild(int $id): EnglishChild
    {
        return app(AccessService::class)->child(auth()->user(),$id,AcademicYear::selected('english'));
    }

    private function childrenQuery(Request $request)
    {
        $request->validate(['q'=>'nullable|string|max:150','kindergarten'=>'nullable|string|max:255','group'=>'nullable|string|max:255','paid'=>'nullable|in:paid,unpaid']);
        $query=app(CourseRecordsService::class)->childrenQuery($request->user(),AcademicYear::selected('english'));
        if ($request->user()->role !== 'user') {
            foreach(preg_split('/\s+/u',trim((string)$request->input('q','')),-1,PREG_SPLIT_NO_EMPTY) as $term) {
                $term=mb_strtolower($term);
                $query->where(fn($q)=>$q->whereRaw('LOWER(name) LIKE ?',["%{$term}%"])
                    ->orWhereRaw('LOWER(surname) LIKE ?',["%{$term}%"])
                    ->orWhereRaw('LOWER(last_name) LIKE ?',["%{$term}%"]));
            }
            if($request->filled('kindergarten')) $query->where('kindergarten',$request->input('kindergarten'));
            if($request->filled('group')) $query->where('group',$request->input('group'));
            if($request->input('paid')==='paid') $query->where('money_to_pay',0);
            if($request->input('paid')==='unpaid') $query->where('money_to_pay','>',0);
        }
        return $query->orderBy('surname')->orderBy('name')->orderBy('last_name');
    }

    public function index(Request $request)
    {
        $user=$request->user();
        $academicYear=AcademicYear::selected('english');
        $kgModels=EnglishKindergartens::with('groups')->when($user->role==='teacher',fn($q)=>$q->forTeacher($user->id))->orderBy('name')->get();
        $kindergartens=$kgModels->pluck('name');
        $groups=$kgModels->flatMap(fn($kg)=>$kg->groups->pluck('name'))->unique()->values();
        $groupsByKindergarten=$kgModels->mapWithKeys(fn($kg)=>[$kg->name=>$kg->groups->pluck('name')->values()->all()]);
        $children=$this->childrenQuery($request)->with('groupRecord')->paginate(15)->withQueryString();
        $children->getCollection()->transform(function($child) {
            $child->group_tax=$child->groupRecord?(float)$child->groupRecord->tax:null;
            $child->group_tax_after_discount=$child->group_tax===null?null:round($child->group_tax*(1-$child->discount/100),2);
            return $child;
        });
        $pendingEnrollmentRequestsCount=$user->role==='admin'?EnglishEnrollmentRequest::where('academic_year',$academicYear)->where('status','pending')->count():0;
        $pendingVisitDeletionRequestsCount=$user->role==='admin'?EnglishVisitDeletionRequest::where('academic_year',$academicYear)->where('status','pending')->count():0;
        $enrollmentRequests=$user->role==='user'?EnglishEnrollmentRequest::where('user_id',$user->id)->where('academic_year',$academicYear)->latest()->get():collect();
        $q=(string)$request->input('q',''); $kindergarten=(string)$request->input('kindergarten','');$group=(string)$request->input('group','');$paid=(string)$request->input('paid','');
        return view('english.home',compact('children','kindergartens','groups','groupsByKindergarten','pendingEnrollmentRequestsCount','pendingVisitDeletionRequestsCount','enrollmentRequests','q','kindergarten','group','paid'));
    }

    public function exportPdf(Request $request)
    {
        $academicYear=AcademicYear::selected('english');
        [$academicYearStart,$academicYearEnd]=AcademicYear::range($academicYear);
        $children=$this->childrenQuery($request)->get();
        return Pdf::loadView('english.children.reference',compact('children','academicYear','academicYearStart','academicYearEnd')+['filters'=>$request->all()])->setPaper('a4')->stream('children-reference.pdf');
    }

    public function create()
    { return view('english.children.create'); }

    public function store(Request $request,EnrollmentService $service)
    {
        $service->submit($request->user(),AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.home')->with('success','Заявката е изпратена и очаква одобрение от администратор.');
    }

    public function cancel(Request $request,$id,EnrollmentService $service)
    {
        $service->cancel($request->user(),(int)$id,AcademicYear::selected('english'));
        return back()->with('success','Заявката е отменена.');
    }

    public function edit($id)
    {
        $child=$this->findChild((int)$id);
        $kindergartens=auth()->user()->role==='admin'?EnglishKindergartens::with('groups')->orderBy('name')->get():collect();
        $currentGroups=$child->kindergartenRecord->groups;
        return view('english.children.edit',compact('child','kindergartens','currentGroups'));
    }

    public function update(Request $request,$id,ChildService $service)
    {
        $service->update($request->user(),(int)$id,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.home')->with('success','Данните са обновени.');
    }

    public function discount($childId)
    { $child=$this->findChild((int)$childId);return view('english.children.discount',compact('child')); }

    public function updateDiscount(Request $request,$childId,ChildService $service)
    {
        $service->discount($request->user(),(int)$childId,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.home')->with('success','Намалението е обновено за следващите начисления.');
    }

    public function signUp($childId,ChildService $service)
    {
        $service->status(auth()->user(),(int)$childId,AcademicYear::selected('english'),0);
        return back()->with('success','Детето е записано.');
    }

    public function signOut($childId,ChildService $service)
    {
        $service->status(auth()->user(),(int)$childId,AcademicYear::selected('english'),1);
        return back()->with('success','Детето е отписано. Дължимите такси и историята се запазват.');
    }

    public function destroy($childId,ChildService $service)
    {
        $service->delete(auth()->user(),(int)$childId,AcademicYear::selected('english'));
        return redirect()->route('english.home')->with('success','Детето е изтрито.');
    }

    public function calcMoneyForAll(MonthlyFeeService $service)
    {
        app(AccessService::class)->requireRole(auth()->user(),'admin');
        $stats=$service->generate(MonthlyFeeService::previousPeriod());
        return back()->with('success',"Нови начисления: {$stats['created']}; вече начислени: {$stats['existing']}; известия: {$stats['notified']}; грешки: {$stats['errors']}.");
    }

    public function calcMoneyForChild($childId,MonthlyFeeService $service)
    {
        app(AccessService::class)->requireRole(auth()->user(),'admin');
        $child=$this->findChild((int)$childId);
        $fee=$service->chargeChild($child->id,MonthlyFeeService::previousPeriod());
        if($fee) $service->notify($fee);
        return back()->with('success',$fee?'Таксата за предходния месец е налична. Повторното начисляване не създава второ задължение.':'Няма отчетени посещения за предходния месец.');
    }
}
