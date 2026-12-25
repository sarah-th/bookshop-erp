{{-- Company logo for PDF headers (the same trimmed logo as the admin panel). Optional $width, default 150px. --}}
<img src="{{ public_path('images/FBC_logo_web.png') }}" alt="{{ \App\Models\CompanySetting::current()->name }}" style="width: {{ $width ?? 150 }}px; height: auto;">
