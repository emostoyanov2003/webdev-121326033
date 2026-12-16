@extends('english.layouts.default')
@php $pageTitle='Месечни такси'; @endphp
@section('main')
<div class="title_container">
    <h1><i class="fa fa-calculator"></i>&nbsp;Месечни такси</h1>
    <div class="title_buttons_container">
        <a class="universal_button" href="{{ route('english.home') }}"><i class="fa fa-home"></i>&nbsp;Начало</a>
        @if(auth()->user()->role==='user' && (float)$child->money_to_pay>0)
            <a class="universal_button pay" href="{{ route('english.payments.checkout',$child->id) }}"><i class="fa fa-dollar"></i>&nbsp;Плати с Stripe</a>
        @endif
    </div>
</div>
<br>
<h2>{{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</h2>
<p>Текущо задължение: <strong>{{ number_format((float)$child->money_to_pay,2,',',' ') }} €</strong>. Показаните тарифи и намаления са запазени при начисляване на съответния месец.</p>
<br>
@forelse($fees as $fee)
    <section class="row fee-record {{ $fee->dueCents()===0?'is-paid':'is-unpaid' }}">
        <p class="row_p">
            <span><b>{{ $fee->period->copy()->locale('bg')->translatedFormat('F Y') }}</b> — <b>{{ $fee->dueCents()===0?'Платено':'Непогасена такса' }}</b></span>
            <br>
            Детайли:<br>
            • Стандартни посещения: {{ $fee->standard_count }}<br>
            • Двойни посещения: {{ $fee->double_count }}<br>
            • Отчетни единици: {{ $fee->total_units }}<br>
            • Единична цена: {{ \App\Support\Money::format($fee->unit_price_cents) }}<br>
            • Намаление: {{ $fee->discount_percent }}%<br>
            • Начислено: {{ \App\Support\Money::format($fee->amount_cents) }}<br>
            • Платено: {{ \App\Support\Money::format($fee->paid_cents) }}<br>
            • Оставащо задължение: <strong>{{ \App\Support\Money::format($fee->dueCents()) }}</strong>
        </p>
        <div class="fee-explanation-group">
            <p style="font-size:18px;">Формула: (стандартни + 2 × двойни) × единична цена × (1 − намаление / 100).</p>
            <div class="explanation-box">
                @if(auth()->user()->role==='user')
                    <button type="button" class="universal_button ai-button" data-ai-url="{{ route('course.api.explain',$fee->id) }}" aria-controls="fee-explanation-{{ $fee->id }}" aria-expanded="false"><i class="fa fa-magic"></i>&nbsp;Обясни с AI</button>
                    <div id="fee-explanation-{{ $fee->id }}" data-explanation-result hidden>
                        <strong class="explanation-label" data-explanation-label data-state="idle" role="status" aria-live="polite"></strong>
                        <p data-explanation-text data-fallback="{{ $fallbacks[$fee->id] }}" tabindex="0" hidden></p>
                    </div>
                    <small>Само отчетни стойности, без имена и контакти. AI не променя сумите.</small>
                @else
                    <strong class="explanation-label" data-explanation-label data-state="idle" role="status" aria-live="polite">Стандартно обяснение</strong>
                    <p data-explanation-text tabindex="0">{{ $fallbacks[$fee->id] }}</p>
                @endif
            </div>
        </div>
    </section>
@empty
    <div class="row"><p>Все още няма начислени месечни такси за тази учебна година.</p></div>
@endforelse
@endsection
