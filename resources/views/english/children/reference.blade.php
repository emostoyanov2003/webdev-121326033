<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Списък на децата от {{ request('kindergarten') }}, {{ request('group') }} от {{ now()->format('d.m.Y') }} г.</title>
    <style>
        @page {
            margin: 20mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif; /* за кирилица */
            font-size: 13px;
        }

        h1, h2, h3 {
            margin: 0 0 10px 0;
            text-align: center;
        }

        .meta {
            font-size: 13px;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px 6px;
        }
        th{
            text-align: center;
        }

        th {
            background: #f0f0f0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <center>
        <h2>Електронен дневник – английски език</h2>
        <br>
        <img src="images/english_icon.png" style="height: 150px;">
    </center>
    <br>
    <h1>Списък на децата от {{ request('kindergarten') }} {{ request('group') }}</h1>
    <h3><b>Генериран на:</b> {{ now()->format('d.m.Y') }} г.<br></h3>
    <h3><b>Учебна година:</b> {{ \App\Support\AcademicYear::displayLabel($academicYear) }} ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})</h3>
    <br>
    <div class="meta">
        {{-- Ако искаш да покажеш филтрите: --}}
        @if(request()->filled('q'))
            <b>Търсене:</b> {{ request('q') }}</br>
        @endif
        @if(request()->filled('kindergarten'))
            <b>Детска градина:</b> {{ request('kindergarten') }}</br>
        @endif
        @if(request()->filled('group'))
            <b>Група:</b> {{ request('group') }}</br>
        @endif
        @if(request()->filled('paid'))
            <b>Статус на плащане:</b> {{ request('paid') == 'paid' ? 'платено' : 'неплатено' }}</br>
        @endif
    </div>
    <br>
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Детска градина</th>
                <th>Група</th>
                <th>Дете</th>
                <th>Текуща дължима сума</th>
            </tr>
        </thead>
        <tbody>
            @forelse($children as $index => $child)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $child->kindergarten }}</td>
                    <td>{{ $child->group }}</td>
                    <td>{{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</td>
                    <td>{{ $child->money_to_pay }} лв.</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">
                        Няма намерени деца по зададените критерии.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
