<?php
namespace App\Http\Controllers;

use App\Models\{EnglishVisit,EnglishVisitDeletionRequest,EnglishChild,EnglishKindergartens,EnglishKindergartenGroup};
use App\Services\{MonthlyFeeService,AccessService,VisitService};
use App\Support\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class EnglishVisitController extends Controller
{
    private function findChildInSelectedAcademicYear(int $id): EnglishChild
    {
        return app(AccessService::class)->child(auth()->user(),$id,AcademicYear::selected('english'));
    }

    public function index($childId)
    {
        $child=$this->findChildInSelectedAcademicYear((int)$childId);
        [$academicYearStart,$academicYearEnd]=AcademicYear::selectedRange('english');
        $visits=$child->visits()->where('present',true)->whereBetween('date',[$academicYearStart->toDateString(),$academicYearEnd->toDateString()])->orderByDesc('date')->paginate(15);
        $deletionRequestsByVisit=EnglishVisitDeletionRequest::whereIn('visit_id',$visits->pluck('id'))->latest()->get()->unique('visit_id')->keyBy('visit_id');
        $chargedPeriods=$child->monthlyFees()->pluck('period')->map(fn($p)=>Carbon::parse($p)->format('Y-m'))->all();
        return view('english.visits.index',compact('child','visits','deletionRequestsByVisit','chargedPeriods'));
    }

    public function report(Request $request)
    {
        $data = $this->buildAttendanceMatrixReport($request);

        return view('english.visits.report', $data);
    }


    /**
     * PDF версия на справката за посещенията със същите активни филтри.
     */
    public function exportReportPdf(Request $request)
    {
        $data = $this->buildAttendanceMatrixReport($request);
        $data['filters'] = $request->all();

        $pdf = Pdf::loadView('english.visits.report_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('visits-reference.pdf');
    }

    /**
     * Подготвя месечна матрична справка: дете x дата.
     * Резултати се изграждат само след изрично търсене.
     */
    private function buildAttendanceMatrixReport(Request $request): array
    {
        $user = Auth::user();
        $academicYear = AcademicYear::selected('english');
        [$academicYearStart, $academicYearEnd] = AcademicYear::range($academicYear);
        $hasSearched = $request->boolean('searched');

        $monthOptions = collect();
        $monthCursor = $academicYearStart->copy()->startOfMonth();
        $lastMonth = $academicYearEnd->copy()->startOfMonth();
        while ($monthCursor->lte($lastMonth)) {
            $monthKey = $monthCursor->format('Y-m');
            $label = mb_convert_case(
                $monthCursor->copy()->locale('bg')->translatedFormat('F Y'),
                MB_CASE_TITLE,
                'UTF-8'
            );

            if ($monthCursor->isSameMonth($academicYearStart) && $academicYearStart->day > 1) {
                $label .= ' (' . $academicYearStart->format('d') . '–' . $academicYearStart->copy()->endOfMonth()->format('d') . ')';
            } elseif ($monthCursor->isSameMonth($academicYearEnd) && $academicYearEnd->day < $academicYearEnd->copy()->endOfMonth()->day) {
                $label .= ' (01–' . $academicYearEnd->format('d') . ')';
            }

            $monthOptions->put($monthKey, $label);
            $monthCursor->addMonth();
        }

        $rules = [
            'q'            => 'nullable|string|max:150',
            'kindergarten' => 'nullable|string|max:255',
            'group'        => 'nullable|string|max:255',
            'visit_type'   => 'nullable|in:standard,double',
            'month'        => $hasSearched
                ? 'required|in:' . $monthOptions->keys()->implode(',')
                : 'nullable',
        ];
        $request->validate($rules);

        $q            = trim((string) $request->input('q', ''));
        $kindergarten = $request->input('kindergarten');
        $group        = $request->input('group');
        $visitType    = $request->input('visit_type');
        $month        = $request->input('month');

        if ($user->role === 'teacher') {
            $kindergartens = EnglishKindergartens::forTeacher($user->id)
                ->orderBy('name')->pluck('name');
            $groupKindergartenIds = EnglishKindergartens::forTeacher($user->id)->pluck('id');
        } else {
            $kindergartens = EnglishKindergartens::orderBy('name')->pluck('name');
            $groupKindergartenIds = EnglishKindergartens::pluck('id');
        }

        $groups = EnglishKindergartenGroup::whereIn('kindergarten_id', $groupKindergartenIds)
            ->orderBy('sort_order')->orderBy('name')->pluck('name')->unique()->values();
        $groupsByKindergarten = EnglishKindergartens::with('groups')
            ->whereIn('name', $kindergartens)
            ->orderBy('name')->get()
            ->mapWithKeys(fn ($kg) => [$kg->name => $kg->groups->pluck('name')->values()->all()]);

        $baseData = [
            'matrixSections' => [],
            'kindergartens' => $kindergartens,
            'groups' => $groups,
            'groupsByKindergarten' => $groupsByKindergarten,
            'monthOptions' => $monthOptions,
            'q' => $q,
            'kindergarten' => $kindergarten,
            'group' => $group,
            'visitType' => $visitType,
            'month' => $month,
            'hasSearched' => $hasSearched,
            'totalRecords' => 0,
            'totalUnits' => 0,
            'totalChildren' => 0,
            'academicYear' => $academicYear,
            'academicYearStart' => $academicYearStart,
            'academicYearEnd' => $academicYearEnd,
            'effectiveStart' => null,
            'effectiveEnd' => null,
        ];

        if (!$hasSearched) {
            return $baseData;
        }

        $monthStart = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $effectiveStart = $monthStart->copy()->max($academicYearStart->copy()->startOfDay());
        $effectiveEnd = $monthEnd->copy()->min($academicYearEnd->copy()->endOfDay());

        $childQuery = EnglishChild::visibleTo($user)->forAcademicYear($academicYear);
        if ($user->role === 'teacher') {
            $childQuery->whereIn('kindergarten', $kindergartens);
        }
        if ($q !== '') {
            $parts = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $part) {
                $part = mb_strtolower($part);
                $childQuery->where(function ($sub) use ($part) {
                    $sub->whereRaw('LOWER(name) LIKE ?', ["%{$part}%"])
                        ->orWhereRaw('LOWER(surname) LIKE ?', ["%{$part}%"])
                        ->orWhereRaw('LOWER(last_name) LIKE ?', ["%{$part}%"]);
                });
            }
        }
        if (!empty($kindergarten)) {
            $childQuery->where('kindergarten', $kindergarten);
        }
        if (!empty($group)) {
            $childQuery->where('group', $group);
        }

        $children = $childQuery
            ->orderBy('kindergarten')->orderBy('group')->orderBy('surname')->orderBy('name')->orderBy('last_name')
            ->get(['id', 'name', 'surname', 'last_name', 'kindergarten', 'group']);

        $visitQuery = EnglishVisit::query()
            ->where('present', 1)
            ->whereIn('child_id', $children->pluck('id'))
            ->whereBetween('date', [$effectiveStart->toDateString(), $effectiveEnd->toDateString()]);
        if (!empty($visitType)) {
            $visitQuery->where('visit_type', $visitType);
        }

        $visits = $visitQuery->orderBy('date')->get();
        $totalRecords = $visits->count();
        $totalUnits = (int) $visits->sum(fn ($visit) => (int) ($visit->visit_units ?? 1));
        $childrenWithVisits = $visits->pluck('child_id')->unique();

        $visitsByChildDate = [];
        foreach ($visits as $visit) {
            $dateKey = Carbon::parse($visit->date)->toDateString();
            $visitsByChildDate[$visit->child_id][$dateKey] =
                ($visitsByChildDate[$visit->child_id][$dateKey] ?? 0) + (int) ($visit->visit_units ?? 1);
        }

        $matrixSections = [];
        $cohorts = $children->groupBy(fn ($child) => $child->kindergarten . "\x1F" . $child->group);
        foreach ($cohorts as $cohortChildren) {
            $kgName = (string) $cohortChildren->first()->kindergarten;
            $groupName = (string) $cohortChildren->first()->group;
            $cohortChildIds = $cohortChildren->pluck('id');
            $cohortVisits = $visits->whereIn('child_id', $cohortChildIds);
            if ($cohortVisits->isEmpty()) {
                continue;
            }

            $dates = [];
            $cursor = $effectiveStart->copy()->startOfDay();
            while ($cursor->lte($effectiveEnd)) {
                $dates[] = $cursor->toDateString();
                $cursor->addDay();
            }

            $rows = [];
            $dateTotals = array_fill_keys($dates, 0);
            $grandTotal = 0;
            foreach ($cohortChildren as $child) {
                $cells = [];
                $rowTotal = 0;
                foreach ($dates as $dateKey) {
                    $units = (int) ($visitsByChildDate[$child->id][$dateKey] ?? 0);
                    $cells[$dateKey] = $units > 0 ? $units : null;
                    $rowTotal += $units;
                    $dateTotals[$dateKey] += $units;
                }
                $grandTotal += $rowTotal;
                $rows[] = [
                    'id' => $child->id,
                    'name' => trim($child->name . ' ' . $child->surname . ' ' . $child->last_name),
                    'cells' => $cells,
                    'total' => $rowTotal,
                ];
            }

            $matrixSections[] = [
                'kindergarten' => $kgName,
                'group' => $groupName,
                'month_key' => $month,
                'month_label' => $monthStart->copy()->locale('bg')->translatedFormat('F Y'),
                'dates' => $dates,
                'rows' => $rows,
                'date_totals' => $dateTotals,
                'grand_total' => $grandTotal,
            ];
        }

        return array_merge($baseData, [
            'matrixSections' => $matrixSections,
            'totalRecords' => $totalRecords,
            'totalUnits' => $totalUnits,
            'totalChildren' => $childrenWithVisits->count(),
            'effectiveStart' => $effectiveStart,
            'effectiveEnd' => $effectiveEnd,
        ]);
    }


    public function create($childId)
    {
        $child=$this->findChildInSelectedAcademicYear((int)$childId);
        [$academicYearStart,$academicYearEnd]=AcademicYear::selectedRange('english');
        return view('english.visits.create',compact('child','academicYearStart','academicYearEnd'));
    }
    public function store(Request $request,$childId,VisitService $service)
    {
        $created=$service->store($request->user(),(int)$childId,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.visits.index',$childId)->with('success',"Добавени посещения: {$created}. Дублиращите се дати са пропуснати.");
    }
    public function edit($childId,$visitId,VisitService $service)
    {
        $child=$this->findChildInSelectedAcademicYear((int)$childId);
        $visit=$child->visits()->findOrFail($visitId);
        $service->editable(auth()->user(),$visit);
        [$academicYearStart,$academicYearEnd]=AcademicYear::selectedRange('english');
        return view('english.visits.edit',compact('child','visit','academicYearStart','academicYearEnd'));
    }
    public function update(Request $request,$childId,$visitId,VisitService $service)
    {
        $service->update($request->user(),(int)$childId,(int)$visitId,AcademicYear::selected('english'),$request->all());
        return redirect()->route('english.visits.index',$childId)->with('success','Посещението е обновено.');
    }
    public function destroy($childId,$visitId,VisitService $service)
    {
        $service->destroy(auth()->user(),(int)$childId,(int)$visitId,AcademicYear::selected('english'));
        return redirect()->route('english.visits.index',$childId)->with('success','Посещението е изтрито.');
    }
}
