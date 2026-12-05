<div class="modal fade" id="quickSubjectSchemeModal" tabindex="-1" role="dialog" aria-labelledby="quickSubjectSchemeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom py-2 py-md-3 px-3 px-md-4 align-items-start">
                <div class="pr-2" style="min-width: 0;">
                    <h5 class="modal-title font-weight-bold text-dark mb-0" id="quickSubjectSchemeModalLabel" style="font-size: 1rem; line-height: 1.35;">
                        <i class="icon-sliders mr-1 text-primary"></i>{{ __('Edit Subject Marks Scheme') }}:
                        <span id="qsmSubjectTitle" class="text-primary d-inline-block"></span>
                    </h5>
                    <small class="text-muted d-block mt-1" style="line-height: 1.3;">{{ __('Set Theory, Practical, Internal/Final breakdown, and Full/Pass marks for this subject.') }}</small>
                </div>
                <button type="button" class="close ml-2" data-dismiss="modal" aria-label="{{ __('Close') }}" style="min-width: 36px; min-height: 36px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="quickSubjectSchemeForm" method="post" action="" class="d-flex flex-column flex-fill overflow-hidden mb-0" style="min-height: 0;">
                @csrf
                @method('PATCH')
                <div class="modal-body p-3 px-md-4">
                    <div id="qsmErrorBox" class="alert alert-danger d-none font-size-sm mb-3"></div>
                    @include('pages.support_team.subjects.partials._marking_scheme_fields', ['s' => null, 'prefix' => 'modal_subj', 'compact' => true])
                </div>
                <div class="modal-footer bg-light border-top py-2 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.5rem;">
                    <span class="text-muted font-size-xs d-none d-sm-inline">
                        <i class="icon-info22 mr-1"></i>{{ __('Applies immediately to marks entry & ledger.') }}
                    </span>
                    <div class="d-flex align-items-center ml-auto" style="gap: 0.5rem;">
                        <button type="button" class="btn btn-light border font-weight-semibold px-3" data-dismiss="modal" style="min-height: 44px; border-radius: 8px;">{{ __('Cancel') }}</button>
                        <button type="submit" id="qsmSaveBtn" class="btn btn-primary font-weight-semibold px-4 shadow-sm" style="min-height: 44px; border-radius: 8px;">
                            <i class="icon-checkmark4 mr-1"></i>{{ __('Save Marks Scheme') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@once
<style>
    body.modal-open #pwa-install-banner {
        display: none !important;
        z-index: 1035 !important;
    }
</style>
<script>
    (function() {
        document.addEventListener('click', function(e) {
            var btn = e.target && e.target.closest('.js-open-scheme-modal');
            if (!btn) return;
            e.preventDefault();

            var action = btn.getAttribute('data-action');
            var title = btn.getAttribute('data-title') || '';
            var schemeJson = btn.getAttribute('data-scheme');
            var scheme = {};
            try { scheme = JSON.parse(schemeJson || '{}'); } catch (err) {}

            var form = document.getElementById('quickSubjectSchemeForm');
            var titleEl = document.getElementById('qsmSubjectTitle');
            var errBox = document.getElementById('qsmErrorBox');
            if (!form) return;

            form.setAttribute('action', action);
            if (titleEl) titleEl.textContent = title;
            if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }

            var box = form.querySelector('.js-subject-scheme-box');
            if (box && window.SmsSubjectScheme) {
                window.SmsSubjectScheme.hydrateBox(box, scheme);
            }

            if (window.jQuery) {
                jQuery('#quickSubjectSchemeModal').modal('show');
            }
        });

        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (!form || form.id !== 'quickSubjectSchemeForm') return;
            e.preventDefault();

            var btn = document.getElementById('qsmSaveBtn');
            var errBox = document.getElementById('qsmErrorBox');
            if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }
            if (btn) btn.disabled = true;

            var formData = new FormData(form);
            fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            }).then(function(res) {
                return res.json().then(function(data) {
                    return { status: res.status, ok: res.ok, data: data };
                });
            }).then(function(res) {
                if (res.ok && res.data && res.data.ok) {
                    if (typeof flash === 'function') {
                        flash({ msg: res.data.msg || '{{ __("Subject marking scheme updated.") }}', type: 'success' });
                    }
                    if (window.jQuery) {
                        jQuery('#quickSubjectSchemeModal').modal('hide');
                    }
                    window.location.reload();
                } else {
                    var msg = (res.data && res.data.msg) ? res.data.msg : '{{ __("Failed to update marking scheme.") }}';
                    if (res.data && res.data.errors) {
                        var firstKey = Object.keys(res.data.errors)[0];
                        if (firstKey && res.data.errors[firstKey][0]) {
                            msg = res.data.errors[firstKey][0];
                        }
                    }
                    if (errBox) { errBox.textContent = msg; errBox.classList.remove('d-none'); }
                }
            }).catch(function() {
                if (errBox) {
                    errBox.textContent = '{{ __("Network error while saving marking scheme.") }}';
                    errBox.classList.remove('d-none');
                }
            }).finally(function() {
                if (btn) btn.disabled = false;
            });
        });
    })();
</script>
@endonce
