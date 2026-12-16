@extends('english.layouts.default')
@php $pageTitle = 'Потребители'; @endphp
@section('main')
    <div class="title_container">
        <h1><i class="fa fa-group"></i>&nbsp;Потребители</h1>
        <a href="{{ route('english.users.create') }}" class="universal_button"><i class="fa fa-plus"></i>Добави потребител</a>
    </div>
    <br>
    <form action="{{ route('english.users.search') }}" method="GET" style="display:flex; gap:8px; align-items:center;">
        <input type="text" name="q" placeholder="Търси потребител/потребители по име..." value="{{ $q ?? '' }}">
        <button type="submit" class="universal_button">
            <i class="fa fa-search"></i>&nbsp;Търси
        </button>
    </form>
    <br>
    @if($users->isEmpty())<div class="row"><p>Няма намерени потребители.</p></div>@endif
@foreach($users as $user)
    <div class="row">
        <p class="row_p">
            {{ $loop->iteration + ($users->currentPage() - 1) * $users->perPage() }}. {{$user -> name}} {{$user -> surname}} {{$user -> last_name}} - {{ $user->role == 'admin' ? 'администратор' : ($user->role == 'teacher' ? 'учител' : 'родител') }}
            @if($user->role === 'teacher')
                <span style="font-size:16px; margin-top:4px;">
                    Детски градини:
                    {{ $user->kindergartens->isNotEmpty() ? $user->kindergartens->pluck('name')->join(', ') : 'няма добавени' }}
                </span>
            @endif
        </p>
        <div class="row_buttons_container">
            <a href="{{ route('english.users.role', $user->id) }}" class="universal_button edit"><i class="fa fa-pencil"></i>&nbsp;Редактирай роля</a>
            <form method="POST" action="{{ route('english.users.destroy', $user->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="universal_button delete" onclick="return confirm('Сигурни ли сте, че искате да изтриете потребителя?')"><i class="fa fa-trash-o"></i>&nbsp;Изтрий</button>
            </form>
        </div>
    </div>
    @endforeach
    {{-- ПАГИНАЦИЯ / ИНФО БЛОК --}}
    <br>
    <div class="pagination_container">
        {{-- Дясна част: Bootstrap pagination --}}
        <div class="pagination_links">
            {{ $users->onEachSide(1)->links() }}
        </div>
    </div>
@endsection
