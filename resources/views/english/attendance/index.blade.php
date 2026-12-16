@extends('english.layouts.default')
@php $pageTitle = 'Присъствия'; @endphp

@section('main')
<div class="title_container">
    <h1><i class="far fa-bell"></i>&nbsp; Запиши учебен час</h1>
</div>

<p style="margin-top:10px;">Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel(\App\Support\AcademicYear::selected('english')) }}</strong> ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})</p>

<br>

{{-- Филтър --}}
<form action="{{ route('english.attendance.index') }}" method="GET" class="search_form">
    <div>
        <input type="date" name="date" value="{{ $date }}" min="{{ $academicYearStart->toDateString() }}" max="{{ $academicYearEnd->toDateString() }}">
    </div>

    <div>
        <select name="kindergarten" id="attendance-kindergarten">
            <option value="">-- Изберете детска градина --</option>
            @foreach ($kindergartens as $kgName)
                <option value="{{ $kgName }}" @selected(($kindergarten ?? '') === $kgName)>{{ $kgName }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <select name="group" id="attendance-group">
            <option value="">-- Изберете група --</option>
            @foreach ($groups as $g)
                <option value="{{ $g }}" @selected(($group ?? '') === $g)>{{ $g }}</option>
            @endforeach
        </select>
    </div>

    <button type="submit" class="universal_button"><i class="fa fa-search"></i>&nbsp;Покажи</button>
</form>

<br>

{{-- Списък с деца + чекбоксове --}}
@if($children->count())
    <form action="{{ route('english.attendance.store') }}" method="POST" style="margin-top:10px;">
        @csrf

        <input type="hidden" name="date" value="{{ $date }}">
        <input type="hidden" name="kindergarten" value="{{ $kindergarten }}">
        <input type="hidden" name="group" value="{{ $group }}">

        <div style="margin-bottom:var(--space-2); display:flex; gap:var(--space-2); flex-wrap:wrap;">
            <button type="button" id="check-all" class="universal_button">Маркирай всички</button>
            <button type="button" id="uncheck-all" class="universal_button" style="background:#888;">Размаркирай всички</button>
        </div>

        <p style="margin-bottom:12px; font-size:16px;">
            <i class="fa fa-info-circle"></i>&nbsp;Вече записано посещение може да бъде коригирано от записалия го учител до 20 минути след записа. След това редакцията се заключва. След начисляване на месечната такса отчетите за периода се заключват. За изтриване се подава заявка до администратор от историята на посещенията на детето.
        </p>

        <div class="attendance-list">
            @foreach ($children as $child)
                @php
                    $existingVisit = $existingVisits->get($child->id);
                    $selectedVisitType = old('visit_types.' . $child->id, $existingVisit->visit_type ?? 'standard');
                    $charged = $chargedChildIds->contains($child->id);
                    $canEditExistingVisit = !$charged && (!$existingVisit || (
                        (int) $existingVisit->teacher_id === (int) Auth::id()
                        && $existingVisit->created_at
                        && now()->lte($existingVisit->created_at->copy()->addMinutes(20))
                    ));
                    $editDeadline = $existingVisit?->created_at
                        ? $existingVisit->created_at->copy()->addMinutes(20)->setTimezone('Europe/Sofia')
                        : null;
                @endphp
                <select name="visit_types[{{ $child->id }}]" class="attendance-visit-type" style="max-width:250px;" @disabled(!$canEditExistingVisit)>
                    <option value="standard" @selected($selectedVisitType === 'standard')>Стандартно посещение</option>
                    <option value="double" @selected($selectedVisitType === 'double')>Двойно посещение</option>
                </select>
                @if($existingVisit)
                    <small style="display:block; margin:var(--space-1) 0 var(--space-1); font-size:var(--font-sm); color:{{ $canEditExistingVisit ? 'var(--positive)' : 'var(--muted)' }};">
                        @if($charged)
                            Заключено след начисляване на такса.
                        @elseif($canEditExistingVisit)
                            Може да се редактира до {{ $editDeadline->format('d.m.Y H:i') }} ч.
                        @elseif((int) $existingVisit->teacher_id !== (int) Auth::id())
                            Записано от друг учител — редакцията не е достъпна.
                        @else
                            20-минутният срок за редакция е изтекъл.
                        @endif
                    </small>
                @endif
                <div style="display:flex; align-items:center; gap:var(--space-3); flex-wrap:wrap; margin-bottom:var(--space-2);">
                    <label class="container" style="margin-bottom:0;">
                        @if($existingVisit && !$canEditExistingVisit && (bool) $existingVisit->present)
                            <input type="hidden" name="child_ids[]" value="{{ $child->id }}">
                        @endif
                        <input type="checkbox" name="child_ids[]" value="{{ $child->id }}" class="checkbox_input attendance-checkbox"
                               @checked($checkedIds->contains($child->id))
                               @disabled(!$canEditExistingVisit)>
                        <span class="checkmark"></span>
                        <p>
                            {{ $loop->iteration }}. {{ $child->surname }} {{ $child->name }} {{ $child->last_name }}
                            @if($existingVisit)
                                <small style="font-size:14px;">(вече записано)</small>
                            @endif
                        </p>
                    </label>
                </div>
            @endforeach
        </div>

        <br>
        <button type="submit" class="universal_button save"><i class="fa fa-floppy-o"></i>&nbsp;Запази присъствия</button>
    </form>

    <script>
        document.getElementById('check-all').addEventListener('click', () => {
            document.querySelectorAll('input.attendance-checkbox:not(:disabled)').forEach(cb => cb.checked = true);
        });
        document.getElementById('uncheck-all').addEventListener('click', () => {
            document.querySelectorAll('input.attendance-checkbox:not(:disabled)').forEach(cb => cb.checked = false);
        });
    </script>
@else
    @if(($kindergarten ?? '') !== '' && ($group ?? '') !== '')
        <p>Няма деца за избраните ДГ и група.</p>
    @else
        <p>Моля, изберете ДГ и група, за да заредите списъка.</p>
    @endif
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const attendanceGroupsByKindergarten = @json($groupsByKindergarten);
    const kindergartenSelect = document.getElementById('attendance-kindergarten');
    const groupSelect = document.getElementById('attendance-group');
    const initialGroup = @json($group ?? '');

    function fillGroups(preferred = '') {
        const groups = attendanceGroupsByKindergarten[kindergartenSelect.value] || [];
        groupSelect.innerHTML = '<option value="">-- Изберете група --</option>';
        groups.forEach(groupName => {
            const option = document.createElement('option');
            option.value = groupName;
            option.textContent = groupName;
            option.selected = groupName === preferred;
            groupSelect.appendChild(option);
        });
    }

    kindergartenSelect.addEventListener('change', () => fillGroups(''));
    fillGroups(initialGroup);
});
</script>

@endsection
