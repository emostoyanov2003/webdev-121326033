@extends('english.layouts.default')
@php $pageTitle = 'Вход'; @endphp
@section('main')
    <div class="universal_form">
        <div class="title_container">
            <h1>Вход</h1>
        </div>
        @if (session('session_expired'))
            <p class="error_text" style="font-size: 18px;">{{ session('session_expired') }}</p>
        @endif
        <br>
        <form method="POST" action="{{ route('english.login.submit') }}">
            @csrf
            <label for="login-email">Имейл:</label>
            <input type="email" id="login-email" name="email" autocomplete="username" value="{{ old('email') }}" placeholder="Въведете имейл" required>
            @error('email')
                <p class="error_text">{{ $message }}</p>
            @enderror
            <br>

            <label for="login-password">Парола:</label>
            <input type="password" id="login-password" name="password" autocomplete="current-password" placeholder="Въведете парола" required>
            @error('password')
                <p class="error_text">{{ $message }}</p>
            @enderror

            <label class="container">
                <input type="checkbox" class="checkbox_input" name="remember">
                <span class="checkmark"></span>
                <p >Запомни ме</p>
            </label>
            <p><a href="{{ route('english.password.request') }}">Забравена парола?</a></p>
            <br>
        
            <button type="submit" class="universal_button">Вход</button>
        </form>

        <div class="oauth-block">
            @if(config('services.google.client_id') && config('services.google.client_secret'))
                <a class="universal_button google-button" href="{{ route('english.google.start') }}">Вход с Google</a>
            @else
                <p class="course-hint">Вход с Google: изисква конфигурация от администратора.</p>
            @endif
        </div>
        <br>
        <p>Нямате акаунт? -  <a href="{{ route('english.register') }}">Регистрайте се</a></p>
    </div>
@endsection
