<!DOCTYPE html>
<html lang="bg">
<head>
<meta charset="UTF-8">
<title>Справка за посещенията</title>
<style>
    @page { margin: 6mm 10mm 9mm; }
    body { font-family: DejaVu Sans, sans-serif; color:#111; margin:0; }

    .cover { position:relative; margin:0 0 8px; }
    .cover-center { text-align:center; padding-top:0; }
    .cover-logo { max-height:78px; max-width:220px; margin:0 0 8px; }
    .cover-company { font-size:17px; font-weight:bold; margin:2px 0 8px; }
    .cover-title { font-size:25px; font-weight:bold; margin:0 0 6px; }
    .cover-generated { font-size:13px; font-weight:bold; margin-top:3px; }
    .cover-meta { margin-top:12px; font-size:11px; line-height:1.45; }
    .cover-meta strong { font-weight:bold; }

    .page { position:relative; page-break-after:always; }
    .page:last-child { page-break-after:auto; }
    .section-heading { text-align:center; line-height:1.25; margin:2px 0 6px; }
    .section-heading .kg { font-size:13px; font-weight:bold; }
    .section-heading .group { font-size:10px; font-weight:bold; margin-top:2px; }
    .section-heading .title { font-size:11px; font-weight:bold; margin-top:3px; }

    table.matrix { width:100%; border-collapse:collapse; table-layout:fixed; font-size:12px; }
    .matrix th, .matrix td { border:0.55px solid #8f8f8f; padding:1.7px 1px; text-align:center; vertical-align:middle; line-height:1.1; }
    .matrix th { font-weight:normal; background:#fff; }
    .matrix .child-col { width:30%; text-align:left; padding-left:3px; white-space:nowrap; overflow:visible; line-height:1.1; font-size:11px; }
    .matrix .date-col { padding-left:0.2px; padding-right:0.2px; font-size:11px; }
    .matrix .total-col { width:4%; font-weight:bold; font-size:11px; }
    .matrix .attended { background:#d9f2d9; }
    .matrix tfoot td { font-weight:bold; }

    .page-footer { margin-top:5px; border-top:0.6px solid #777; padding-top:2px; font-size:6.5px; font-style:italic; }
    .page-footer .right { float:right; font-style:normal; }
    .empty { text-align:center; font-size:11px; margin-top:30px; }
</style>
</head>
<body>
@php($logoPath = 'images/english_icon.png')

<div class="cover">
    <div class="cover-center">
        @if(file_exists(public_path($logoPath)))
            <img src="{{ public_path($logoPath) }}" class="cover-logo" alt="Лого">
        @endif
        <div class="cover-company">Електронен дневник – английски език</div>
        <div class="cover-title">Справка за посещенията на децата</div>
        <div class="cover-generated">Генерирана на {{ now()->format('d.m.Y H:i') }} ч.</div>
    </div>

    <div class="cover-meta">
        <div><strong>Учебна година:</strong> {{ \App\Support\AcademicYear::displayLabel($academicYear) }} ({{ $academicYearStart->format('d.m.Y') }} - {{ $academicYearEnd->format('d.m.Y') }})</div>
        @if(!empty($month) && isset($monthOptions[$month]))
            <div><strong>Месец:</strong> {{ $monthOptions[$month] }}</div>
        @endif
        @if(!empty($kindergarten))
            <div><strong>Детска градина:</strong> {{ $kindergarten }}</div>
        @endif
        @if(!empty($group))
            <div><strong>Група:</strong> {{ $group }}</div>
        @endif
    </div>
</div>

@if(empty($matrixSections))
    <div class="empty">Няма намерени посещения по зададените критерии.</div>
@else
    @foreach($matrixSections as $section)
        <div class="page">
            <div class="section-heading">
                <div class="kg">{{ $section['kindergarten'] }}</div>
                <div class="group">Група: {{ $section['group'] }}</div>
                <div class="title">Справка присъствия за месец {{ mb_convert_case($section['month_label'], MB_CASE_TITLE, 'UTF-8') }} г.</div>
            </div>
            <table class="matrix">
                <colgroup>
                    <col style="width:38%;">
                    <col span="{{ count($section['dates']) }}">
                    <col style="width:4%;">
                </colgroup>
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
                                <td class="date-col {{ $value ? 'attended' : '' }}">{{ $value ?: '' }}</td>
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

            <div class="page-footer">
                Електронен дневник · Електронен дневник – английски език
                <span class="right">{{ $section['kindergarten'] }} · {{ $section['group'] }}</span>
            </div>
        </div>
    @endforeach
@endif
</body>
</html>
