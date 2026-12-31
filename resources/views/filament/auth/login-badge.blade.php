@php
    try {
        $businessName = \App\Models\Setting::getValue('business.name', config('app.name', 'TantriCell'));
    } catch (\Throwable) {
        $businessName = config('app.name', 'TantriCell');
    }
@endphp

<div class="tc-auth-wordmark">
    <span class="tc-auth-wordmark-mark" aria-hidden="true">TC</span>
    <span class="tc-auth-wordmark-text">{{ $businessName }}</span>
</div>
