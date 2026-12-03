{{-- Browser print view for any App\Reports\TabularReport (expects $report). --}}
@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->title() }}</title>
    <style>
        @page { size: A4; margin: 14mm 12mm; }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Tahoma, 'Segoe UI', 'Noto Naskh Arabic', 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .sheet { max-width: 210mm; margin: 0 auto; padding: 16px; }

        .header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 12px; border-bottom: 2px solid #1e3a5f; }
        .header img { width: 120px; height: auto; }
        .header h1 { font-size: 20px; color: #1e3a5f; }
        .header .sub { margin-top: 4px; color: #4b5563; font-size: 12px; }
        .header .sub.contact { font-size: 11px; }

        .meta { display: flex; flex-wrap: wrap; gap: 6px 24px; margin: 12px 0; font-size: 12px; }
        .meta strong { color: #111827; }

        .report-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .report-table th, .report-table td { border: 1px solid #9ca3af; padding: 6px 8px; text-align: start; }
        .report-table thead th { background: #e5e7eb; font-weight: 700; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; break-inside: avoid; }
        .report-table .num { text-align: end; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .report-table tr.emphasis td { font-weight: 700; background: #f3f4f6; }
        .report-table .empty { text-align: center; padding: 24px; color: #6b7280; }
        .report-table tfoot td { background: #f3f4f6; font-weight: 700; }

        .footer { margin-top: 24px; page-break-inside: avoid; break-inside: avoid; }
        .footer-info { display: flex; justify-content: space-between; gap: 16px; padding: 8px 0; border-top: 1px solid #9ca3af; font-size: 11px; color: #374151; }
        .signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 18px; }
        .signature { border: 1px solid #9ca3af; border-radius: 4px; padding: 10px; min-height: 92px; }
        .signature .label { font-weight: 700; margin-bottom: 6px; }
        .signature .line { margin-top: 10px; border-bottom: 1px dotted #6b7280; min-height: 16px; font-size: 11px; }
        .signature .line span { color: #6b7280; }

        .toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        .toolbar button { font: inherit; padding: 6px 16px; border: 0; border-radius: 6px; background: #1e3a5f; color: #fff; cursor: pointer; }

        @media print {
            .toolbar { display: none; }
            .sheet { padding: 0; max-width: none; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
    </div>

    <div class="header">
        <div>
            <h1>{{ $report->title() }}</h1>
            @php($company = \App\Models\CompanySetting::current())
            <div class="sub">{{ $company->name }}</div>
            @if ($company->contactLines())
                <div class="sub contact">{{ implode('  |  ', $company->contactLines()) }}</div>
            @endif
        </div>
        <img src="{{ asset('images/FBC_logo_darkblue.png') }}" alt="Future Book Center">
    </div>

    <div class="meta">
        @foreach ($report->meta() as $label => $value)
            <span>{{ $label }}: <strong>{{ $value }}</strong></span>
        @endforeach
    </div>

    @include('reports.partials.table', ['report' => $report])

    <div class="footer">
        <div class="footer-info">
            <span>{{ __('Print Date') }}: <strong>{{ now()->format('d/m/Y H:i') }}</strong></span>
            @if ($report->currencyCode())
                <span>{{ __('All amounts in') }}: <strong>{{ $report->currencyCode() }}</strong></span>
            @endif
        </div>

        <div class="signatures">
            <div class="signature">
                <div class="label">{{ __('Prepared By') }}</div>
                <div class="line">{{ auth()->user()?->name }}</div>
                <div class="line"><span>{{ __('Signature') }}:</span></div>
            </div>
            <div class="signature">
                <div class="label">{{ __('Approved By') }}</div>
                <div class="line"></div>
                <div class="line"><span>{{ __('Signature') }}:</span></div>
            </div>
            <div class="signature">
                <div class="label">{{ __('Received By') }}</div>
                <div class="line"></div>
                <div class="line"><span>{{ __('Signature') }}:</span></div>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', () => window.print());
</script>
</body>
</html>
