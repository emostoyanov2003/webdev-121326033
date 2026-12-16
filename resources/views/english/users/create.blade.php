@extends('english.layouts.default')
@php $pageTitle='Нов потребител'; @endphp
@section('main')
<div class="universal_form">
<h1>Добави потребител</h1><br>
<form method="POST" action="{{ route('english.users.store') }}">@csrf
    @foreach(['name'=>'Име','surname'=>'Презиме','last_name'=>'Фамилия','email'=>'Имейл','phone'=>'Телефон'] as $field=>$label)
        <label>{{ $label }}</label><input type="{{ $field==='email'?'email':'text' }}" name="{{ $field }}" value="{{ old($field) }}" required>
    @endforeach
    <label>Парола</label><input type="password" name="password" minlength="8" required>
    <label>Повтори паролата</label><input type="password" name="password_confirmation" required>
    <label>Роля</label>
    <select id="new-role" name="role"><option value="teacher" @selected(old('role','teacher')==='teacher')>Преподавател</option><option value="admin" @selected(old('role')==='admin')>Администратор</option><option value="user" @selected(old('role')==='user')>Родител</option></select>
    <div id="teacher-assignments">
        <label>Детски градини за преподавателя (по желание)</label>
        @foreach($kindergartens as $kg)
            <label class="course-checkbox"><input type="checkbox" name="kindergarten_ids[]" value="{{ $kg->id }}" @checked(in_array($kg->id,old('kindergarten_ids',[])))> {{ $kg->name }}</label>
        @endforeach
    </div>
    <button type="submit" class="universal_button">Създай профил</button>
</form>
</div>
<script>
const r=document.getElementById('new-role'),a=document.getElementById('teacher-assignments');const update=()=>a.hidden=r.value!=='teacher';r.addEventListener('change',update);update();
</script>
@endsection
