@extends('english.layouts.default')
@php $pageTitle = 'Нова парола'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1>Нулиране на паролата</h1>
    </div>
    <br>
    <form method="POST" action="{{ route('english.password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <label>Имейл:</label>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Въведете имейл" required>
        <br>
        <label>Нова парола:</label>
        <input type="password" name="password" placeholder="Нова парола" required>
        <br>
        <label>Повтори новата парола:</label>
        <input type="password" name="password_confirmation" placeholder="Повторете новата парола" required>

        @if ($errors->any())
            <div class="error_box">
                @foreach ($errors->all() as $error)
                    <p class="error_text">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <br>
        <button type="submit" class="universal_button">Запази новата парола</button>
    </form>
</div>
@endsection
