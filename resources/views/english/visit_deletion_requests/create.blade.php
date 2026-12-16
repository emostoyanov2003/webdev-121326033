@extends('english.layouts.default')
@php $pageTitle = 'Заявка за изтриване на посещение'; @endphp

@section('main')
    <div class="title_container">
        <h1><i class="fa fa-trash-o"></i>&nbsp;Заявка за изтриване на посещение</h1>
    </div>

    <br>

    <div class="universal_form" style="max-width:850px;">
        <form method="POST" action="{{ route('english.visits.delete_request.store', ['childId' => $child->id, 'visitId' => $visit->id]) }}">
            @csrf

            <h4>Данни за посещението</h4>
            <div style="width:100%; font-size:var(--font-base); line-height:1.7; margin-bottom:var(--space-4);">
                <div><strong>Дете:</strong> {{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</div>
                <div><strong>Детска градина:</strong> {{ $child->kindergarten }}</div>
                <div><strong>Група:</strong> {{ $child->group }}</div>
                <div><strong>Дата:</strong> {{ $visit->date->format('d.m.Y') }}</div>
                <div><strong>Вид:</strong> {{ ($visit->visit_type ?? 'standard') === 'double' ? 'Двойно посещение' : 'Стандартно посещение' }}</div>
                <div><strong>Отчетни посещения:</strong> {{ (int) ($visit->visit_units ?? 1) }}</div>
            </div>

            <label for="reason">Причина за изтриване <small>(по желание)</small></label>
            <textarea id="reason" name="reason" rows="5" maxlength="1000" placeholder="Опишете причината, ако желаете..." style="width:100%; font-size:18px; padding:10px 12px; border:2px solid #0577d9; border-radius:15px; resize:vertical;">{{ old('reason') }}</textarea>
            @error('reason')
                <div class="error_text">{{ $message }}</div>
            @enderror
            @error('request')
                <div class="error_text">{{ $message }}</div>
            @enderror

            <p style="width:100%; margin-top:15px; font-size:16px;">
                Посещението няма да бъде изтрито веднага. То ще остане в системата, докато администратор не одобри заявката.
            </p>

            <div style="width:100%; display:flex; gap:var(--space-2); flex-wrap:wrap; justify-content:center; margin-top:var(--space-4);">
                <button type="submit" class="universal_button delete" style="width:auto; margin:0;">
                    <i class="fa fa-paper-plane"></i>&nbsp;Изпрати заявката
                </button>
            </div>
        </form>
    </div>
@endsection
