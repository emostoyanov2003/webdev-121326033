@extends('english.layouts.default')
@php $pageTitle='Онлайн плащане'; @endphp
@section('main')
<div class="universal_form">
    <h1>Плащане чрез Stripe</h1><br>
    <p>За {{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</p>
    <p class="checkout-amount">{{ \App\Support\Money::format($amount) }}</p>
    @if($demo)<div class="course-message">ДЕМОНСТРАЦИОНЕН РЕЖИМ — няма реално плащане и не се въвеждат картови данни.</div>
    @elseif($mode==='test')<div class="course-message">Тестова среда на Stripe — не се прехвърлят реални средства. Използвайте единствено тестови карти в Stripe Checkout.</div>
    @endif
    @if($pending && !($pending->gateway_mode==='demo' && $pending->created_at->lt(now()->subMinutes(15))))
        <div class="course-message">Има текуща онлайн поръчка. Проверете резултата преди ново плащане.</div>
        <a href="{{ route('english.payments.result',$pending->id) }}" class="universal_button">Към текущата поръчка</a>
        @if(!$demo && $pending->gateway_mode===$mode)
        <form method="POST" action="{{ route('english.payments.start',$child->id) }}">@csrf <button type="submit" class="universal_button pay">Продължи текущото плащане</button></form>
        @endif
    @elseif($amount<=0)
        <p>Няма сума за плащане.</p>
    @elseif(!$available)
        <p class="error_text">Платежният модул не е конфигуриран. Свържете се с администратора.</p>
    @else
        <form method="POST" action="{{ route('english.payments.start',$child->id) }}">
            @csrf
            <button type="submit" class="universal_button pay">{{ $demo?'Създай демонстрационна поръчка':'Продължи към Stripe' }}</button>
        </form>
    @endif
    <a href="{{ route('english.fees.index',$child->id) }}" class="universal_button secondary-button">Назад към таксите</a>
</div>
@endsection
