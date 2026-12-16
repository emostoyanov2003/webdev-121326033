@extends('english.layouts.default')
@php $pageTitle = 'Забравена парола'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1>Забравена парола</h1>
    </div>
    <br>
    <p>Въведете имейла си и ще получите линк за нулиране на паролата.</p>
    <br>

    <form method="POST" action="{{ route('english.password.email') }}">
        @csrf
        <label>Имейл:</label>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Въведете имейл" required>

        @error('email')
            <p class="error_text">{{ $message }}</p>
        @enderror

        <br>
        <button type="submit" class="universal_button">Изпрати линк</button>
    </form>

    <br>
    <p><a href="{{ route('english.login') }}">⬅ Назад към вход</a></p>
</div>
@endsection
