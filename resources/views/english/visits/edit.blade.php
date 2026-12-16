@extends('english.layouts.default')
@php $pageTitle = 'Редактиране на посещение'; @endphp
@section('main')
    <div class="universal_form">
        <div class="title_container">
            <h1><i class="fa fa-pencil"></i>&nbsp;Редактиране на посещение</h1>
        </div>
        <br>
        <form method="POST" action="{{ route('english.visits.update', ['childId' => $child->id, 'visitId' => $visit->id]) }}">
            @csrf
            @method('PUT')
            <h4>Информация</h4>
            <p style="margin-bottom:15px;">Активна учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel(\App\Support\AcademicYear::selected('english')) }}</strong></p>
            <label>Дата:</label>
            <input type="date" name="date" value="{{ old('date', $visit->date ? $visit->date->format('Y-m-d') : '') }}" min="{{ $academicYearStart->toDateString() }}" max="{{ $academicYearEnd->toDateString() }}" placeholder="Въведете дата" required>
            <br>

            @php $selectedVisitType = old('visit_type', $visit->visit_type ?? 'standard'); @endphp
            <label>Тип посещение:</label>
            <select name="visit_type" required>
                <option value="standard" @selected($selectedVisitType === 'standard')>Стандартно посещение</option>
                <option value="double" @selected($selectedVisitType === 'double')>Двойно посещение</option>
            </select>
            <br>

            <button type="submit" name="submit" class="universal_button">Редактиране</button>
        </form>
    </div>
@endsection
