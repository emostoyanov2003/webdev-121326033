@extends('english.layouts.default')
@php $pageTitle = 'Справка за плащанията'; @endphp
@section('main')
    <style>
        .report-title {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .report-title img {
            height: 48px;
            width: auto;
        }
        .payment-report-form .search-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex: 0 1 auto;
        }
        .payment-report-form .search-actions .universal_button {
            margin: 0;
            min-width: 140px;
        }
        @media only screen and (max-width: 700px) {
            .payment-report-form .search-actions {
                width: 100%;
                flex-direction: column;
            }
            .payment-report-form .search-actions .universal_button {
                width: 100%;
                min-width: 100%;
            }
        }
    </style>
<div class="title_container">
        <h1 class="report-title"><i class="fa fa-wallet"></i>&nbsp;Справка за плащанията</h1>
        <div class="title_buttons_container">
            <a href="{{ route('english.payments.report.pdf', request()->query()) }}" class="universal_button" target="_blank">
                📄 PDF справка
            </a>
        </div>
    </div>

    <div style="margin-top:var(--space-2); font-size:0.9rem;">
        Учебна година: <strong>{{ \App\Support\AcademicYear::displayLabel($academicYear) }}</strong>
        ({{ $academicYearStart->format('d.m.Y') }} – {{ $academicYearEnd->format('d.m.Y') }})
    </div>

    <br>

    <form action="{{ route('english.payments.report') }}" method="GET" class="search_form payment-report-form">
        <input type="text" name="q" placeholder="Търси дете/деца по име..." value="{{ $q ?? '' }}">

        <select name="kindergarten" id="payment-report-kindergarten">
            <option value="">Всички детски градини</option>
            @foreach ($kindergartens as $kgName)
                <option value="{{ $kgName }}" @selected(($kindergarten ?? '') === $kgName)>
                    {{ $kgName }}
                </option>
            @endforeach
        </select>

        @php $currentGroup = $group ?? ''; @endphp
        <select name="group" id="payment-report-group">
            <option value="" @selected($currentGroup === '')>Всички групи</option>
            @foreach(($groups ?? collect()) as $groupName)
                <option value="{{ $groupName }}" @selected($currentGroup === $groupName)>{{ $groupName }}</option>
            @endforeach
        </select>

        <select name="paid">
            <option value="">Платени и неплатени</option>
            <option value="paid" @selected(($paid ?? '') === 'paid')>Платено</option>
            <option value="unpaid" @selected(($paid ?? '') === 'unpaid')>Неплатено</option>
        </select>

        <div class="search-actions">
            <button type="submit" class="universal_button">
                <i class="fa fa-search"></i>&nbsp;Търси
            </button>

            <a href="{{ route('english.payments.report') }}" class="universal_button" style="background: linear-gradient(135deg, #999 0%, #bbb 100%);">
                Изчисти
            </a>
        </div>
    </form>

    <br>

    <div class="pagination_container">
        <div>
            <strong>Намерени деца:</strong> {{ $totalRecords }}
            &nbsp;|&nbsp;
            <strong>Начислено:</strong> {{ number_format($totalExpected, 2, '.', ' ') }} EUR
            &nbsp;|&nbsp;
            <strong>Платено:</strong> {{ number_format($totalPaid, 2, '.', ' ') }} EUR
            &nbsp;|&nbsp;
            <strong>Дължимо:</strong> {{ number_format($totalDue, 2, '.', ' ') }} EUR
        </div>
    </div>

    <br>

    @forelse($children as $child)
        @php
            $isPaid = (bool) ($child->academic_is_paid ?? false);
        @endphp

        <div class="row">
            <p class="row_p">
                {{ $loop->iteration + ($children->currentPage() - 1) * $children->perPage() }}.
                {{ $child->name }} {{ $child->surname }} {{ $child->last_name }}
            </p>

            <div style="font-size:0.9rem; line-height:1.5; color:var(--ink);">
                Детска градина: <strong>{{ $child->kindergarten }}</strong><br>
                Група: <strong>{{ $child->group }}</strong><br>
                Отчетни посещения: <strong>{{ (int) $child->academic_visit_units }}</strong><br>
                Начислено: <strong>{{ number_format((float) $child->academic_expected, 2, '.', ' ') }} EUR</strong><br>
                Платено: <strong>{{ number_format((float) $child->academic_paid, 2, '.', ' ') }} EUR</strong><br>
                Статус: <strong>{{ $isPaid ? 'Платено' : 'Неплатено' }}</strong><br>
                Дължимо: <strong>{{ number_format((float) $child->academic_due, 2, '.', ' ') }} EUR</strong>
            </div>
        </div>
    @empty
        <div class="row">
            <p class="row_p">Няма намерени деца по зададените критерии.</p>
        </div>
    @endforelse

    <br>
    <div class="pagination_container">
        <div class="pagination_links">
            {{ $children->onEachSide(1)->links() }}
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kindergartenSelect = document.getElementById('payment-report-kindergarten');
    const groupSelect = document.getElementById('payment-report-group');
    if (!kindergartenSelect || !groupSelect) return;

    const paymentReportGroupsByKindergarten = @json($groupsByKindergarten ?? collect());
    const allGroups = @json(($groups ?? collect())->values());
    const initialGroup = @json($group ?? '');

    function fillGroups(preferred = '') {
        const selectedKg = kindergartenSelect.value;
        const groups = selectedKg ? (paymentReportGroupsByKindergarten[selectedKg] || []) : allGroups;
        groupSelect.innerHTML = '<option value="">Всички групи</option>';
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
