@extends('english.layouts.default')
@php $pageTitle = 'Начало'; $role=auth()->user()->role; @endphp
@section('main')
    <div class="title_container">
        <h1><i class="fa fa-home"></i>&nbsp;Начало</h1>
        <div class="title_buttons_container">
            @if($role==='admin')
                <a href="{{ route('english.kindergartens.index') }}" class="universal_button"><i class="fa fa-school"></i>Детски градини</a>
                <a href="{{ route('english.enrollment_requests.index') }}" class="universal_button">
                    <i class="fa fa-user-plus"></i>Заявки за записване
                    @if($pendingEnrollmentRequestsCount)&nbsp;({{ $pendingEnrollmentRequestsCount }})@endif
                </a>
                <a href="{{ route('english.visit_deletion_requests.index') }}" class="universal_button">
                    <i class="fa fa-trash-o"></i>Заявки за изтриване
                    @if($pendingVisitDeletionRequestsCount)&nbsp;({{ $pendingVisitDeletionRequestsCount }})@endif
                </a>
                <form method="POST" action="{{ route('english.children.calcMoneyForAll') }}">@csrf
                    <button class="universal_button pay" type="submit"><i class="fa fa-calculator"></i>Начисли таксите за предходния месец</button>
                </form>
                <a href="{{ route('english.payments.pending') }}" class="universal_button"><i class="fa fa-credit-card"></i>Проверка на онлайн плащания</a>
            @endif
            @if(in_array($role,['admin','teacher']))
                <a href="{{ route('english.payments.report',request()->only(['q','kindergarten','group','paid'])) }}" class="universal_button"><i class="fa fa-wallet"></i>Справка за плащанията</a>
                <a href="{{ route('english.visits.report',request()->only(['q','kindergarten','group'])) }}" class="universal_button"><i class="fa fa-calendar"></i>Справка за посещенията</a>
            @else
                <a href="{{ route('english.children.create') }}" class="universal_button"><i class="fa fa-plus"></i>Заяви записване на дете</a>
            @endif
        </div>
    </div>
    <br>
    @if(in_array($role,['admin','teacher']))
        <form method="GET" action="{{ route('english.children.search') }}" class="search_form course-filter">
            <input type="text" name="q" placeholder="Търси дете/деца по име..." value="{{ $q }}">
            <select name="kindergarten" id="home-kindergarten">
                <option value="">Всички детски градини</option>
                @foreach($kindergartens as $name)<option value="{{ $name }}" @selected($kindergarten===$name)>{{ $name }}</option>@endforeach
            </select>
            <select name="group" id="home-group">
                <option value="">Всички групи</option>
                @foreach($groups as $name)<option value="{{ $name }}" @selected($group===$name)>{{ $name }}</option>@endforeach
            </select>
            <select name="paid">
                <option value="">Платени и неплатени</option>
                <option value="paid" @selected($paid==='paid')>Платено</option>
                <option value="unpaid" @selected($paid==='unpaid')>Неплатено</option>
            </select>
            <button class="universal_button" type="submit"><i class="fa fa-search"></i>&nbsp;Търси</button>
            <a class="universal_button secondary-button" href="{{ route('english.children.search') }}">Изчисти</a>
            <a class="universal_button" target="_blank" rel="noopener" href="{{ route('english.children.reference',request()->only(['q','kindergarten','group','paid'])) }}">PDF</a>
        </form>
        <br>
        <div class="pagination_container"><div class="pagination_links">{{ $children->onEachSide(1)->links() }}</div></div>
    @endif

    @if($role==='user' && $enrollmentRequests->isNotEmpty())
        <h2>Заявки за записване</h2>
        <br>
        @foreach($enrollmentRequests as $er)
            <div class="row enrollment-row {{ $er->status }}">
                <p class="row_p" style="width:100%;">
                    <span>
                        <strong>{{ $er->name }} {{ $er->surname }} {{ $er->last_name }}</strong> —
                        @if($er->status==='pending')
                            <strong>чака одобрение от администратор</strong>
                        @elseif($er->status==='approved')
                            <strong>заявката е одобрена</strong>
                        @else
                            <strong>заявката е отхвърлена</strong>
                        @endif
                    </span>
                    <br>
                    • Заявена детска градина: {{ $er->requested_kindergarten }}<br>
                    • Група: {{ $er->group }}<br>
                    • Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel($er->academic_year) }}</strong><br>
                    • Подадена на: {{ optional($er->created_at)->format('d.m.Y H:i') }} ч.
                    @if($er->status!=='pending' && $er->reviewed_at)<br>• Обработена на: {{ $er->reviewed_at->format('d.m.Y H:i') }} ч.@endif
                    @if($er->rejection_reason)<br>• Причина за отказ: {{ $er->rejection_reason }}@endif
                </p>
                @if($er->status==='pending')
                    <form method="POST" action="{{ route('english.applications.cancel',$er->id) }}" data-api-url="{{ route('course.api.applications.delete',$er->id) }}" data-api-method="DELETE" data-api-success="{{ route('english.home') }}" data-no-loader>@csrf @method('DELETE')
                        <button type="submit" class="universal_button delete" onclick="return confirm('Да се отмени заявката?')"><i class="fa fa-close"></i>&nbsp;Отмени заявката</button>
                    </form>
                @endif
            </div>
        @endforeach
        <br>
    @endif
    @if($role==='user')
        <section class="row course-summary" data-summary-url="{{ route('course.api.children') }}" aria-label="Обобщение на задълженията">
            <div data-summary-status role="status" aria-live="polite" class="course-message">Информация за записаните деца</div>
            <button type="button" class="universal_button secondary-button">Обнови справката</button>
        </section>
    @endif

    <h2>Записани деца</h2>
    @if($role==='user')
        <p>На първо число се начисляват таксите за предходния месец въз основа на отчетените посещения. В „Месечни такси“ можете да прегледате точната разбивка и да поискате AI обяснение.</p>
    @endif
    <br>
    @forelse($children as $child)
        <div class="row child-row{{ $role==='admin' ? ((float)$child->money_to_pay>0 ? ' is-unpaid' : ' is-paid') : '' }}">
            <p class="row_p">
                <span>
                    {{ $loop->iteration+($children->currentPage()-1)*$children->perPage() }}. {{ $child->name }} {{ $child->surname }} {{ $child->last_name }} -
                    @if((float)$child->money_to_pay>0)
                        сума за плащане <b>{{ $child->money_to_pay }} €</b>
                    @elseif((float)$child->discount===100.0)
                        <b>безплатно</b>
                    @else
                        <b>платено</b>
                    @endif,
                    {{ $child->status===0?'записан/а':'отписан/а' }}
                </span>
                <br>
                Детайли:<br>
                • Детска градина: {{ $child->kindergarten }}<br>
                • Група: {{ $child->group }}<br>
                • Намаление: {{ $child->discount }}%<br>
                • Сума за единично посещение:
                @if($child->group_tax!==null)
                    {{ number_format((float)$child->group_tax_after_discount,2,'.','') }} €
                @else
                    няма такса
                @endif
                <br><br>
                @if($role==='admin')
                    <span>• Родител: {{ $child->parent_name }} {{ $child->parent_surname }} {{ $child->parent_last_name }}, за контакт тел. <a href="tel:{{ $child->phone }}">{{ $child->phone }}</a> / <a href="mailto:{{ $child->email }}">{{ $child->email }}</a></span>
                @endif
            </p>
            <div class="row_buttons_container">
                <a href="{{ route('english.visits.index',$child->id) }}" class="universal_button"><i class="fa fa-child"></i>&nbsp;Посещения</a>
                <a href="{{ route('english.fees.index',$child->id) }}" class="universal_button"><i class="fa fa-calculator"></i>&nbsp;Месечни такси</a>
                @if($role==='user'&&(float)$child->money_to_pay>0)
                    <a href="{{ route('english.payments.checkout',$child->id) }}" class="universal_button pay"><i class="fa fa-dollar"></i>&nbsp;Плати с Stripe</a>
                @endif
                @if($role==='admin')
                    @if((float)$child->money_to_pay>0)
                        @foreach(['pos'=>'Плащане на ПОС терминал','cash'=>'Плащане в брой'] as $method=>$label)
                            <form method="POST" action="{{ route('english.payments.manual',[$child->id,$method]) }}">@csrf
                                <button type="submit" class="universal_button pay" onclick="return confirm('Да се регистрира цялото текущо задължение като платено?')"><i class="fa {{ $method==='pos'?'fa-credit-card':'fa-money' }}"></i>&nbsp;{{ $label }}</button>
                            </form>
                        @endforeach
                    @endif
                    <a href="{{ route('english.children.discount',$child->id) }}" class="universal_button"><i class="fa fa-percent"></i>&nbsp;Намаление</a>
                    <form method="POST" action="{{ route('english.children.calcMoneyForChild',$child->id) }}">@csrf
                        <button class="universal_button" type="submit">Начисли за предходния месец</button>
                    </form>
                @endif
                @if(in_array($role,['admin','user']))
                    <a class="universal_button edit" href="{{ route('english.children.edit',$child->id) }}"><i class="fa fa-pencil"></i>&nbsp;Редактирай</a>
                @endif
                @if($role==='admin')
                    <form method="POST" action="{{ route($child->status===0?'english.children.signOut':'english.children.signUp',$child->id) }}">@csrf @method('PUT')
                        <button class="universal_button {{ $child->status===0?'delete':'pay' }}" type="submit" onclick="return confirm('Потвърждавате ли промяната на статуса?')"><i class="fa {{ $child->status===0?'fa-close':'fa-check' }}"></i>&nbsp;{{ $child->status===0?'Отпиши':'Запиши' }}</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="row"><p>Няма записани деца по избраните критерии.</p></div>
    @endforelse
    <br>
    <div class="pagination_container"><div class="pagination_links">{{ $children->onEachSide(1)->links() }}</div></div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const kg=document.getElementById('home-kindergarten'),group=document.getElementById('home-group');
 if(!kg||!group)return;
 const data=@json($groupsByKindergarten),all=@json($groups),initial=@json($group);
 const update=(selected='')=>{
  group.replaceChildren(new Option('Всички групи',''));
  (kg.value?(data[kg.value]||[]):all).forEach(n=>group.add(new Option(n,n,false,n===selected)));
 };
 kg.addEventListener('change',()=>update());update(initial);
});
</script>
@endsection
