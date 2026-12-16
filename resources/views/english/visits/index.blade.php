@extends('english.layouts.default')
@php $pageTitle = 'Посещения'; @endphp
@section('main')
    <div class="title_container">
        <h1><i class="fa fa-child"></i>&nbsp;Посещения</h1>
        @if(Auth::user()->role === 'teacher' || Auth::user()->role === 'admin')
            <div class="title_buttons_container">
                <a href="{{ route('english.visits.create', $child->id)}}" class="universal_button"><i class="fa fa-plus"></i>&nbsp;Добави</a>
            </div>
        @endif
    </div>
    <br>
    <h3>на {{$child->name}} {{$child->surname}} {{$child->last_name}}</h3>
    <p style="margin-top:8px;">Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel(\App\Support\AcademicYear::selected('english')) }}</strong></p>
    <p>След начисляване на месечната такса посещенията за съответния месец се заключват.</p>
    @if($visits->isEmpty())<div class="row"><p>Няма отчетени посещения за тази учебна година.</p></div>@endif
@foreach($visits as $visit)
    <div class="row">
        @php
            $visitTypeLabel = ($visit->visit_type ?? 'standard') === 'double' ? 'двойно посещение' : 'стандартно посещение';
            $visitUnits = (int) ($visit->visit_units ?? 1);
            $charged=in_array($visit->date->format('Y-m'),$chargedPeriods,true);
        @endphp
        <p class="row_p">
            {{ $loop->iteration + ($visits->currentPage() - 1) * $visits->perPage() }}. Посещение на дата {{ $visit->date->format('d/m/Y') }} г. — {{ $visitTypeLabel }}{{ $visitUnits === 2 ? ' (2 отчетни посещения)' : '' }}
        </p>
        <div class="row_buttons_container">
            @php
                $teacherCanEditVisit = Auth::user()->role === 'teacher'
                    && (int) $visit->teacher_id === (int) Auth::id()
                    && $visit->created_at
                    && now()->lte($visit->created_at->copy()->addMinutes(20));
                $teacherEditDeadline = $visit->created_at
                    ? $visit->created_at->copy()->addMinutes(20)->setTimezone('Europe/Sofia')
                    : null;
            @endphp

            @if(!$charged && (Auth::user()->role === 'admin' || $teacherCanEditVisit))
                <a href="{{ route('english.visits.edit', ['childId' => $child->id, 'visitId' => $visit->id]) }}" class="universal_button edit" @if($teacherCanEditVisit && $teacherEditDeadline) title="Редакция до {{ $teacherEditDeadline->format('d.m.Y H:i') }} ч." @endif><i class="fa fa-pencil"></i>&nbsp;Редактирай</a>
            @endif

            @if($charged)
                <span class="status-pill">Начислена такса</span>
            @elseif(Auth::user()->role === 'admin')
                <form method="POST" action="{{ route('english.visits.destroy', ['childId' => $child->id, 'visitId' => $visit->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="universal_button delete" onclick="return confirm('Сигурни ли сте, че искате да изтриете посещението?')"><i class="fa fa-trash-o"></i>&nbsp;Изтрий</button>
                </form>
            @elseif(Auth::user()->role === 'teacher')
                @php($latestDeletionRequest = $deletionRequestsByVisit->get($visit->id))

                @if($latestDeletionRequest && $latestDeletionRequest->status === 'pending')
                    <span class="universal_button" style="background:linear-gradient(135deg,#999,#bbb); cursor:default;">
                        <i class="fa fa-clock-o"></i>&nbsp;Чака одобрение
                    </span>
                @else
                    <a href="{{ route('english.visits.delete_request.create', ['childId' => $child->id, 'visitId' => $visit->id]) }}" class="universal_button delete">
                        <i class="fa fa-trash-o"></i>&nbsp;Заяви изтриване
                    </a>
                    @if($latestDeletionRequest && $latestDeletionRequest->status === 'rejected')
                        <span style="width:100%; font-size:14px; text-align:right; color:#a33;">
                            Последната заявка е отхвърлена@if($latestDeletionRequest->rejection_reason): {{ $latestDeletionRequest->rejection_reason }}@endif.
                        </span>
                    @endif
                @endif
            @endif
        </div>
    </div>
    @endforeach
    {{-- ПАГИНАЦИЯ / ИНФО БЛОК --}}
    <br>
    <div class="pagination_container">
        {{-- Дясна част: Bootstrap pagination --}}
        <div class="pagination_links">
            {{ $visits->onEachSide(1)->links() }}
        </div>
    </div>
@endsection
