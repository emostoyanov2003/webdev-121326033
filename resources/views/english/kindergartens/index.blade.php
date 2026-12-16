@extends('english.layouts.default')
@php $pageTitle = 'Детски градини'; @endphp
@section('main')
    <style>
        .kg-list { display:flex; flex-direction:column; gap:0; }
        .kg-card {
            display:grid;
            grid-template-columns:minmax(0, 1fr) auto;
            gap:18px;
            width:100%;
            padding:14px 16px;
            background:#f0f0f0;
            border-bottom:2px solid #333;
            align-items:start;
        }
        .kg-card-main { min-width:0; }
        .kg-card-title { font-size:21px; line-height:1.3; }
        .kg-teachers { display:flex; align-items:baseline; gap:6px; flex-wrap:wrap; margin-top:6px; font-size:17px; line-height:1.35; }
        .kg-groups-title { margin-top:10px; font-size:17px; }
        .kg-groups { display:flex; flex-wrap:wrap; gap:7px 9px; margin-top:6px; }
        .kg-group-item {
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:5px 9px;
            background:#fff;
            border:1px solid #d7d7d7;
            border-radius:9px;
            font-size:16px;
            line-height:1.2;
            white-space:nowrap;
        }
        .kg-group-item strong { white-space:nowrap; }
        .kg-empty { font-size:16px; color:#666; }
        .kg-actions { display:flex; gap:14px; align-items:flex-start; flex-wrap:wrap; justify-content:flex-end; }
        .kg-actions form { margin:0; }
        .kg-actions .universal_button { width:auto !important; min-width:auto !important; margin:0 !important; white-space:nowrap; }
        @media only screen and (max-width:900px) {
            .kg-card { grid-template-columns:1fr; }
            .kg-actions { justify-content:flex-start; }
        }
        @media only screen and (max-width:600px) {
            .kg-card { padding:12px; }
            .kg-group-item { width:100%; justify-content:space-between; }
            .kg-actions { width:100%; }
            .kg-actions a, .kg-actions form { flex:1 1 160px; }
            .kg-actions .universal_button { width:100% !important; }
        }
    </style>
<div class="title_container">
        <h1><i class="fa fa-school"></i>&nbsp;Детски градини</h1>
        <div class="title_buttons_container">
            <a href="{{ route('english.payments.kindergartenHistory', 1) }}" class="universal_button"><i class="fa fa-bar-chart"></i>&nbsp;Приходи</a>
            <a href="{{ route('english.kindergartens.create')}}" class="universal_button"><i class="fa fa-plus"></i>&nbsp;Добави</a>
        </div>
    </div>

    <br>

    <div class="kg-list">
        @if($kindergartens->isEmpty())<div class="row"><p>Няма добавени детски градини.</p></div>@endif
@foreach($kindergartens as $kindergarten)
            <div class="kg-card">
                <div class="kg-card-main">
                    <div class="kg-card-title">
                        {{ $loop->iteration + ($kindergartens->currentPage() - 1) * $kindergartens->perPage() }}. {{ $kindergarten->name }}
                    </div>

                    <div class="kg-teachers">
                        <span><i class="fa fa-user"></i>&nbsp;Учители:</span>
                            {{ $kindergarten->teachers->isNotEmpty()
                                ? $kindergarten->teachers->map(fn($teacher) => trim($teacher->name . ' ' . $teacher->surname . ' ' . $teacher->last_name))->join(', ')
                                : 'няма добавени' }}
                       
                    </div>

                    <div class="kg-groups-title">Групи и цени:</div>
                    <div class="kg-groups">
                        @forelse($kindergarten->groups as $group)
                            <div class="kg-group-item">
                                <span>{{ $group->name }}: </span>
                                <strong>{{ number_format((float) $group->tax, 2) }} €</strong>
                            </div>
                        @empty
                            <span class="kg-empty">Няма конфигурирани групи.</span>
                        @endforelse
                    </div>
                </div>

                <div class="kg-actions">
                    <a href="{{ route('english.kindergartens.edit', $kindergarten->id) }}" class="universal_button edit"><i class="fa fa-pencil"></i>&nbsp;Редактирай</a>
                    <form method="POST" action="{{ route('english.kindergartens.destroy', $kindergarten->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="universal_button delete" onclick="return confirm('Сигурни ли сте, че искате да изтриете детската градина?')"><i class="fa fa-trash-o"></i>&nbsp;Изтрий</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <br>
    <div class="pagination_container">
        <div class="pagination_links">
            {{ $kindergartens->onEachSide(1)->links() }}
        </div>
    </div>
@endsection
