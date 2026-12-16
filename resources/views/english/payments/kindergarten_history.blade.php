@extends('english.layouts.default')
@php $pageTitle = 'История на плащанията по детска градина'; @endphp

@section('main')
<div class="title_container">
    <h1><i class="fa fa-bar-chart"></i>&nbsp;Приходи по детска градина</h1>
</div>

<p style="margin-top:10px;">
    Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel($academicYear) }}</strong>
    ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})
</p>

<br>

<form action="{{ route('english.payments.kindergartenHistory') }}" method="GET" class="search_form">
    <div>
        <select name="kindergarten" required>
            <option value="">-- Изберете детска градина --</option>
            @foreach ($kindergartens as $kgName)
                <option value="{{ $kgName }}" @selected($selectedKindergarten === $kgName)>{{ $kgName }}</option>
            @endforeach
        </select>
    </div>

    <button type="submit" class="universal_button">
        <i class="fa fa-search"></i>&nbsp;Покажи
    </button>
</form>

<br>

@if($selectedKindergarten === '')
    <p>Моля, изберете детска градина.</p>
@else
    <h3>Детска градина: <strong>{{ $selectedKindergarten }}</strong></h3>
    <br>

    @if(count($monthsData))
        <table class="table table-striped" style="width:100%; max-width:900px;">
            <thead>
                <tr>
                    <th>Месец</th>
                    <th>Очаквана сума</th>
                    <th>Реално платена сума</th>
                    <th>Разлика</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthsData as $row)
                    @php
                        $expected = $row['expected'];
                        $paid = $row['paid'];
                        $diff = $expected - $paid;
                    @endphp
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ number_format($expected, 2, ',', ' ') }} €</td>
                        <td>{{ number_format($paid, 2, ',', ' ') }} €</td>
                        <td>
                            @if($diff > 0)
                                <span style="color:#c00;">-{{ number_format($diff, 2, ',', ' ') }} €</span>
                            @elseif($diff < 0)
                                <span style="color:#090;">+{{ number_format(abs($diff), 2, ',', ' ') }} €</span>
                            @else
                                0.00 €
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Няма данни за избраната учебна година.</p>
    @endif
@endif
@endsection
