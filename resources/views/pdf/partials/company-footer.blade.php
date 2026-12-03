{{-- Fixed page footer for PDFs: company name and contact details from Company Settings. --}}
@php($company = \App\Models\CompanySetting::current())
<div class="page-footer">
    {{ $company->name }}
    @foreach ($company->contactLines() as $label => $value)
        &nbsp;|&nbsp; @if (! in_array($label, ['Address', 'Website'], true)){{ $label }}: @endif<span>@ar($value)</span>
    @endforeach
</div>
