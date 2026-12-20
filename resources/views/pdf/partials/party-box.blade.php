{{--
    A box with a party's details for PDF headers (Bill To, Supplier, Shipping Address…).
    Expects $title and $party: any object with name / address / phone / fax / email
    (a Client, a Supplier, or the CompanySetting). Empty details are not printed.
--}}
<div class="party-box">
    <div class="party-title">{{ $title }}</div>
    <div class="party-body">
        <div class="party-name">@ar($party->name, 45)</div>
        @if (filled($party->address ?? null))
            <div>@ar($party->address, 50)</div>
        @endif
        @if (filled($party->phone ?? null))
            <div><span class="party-label">Phone:</span> {{ $party->phone }}</div>
        @endif
        @if (filled($party->fax ?? null))
            <div><span class="party-label">Fax:</span> {{ $party->fax }}</div>
        @endif
        @if (filled($party->email ?? null))
            <div><span class="party-label">Email:</span> {{ $party->email }}</div>
        @endif
    </div>
</div>
