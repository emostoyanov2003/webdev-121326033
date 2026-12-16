@extends('english.layouts.default')
@php $pageTitle = 'Регистрация'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1>Регистрация</h1>
    </div>
    <br>
    <form method="POST" action="{{ route('english.register.submit') }}">
        @csrf

        {{-- Име --}}
        <label>Име:</label>
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Въведете име" required>
        @error('name')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Презиме --}}
        <label>Презиме:</label>
        <input type="text" name="surname" value="{{ old('surname') }}" placeholder="Въведете презиме" required>
        @error('surname')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Фамилия --}}
        <label>Фамилия:</label>
        <input type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Въведете фамилия" required>
        @error('last_name')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Имейл --}}
        <label>Имейл:</label>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Въведете имейл" required>
        @error('email')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Телефон --}}
        <label>Телефон:</label>
        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Въведете телефон" required>
        @error('phone')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Парола --}}
        <label>Парола:</label>
        <input type="password" name="password" placeholder="Въведете парола" required>
        <p class="error_text" style="color: #333">Минимум 8 символа</p>
        @error('password')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        {{-- Повтори паролата --}}
        <label>Повтори паролата:</label>
        <input type="password" name="password_confirmation" placeholder="Повторете паролата" required>

        {{-- Общи условия --}}
        <label class="container">
            <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }}>
            <span class="checkmark"></span>
            <p>
                Съгласен/на съм с
                <a href="{{ route('english.terms') }}" target="_blank">Общите условия</a>
                и
                <a href="{{ route('english.privacy') }}" target="_blank">Политиката за поверителност</a>.
            </p>
        </label>
        @error('terms')
            <p class="error_text">{{ $message }}</p>
        @enderror
        <br>

        <button type="submit" class="universal_button">Регистриране</button>
    </form>

    <br>
    <p>Вече имате акаунт? - <a href="{{ route('english.login') }}">Вход</a></p>
</div>
@endsection
