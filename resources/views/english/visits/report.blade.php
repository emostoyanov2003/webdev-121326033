@extends('english.layouts.default')
@php $pageTitle = 'Справка за посещенията'; @endphp
@section('main')
    <style>
    .report-title { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
    .report-title img { height:48px; width:auto; }
    .report-search-form .month-field { display:flex; flex-direction:column; justify-content:flex-end; }
    .report-search-form .month-field small { display:block; margin-bottom:4px; }
    .report-search-form .search-actions { display:flex; gap:10px; align-items:flex-end; align-self:flex-end; flex:0 1 auto; }
    .report-search-form .search-actions .universal_button { margin:0; min-width:140px; }
    .attendance-section { margin:18px 0 26px; }
    .attendance-heading { text-align:center; margin-bottom:8px; line-height:1.35; }
    .attendance-heading h3 { font-size:20px; margin:0; }
    .attendance-heading div { font-size:15px; }
    .attendance-scroll { width:100%; overflow-x:auto; border:1px solid #b9b9b9; background:#fff; }
    .attendance-table { width:100%; min-width:900px; border-collapse:collapse; table-layout:fixed; font-size:14px; }
    .attendance-table th, .attendance-table td { border:1px solid #c2c2c2; padding:4px 3px; text-align:center; vertical-align:middle; }
    .attendance-table th { background:#f2f2f2; font-weight:700; }
    .attendance-table .child-col { width:300px; min-width:300px; text-align:left; padding-left:7px; white-space:normal; overflow:visible; word-break:break-word; line-height:1.25; }
    .attendance-table .date-col { width:34px; min-width:34px; }
    .attendance-table .total-col { width:56px; min-width:56px; font-weight:700; }
    .attendance-table tfoot td { font-weight:700; background:#f7f7f7; }
    .attendance-table .attended { background:#d9f2d9; }
    .attendance-table .unit-double { font-weight:700; }
    .matrix-summary { display:flex; gap:16px; flex-wrap:wrap; margin:18px 0 2px; font-size:16px; }
    @media only screen and (max-width:700px) {
        .report-search-form .search-actions { width:100%; flex-direction:column; }
        .report-search-form .search-actions .universal_button { width:100%; min-width:100%; }
        .attendance-table { font-size:12px; }
        .attendance-table .child-col { width:220px; min-width:220px; }
    }

        @media (max-width:1100px) { .attendance-scroll {display:none;} .attendance-cards {display:block;} }
    </style>
<div class="title_container">
    <h1 class="report-title"><i class="fa fa-calendar"></i>&nbsp;Справка за посещенията</h1>
    @if($hasSearched && !empty($matrixSections))
        <div class="title_buttons_container">
            <a href="{{ route('english.visits.report.pdf', request()->query()) }}" class="universal_button" target="_blank">📄 PDF справка</a>
        </div>
    @endif
</div>

<div style="margin-top:var(--space-2); font-size:0.9rem;">
    Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel($academicYear) }}</strong>
    ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})
</div>

<br>
<form action="{{ route('english.visits.report') }}" method="GET" class="search_form report-search-form">
    <input type="hidden" name="searched" value="1">

    <input type="text" name="q" placeholder="Търси дете/деца по име..." value="{{ $q ?? '' }}">

    <select name="kindergarten" id="visit-report-kindergarten">
        <option value="">Всички детски градини</option>
        @foreach ($kindergartens as $kgName)
            <option value="{{ $kgName }}" @selected(($kindergarten ?? '') === $kgName)>{{ $kgName }}</option>
        @endforeach
    </select>

    <select name="group" id="visit-report-group">
        <option value="">Всички групи</option>
        @foreach(($groups ?? collect()) as $groupName)
            <option value="{{ $groupName }}" @selected(($group ?? '') === $groupName)>{{ $groupName }}</option>
        @endforeach
    </select>

    <select name="visit_type">
        <option value="">Стандартни и двойни</option>
        <option value="standard" @selected(($visitType ?? '') === 'standard')>Стандартно посещение</option>
        <option value="double" @selected(($visitType ?? '') === 'double')>Двойно посещение</option>
    </select>

    <div class="month-field">
        <small>Месец</small>
        <select name="month" required>
            <option value="">Избери месец</option>
            @foreach($monthOptions as $monthKey => $monthLabel)
                <option value="{{ $monthKey }}" @selected(($month ?? '') === $monthKey)>{{ $monthLabel }}</option>
            @endforeach
        </select>
    </div>

    <div class="search-actions">
        <button type="submit" class="universal_button"><i class="fa fa-search"></i>&nbsp;Търси</button>
        <a href="{{ route('english.visits.report') }}" class="universal_button" style="background:var(--secondary-gradient);">Изчисти</a>
    </div>
</form>

@if($hasSearched)
    <div class="matrix-summary">
        <span><strong>Деца с посещения:</strong> {{ $totalChildren }}</span>
        <span><strong>Записи:</strong> {{ $totalRecords }}</span>
        <span><strong>Общо отчетни посещения:</strong> {{ $totalUnits }}</span>
    </div>

    @if(empty($matrixSections))
        <div class="row" style="margin-top:var(--space-4);"><p class="row_p">Няма намерени посещения по зададените критерии.</p></div>
    @else
        @foreach($matrixSections as $section)
            <section class="attendance-section">
                <div class="attendance-heading">
                    <h3>{{ $section['kindergarten'] }}</h3>
                    <div><strong>{{ $section['group'] }}</strong> · Справка присъствия за месец {{ mb_convert_case($section['month_label'], MB_CASE_TITLE, 'UTF-8') }} г.</div>
                </div>
                <div class="attendance-scroll">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th class="child-col">Име</th>
                                @foreach($section['dates'] as $dateKey)
                                    <th class="date-col">{{ \Carbon\Carbon::parse($dateKey)->format('d') }}</th>
                                @endforeach
                                <th class="total-col">Общо</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['rows'] as $row)
                                <tr>
                                    <td class="child-col">{{ $row['name'] }}</td>
                                    @foreach($section['dates'] as $dateKey)
                                        @php($value = $row['cells'][$dateKey] ?? null)
                                        <td class="date-col {{ $value ? 'attended' : '' }} {{ $value === 2 ? 'unit-double' : '' }}">{{ $value ?: '' }}</td>
                                    @endforeach
                                    <td class="total-col">{{ $row['total'] ?: '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="child-col">Общо по дни</td>
                                @foreach($section['dates'] as $dateKey)
                                    <td class="date-col">{{ $section['date_totals'][$dateKey] ?: '' }}</td>
                                @endforeach
                                <td class="total-col">{{ $section['grand_total'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="attendance-cards">
                    @foreach($section['rows'] as $row)
                    <article class="attendance-card">
                        <strong>{{ $row['name'] }}</strong>
                        <p>Общо отчетни единици: {{ $row['total'] }}</p>
                        <div class="attendance-dates">
                            @forelse(array_filter($row['cells']) as $dateKey=>$value)
                            <span class="status-pill approved">{{ \Carbon\Carbon::parse($dateKey)->format('d.m') }} · {{ $value }}</span>
                            @empty <small>Няма отчетено присъствие.</small> @endforelse
                        </div>
                    </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kindergartenSelect = document.getElementById('visit-report-kindergarten');
    const groupSelect = document.getElementById('visit-report-group');
    if (!kindergartenSelect || !groupSelect) return;
    const groupsByKindergarten = @json($groupsByKindergarten ?? collect());
    const allGroups = @json(($groups ?? collect())->values());
    const initialGroup = @json($group ?? '');
    function fillGroups(preferred = '') {
        const selectedKg = kindergartenSelect.value;
        const list = selectedKg ? (groupsByKindergarten[selectedKg] || []) : allGroups;
        groupSelect.innerHTML = '<option value="">Всички групи</option>';
        list.forEach(name => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            option.selected = name === preferred;
            groupSelect.appendChild(option);
        });
    }
    kindergartenSelect.addEventListener('change', () => fillGroups(''));
    fillGroups(initialGroup);
});
</script>
@endsection
