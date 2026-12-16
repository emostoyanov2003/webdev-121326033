@extends('english.layouts.default')
@php $pageTitle='Неуспешна заявка'; @endphp
@section('main')
<div class="universal_form">
    <h1>Заявката не може да бъде изпълнена</h1>
    <div class="course-message error-message" role="alert">{{ match((method_exists($exception,'getStatusCode') ? $exception->getStatusCode() : 500)) {
        403=>'Нямате необходимите права за това действие.',
        404=>'Търсената информация не е намерена.',
        419=>'Сесията е изтекла. Влезте отново.',
        429=>'Твърде много заявки. Изчакайте и опитайте отново.',
        default=>'Услугата временно не е достъпна. Опитайте отново по-късно.',
    } }}</div>
    <a href="{{ route('home') }}" class="universal_button">Към началната страница</a>
</div>
@endsection
