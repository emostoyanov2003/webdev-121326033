@extends('english.layouts.default')
@php $pageTitle = 'Заявка за записване на дете'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1><i class="fa fa-plus"></i>&nbsp;Заявка за записване на дете</h1>
    </div>
    <br>
    <form method="POST" action="{{ route('english.children.store') }}" data-api-url="{{ route('course.api.applications.create') }}" data-api-method="POST" data-api-success="{{ route('english.home') }}" data-no-loader>
        @csrf

        <h4>Информация за детето</h4>
            <p style="margin-bottom:15px;">Заявка за учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel(\App\Support\AcademicYear::selected('english')) }}</strong></p>

        <label>Име:</label>
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Въведете име" required>
        @error('name') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        <label>Презиме:</label>
        <input type="text" name="surname" value="{{ old('surname') }}" placeholder="Въведете презиме" required>
        @error('surname') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        <label>Фамилия:</label>
        <input type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Въведете фамилия" required>
        @error('last_name') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        <label>Детска градина:</label>
        <input type="text" name="kindergarten" value="{{ old('kindergarten') }}" placeholder="Въведете името на детската градина" required>
        @error('kindergarten') <p class="error_text">{{ $message }}</p> @enderror
        <small>Въведете детската градина, която посещава детето. Заявката ще бъде проверена от администратор преди окончателното записване.</small>
        <br><br>

        <label>Група:</label>
        <input type="text" name="group" value="{{ old('group') }}" placeholder="Въведете групата, напр. 1А" required>
        @error('group') <p class="error_text">{{ $message }}</p> @enderror
        <small>Въведете групата така, както е наименована в детската градина. При одобрение администраторът ще избере точната група от системата.</small>
        <br><br>

        @if(auth()->user()->terms_accepted_at === null)
            <label class="container">
                <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
                <span class="checkmark" aria-hidden="true"></span>
                <span style="padding-inline-start:var(--space-5);font-size:var(--font-base)">
                    Приемам <a href="{{ route('english.terms') }}" target="_blank" rel="noopener">общите условия</a>
                    и <a href="{{ route('english.privacy') }}" target="_blank" rel="noopener">политиката за поверителност</a>.
                </span>
            </label>
            @error('terms') <p class="error_text">{{ $message }}</p> @enderror
        @endif

        <button type="submit" class="universal_button">Изпрати заявка за записване</button>
    </form>
</div>
@endsection
