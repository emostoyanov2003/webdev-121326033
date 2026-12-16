<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Квитанция {{ $payment->id }}</title>
    <style>
        @page {
            margin: 3.5mm 3mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.3px;
            color: #000;
            line-height: 1.24;
            margin: 0;
            padding: 0;
        }

        .receipt {
            width: 100%;
        }

        .center {
            text-align: center;
        }

        .logo-wrap {
            text-align: center;
            margin-bottom: 2px;
        }

        .logo {
            max-width: 15mm;
            max-height: 15mm;
        }

        .company {
            font-size: 9.4px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 1px;
        }

        .seller-detail {
            font-size: 7.3px;
            line-height: 1.2;
            margin: 1px 0;
            word-break: break-word;
        }

        .system-label {
            font-size: 7px;
            color: #333;
            margin-top: 2px;
        }

        .document-title {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.15px;
            margin: 4px 0 1px 0;
        }

        .document-subtitle {
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .receipt-no {
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 1px;
            word-break: break-word;
        }

        .receipt-date {
            font-size: 7.5px;
        }

        .separator {
            border-top: 1px dashed #000;
            margin: 4px 0;
        }

        .section-title {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            margin: 0 0 2px 0;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
        }

        table.info td {
            vertical-align: top;
            padding: 1px 0;
            word-break: break-word;
        }

        td.label {
            width: 31%;
            font-weight: bold;
            padding-right: 2px;
        }

        .small {
            font-size: 7px;
        }

        .mono {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 6.7px;
            word-break: break-all;
        }

        .item-box {
            border: 1px solid #000;
            padding: 3px;
            margin: 3px 0;
        }

        .item-name {
            font-weight: bold;
            margin-bottom: 2px;
        }

        .item-line {
            font-size: 7.5px;
            margin-top: 1px;
        }

        .highlight-box {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            padding: 4px 2px;
            text-align: center;
            margin: 4px 0;
        }

        .amount-label {
            font-size: 7.5px;
            text-transform: uppercase;
        }

        .amount-value {
            font-size: 14px;
            font-weight: bold;
            line-height: 1.1;
        }

        .qr-wrap {
            text-align: center;
            margin-top: 5px;
        }

        .qr {
            width: 22mm;
            height: 22mm;
        }

        .qr-label {
            font-size: 6.5px;
            margin-top: 1px;
        }

        .note {
            font-size: 6.8px;
            margin-top: 4px;
            text-align: center;
        }

        .footer {
            text-align: center;
            font-size: 6.8px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
<div class="receipt">
    <div class="logo-wrap"><img class="logo" src="{{ public_path('images/english_small_logo.png') }}" alt=""></div>
    <div class="center">
        <div class="company">АНГЛИЙСКИ ЕЗИК</div>
        <div class="system-label">Допълнителни занимания в детски градини</div>
        <div class="document-title">ЕЛЕКТРОННА КВИТАНЦИЯ</div>
        @if(config('course.demo')||in_array($payment->gateway_mode,['demo','test'],true))
            <div class="document-subtitle">ТЕСТОВ ДОКУМЕНТ</div>
        @endif
        <div class="receipt-no">№ {{ str_pad((string)$payment->id,8,'0',STR_PAD_LEFT) }}</div>
        <div class="receipt-date">{{ $payment->created_at->copy()->setTimezone('Europe/Sofia')->format('d.m.Y H:i') }}</div>
    </div>
    <div class="separator"></div>
    <div class="section-title">Данни за плащането</div>
    <table class="info">
        <tr><td class="label">Дете:</td><td>{{ $payment->child->name }} {{ $payment->child->surname }} {{ $payment->child->last_name }}</td></tr>
        <tr><td class="label">ДГ:</td><td>{{ $payment->child->kindergarten }}</td></tr>
        <tr><td class="label">Група:</td><td>{{ $payment->child->group }}</td></tr>
        <tr><td class="label">Метод:</td><td>{{ $payment->methodLabel() }}</td></tr>
    </table>
    <div class="small">Референция:</div><div class="mono">{{ $payment->payment_reference }}</div>
    @if($payment->stripe_session_id)<div class="small">Stripe:</div><div class="mono">{{ $payment->stripe_session_id }}</div>@endif
    <div class="separator"></div>
    <div class="section-title">Платени месечни такси</div>
    @foreach($payment->allocations as $allocation)
        <div class="item-box">
            <div class="item-name">Такса за {{ $allocation->fee->period->format('m.Y') }}</div>
            <div class="item-line">{{ \App\Support\Money::format($allocation->amount_cents) }}</div>
        </div>
    @endforeach
    @if($payment->unallocated_cents>0)
        <div class="item-box"><div class="item-name">Неотнесено</div><div class="item-line">{{ \App\Support\Money::format($payment->unallocated_cents) }}</div></div>
    @endif
    <div class="highlight-box">
        <div class="amount-label">ПОТВЪРДЕНО ПЛАЩАНЕ</div>
        <div class="amount-value">{{ \App\Support\Money::format($payment->amount) }}</div>
    </div>
    <div class="footer">Автоматично генерирана справка за регистрирано плащане. Не е фискален бон.</div>
</div>
</body>
</html>
