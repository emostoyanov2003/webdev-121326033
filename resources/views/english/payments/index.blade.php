@extends('english.layouts.default')
@php $pageTitle='История на плащанията'; @endphp
@section('main')
<div class="title_container">
    <h1><i class="fa fa-wallet"></i>&nbsp;История на плащанията</h1>
    @if(auth()->user()->role==='admin')<a href="{{ route('english.payments.pending') }}" class="universal_button">Проверка на онлайн плащания</a>@endif
</div>
<br>
<p>Учебна година: {{ \App\Support\AcademicYear::displayLabel($academicYear) }}</p>
@if(auth()->user()->role!=='user')
<form action="{{ route('english.payments.search') }}" method="GET" class="search_form course-filter">
    <input type="text" name="q" value="{{ $q }}" placeholder="Търси дете/деца по име...">
    <select name="kindergarten" id="payment-kg"><option value="">Всички детски градини</option>
    @foreach($kindergartens as $name)<option value="{{ $name }}" @selected($kindergarten===$name)>{{ $name }}</option>@endforeach</select>
    <select name="group" id="payment-group"><option value="">Всички групи</option>
    @foreach($groups as $name)<option value="{{ $name }}" @selected($group===$name)>{{ $name }}</option>@endforeach</select>
    <button type="submit" class="universal_button"><i class="fa fa-search"></i>&nbsp;Търси</button><a href="{{ route('english.payments.index') }}" class="universal_button secondary-button">Изчисти</a>
</form>
@endif
<br>
@forelse($payments as $payment)
    <div class="row">
        <p class="row_p">
            <span>{{ $loop->iteration+($payments->currentPage()-1)*$payments->perPage() }}. Платена такса за {{ $payment->child->name }} {{ $payment->child->surname }} {{ $payment->child->last_name }}</span>
            <br>
            @foreach($payment->allocations as $allocation)
                • {{ $allocation->fee->period->format('m.Y') }}: {{ \App\Support\Money::format($allocation->amount_cents) }}<br>
            @endforeach
            @if($payment->unallocated_cents>0)• Неотнесен остатък: {{ \App\Support\Money::format($payment->unallocated_cents) }}@endif
        </p>
        <div style="font-size:0.9rem; line-height:1.4; color:#444;">
            Сума: <strong>{{ \App\Support\Money::format($payment->amount) }}</strong><br>
            Метод: <strong>{{ $payment->methodLabel() }}</strong><br>
            Дата: <strong>{{ $payment->created_at->copy()->setTimezone('Europe/Sofia')->format('d.m.Y H:i') }}</strong><br>
            <b>Потвърдено</b><br>
            <a href="{{ route('english.payments.receipt',$payment->id) }}" class="universal_button" target="_blank" rel="noopener" style="margin-top:15px;">📄 Квитанция</a>
        </div>
    </div>
@empty
    <div class="row"><p>Няма регистрирани плащания.</p></div>
@endforelse
<br>
<div class="pagination_container"><div class="pagination_links">{{ $payments->onEachSide(1)->links() }}</div></div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const kg=document.getElementById('payment-kg'),group=document.getElementById('payment-group');if(!kg||!group)return;
 const map=@json($groupsByKindergarten),all=@json($groups),initial=@json($group);
 const update=(selected='')=>{
 group.replaceChildren(new Option('Всички групи',''));
 (kg.value?(map[kg.value]||[]):all).forEach(n=>group.add(new Option(n,n,false,n===selected)));
 };kg.addEventListener('change',()=>update());update(initial);
});
</script>
@endsection
