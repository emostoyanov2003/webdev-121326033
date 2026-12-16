@extends('english.layouts.default')
@php $pageTitle = 'Настройки на профила'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1><i class="fa fa-cog"></i>&nbsp;Настройки на профила</h1>
    </div>
    <br>
    <form method="POST" action="{{ route('english.settings.update') }}">
        @csrf
        @method('PUT')
        <br>
        <label>Име:</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" placeholder="Въведете име" required>
        @error('name') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <label>Презиме:</label>
        <input type="text" name="surname" value="{{ old('surname', $user->surname) }}" placeholder="Въведете презиме" required>
        @error('surname') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <label>Фамилия:</label>
        <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" placeholder="Въведете фамилия" required>
        @error('last_name') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <label>Имейл:</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="Въведете имейл" required>
        @error('email') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <label>Телефон:</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Въведете телефон" required>
        @error('phone') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <hr>
            <br>
        <p><strong>Смяна на парола (по желание):</strong></p>
        <label>Нова парола:</label>
        <input type="password" name="password" placeholder="Въведете нова парола">
        @error('password') <p class="error_text">{{ $message }}</p> @enderror
        <br>
        <label>Потвърди новата парола:</label>
        <input type="password" name="password_confirmation" placeholder="Повторете новата парола">

        <br>
        <button type="submit" class="universal_button">
            <i class="fa fa-save"></i>&nbsp;Запази промените
        </button>
    </form>
</div>
@endsection
