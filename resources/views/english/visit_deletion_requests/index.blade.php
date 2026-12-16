@extends('english.layouts.default')
@php $pageTitle = 'Заявки за изтриване на посещения'; @endphp

@section('main')
    <style>
        .request-card-content { display:flex; justify-content:space-between; align-items:flex-start; gap:30px; width:100%; }
        .request-details { flex:1 1 auto; min-width:320px; }
        .request-controls { flex:0 0 360px; max-width:360px; margin-left:auto; display:flex; flex-direction:column; gap:12px; }
        .request-meta { font-size:18px; line-height:1.55; margin-top:5px; }
        .request-meta div { margin:1px 0; }
        .request-actions { display:flex; flex-direction:column; gap:8px; align-items:stretch; margin-top:6px; }
        .request-actions form { display:block; margin:0; }
        .request-controls .universal_button { width:100%; max-width:none; margin:0; }
        .status-badge { font-weight:700; }
        @media only screen and (max-width:1050px) {
            .request-card-content { flex-direction:column; gap:16px; }
            .request-details, .request-controls { width:100%; max-width:none; min-width:0; }
        }
    </style>
<div class="title_container">
        <h1><i class="fa fa-trash-o"></i>&nbsp;Заявки за изтриване на посещения</h1>
        <div class="title_buttons_container">
            <a href="{{ route('english.home') }}" class="universal_button"><i class="fa fa-home"></i>&nbsp;Начало</a>
        </div>
    </div>

    <p style="margin-top:8px;">
        Учебна година: {{ \App\Support\AcademicYear::displayLabel($academicYear) }}
        &nbsp;|&nbsp; Чакащи заявки: {{ $pendingCount }}
    </p>

    <br>

    <div style="display:flex; gap:var(--space-2); flex-wrap:wrap;">
        <a href="{{ route('english.visit_deletion_requests.index', ['status' => 'pending']) }}" class="universal_button" @if($status !== 'pending') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Чакащи</a>
        <a href="{{ route('english.visit_deletion_requests.index', ['status' => 'approved']) }}" class="universal_button" @if($status !== 'approved') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Одобрени</a>
        <a href="{{ route('english.visit_deletion_requests.index', ['status' => 'rejected']) }}" class="universal_button" @if($status !== 'rejected') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Отхвърлени</a>
        <a href="{{ route('english.visit_deletion_requests.index', ['status' => 'all']) }}" class="universal_button" @if($status !== 'all') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Всички</a>
    </div>

    <br>

    @if($requests->isEmpty())
        <div class="row">
            <p class="row_p" style="width:100%;">Няма заявки с избрания статус за тази учебна година.</p>
        </div>
    @else
        @foreach($requests as $deletionRequest)
            @php
                $teacher = $teachers->get($deletionRequest->teacher_id);
                $statusLabel = match($deletionRequest->status) {
                    'approved' => 'одобрена',
                    'rejected' => 'отхвърлена',
                    default => 'чака одобрение',
                };
                $typeLabel = ($deletionRequest->visit_type ?? 'standard') === 'double' ? 'Двойно посещение' : 'Стандартно посещение';
            @endphp

            <div class="row" @if($deletionRequest->status === 'pending') style="background-color:#fff2b3;" @elseif($deletionRequest->status === 'approved') style="background-color:var(--positive-bg);" @else style="background-color:var(--negative-bg);" @endif>
                <div class="request-card-content">
                    <div class="request-details">
                        <div style="font-size:var(--font-lg);">
                            <b>{{ $deletionRequest->child_name }} {{ $deletionRequest->child_surname }} {{ $deletionRequest->child_last_name }}</b>
                            — <span class="status-badge">{{ $statusLabel }}</span>
                        </div>

                        <div class="request-meta">
                            <div>Дата на посещението: {{ optional($deletionRequest->visit_date)->format('d.m.Y') }}</div>
                            <div>Детска градина: {{ $deletionRequest->kindergarten }}</div>
                            <div>Група: {{ $deletionRequest->group }}</div>
                            <div>Вид: {{ $typeLabel }} ({{ (int) $deletionRequest->visit_units }} отчетни посещения)</div>
                            <div>Учител: {{ $teacher ? trim($teacher->name . ' ' . $teacher->surname . ' ' . $teacher->last_name) : 'Потребител #' . $deletionRequest->teacher_id }}</div>
                            <div>Причина от учителя: {{ $deletionRequest->reason ?: 'не е посочена' }}</div>
                            <div>Подадена на: {{ optional($deletionRequest->created_at)->format('d.m.Y H:i') }} ч.</div>
                            @if($deletionRequest->reviewed_at)
                                <div>Обработена на: {{ $deletionRequest->reviewed_at->format('d.m.Y H:i') }} ч.</div>
                            @endif
                        </div>
                    </div>

                    @if($deletionRequest->status === 'pending')
                        <div class="request-controls">
                            <form method="POST" action="{{ route('english.visit_deletion_requests.approve', $deletionRequest->id) }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="universal_button pay" onclick="return confirm('Да се одобри ли заявката и да се изтрие посещението?')">
                                    <i class="fa fa-check"></i>&nbsp;Одобри и изтрий
                                </button>
                            </form>

                            <form method="POST" action="{{ route('english.visit_deletion_requests.reject', $deletionRequest->id) }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="universal_button delete" onclick="return confirm('Да се отхвърли ли заявката?')">
                                    <i class="fa fa-times"></i>&nbsp;Отхвърли
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif

    <br>
    <div class="pagination_container">
        <div class="pagination_links">
            {{ $requests->onEachSide(1)->links() }}
        </div>
    </div>
@endsection
