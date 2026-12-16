@extends('english.layouts.default')
@php $pageTitle='Индивидуално намаление'; @endphp
@section('main')
<div class="universal_form">
    <h1>Индивидуално намаление</h1><br>
    <p>{{ $child->name }} {{ $child->surname }} {{ $child->last_name }}</p>
    <form method="POST" action="{{ route('english.children.updateDiscount',$child->id) }}">
        @csrf @method('PUT')
        <label for="discount">Намаление (%)</label>
        <input id="discount" name="discount" type="number" min="0" max="100" step="1" value="{{ old('discount',$child->discount) }}" required>
        <p class="course-hint">Новият процент се прилага за следващите начисления. Историята на вече начислените такси остава непроменена.</p>
        <button class="universal_button" type="submit">Запази намалението</button>
    </form>
</div>
@endsection
