@extends('english.layouts.default')
@php $pageTitle = 'Добавяне на посещение'; @endphp
@section('main')
    <div class="universal_form">
        <div class="title_container">
            <h1><i class="fa fa-plus"></i>&nbsp;Добавяне на посещение</h1>
        </div>
        <br>
        <form method="POST" action="{{ route('english.visits.store', $child->id) }}">
            @csrf
            <h4>Информация</h4>
            <p style="margin-bottom:15px;">Активна учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel(\App\Support\AcademicYear::selected('english')) }}</strong> ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})</p>

            @for ($i = 1; $i <= 8; $i++)
                <label>Дата {{ $i }}:</label>
                <input type="date" name="date_{{ $i }}" value="{{ old('date_' . $i) }}" min="{{ $academicYearStart->toDateString() }}" max="{{ $academicYearEnd->toDateString() }}" placeholder="Въведете дата">
                @php $selectedVisitType = old('visit_type_' . $i, 'standard'); @endphp
                <select name="visit_type_{{ $i }}" style="margin-top: 15px;">
                    <option value="standard" @selected($selectedVisitType === 'standard')>Стандартно посещение</option>
                    <option value="double" @selected($selectedVisitType === 'double')>Двойно посещение</option>
                </select>
                <br>
            @endfor

            <button type="submit" name="submit" class="universal_button">Добави</button>
        </form>
    </div>
@endsection
