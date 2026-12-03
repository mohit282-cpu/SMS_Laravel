@php
    $scheme = isset($s) && $s ? $s->getEffectiveScheme() : [
        'has_practical' => (bool) old('has_practical', true),
        'theory_internal_max' => (float) old('theory_internal_max', 20),
        'theory_internal_pass' => (float) old('theory_internal_pass', 8),
        'theory_final_max' => (float) old('theory_final_max', 80),
        'theory_final_pass' => (float) old('theory_final_pass', 32),
        'practical_internal_max' => (float) old('practical_internal_max', 30),
        'practical_internal_pass' => (float) old('practical_internal_pass', 15),
        'practical_final_max' => (float) old('practical_final_max', 20),
        'practical_final_pass' => (float) old('practical_final_pass', 10),
    ];
    $hasPracticalVal = isset($s) && $s ? (bool) old('has_practical', $s->has_practical) : (bool) old('has_practical', true);
    $creditHourVal = isset($s) && $s ? (float) old('credit_hour', $s->credit_hour ?? 4.0) : (float) old('credit_hour', 4.0);
    $idPrefix = $prefix ?? 'subj';
@endphp

<div class="card border shadow-none mb-4 js-subject-scheme-box" data-prefix="{{ $idPrefix }}" style="border-radius: 12px; background: #f8fafc;">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-3" style="gap: 0.5rem;">
            <div>
                <h6 class="font-weight-bold text-dark mb-1">
                    <i class="icon-lab mr-1 text-primary"></i>{{ __('Marking Scheme & Practical Configuration') }}
                </h6>
                <p class="text-muted font-size-xs mb-0">
                    {{ __('Configure separate Internal (I) & Final (F) marks for Theory and Practical.') }}
                </p>
            </div>
            <span class="badge badge-primary py-1 px-2 js-scheme-summary-badge" style="font-size: 0.78rem;">
                Total FM: 150 | PM: 65
            </span>
        </div>

        {{-- Separate Practical Marks Checkbox --}}
        <label for="{{ $idPrefix }}_has_practical"
               class="d-flex align-items-start p-3 rounded border bg-white mb-3 cursor-pointer"
               style="min-height: 44px; cursor: pointer; border-color: #cbd5e1 !important; gap: 0.75rem;">
            <div class="custom-control custom-checkbox mt-1 flex-shrink-0">
                <input type="checkbox"
                       class="custom-control-input js-has-practical-cb"
                       id="{{ $idPrefix }}_has_practical"
                       name="has_practical"
                       value="1"
                       {{ $hasPracticalVal ? 'checked' : '' }}>
                <span class="custom-control-label"></span>
            </div>
            <div class="flex-grow-1">
                <div class="font-weight-semibold text-dark" style="font-size: 0.92rem;">
                    {{ __('Include Separate Practical Marks') }}
                </div>
                <div class="text-muted" style="font-size: 0.78rem; line-height: 1.35;">
                    {{ __('Keep checked for Theory + Practical subjects. Uncheck for theory-only subjects (Practical Exception, e.g. Mathematics) so Practical inputs are excluded from marks entry & ledger.') }}
                </div>
            </div>
        </label>

        {{-- Theory Marks Section --}}
        <div class="bg-white border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="font-weight-bold text-dark font-size-sm">
                    <i class="icon-book mr-1 text-primary"></i>{{ __('Theory Component (I + F)') }}
                </span>
                <span class="badge badge-light border text-dark js-theory-subtotal">FM: 100 | PM: 40</span>
            </div>
            <div class="row">
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_t_int_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Internal (I) Full') }}</label>
                    <input id="{{ $idPrefix }}_t_int_max" name="theory_internal_max" type="number" step="0.5" min="0" max="500"
                           value="{{ old('theory_internal_max', $scheme['theory_internal_max'] ?: 20) }}"
                           class="form-control js-scheme-input js-t-int-max" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_t_int_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Internal (I) Pass') }}</label>
                    <input id="{{ $idPrefix }}_t_int_pass" name="theory_internal_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ old('theory_internal_pass', $scheme['theory_internal_pass'] ?: 8) }}"
                           class="form-control js-scheme-input js-t-int-pass" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_fin_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Final (F) Full') }}</label>
                    <input id="{{ $idPrefix }}_t_fin_max" name="theory_final_max" type="number" step="0.5" min="0" max="500"
                           value="{{ old('theory_final_max', $scheme['theory_final_max'] ?: 80) }}"
                           class="form-control js-scheme-input js-t-fin-max" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_fin_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Final (F) Pass') }}</label>
                    <input id="{{ $idPrefix }}_t_fin_pass" name="theory_final_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ old('theory_final_pass', $scheme['theory_final_pass'] ?: 32) }}"
                           class="form-control js-scheme-input js-t-fin-pass" style="min-height: 44px;">
                </div>
            </div>
        </div>

        {{-- Practical Marks Section (Visible only when Separate Practical is checked) --}}
        <div class="bg-white border rounded p-3 mb-3 js-practical-section" style="{{ $hasPracticalVal ? '' : 'display: none;' }}">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="font-weight-bold text-dark font-size-sm">
                    <i class="icon-lab mr-1 text-info"></i>{{ __('Practical Component (I + F)') }}
                </span>
                <span class="badge badge-info js-practical-subtotal">FM: 50 | PM: 25</span>
            </div>
            <div class="row">
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_p_int_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Internal (I) Full') }}</label>
                    <input id="{{ $idPrefix }}_p_int_max" name="practical_internal_max" type="number" step="0.5" min="0" max="500"
                           value="{{ old('practical_internal_max', ($scheme['practical_internal_max'] ?? 0) > 0 ? $scheme['practical_internal_max'] : 30) }}"
                           class="form-control js-scheme-input js-p-int-max" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_p_int_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Internal (I) Pass') }}</label>
                    <input id="{{ $idPrefix }}_p_int_pass" name="practical_internal_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ old('practical_internal_pass', ($scheme['practical_internal_pass'] ?? 0) > 0 ? $scheme['practical_internal_pass'] : 15) }}"
                           class="form-control js-scheme-input js-p-int-pass" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_fin_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Final (F) Full') }}</label>
                    <input id="{{ $idPrefix }}_p_fin_max" name="practical_final_max" type="number" step="0.5" min="0" max="500"
                           value="{{ old('practical_final_max', ($scheme['practical_final_max'] ?? 0) > 0 ? $scheme['practical_final_max'] : 20) }}"
                           class="form-control js-scheme-input js-p-fin-max" style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_fin_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Final (F) Pass') }}</label>
                    <input id="{{ $idPrefix }}_p_fin_pass" name="practical_final_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ old('practical_final_pass', ($scheme['practical_final_pass'] ?? 0) > 0 ? $scheme['practical_final_pass'] : 10) }}"
                           class="form-control js-scheme-input js-p-fin-pass" style="min-height: 44px;">
                </div>
            </div>
        </div>

        <div class="row align-items-center">
            <div class="col-12 col-sm-6 form-group mb-0">
                <label for="{{ $idPrefix }}_credit_hour" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Credit Hour') }}</label>
                <input id="{{ $idPrefix }}_credit_hour" name="credit_hour" type="number" step="0.25" min="0.5" max="20"
                       value="{{ $creditHourVal }}" class="form-control" style="min-height: 44px;">
            </div>
            <div class="col-12 col-sm-6 mt-2 mt-sm-4">
                <div class="font-size-xs text-muted js-practical-exception-note" style="{{ $hasPracticalVal ? 'display: none;' : '' }}">
                    <i class="icon-info22 text-warning mr-1"></i>{{ __('Practical Exception enabled — rendered as a single Theory block in the ledger.') }}
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
    (function() {
        function refreshSchemeBox(box) {
            var cb = box.querySelector('.js-has-practical-cb');
            var hasPractical = cb ? cb.checked : false;
            var practicalSec = box.querySelector('.js-practical-section');
            var note = box.querySelector('.js-practical-exception-note');

            if (practicalSec) {
                practicalSec.style.display = hasPractical ? '' : 'none';
                var inputs = practicalSec.querySelectorAll('input');
                for (var i = 0; i < inputs.length; i++) {
                    inputs[i].disabled = !hasPractical;
                }
            }
            if (note) {
                note.style.display = hasPractical ? 'none' : '';
            }

            var val = function(sel) {
                var el = box.querySelector(sel);
                return el ? (parseFloat(el.value) || 0) : 0;
            };

            var tM = +(val('.js-t-int-max') + val('.js-t-fin-max')).toFixed(2);
            var tP = +(val('.js-t-int-pass') + val('.js-t-fin-pass')).toFixed(2);
            var pM = hasPractical ? +(val('.js-p-int-max') + val('.js-p-fin-max')).toFixed(2) : 0;
            var pP = hasPractical ? +(val('.js-p-int-pass') + val('.js-p-fin-pass')).toFixed(2) : 0;

            var tSub = box.querySelector('.js-theory-subtotal');
            var pSub = box.querySelector('.js-practical-subtotal');
            var sumBadge = box.querySelector('.js-scheme-summary-badge');

            if (tSub) tSub.textContent = 'FM: ' + tM + ' | PM: ' + tP;
            if (pSub) pSub.textContent = 'FM: ' + pM + ' | PM: ' + pP;
            if (sumBadge) sumBadge.textContent = 'Total FM: ' + +(tM + pM).toFixed(2) + ' | PM: ' + +(tP + pP).toFixed(2);
        }

        function bindSchemeBoxes() {
            var boxes = document.querySelectorAll('.js-subject-scheme-box');
            for (var i = 0; i < boxes.length; i++) {
                refreshSchemeBox(boxes[i]);
            }
        }

        document.addEventListener('change', function(e) {
            if (e.target && (e.target.classList.contains('js-has-practical-cb') || e.target.classList.contains('js-scheme-input'))) {
                var box = e.target.closest('.js-subject-scheme-box');
                if (box) refreshSchemeBox(box);
            }
        });

        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList.contains('js-scheme-input')) {
                var box = e.target.closest('.js-subject-scheme-box');
                if (box) refreshSchemeBox(box);
            }
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindSchemeBoxes);
        } else {
            bindSchemeBoxes();
        }
    })();
</script>
@endonce
