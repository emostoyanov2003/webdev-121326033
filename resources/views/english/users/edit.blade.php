@extends('english.layouts.default')
@php $pageTitle = 'Редактиране на роля'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1><i class="fa fa-pencil"></i>&nbsp;Редактиране на роля</h1>
    </div>
    <br>

    <form method="POST" action="{{ route('english.users.roleUpdate', $users->id) }}">
        @csrf
        @method('PUT')

        <h4>Информация</h4>

        <label>Потребител:</label>
        <div style="width:100%; margin-bottom:var(--space-4); font-size:var(--font-lg);">
            {{ $users->name }} {{ $users->surname }} {{ $users->last_name }}
        </div>

        <label>Роля:</label>
        <select name="role" id="role-select" required>
            <option value="">Избери роля</option>
            <option value="admin" @selected(old('role', $users->role) === 'admin')>Администратор</option>
            <option value="teacher" @selected(old('role', $users->role) === 'teacher')>Учител</option>
            <option value="user" @selected(old('role', $users->role) === 'user')>Потребител</option>
        </select>
        @error('role') <p class="error_text">{{ $message }}</p> @enderror

        <div id="teacher-kindergartens" style="width:100%; margin-top:22px;">
            <h4 style="margin-bottom:10px;">Детски градини на учителя</h4>

            <label style="font-size:20px;">Избери детските градини:</label>
            @if($kindergartens->isEmpty())
                <div style="font-size:18px; margin-top:5px;">Няма добавени детски градини в системата.</div>
            @else
                @php
                    $selectedKindergartenIds = array_map(
                        'intval',
                        old('kindergarten_ids', $assignedKindergartenIds)
                    );
                @endphp

                <div style="width:100%; border:2px solid var(--brand); border-radius:var(--radius-md); padding:var(--space-3) var(--space-4); margin-top:var(--space-1); max-height:320px; overflow-y:auto;">
                    @foreach($kindergartens as $kindergarten)
                        <label style="display:flex; align-items:center; gap:10px; width:100%; font-size:18px; margin:7px 0; cursor:pointer;">
                            <input type="checkbox"
                                   name="kindergarten_ids[]"
                                   value="{{ $kindergarten->id }}"
                                   @checked(in_array((int) $kindergarten->id, $selectedKindergartenIds, true))
                                   style="width:20px; height:20px; flex:0 0 20px;">
                            <span>{{ $kindergarten->name }}</span>
                        </label>
                    @endforeach
                </div>

                <p style="font-size:18px; margin-top:8px; line-height:1.4;">
                    Отметнатите детски градини са тези, към които учителят е добавен.
                    За да го премахнете от детска градина, махнете отметката и натиснете „Редактирай“.
                    Премахването не засяга останалите учители в съответната детска градина.
                </p>
            @endif

            @error('kindergarten_ids') <p class="error_text">{{ $message }}</p> @enderror
            @error('kindergarten_ids.*') <p class="error_text">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="universal_button">Редактирай</button>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('role-select');
        const teacherKindergartens = document.getElementById('teacher-kindergartens');

        function toggleTeacherKindergartens() {
            teacherKindergartens.style.display = roleSelect.value === 'teacher' ? 'block' : 'none';
        }

        roleSelect.addEventListener('change', toggleTeacherKindergartens);
        toggleTeacherKindergartens();
    });
</script>
@endsection
