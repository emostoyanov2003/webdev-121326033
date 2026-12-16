<?php

namespace App\Http\Controllers;

use App\Models\EnglishChild;
use App\Models\EnglishEnrollmentRequest;
use App\Models\EnglishKindergartens;
use App\Models\EnglishUser;
use App\Notifications\EnglishEnrollmentRequestDecision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Support\AcademicYear;
use Throwable;

class EnglishEnrollmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $academicYear = AcademicYear::selected('english');
        $status = $request->input('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = EnglishEnrollmentRequest::query()->where('academic_year', $academicYear);
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $requests = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->appends(['status' => $status]);

        $kindergartens = EnglishKindergartens::with('groups')->orderBy('name')->get();
        $pendingCount = EnglishEnrollmentRequest::where('status', 'pending')
            ->where('academic_year', $academicYear)
            ->count();

        return view('english.enrollment_requests.index', compact(
            'requests',
            'kindergartens',
            'status',
            'pendingCount',
            'academicYear'
        ));
    }

    public function approve(Request $request,$id,\App\Services\EnrollmentService $service)
    {
        $service->approve($request->user(),(int)$id,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.enrollment_requests.index')->with('success','Заявката е одобрена и детето е записано.');
    }

    public function reject(Request $request,$id,\App\Services\EnrollmentService $service)
    {
        $service->reject($request->user(),(int)$id,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.enrollment_requests.index')->with('success','Заявката за записване е отхвърлена.');
    }
}
