<footer class="sms-footer d-flex flex-column flex-sm-row align-items-center justify-content-between" role="contentinfo">
    <div class="text-center text-sm-left">
        <span class="font-weight-semibold text-dark">{{ Qs::getSystemName() ?: 'SMS Academy' }}</span>
        <span class="mx-1 text-muted">&bull;</span>
        <span>{{ __('Smart School Management. Simplified.') }}</span>
    </div>
    <div class="d-inline-flex align-items-center justify-content-center justify-content-sm-end flex-wrap" style="gap: 0.45rem;">
        <img src="{{ asset('assets/images/brand/sovryx-icon.png') }}"
             alt="Sovryx Tech"
             style="height: 20px; width: auto; object-fit: contain; background: #ffffff; border-radius: 4px; padding: 1px 2px;">
        <span>&copy; {{ date('Y') }} {{ __('Powered by') }} <strong>Sovryx Tech Pvt. Ltd.</strong></span>
    </div>
</footer>

