@extends('english.layouts.default')
@php $pageTitle='Резултат от плащането'; @endphp
@section('main')
<div class="universal_form">
    <h1>Поръчка № {{ $order->gateway_order }}</h1><br>
    <p class="checkout-amount">{{ \App\Support\Money::format($order->amount) }}</p>
    @if($order->gateway_mode==='demo')
        <div class="course-message"><strong>Демонстрация на Stripe.</strong> Не се прехвърлят реални средства.</div>
    @elseif($order->gateway_mode==='test')
        <div class="course-message"><strong>Тестова среда на Stripe.</strong> Не се прехвърлят реални средства.</div>
    @endif
    @if($order->status==='paid')
        <div class="course-message success-message"><strong>Успешно плащане.</strong> Задължението е актуализирано.</div>
        @if($order->payment)
            <a class="universal_button pay" href="{{ route('english.payments.receipt',$order->payment->id) }}" target="_blank">Електронна квитанция (PDF)</a>
        @endif
    @elseif($order->status==='failed')
        <div class="course-message error-message">Плащането не е завършено. Няма промяна по задължението.</div>
        <a class="universal_button" href="{{ route('english.payments.checkout',$order->child_id) }}">Нов опит</a>
    @elseif($order->gateway_mode==='demo'&&$order->status==='pending'&&$demoActive)
        <p>Изберете демонстрационен резултат, за да проверите пълния процес на плащане.</p>
        <form method="POST" action="{{ route('english.payments.demoResult',$order->id) }}">@csrf
            <button class="universal_button pay" type="submit" name="decision" value="approve">Симулирай успешно плащане</button>
            <button class="universal_button delete" type="submit" name="decision" value="decline">Симулирай отказ</button>
        </form>
    @else
        <div class="course-message">Очаква се надежден резултат от Stripe. Не е регистрирано непотвърдено плащане. При необходимост се обърнете към администратора за проверка.</div>
        <a class="universal_button secondary-button" href="{{ route('english.payments.result',$order->id) }}">Обнови</a>
        @if($order->gateway_mode==='test' && config('services.stripe.mode')==='test')
            <a class="universal_button" href="{{ route('english.payments.checkout',$order->child_id) }}">Към текущото плащане</a>
        @endif
    @endif
    <a class="universal_button" href="{{ route('english.home') }}">Начало</a>
    <a class="universal_button" href="{{ route('english.payments.index') }}">История на плащанията</a>
</div>
@endsection
