@if(session('password_reset_modal'))
    @php $resetData = session('password_reset_modal'); @endphp
    <div class="modal fade" id="passwordResetSuccessModal" tabindex="-1" role="dialog" aria-labelledby="passwordResetSuccessTitle" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title font-weight-bold mb-0" id="passwordResetSuccessTitle">
                        <i class="icon-checkmark-circle mr-2"></i>{{ __('Password Reset Successful') }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="font-weight-semibold text-dark mb-3">{{ $resetData['message'] }}</p>

                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="small text-muted mb-1">{{ __('Account') }}: <strong class="text-dark">{{ $resetData['name'] }}</strong> ({{ $resetData['role'] }})</div>
                        <div class="small text-muted mb-2">{{ __('Login ID') }}: <code class="text-dark font-weight-bold">{{ $resetData['login_identity'] }}</code></div>

                        <label for="oneTimeTempPasswordInput" class="small font-weight-bold text-uppercase text-muted mb-1 d-block">{{ __('One-Time Temporary Password') }}</label>
                        <div class="input-group">
                            <input type="text" id="oneTimeTempPasswordInput" class="form-control font-weight-bold bg-white" style="font-family: monospace; letter-spacing: 0.5px;" value="{{ $resetData['temp_password'] }}" readonly>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-primary" id="copyTempPasswordBtn" onclick="copyOneTimeResetValue('oneTimeTempPasswordInput', this)">
                                    <i class="icon-copy3 mr-1"></i><span>{{ __('Copy') }}</span>
                                </button>
                            </div>
                        </div>

                        @if(!empty($resetData['activation_url']))
                            <label for="oneTimeActivationLinkInput" class="small font-weight-bold text-uppercase text-muted mt-3 mb-1 d-block">{{ __('Parent Activation Link (7 Days)') }}</label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="oneTimeActivationLinkInput" class="form-control bg-white" value="{{ $resetData['activation_url'] }}" readonly>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary" onclick="copyOneTimeResetValue('oneTimeActivationLinkInput', this)">
                                        <i class="icon-copy3 mr-1"></i><span>{{ __('Copy Link') }}</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="alert alert-warning border-0 mb-0 small">
                        <i class="icon-info22 mr-1"></i>
                        <strong>{{ __('Next Steps') }}:</strong> {{ $resetData['next_steps'] }}
                        <div class="mt-1 text-muted">{{ __('Security Notice: This temporary password is shown only once and will not be displayed again.') }}</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-dark btn-sm" data-dismiss="modal">{{ __('Done') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyOneTimeResetValue(inputId, btn) {
            var el = document.getElementById(inputId);
            if (!el) return;
            var val = el.value;
            var markCopied = function () {
                if (!btn) return;
                var span = btn.querySelector('span');
                var orig = span ? span.textContent : btn.textContent;
                if (span) span.textContent = '{{ __("Copied!") }}';
                btn.classList.remove('btn-primary', 'btn-outline-primary');
                btn.classList.add('btn-success');
                setTimeout(function () {
                    if (span) span.textContent = orig;
                    btn.classList.remove('btn-success');
                    btn.classList.add(inputId === 'oneTimeTempPasswordInput' ? 'btn-primary' : 'btn-outline-primary');
                }, 2000);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(markCopied).catch(function () {
                    el.select();
                    document.execCommand('copy');
                    markCopied();
                });
            } else {
                el.select();
                document.execCommand('copy');
                markCopied();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.jQuery && jQuery.fn.modal) {
                jQuery('#passwordResetSuccessModal').modal('show');
            }
        });
    </script>
@endif
