{{-- Company name and contact details for PDF headers (from Company Settings). --}}
@php($company = \App\Models\CompanySetting::current())
<div class="company-info">
    <div class="company-info-name">{{ $company->name }}</div>
    @foreach ($company->contactLines() as $label => $value)
        <div>@if (! in_array($label, ['Address', 'Website'], true)){{ $label }}: @endif@ar($value, 60)</div>
    @endforeach
</div>
