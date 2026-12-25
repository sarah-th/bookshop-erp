<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Book Order - {{ $order->order_number }}</title>
    <style>
        @page {
            margin: 40px 50px 70px 50px;
        }


        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #222;
            line-height: 1.5;
            padding: 20px; /* ← Add body padding */
        }

        /* ── WRAPPER ── */
        .page-wrapper {
            padding: 20px;
            border: 1px solid #e0e0e0; /* ← Optional: adds a subtle border */
            border-radius: 4px;
        }

        /* ── HEADER ── */
        .header {
            width: 100%;
            margin-bottom: 20px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .logo-cell {
            width: 20%;
            vertical-align: middle;
        }

        .logo-cell img {
            width: 90px;
        }

        .logo-placeholder {
            width: 90px;
            height: 70px;
            border: 2px solid #333;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            line-height: 1.4;
        }

        .title-cell {
            width: 40%;
            text-align: center;
            vertical-align: middle;
        }

        .quotation-title-box {
            display: inline-block;
        }

        .quotation-title-box table {
            border-collapse: collapse;
            margin: 0 auto;
        }

        .quotation-title-box td {
            padding: 8px 20px;
            border: 2px solid #000;
            font-size: 16px;
            font-weight: bold;
            vertical-align: middle;
        }

        .quotation-number-box {
            background: #fff;
            font-size: 16px;
        }

        .company-name-cell {
            width: 40%;
            text-align: right;
            vertical-align: middle;
        }

        .company-name-ar {
            font-size: 20px;
            font-weight: bold;
            direction: rtl;
        }

        /* ── ADDRESS SECTION ── */
        .address-section {
            width: 100%;
            margin: 15px 0;
        }

        .address-table {
            width: 100%;
            border-collapse: collapse;
        }

        .address-col {
            width: 40%;
            vertical-align: top;
            padding-right: 15px;
        }

        .address-col h4 {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 5px;
            text-decoration: underline;
        }

        .address-col p {
            font-size: 10px;
            margin-bottom: 2px;
        }

        .meta-col {
            width: 20%;
            vertical-align: top;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #999;
        }

        .meta-table td {
            border: 1px solid #999;
            padding: 4px 8px;
            font-size: 10px;
        }

        .meta-label {
            font-weight: bold;
            background: #f0f0f0;
            white-space: nowrap;
        }

        /* ── ITEMS TABLE ── */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .items-table thead tr {
            background: #d9d9d9;
        }

        .items-table th {
            border: 1px solid #999;
            padding: 8px 6px;
            text-align: center;
            font-weight: bold;
            font-size: 11px;
        }

        .items-table td {
            border: 1px solid #ccc;
            padding: 7px 6px;
            font-size: 10px;
            vertical-align: middle;
        }

        .text-center { text-align: center; }
        .text-right  { text-align: right;  }
        .text-left   { text-align: left;   }

        .totals-row td {
            font-weight: bold;
            background: #f0f0f0;
        }

        /* ── FOOTER TABLE ── */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border: 1px solid #999;
        }

        .footer-table td {
            border: 1px solid #999;
            padding: 8px 10px;
            vertical-align: top;
            font-size: 10px;
        }

        .footer-notes {
            width: 60%;
        }

        /* No notes column: only the signature box, kept on the right */
        .footer-table-sign-only { border: none; }
        .footer-table-sign-only td.footer-spacer { width: 60%; border: none; }

        .footer-sign {
            width: 40%;
        }

        .footer-sign-row {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ccc;
        }

        /* ── PAGE FOOTER ── */
        .page-footer {
            position: fixed;
            bottom: 0;        /* ← was -60px */
            left: 0;
            right: 0;
            height: 60px;
            border-top: 1px solid #ccc;
            text-align: center;
            font-size: 9px;
            color: #666;
            padding-top: 8px;
        }
    </style>
    @include('pdf.partials.document-styles')
</head>
<body>

    {{-- Company details are in the header, so there is no page footer. --}}

    <div class="page-wrapper">

        {{-- ══ HEADER: logo + company details, document title + details ══ --}}
        @include('pdf.partials.document-header', [
            'title' => 'BOOK ORDER',
            'meta'  => [
            'Order No.'   => $order->order_number,
            'Date'        => $order->date->format('d/m/Y'),
            'Books'       => (string) $order->items->count(),
        ],
        ])

        {{-- ══ CLIENT ══ --}}
        <table class="party-table">
            <tr>
                <td class="party-cell">@include('pdf.partials.party-box', ['title' => 'Client', 'party' => $order->client])</td>
                <td class="party-gap"></td>
                <td class="party-cell">@include('pdf.partials.party-box', ['title' => 'Shipping Address', 'party' => $order->client])</td>
            </tr>
        </table>

        {{-- ══ BOOKS ══ --}}
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:6%;">#</th>
                    <th style="width:22%;">ISBN</th>
                    <th style="width:57%;">Title</th>
                    <th style="width:15%;">Quantity</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $item->book->isbn }}</td>
                    <td>@ar($item->book->name, 60)</td>
                    <td class="text-center">{{ number_format($item->quantity) }}</td>
                </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="3" class="text-right">Total Quantity:</td>
                    <td class="text-center">{{ number_format($order->items->sum('quantity')) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- ══ NOTES (only when filled in) ══ --}}
        @if (filled($order->notes))
            <div class="doc-notes"><span class="doc-notes-label">Notes:</span> @ar($order->notes, 100)</div>
        @endif

        {{-- ══ FOOTER TABLE ══ --}}
        <table class="footer-table footer-table-sign-only">
            <tr>
                {{-- Notes column is on quotations only; this keeps the signature box on the right. --}}
                <td class="footer-spacer"></td>

                {{-- Signature --}}
                <td class="footer-sign">
                    <div class="footer-sign-row">
                        <strong>Received By:</strong>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    </div>
                    <div>
                        <strong>Signature:</strong>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>