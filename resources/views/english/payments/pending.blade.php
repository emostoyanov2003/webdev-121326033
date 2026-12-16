@extends('english.layouts.default')
@php $pageTitle='Проверка на онлайн плащания'; @endphp
@section('main')
<h1>Незавършени и непотвърдени онлайн плащания</h1>
<p class="course-hint">Само подписан успешен резултат от Stripe регистрира реално плащане. При липса на отговор използвайте проверка на статуса.</p>
@forelse($orders as $order)
<div class="row">
    <div class="row_p">
        <strong>№ {{ $order->gateway_order }}</strong> · {{ $order->gateway_mode }}<br>
        {{ $order->child->name }} {{ $order->child->surname }} {{ $order->child->last_name }}<br>
        {{ \App\Support\Money::format($order->amount) }} · {{ $order->status }} · {{ $order->created_at->format('d.m.Y H:i') }}
    </div>
    @if($order->gateway_mode!=='demo')
    <form method="POST" action="{{ route('english.payments.check',$order->id) }}">@csrf
        <button type="submit" class="universal_button">Провери статус в Stripe</button>
    </form>
    @else <span class="status-pill">Демо поръчка</span>@endif
</div>
@empty <p>Няма незавършени поръчки.</p>
@endforelse
{{ $orders->links() }}
@if($unallocated->isNotEmpty())
<h2>Потвърдени суми за допълнителна проверка</h2>
@foreach($unallocated as $p)
<div class="row"><p>{{ $p->payment_reference }} · {{ \App\Support\Money::format($p->unallocated_cents) }} неотнесен остатък.</p><a href="{{ route('english.payments.receipt',$p->id) }}" target="_blank" class="universal_button">Квитанция</a></div>
@endforeach
@endif
@endsection
