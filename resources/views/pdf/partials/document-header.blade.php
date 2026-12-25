{{--
    Header shared by every PDF: logo and company details on the left, the
    document title and its details on the right, then a navy divider.

    @include('pdf.partials.document-header', [
        'title' => 'INVOICE',
        'meta'  => ['Invoice No.' => $invoice->invoice_number, 'Date' => …, 'Quotation' => null],
    ])
    Meta rows with an empty value are skipped.
--}}
<table class="doc-header">
    <tr>
        <td class="doc-brand">
            <table class="doc-brand-table">
                <tr>
                    <td class="doc-brand-logo">@include('pdf.partials.company-logo', ['width' => 105])</td>
                    <td class="doc-brand-info">@include('pdf.partials.company-header-info')</td>
                </tr>
            </table>
        </td>
        <td class="doc-title-cell">
            <div class="doc-title">{{ $title }}</div>
            <table class="doc-meta">
                @foreach ($meta as $label => $value)
                    @if (filled($value))
                        <tr>
                            <td class="doc-meta-label">{{ $label }}</td>
                            <td class="doc-meta-value">{{ $value }}</td>
                        </tr>
                    @endif
                @endforeach
            </table>
        </td>
    </tr>
</table>
<div class="doc-header-rule"></div>
