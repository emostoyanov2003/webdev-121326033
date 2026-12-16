<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Справка за плащанията</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1, h2, h3 { margin: 0 0 8px 0; text-align: center; }
        .header { text-align: center; margin-bottom: 10px; }
        .logo { height: 70px; margin: 0 0 10px 0; }
        .meta { margin: 12px 0; line-height: 1.5; }
        .summary { margin: 8px 0 12px 0; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
        th { background: #f0f0f0; text-align: center; }
        .center { text-align: center; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @php($logoPath = 'images/english_icon.png')
    <div class="header">
        @if(file_exists(public_path($logoPath)))
            <img src="{{ public_path($logoPath) }}" class="logo" alt="Лого">
        @endif
        <h2>Електронен дневник – английски език</h2>
        <h1>Справка за плащанията</h1>
        <h3>Генерирана на {{ now()->format('d.m.Y H:i') }} ч.</h3>
    </div>

    <div class="meta">
        <b>Учебна година:</b> {{ \App\Support\AcademicYear::displayLabel($academicYear) }}
        ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})<br>
        @if(!empty($filters['q']))
            <b>Дете:</b> {{ $filters['q'] }}<br>
        @endif
        @if(!empty($filters['kindergarten']))
            <b>Детска градина:</b> {{ $filters['kindergarten'] }}<br>
        @endif
        @if(!empty($filters['group']))
            <b>Група:</b> {{ $filters['group'] }}<br>
        @endif
        @if(!empty($filters['paid']))
            <b>Статус на плащане:</b> {{ $filters['paid'] === 'paid' ? 'Платено' : 'Неплатено' }}<br>
        @endif
    </div>

    <div class="summary">
        <b>Намерени деца:</b> {{ $totalRecords }} &nbsp;|&nbsp;
        <b>Начислено:</b> {{ number_format($totalExpected, 2, '.', ' ') }} EUR &nbsp;|&nbsp;
        <b>Платено:</b> {{ number_format($totalPaid, 2, '.', ' ') }} EUR &nbsp;|&nbsp;
        <b>Дължимо:</b> {{ number_format($totalDue, 2, '.', ' ') }} EUR
    </div>

    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Детска градина</th>
                <th>Група</th>
                <th>Дете</th>
                <th>Посещения</th>
                <th>Начислено</th>
                <th>Платено</th>
                <th>Статус</th>
                <th>Дължимо</th>
            </tr>
        </thead>
        <tbody>
            @forelse($children as $index => $child)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $child->kindergarten }}</td>
                    <td>{{ $child->group }}</td>
                    <td>{{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</td>
                    <td class="center">{{ (int) $child->academic_visit_units }}</td>
                    <td class="right">{{ number_format((float) $child->academic_expected, 2, '.', ' ') }} EUR</td>
                    <td class="right">{{ number_format((float) $child->academic_paid, 2, '.', ' ') }} EUR</td>
                    <td class="center">{{ $child->academic_is_paid ? 'Платено' : 'Неплатено' }}</td>
                    <td class="right">{{ number_format((float) $child->academic_due, 2, '.', ' ') }} EUR</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center">Няма намерени деца по зададените критерии.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
