@extends('english.layouts.default')
@php $pageTitle = 'Заявки за записване'; @endphp

@section('main')
    <style>
        .request-card-content { display:flex; justify-content:space-between; align-items:flex-start; gap:30px; width:100%; }
        .request-details { flex:1 1 auto; min-width:320px; }
        .request-controls { flex:0 0 430px; max-width:430px; margin-left:auto; display:flex; flex-direction:column; gap:12px; }
        .request-meta { font-size:18px; line-height:1.55; margin-top:5px; }
        .request-meta div { margin:1px 0; }
        .request-meta a { display:inline; }
        .request-actions { display:flex; flex-direction:column; gap:8px; align-items:stretch; margin-top:6px; }
        .request-actions form { display:block; margin:0; }
        .request-controls .kindergarten-field label { display:block; font-size:18px; margin-bottom:3px; }
        .request-controls input,
        .request-controls select,
        .request-controls .universal_button { width:100%; max-width:none; }
        .request-controls .universal_button { margin:0; }
        .status-badge { font-weight:700; }
        @media only screen and (max-width:1050px) {
            .request-card-content { flex-direction:column; gap:16px; }
            .request-details, .request-controls { width:100%; max-width:none; min-width:0; }
        }
    </style>
<div class="title_container">
        <h1><i class="fa fa-user-plus"></i>&nbsp;Заявки за записване</h1>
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
        <a href="{{ route('english.enrollment_requests.index', ['status' => 'pending']) }}" class="universal_button" @if($status !== 'pending') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Чакащи</a>
        <a href="{{ route('english.enrollment_requests.index', ['status' => 'approved']) }}" class="universal_button" @if($status !== 'approved') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Одобрени</a>
        <a href="{{ route('english.enrollment_requests.index', ['status' => 'rejected']) }}" class="universal_button" @if($status !== 'rejected') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Отхвърлени</a>
        <a href="{{ route('english.enrollment_requests.index', ['status' => 'all']) }}" class="universal_button" @if($status !== 'all') style="background:linear-gradient(135deg,#999,#bbb);" @endif>Всички</a>
    </div>

    <br>

    @error('request')
        <div class="error_box"><p class="error_text">{{ $message }}</p></div>
    @enderror

    @if($requests->isEmpty())
        <div class="row">
            <p class="row_p" style="width:100%;">Няма заявки с избрания статус за тази учебна година.</p>
        </div>
    @else
        @foreach($requests as $enrollmentRequest)
            @php
                $statusLabel = match($enrollmentRequest->status) {
                    'approved' => 'одобрена',
                    'rejected' => 'отхвърлена',
                    default => 'чака одобрение',
                };
            @endphp

            <div class="row" @if($enrollmentRequest->status === 'pending') style="background-color:#fff2b3;" @elseif($enrollmentRequest->status === 'approved') style="background-color:var(--positive-bg);" @else style="background-color:var(--negative-bg);" @endif>
                <div class="request-card-content">
                    <div class="request-details">
                        <div style="font-size:var(--font-lg);">
                            <b>{{ $enrollmentRequest->name }} {{ $enrollmentRequest->surname }} {{ $enrollmentRequest->last_name }}</b>
                            — <span class="status-badge">{{ $statusLabel }}</span>
                        </div>

                        <div class="request-meta">
                            <div>Заявена детска градина: {{ $enrollmentRequest->requested_kindergarten }}</div>
                            <div>Заявена група: {{ $enrollmentRequest->group }}</div>
                            <div>Учебна година: {{ \App\Support\AcademicYear::displayLabel($enrollmentRequest->academic_year) }}</div>
                            <div>Родител: {{ $enrollmentRequest->parent_name }} {{ $enrollmentRequest->parent_surname }} {{ $enrollmentRequest->parent_last_name }}</div>
                            <div>Телефон: <a href="tel:{{ $enrollmentRequest->phone }}">{{ $enrollmentRequest->phone }}</a></div>
                            <div>Имейл: <a href="mailto:{{ $enrollmentRequest->email }}">{{ $enrollmentRequest->email }}</a></div>
                            <div>Подадена на: {{ optional($enrollmentRequest->created_at)->format('d.m.Y H:i') }} ч.</div>
                            @if($enrollmentRequest->reviewed_at)
                                <div>Обработена на: {{ $enrollmentRequest->reviewed_at->format('d.m.Y H:i') }} ч.</div>
                            @endif
                            @if($enrollmentRequest->status === 'approved' && $enrollmentRequest->child_id)
                                <div>Създадено дете №: {{ $enrollmentRequest->child_id }}</div>
                            @elseif($enrollmentRequest->status === 'rejected' && $enrollmentRequest->rejection_reason)
                                <div>Причина за отказ: {{ $enrollmentRequest->rejection_reason }}</div>
                            @endif
                        </div>
                    </div>

                    @if($enrollmentRequest->status === 'pending')
                        <div class="request-controls">
                            <form method="POST" action="{{ route('english.enrollment_requests.approve', $enrollmentRequest->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="request-actions">
                                    <div class="kindergarten-field">
                                        <label>Детска градина в системата:</label>
                                        <select name="kindergarten" class="approval-kindergarten" required>
                                            <option value="">Избери детска градина</option>
                                            @foreach($kindergartens as $kindergarten)
                                                <option value="{{ $kindergarten->name }}" @selected($kindergarten->name === $enrollmentRequest->requested_kindergarten)>
                                                    {{ $kindergarten->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="kindergarten-field">
                                        <label>Група в системата:</label>
                                        <select name="group" class="approval-group" data-requested-group="{{ $enrollmentRequest->group }}" required disabled>
                                            <option value="">Първо изберете детска градина</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="universal_button pay" onclick="return confirm('Да се одобри ли заявката и да се запише детето?')">
                                        <i class="fa fa-check"></i>&nbsp;Одобри и запиши
                                    </button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('english.enrollment_requests.reject', $enrollmentRequest->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="request-actions">
                                    <input type="text" name="rejection_reason" maxlength="500" placeholder="Причина за отказ (незадължително)">
                                    <button type="submit" class="universal_button delete" onclick="return confirm('Да се отхвърли ли заявката?')">
                                        <i class="fa fa-times"></i>&nbsp;Отхвърли
                                    </button>
                                </div>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const enrollmentGroupsByKindergarten = @json($kindergartens->mapWithKeys(fn($kg) => [
        $kg->name => $kg->groups->pluck('name')->values()->all(),
    ]));

    document.querySelectorAll('.approval-kindergarten').forEach(kindergartenSelect => {
        const form = kindergartenSelect.closest('form');
        const groupSelect = form.querySelector('.approval-group');
        const requestedGroup = groupSelect.dataset.requestedGroup || '';

        const fillGroups = (preferred = '') => {
            const kindergartenName = kindergartenSelect.value;
            const groups = enrollmentGroupsByKindergarten[kindergartenName] || [];

            groupSelect.innerHTML = '';

            if (!kindergartenName) {
                groupSelect.disabled = true;
                groupSelect.innerHTML = '<option value="">Първо изберете детска градина</option>';
                return;
            }

            if (groups.length === 0) {
                groupSelect.disabled = true;
                groupSelect.innerHTML = '<option value="">Няма въведени групи за тази ДГ</option>';
                return;
            }

            groupSelect.disabled = false;
            groupSelect.innerHTML = '<option value="">Избери група</option>';
            groups.forEach(groupName => {
                const option = document.createElement('option');
                option.value = groupName;
                option.textContent = groupName;
                option.selected = groupName === preferred;
                groupSelect.appendChild(option);
            });
        };

        kindergartenSelect.addEventListener('change', () => fillGroups(''));
        fillGroups(requestedGroup);
    });
});
</script>

@endsection
