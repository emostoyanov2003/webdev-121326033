@extends('english.layouts.default')
@php $pageTitle = 'Редактиране на дете'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1><i class="fa fa-pencil"></i>&nbsp;Редактиране на информация за дете</h1>
    </div>
    <br>
    <form method="POST" action="{{ route('english.children.update', $child->id) }}" data-api-url="{{ route('course.api.children.update',$child->id) }}" data-api-method="PUT" data-api-success="{{ route('english.home') }}" data-no-loader>
        @csrf
        @method('PUT')

        <h4>Информация за детето</h4>

        <label>Име:</label>
        <input type="text" name="name" value="{{ old('name', $child->name) }}" placeholder="Въведете име" required>
        @error('name') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        <label>Презиме:</label>
        <input type="text" name="surname" value="{{ old('surname', $child->surname) }}" placeholder="Въведете презиме" required>
        @error('surname') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        <label>Фамилия:</label>
        <input type="text" name="last_name" value="{{ old('last_name', $child->last_name) }}" placeholder="Въведете фамилия" required>
        @error('last_name') <p class="error_text">{{ $message }}</p> @enderror
        <br>

        @if(Auth::user()->role === 'admin')
            @php
                $groupsByKindergarten = $kindergartens->mapWithKeys(fn($kg) => [
                    $kg->name => $kg->groups->pluck('name')->values()->all(),
                ]);
                $selectedKindergarten = old('kindergarten', $child->kindergarten);
                $selectedGroup = old('group', $child->group);
            @endphp
            <label>Детска градина:</label>
            <select name="kindergarten" id="kindergarten-select" required>
                <option value="">Избери детска градина</option>
                @foreach($kindergartens as $kindergarten)
                    <option value="{{ $kindergarten->name }}" @selected($selectedKindergarten == $kindergarten->name)>
                        {{ $kindergarten->name }}
                    </option>
                @endforeach
            </select>
            @error('kindergarten') <p class="error_text">{{ $message }}</p> @enderror
            <br>

            <label>Група:</label>
            <select name="group" id="group-select" required></select>
            @error('group') <p class="error_text">{{ $message }}</p> @enderror
        @else
            <label>Детска градина:</label>
            <div style="font-size:18px; padding:8px 12px; border:2px solid #ddd; border-radius:15px; width:100%; background:#f5f5f5;">
                {{ $child->kindergarten }}
            </div>
            <small>Детската градина не може да бъде променяна от родител.</small>
            <br><br>

            <label>Група:</label>
            <p class="readonly-field">{{ $child->group }}</p>
            <small>Промяната на групата се извършва от администратор.</small>
        @endif
        <br><br>

        <button type="submit" class="universal_button">
            <i class="fa fa-save"></i>&nbsp;Редактирай
        </button>
    </form>
</div>

@if(Auth::user()->role === 'admin')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const groupsByKindergarten = @json($groupsByKindergarten);
    const kindergartenSelect = document.getElementById('kindergarten-select');
    const groupSelect = document.getElementById('group-select');
    const initialGroup = @json($selectedGroup);

    function fillGroups(selectedGroup = '') {
        const groups = groupsByKindergarten[kindergartenSelect.value] || [];
        groupSelect.innerHTML = '<option value="">Избери група</option>';
        groups.forEach(groupName => {
            const option = document.createElement('option');
            option.value = groupName;
            option.textContent = groupName;
            option.selected = groupName === selectedGroup;
            groupSelect.appendChild(option);
        });
    }

    kindergartenSelect.addEventListener('change', () => fillGroups(''));
    fillGroups(initialGroup);
});
</script>
@endif
@endsection
