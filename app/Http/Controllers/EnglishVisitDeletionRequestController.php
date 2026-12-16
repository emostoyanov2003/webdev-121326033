<?php

namespace App\Http\Controllers;

use App\Models\EnglishChild;
use App\Models\EnglishKindergartens;
use App\Models\EnglishUser;
use App\Models\EnglishVisit;
use App\Models\EnglishVisitDeletionRequest;
use App\Notifications\EnglishVisitDeletionRequestDecision;
use App\Support\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class EnglishVisitDeletionRequestController extends Controller
{
    public function create($childId,$visitId,\App\Services\VisitDeletionService $service)
    {
        [$child,$visit]=$service->target(auth()->user(),(int)$childId,(int)$visitId,AcademicYear::selected('english'));
        if(EnglishVisitDeletionRequest::where('visit_id',$visit->id)->where('status','pending')->exists())
            return redirect()->route('english.visits.index',$childId)->with('status','Вече има чакаща заявка.');
        return view('english.visit_deletion_requests.create',compact('child','visit'));
    }

    public function store(Request $request,$childId,$visitId,\App\Services\VisitDeletionService $service)
    {
        $service->submit($request->user(),(int)$childId,(int)$visitId,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.visits.index',$childId)->with('success','Заявката за изтриване е изпратена.');
    }

    public function index(Request $request)
    {
        $academicYear = AcademicYear::selected('english');
        $status = $request->input('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = EnglishVisitDeletionRequest::query()
            ->where('academic_year', $academicYear);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $requests = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->appends(['status' => $status]);

        $teacherIds = $requests->getCollection()->pluck('teacher_id')->filter()->unique()->values();
        $teachers = EnglishUser::whereIn('id', $teacherIds)->get()->keyBy('id');

        $pendingCount = EnglishVisitDeletionRequest::where('academic_year', $academicYear)
            ->where('status', 'pending')
            ->count();

        return view('english.visit_deletion_requests.index', compact(
            'requests', 'teachers', 'status', 'pendingCount', 'academicYear'
        ));
    }

    public function approve($id,\App\Services\VisitDeletionService $service)
    {
        $service->decide(auth()->user(),(int)$id,AcademicYear::selected('english'),true);
        return redirect()->route('english.visit_deletion_requests.index')->with('success','Заявката е одобрена и посещението е изтрито.');
    }
    public function reject($id,\App\Services\VisitDeletionService $service)
    {
        $service->decide(auth()->user(),(int)$id,AcademicYear::selected('english'),false);
        return redirect()->route('english.visit_deletion_requests.index')->with('success','Заявката е отхвърлена.');
    }
}
