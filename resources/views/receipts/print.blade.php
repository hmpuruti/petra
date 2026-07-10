<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receipt->receipt_no }} — {{ $org['name'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 14mm;
        }

        :root {
            --brand: #2153CC;
            --brand-dark: #1B44AC;
            --ink: #0D1526;
            --muted: #5A6376;
            --line: #E2E6EE;
            --tint: #F4F6FB;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #EEF1F6;
            color: var(--ink);
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            max-width: 210mm;
            margin: 16px auto 0;
            padding: 10px 16px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 10px;
        }

        .toolbar__hint {
            color: var(--muted);
            font-size: 12px;
        }

        .toolbar__actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            appearance: none;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            font: inherit;
            font-weight: 600;
            font-size: 13px;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn:hover { background: var(--tint); }

        .btn--primary {
            background: var(--brand);
            border-color: var(--brand-dark);
            color: #fff;
        }

        .btn--primary:hover { background: var(--brand-dark); }

        .sheet {
            position: relative;
            max-width: 210mm;
            margin: 16px auto 40px;
            padding: 20mm 18mm;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 4px;
            box-shadow: 0 8px 30px rgba(13, 21, 38, 0.08);
        }

        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 5;
        }

        .watermark span {
            font-size: 150px;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: rgba(190, 32, 45, 0.14);
            transform: rotate(-28deg);
            border: 8px solid rgba(190, 32, 45, 0.14);
            padding: 10px 40px;
            border-radius: 12px;
            white-space: nowrap;
        }

        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--ink);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand__mark {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
        }

        .brand__name {
            font-size: 19px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--ink);
        }

        .brand__address {
            color: var(--muted);
            font-size: 12px;
            margin-top: 2px;
        }

        .brand__title {
            color: var(--brand);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 6px;
        }

        .meta {
            text-align: right;
            flex: 0 0 auto;
        }

        .meta__label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
        }

        .meta__no {
            font-family: ui-monospace, 'SF Mono', 'Cascadia Mono', Menlo, Consolas, monospace;
            font-size: 16px;
            font-weight: 700;
            color: var(--ink);
            margin-top: 2px;
        }

        .meta__date {
            font-size: 12px;
            color: var(--muted);
            margin-top: 8px;
        }

        .donor {
            margin-top: 24px;
        }

        .donor__label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }

        .donor__name {
            font-size: 22px;
            font-weight: 700;
            color: var(--ink);
            margin-top: 4px;
        }

        table.details {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            font-size: 13px;
        }

        table.details th,
        table.details td {
            text-align: left;
            padding: 9px 12px;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }

        table.details th {
            width: 42%;
            font-weight: 500;
            color: var(--muted);
        }

        table.details td {
            font-weight: 600;
            color: var(--ink);
        }

        table.details td.mono {
            font-family: ui-monospace, 'SF Mono', 'Cascadia Mono', Menlo, Consolas, monospace;
            font-weight: 500;
        }

        .amount {
            margin-top: 26px;
            padding: 18px 20px;
            background: var(--tint);
            border: 1px solid var(--line);
            border-radius: 8px;
        }

        .amount__label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }

        .amount__value {
            font-size: 30px;
            font-weight: 800;
            color: var(--brand);
            letter-spacing: -0.02em;
            margin-top: 2px;
        }

        .amount__words {
            font-size: 13px;
            color: var(--muted);
            margin-top: 6px;
        }

        .amount__words strong {
            color: var(--ink);
            font-weight: 600;
        }

        .signoff {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 40px;
            margin-top: 44px;
        }

        .issued {
            font-size: 12px;
            color: var(--muted);
        }

        .issued strong {
            display: block;
            color: var(--ink);
            font-weight: 600;
            font-size: 13px;
            margin-top: 2px;
        }

        .signature {
            flex: 0 0 220px;
            text-align: center;
        }

        .signature__line {
            border-top: 1px solid var(--ink);
            padding-top: 8px;
            font-size: 11px;
            color: var(--muted);
        }

        .signature__box {
            height: 60px;
        }

        .footer {
            margin-top: 34px;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            text-align: center;
            font-size: 12px;
            font-style: italic;
            color: var(--muted);
        }

        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0 auto;
                padding: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="toolbar__hint">{{ __('receipts.print.toolbar_hint') }}</span>
        <div class="toolbar__actions">
            <button type="button" class="btn" onclick="window.close()">{{ __('receipts.print.close') }}</button>
            <button type="button" class="btn btn--primary" onclick="window.print()">{{ __('receipts.print.do_print') }}</button>
        </div>
    </div>

    <div class="sheet">
        @if ($isVoided)
            <div class="watermark" aria-hidden="true">
                <span>{{ __('receipts.print.void_watermark') }}</span>
            </div>
        @endif

        <div class="header">
            <div class="brand">
                <svg class="brand__mark" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="petra-mark-tile" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#2E60D6" />
                            <stop offset="1" stop-color="#2153CC" />
                        </linearGradient>
                    </defs>
                    <rect x="1" y="1" width="46" height="46" rx="11" fill="url(#petra-mark-tile)" stroke="#1B44AC" stroke-width="1" />
                    <path
                        d="M9 30.5C9 21.94 15.94 15 24.5 15S40 21.94 40 30.5v.5a2.5 2.5 0 0 1-2.5 2.5h-2a2.5 2.5 0 0 1-2.5-2.5v-.4c0-4.75-3.85-8.6-8.6-8.6s-8.6 3.85-8.6 8.6v.4A2.5 2.5 0 0 1 13.3 33.5h-2A2.5 2.5 0 0 1 8.8 31v-.5z"
                        fill="#FFFFFF"
                        transform="translate(-0.4 0)"
                    />
                    <circle cx="24.1" cy="35.5" r="4.2" fill="#BFD3FC" />
                </svg>
                <div>
                    <div class="brand__name">{{ $org['name'] }}</div>
                    <div class="brand__address">{{ $org['address'] }} · {{ $org['contact'] }}</div>
                    <div class="brand__title">{{ __('receipts.print.receipt_title') }}</div>
                </div>
            </div>
            <div class="meta">
                <div class="meta__label">{{ __('receipts.fields.receipt_no') }}</div>
                <div class="meta__no">{{ $receipt->receipt_no }}</div>
                <div class="meta__date">{{ optional($receipt->issued_at)->format('j M Y') }}</div>
            </div>
        </div>

        <div class="donor">
            <div class="donor__label">{{ __('receipts.print.received_from') }}</div>
            <div class="donor__name">{{ $donorName }}</div>
        </div>

        <table class="details">
            <tbody>
                @if ($receipt->donation?->donation_code)
                    <tr>
                        <th>{{ __('receipts.print.donation_code') }}</th>
                        <td class="mono">{{ $receipt->donation->donation_code }}</td>
                    </tr>
                @endif
                @if ($receipt->donation?->paid_at)
                    <tr>
                        <th>{{ __('receipts.print.received_date') }}</th>
                        <td>{{ optional($receipt->donation->paid_at)->format('j M Y') }}</td>
                    </tr>
                @endif
                @if ($channelLabel)
                    <tr>
                        <th>{{ __('receipts.fields.channel') }}</th>
                        <td>{{ $channelLabel }}</td>
                    </tr>
                @endif
                @if ($receipt->campaign?->title)
                    <tr>
                        <th>{{ __('receipts.print.campaign') }}</th>
                        <td>{{ $receipt->campaign->title }}</td>
                    </tr>
                @endif
                @if ($receipt->fund?->name)
                    <tr>
                        <th>{{ __('receipts.print.fund') }}</th>
                        <td>{{ $receipt->fund->name }}</td>
                    </tr>
                @endif
                @if ($receipt->reference)
                    <tr>
                        <th>{{ __('receipts.fields.reference') }}</th>
                        <td class="mono">{{ $receipt->reference }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="amount">
            <div class="amount__label">{{ __('receipts.print.amount_words_label') }}</div>
            <div class="amount__value">{{ $receipt->currency }} {{ number_format((float) $receipt->amount, 0) }}</div>
            <div class="amount__words">
                {{ __('receipts.print.amount_in_words') }}:
                <strong>{{ $amountWords }} {{ $receipt->currency }} only</strong>
            </div>
        </div>

        <div class="signoff">
            <div class="issued">
                {{ __('receipts.print.issued_by') }}
                <strong>{{ $receipt->issuer?->name }}</strong>
                <span>{{ __('receipts.print.issued_at') }}: {{ optional($receipt->issued_at)->format('j M Y, H:i') }}</span>
            </div>
            <div class="signature">
                <div class="signature__box"></div>
                <div class="signature__line">{{ __('receipts.print.signature') }}</div>
            </div>
        </div>

        <div class="footer">{{ __('receipts.print.thank_you') }}</div>
    </div>

    <script>
        (function () {
            const params = new URLSearchParams(window.location.search);
            if (params.get('auto') === '1') {
                window.addEventListener('load', function () { window.print(); });
            }
        })();
    </script>
</body>
</html>
