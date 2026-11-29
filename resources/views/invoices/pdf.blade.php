<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: xbriyaz; font-size: 12pt; color: #222; }
        h1 { font-size: 20pt; margin: 0 0 6px; }
        .muted { color: #555; font-size: 10pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #bbb; padding: 7px 9px; }
        th { background: #f2f2f2; }
        .total td { font-weight: bold; }
        .signature { margin-top: 30px; }
    </style>
</head>
<body>
    <h1>{{ __('payments.invoice_title') }}</h1>
    <div class="muted">{{ __('payments.invoice_number') }}: <span dir="ltr">{{ $invoice->number }}</span></div>
    <div class="muted">{{ __('payments.invoice_date') }}: <span dir="ltr">{{ $issuedOn }}</span></div>

    <table>
        <tr>
            <th>{{ __('payments.invoice_user') }}</th>
            <td>{{ $invoice->user_name }} - {{ $invoice->user_email }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.invoice_package') }}</th>
            <td>{{ $invoice->packageName() }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>{{ __('payments.invoice_item') }}</th>
                <th>{{ __('payments.invoice_amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ __('payments.invoice_price') }}</td>
                <td><span dir="ltr">{{ $invoice->price }} {{ $invoice->currency }}</span></td>
            </tr>
            @if ($invoice->hasDiscount())
                <tr>
                    <td>
                        {{ __('payments.invoice_discount') }}
                        @if ($invoice->coupon_code)
                            ({{ $invoice->coupon_code }})
                        @endif
                    </td>
                    <td><span dir="ltr">{{ $invoice->discount_amount }} {{ $invoice->currency }}</span></td>
                </tr>
            @endif
            <tr class="total">
                <td>{{ __('payments.invoice_total') }}</td>
                <td><span dir="ltr">{{ $invoice->total_amount }} {{ $invoice->currency }}</span></td>
            </tr>
        </tbody>
    </table>

    @if ($signature)
        <div class="signature">
            <div class="muted">{{ __('payments.invoice_signature') }}</div>
            <img src="{{ $signature }}" style="height: 70px;">
        </div>
    @endif
</body>
</html>
