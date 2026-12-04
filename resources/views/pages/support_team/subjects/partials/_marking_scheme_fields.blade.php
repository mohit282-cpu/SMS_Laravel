@php
    $scheme = isset($s) && $s ? $s->getEffectiveScheme() : [
        'has_theory' => (bool) old('has_theory', true),
        'has_practical' => (bool) old('has_practical', false),
        'use_internal_final' => (bool) old('use_internal_final', false),
        'theory_max' => (float) old('theory_max', 100),
        'theory_pass' => (float) old('theory_pass', 40),
        'practical_max' => (float) old('practical_max', 25),
        'practical_pass' => (float) old('practical_pass', 10),
        'theory_internal_max' => (float) old('theory_internal_max', 20),
        'theory_internal_pass' => (float) old('theory_internal_pass', 8),
        'theory_final_max' => (float) old('theory_final_max', 80),
        'theory_final_pass' => (float) old('theory_final_pass', 32),
        'practical_internal_max' => (float) old('practical_internal_max', 30),
        'practical_internal_pass' => (float) old('practical_internal_pass', 15),
        'practical_final_max' => (float) old('practical_final_max', 20),
        'practical_final_pass' => (float) old('practical_final_pass', 10),
    ];

    $hasTheoryVal = isset($s) && $s ? (bool) old('has_theory', $scheme['has_theory']) : (bool) old('has_theory', true);
    $hasPracticalVal = isset($s) && $s ? (bool) old('has_practical', $scheme['has_practical']) : (bool) old('has_practical', false);
    $useIFVal = isset($s) && $s ? (bool) old('use_internal_final', $scheme['use_internal_final']) : (bool) old('use_internal_final', false);
    $creditHourVal = isset($s) && $s ? (float) old('credit_hour', $s->credit_hour ?? 4.0) : (float) old('credit_hour', 4.0);
    $idPrefix = $prefix ?? 'subj';

    $tDirectMax = old('theory_max', $scheme['theory_max']);
    $tDirectPass = old('theory_pass', $scheme['theory_pass']);
    $pDirectMax = old('practical_max', $hasPracticalVal ? $scheme['practical_max'] : 25);
    $pDirectPass = old('practical_pass', $hasPracticalVal ? $scheme['practical_pass'] : 10);

    $tIntMax = old('theory_internal_max', $useIFVal ? $scheme['theory_internal_max'] : 20);
    $tIntPass = old('theory_internal_pass', $useIFVal ? $scheme['theory_internal_pass'] : 8);
    $tFinMax = old('theory_final_max', $useIFVal ? $scheme['theory_final_max'] : 80);
    $tFinPass = old('theory_final_pass', $useIFVal ? $scheme['theory_final_pass'] : 32);

    $pIntMax = old('practical_internal_max', ($useIFVal && $hasPracticalVal) ? $scheme['practical_internal_max'] : 30);
    $pIntPass = old('practical_internal_pass', ($useIFVal && $hasPracticalVal) ? $scheme['practical_internal_pass'] : 15);
    $pFinMax = old('practical_final_max', ($useIFVal && $hasPracticalVal) ? $scheme['practical_final_max'] : 20);
    $pFinPass = old('practical_final_pass', ($useIFVal && $hasPracticalVal) ? $scheme['practical_final_pass'] : 10);
    $isCompact = (bool) ($compact ?? false);
@endphp

@once
<style>
    .sms-toggle-card {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        padding: 0.65rem 0.8rem;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        cursor: pointer;
        min-height: 44px;
        height: 100%;
        margin-bottom: 0;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sms-toggle-card:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .sms-toggle-card.is-active {
        border-color: #1d4ed8;
        background: #eff6ff;
        box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.08);
    }
    .sms-toggle-check {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        flex-shrink: 0;
        accent-color: #1d4ed8;
        cursor: pointer;
    }
    .sms-scheme-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        margin-bottom: 0.75rem;
    }
    .sms-scheme-panel .form-control {
        min-height: 40px;
        border-radius: 8px;
        font-weight: 600;
    }
    .sms-clear-final-btn {
        font-size: 0.72rem;
        line-height: 1.2;
        padding: 0.25rem 0.6rem !important;
        min-height: 28px !important;
        border-radius: 999px;
        font-weight: 600;
    }
</style>
@endonce

<div class="{{ $isCompact ? 'js-subject-scheme-box' : 'card border shadow-none mb-4 js-subject-scheme-box' }}"
     data-prefix="{{ $idPrefix }}"
     style="{{ $isCompact ? '' : 'border-radius: 12px; background: #f8fafc;' }}">
    <div class="{{ $isCompact ? '' : 'card-body p-3 p-md-4' }}">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 0.5rem;">
            <div>
                @if(!$isCompact)
                    <h6 class="font-weight-bold text-dark mb-1">
                        <i class="icon-lab mr-1 text-primary"></i>{{ __('Marking Scheme & Practical Configuration') }}
                    </h6>
                    <p class="text-muted font-size-xs mb-0">
                        {{ __('Configure separate Theory, Practical, Internal/Final breakdown, and Full/Pass marks for this subject.') }}
                    </p>
                @else
                    <span class="font-weight-bold text-dark font-size-sm">
                        <i class="icon-equalizer mr-1 text-primary"></i>{{ __('Assessment Components & Marks') }}
                    </span>
                @endif
            </div>
            <span class="badge badge-primary py-1 px-3 js-scheme-summary-badge" style="font-size: 0.8rem; border-radius: 999px;">
                Total FM: 100 | PM: 40
            </span>
        </div>

        {{-- Component Checkboxes: Theory, Practical, Internal/Final Split --}}
        <div class="row mb-3" style="row-gap: 0.5rem;">
            <div class="col-12 col-md-4">
                <label for="{{ $idPrefix }}_has_theory" class="sms-toggle-card {{ $hasTheoryVal ? 'is-active' : '' }}">
                    <input type="hidden" name="has_theory" value="0">
                    <input type="checkbox"
                           class="sms-toggle-check js-has-theory-cb"
                           id="{{ $idPrefix }}_has_theory"
                           name="has_theory"
                           value="1"
                           {{ $hasTheoryVal ? 'checked' : '' }}>
                    <div>
                        <div class="font-weight-semibold text-dark" style="font-size: 0.86rem; line-height: 1.25;">{{ __('Include Theory Marks') }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.73rem; line-height: 1.25;">{{ __('Written / theory assessment') }}</div>
                    </div>
                </label>
            </div>

            <div class="col-12 col-md-4">
                <label for="{{ $idPrefix }}_has_practical" class="sms-toggle-card {{ $hasPracticalVal ? 'is-active' : '' }}">
                    <input type="hidden" name="has_practical" value="0">
                    <input type="checkbox"
                           class="sms-toggle-check js-has-practical-cb"
                           id="{{ $idPrefix }}_has_practical"
                           name="has_practical"
                           value="1"
                           {{ $hasPracticalVal ? 'checked' : '' }}>
                    <div>
                        <div class="font-weight-semibold text-dark" style="font-size: 0.86rem; line-height: 1.25;">{{ __('Include Practical Marks') }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.73rem; line-height: 1.25;">{{ __('Separate Practical box in ledger') }}</div>
                    </div>
                </label>
            </div>

            <div class="col-12 col-md-4">
                <label for="{{ $idPrefix }}_use_internal_final" class="sms-toggle-card {{ $useIFVal ? 'is-active' : '' }}">
                    <input type="hidden" name="use_internal_final" value="0">
                    <input type="checkbox"
                           class="sms-toggle-check js-use-if-cb"
                           id="{{ $idPrefix }}_use_internal_final"
                           name="use_internal_final"
                           value="1"
                           {{ $useIFVal ? 'checked' : '' }}>
                    <div>
                        <div class="font-weight-semibold text-dark" style="font-size: 0.86rem; line-height: 1.25;">{{ __('Insert Internal (I) & Final (F)') }}</div>
                        <div class="text-muted mt-1" style="font-size: 0.73rem; line-height: 1.25;">{{ __('Uncheck for direct full marks') }}</div>
                    </div>
                </label>
            </div>
        </div>

        <div class="alert alert-warning py-2 px-3 font-size-xs mb-3 js-no-component-warn" style="display: none;">
            <i class="icon-warning22 mr-1"></i>{{ __('Enable at least Theory or Practical marks.') }}
        </div>

        {{-- Theory Marks Section --}}
        <div class="sms-scheme-panel js-theory-section" style="{{ $hasTheoryVal ? '' : 'display: none;' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                <span class="font-weight-bold text-dark font-size-sm">
                    <i class="icon-book mr-1 text-primary"></i>{{ __('Theory Full & Pass Marks') }}
                </span>
                <div class="d-flex align-items-center" style="gap: 0.45rem;">
                    <button type="button"
                            class="btn btn-outline-danger sms-clear-final-btn js-clear-final-btn"
                            data-target="t"
                            style="{{ $useIFVal ? '' : 'display: none;' }}"
                            title="{{ __('Remove Final Marks (set 0)') }}">
                        {{ __('Remove Final (0)') }}
                    </button>
                    <span class="badge badge-light border text-dark js-theory-subtotal">FM: {{ (float) $scheme['theory_max'] }} | PM: {{ (float) $scheme['theory_pass'] }}</span>
                </div>
            </div>

            {{-- Direct Theory Fields (When Internal/Final split is OFF) --}}
            <div class="row js-direct-fields" style="{{ $useIFVal ? 'display: none;' : '' }}">
                <div class="col-6 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Theory Full Marks') }}</label>
                    <input id="{{ $idPrefix }}_t_max" name="theory_max" type="number" step="0.5" min="0" max="1000"
                           value="{{ $tDirectMax }}"
                           class="form-control js-scheme-input js-t-max">
                </div>
                <div class="col-6 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Theory Pass Marks') }}</label>
                    <input id="{{ $idPrefix }}_t_pass" name="theory_pass" type="number" step="0.5" min="0" max="1000"
                           value="{{ $tDirectPass }}"
                           class="form-control js-scheme-input js-t-pass">
                </div>
            </div>

            {{-- Split Internal (I) & Final (F) Theory Fields --}}
            <div class="row js-split-fields" style="{{ $useIFVal ? '' : 'display: none;' }}">
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_t_int_max" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Internal (I) Full') }}</label>
                    <input id="{{ $idPrefix }}_t_int_max" name="theory_internal_max" type="number" step="0.5" min="0" max="500"
                           value="{{ $tIntMax }}"
                           class="form-control js-scheme-input js-t-int-max">
                </div>
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_t_int_pass" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Internal (I) Pass') }}</label>
                    <input id="{{ $idPrefix }}_t_int_pass" name="theory_internal_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ $tIntPass }}"
                           class="form-control js-scheme-input js-t-int-pass">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_fin_max" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Final (F) Full') }}</label>
                    <input id="{{ $idPrefix }}_t_fin_max" name="theory_final_max" type="number" step="0.5" min="0" max="500"
                           value="{{ $tFinMax }}"
                           class="form-control js-scheme-input js-t-fin-max">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_t_fin_pass" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Final (F) Pass') }}</label>
                    <input id="{{ $idPrefix }}_t_fin_pass" name="theory_final_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ $tFinPass }}"
                           class="form-control js-scheme-input js-t-fin-pass">
                </div>
            </div>
        </div>

        {{-- Practical Marks Section (Visible only when Practical is checked) --}}
        <div class="sms-scheme-panel js-practical-section" style="{{ $hasPracticalVal ? '' : 'display: none;' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                <span class="font-weight-bold text-dark font-size-sm">
                    <i class="icon-lab mr-1 text-info"></i>{{ __('Practical Full & Pass Marks') }}
                </span>
                <div class="d-flex align-items-center" style="gap: 0.45rem;">
                    <button type="button"
                            class="btn btn-outline-danger sms-clear-final-btn js-clear-final-btn"
                            data-target="p"
                            style="{{ $useIFVal ? '' : 'display: none;' }}"
                            title="{{ __('Remove Final Marks (set 0)') }}">
                        {{ __('Remove Final (0)') }}
                    </button>
                    <span class="badge badge-info js-practical-subtotal">FM: {{ (float) $scheme['practical_max'] }} | PM: {{ (float) $scheme['practical_pass'] }}</span>
                </div>
            </div>

            {{-- Direct Practical Fields --}}
            <div class="row js-direct-fields" style="{{ $useIFVal ? 'display: none;' : '' }}">
                <div class="col-6 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_max" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Practical Full Marks') }}</label>
                    <input id="{{ $idPrefix }}_p_max" name="practical_max" type="number" step="0.5" min="0" max="1000"
                           value="{{ $pDirectMax }}"
                           class="form-control js-scheme-input js-p-max">
                </div>
                <div class="col-6 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_pass" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Practical Pass Marks') }}</label>
                    <input id="{{ $idPrefix }}_p_pass" name="practical_pass" type="number" step="0.5" min="0" max="1000"
                           value="{{ $pDirectPass }}"
                           class="form-control js-scheme-input js-p-pass">
                </div>
            </div>

            {{-- Split Internal (I) & Final (F) Practical Fields --}}
            <div class="row js-split-fields" style="{{ $useIFVal ? '' : 'display: none;' }}">
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_p_int_max" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Internal (I) Full') }}</label>
                    <input id="{{ $idPrefix }}_p_int_max" name="practical_internal_max" type="number" step="0.5" min="0" max="500"
                           value="{{ $pIntMax }}"
                           class="form-control js-scheme-input js-p-int-max">
                </div>
                <div class="col-6 col-md-3 form-group mb-2 mb-md-0">
                    <label for="{{ $idPrefix }}_p_int_pass" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Internal (I) Pass') }}</label>
                    <input id="{{ $idPrefix }}_p_int_pass" name="practical_internal_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ $pIntPass }}"
                           class="form-control js-scheme-input js-p-int-pass">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_fin_max" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Final (F) Full') }}</label>
                    <input id="{{ $idPrefix }}_p_fin_max" name="practical_final_max" type="number" step="0.5" min="0" max="500"
                           value="{{ $pFinMax }}"
                           class="form-control js-scheme-input js-p-fin-max">
                </div>
                <div class="col-6 col-md-3 form-group mb-0">
                    <label for="{{ $idPrefix }}_p_fin_pass" class="font-size-xs font-weight-semibold text-muted mb-1 d-block">{{ __('Final (F) Pass') }}</label>
                    <input id="{{ $idPrefix }}_p_fin_pass" name="practical_final_pass" type="number" step="0.5" min="0" max="500"
                           value="{{ $pFinPass }}"
                           class="form-control js-scheme-input js-p-fin-pass">
                </div>
            </div>
        </div>

        <div class="row align-items-end">
            <div class="col-12 col-sm-4 form-group mb-0">
                <label for="{{ $idPrefix }}_credit_hour" class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Credit Hour') }}</label>
                <input id="{{ $idPrefix }}_credit_hour" name="credit_hour" type="number" step="0.25" min="0.5" max="20"
                       value="{{ $creditHourVal }}" class="form-control js-credit-hour" style="min-height: 40px; border-radius: 8px; font-weight: 600;">
            </div>
            <div class="col-12 col-sm-8 mt-2 mt-sm-0">
                <div class="px-3 py-2 rounded border bg-light font-size-xs text-muted js-practical-exception-note" style="{{ $hasPracticalVal ? 'display: none;' : '' }}">
                    <i class="icon-info22 text-warning mr-1"></i>{{ __('Practical marks are excluded for this subject.') }}
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
    (function() {
        function setGroupDisabled(container, disabled) {
            if (!container) return;
            var inputs = container.querySelectorAll('input');
            for (var i = 0; i < inputs.length; i++) {
                inputs[i].disabled = disabled;
            }
        }

        function refreshSchemeBox(box) {
            var cbT = box.querySelector('.js-has-theory-cb');
            var cbP = box.querySelector('.js-has-practical-cb');
            var cbIF = box.querySelector('.js-use-if-cb');

            var hasTheory = cbT ? cbT.checked : true;
            var hasPractical = cbP ? cbP.checked : false;
            var useIF = cbIF ? cbIF.checked : false;

            [cbT, cbP, cbIF].forEach(function(cb) {
                if (!cb) return;
                var card = cb.closest('.sms-toggle-card');
                if (card) card.classList.toggle('is-active', !!cb.checked);
            });

            var clearBtns = box.querySelectorAll('.js-clear-final-btn');
            for (var c = 0; c < clearBtns.length; c++) {
                clearBtns[c].style.display = useIF ? '' : 'none';
            }

            var theorySec = box.querySelector('.js-theory-section');
            var practicalSec = box.querySelector('.js-practical-section');
            var noCompWarn = box.querySelector('.js-no-component-warn');
            var note = box.querySelector('.js-practical-exception-note');

            if (noCompWarn) {
                noCompWarn.style.display = (!hasTheory && !hasPractical) ? '' : 'none';
            }

            if (theorySec) {
                theorySec.style.display = hasTheory ? '' : 'none';
                var tDirect = theorySec.querySelector('.js-direct-fields');
                var tSplit = theorySec.querySelector('.js-split-fields');
                if (tDirect) {
                    tDirect.style.display = useIF ? 'none' : '';
                    setGroupDisabled(tDirect, !hasTheory || useIF);
                }
                if (tSplit) {
                    tSplit.style.display = useIF ? '' : 'none';
                    setGroupDisabled(tSplit, !hasTheory || !useIF);
                }
            }

            if (practicalSec) {
                practicalSec.style.display = hasPractical ? '' : 'none';
                var pDirect = practicalSec.querySelector('.js-direct-fields');
                var pSplit = practicalSec.querySelector('.js-split-fields');
                if (pDirect) {
                    pDirect.style.display = useIF ? 'none' : '';
                    setGroupDisabled(pDirect, !hasPractical || useIF);
                }
                if (pSplit) {
                    pSplit.style.display = useIF ? '' : 'none';
                    setGroupDisabled(pSplit, !hasPractical || !useIF);
                }
            }

            if (note) {
                note.style.display = hasPractical ? 'none' : '';
            }

            var val = function(sel) {
                var el = box.querySelector(sel);
                return el ? (parseFloat(el.value) || 0) : 0;
            };

            var tM = 0, tP = 0, pM = 0, pP = 0;
            if (hasTheory) {
                if (useIF) {
                    tM = +(val('.js-t-int-max') + val('.js-t-fin-max')).toFixed(2);
                    tP = +(val('.js-t-int-pass') + val('.js-t-fin-pass')).toFixed(2);
                } else {
                    tM = +val('.js-t-max').toFixed(2);
                    tP = +val('.js-t-pass').toFixed(2);
                }
            }
            if (hasPractical) {
                if (useIF) {
                    pM = +(val('.js-p-int-max') + val('.js-p-fin-max')).toFixed(2);
                    pP = +(val('.js-p-int-pass') + val('.js-p-fin-pass')).toFixed(2);
                } else {
                    pM = +val('.js-p-max').toFixed(2);
                    pP = +val('.js-p-pass').toFixed(2);
                }
            }

            var tSub = box.querySelector('.js-theory-subtotal');
            var pSub = box.querySelector('.js-practical-subtotal');
            var sumBadge = box.querySelector('.js-scheme-summary-badge');

            if (tSub) tSub.textContent = 'FM: ' + tM + ' | PM: ' + tP;
            if (pSub) pSub.textContent = 'FM: ' + pM + ' | PM: ' + pP;
            if (sumBadge) sumBadge.textContent = 'Total FM: ' + +(tM + pM).toFixed(2) + ' | PM: ' + +(tP + pP).toFixed(2);
        }

        function hydrateBox(box, s) {
            if (!box || !s) return;
            var setVal = function(sel, v) {
                var el = box.querySelector(sel);
                if (el && v !== undefined && v !== null) el.value = v;
            };
            var cbT = box.querySelector('.js-has-theory-cb');
            var cbP = box.querySelector('.js-has-practical-cb');
            var cbIF = box.querySelector('.js-use-if-cb');
            if (cbT) cbT.checked = !!s.has_theory;
            if (cbP) cbP.checked = !!s.has_practical;
            if (cbIF) cbIF.checked = !!s.use_internal_final;

            setVal('.js-t-max', s.has_theory ? s.theory_max : 75);
            setVal('.js-t-pass', s.has_theory ? s.theory_pass : 27);
            setVal('.js-p-max', s.has_practical ? s.practical_max : 25);
            setVal('.js-p-pass', s.has_practical ? s.practical_pass : 10);

            var useIF = !!s.use_internal_final;
            setVal('.js-t-int-max', useIF ? s.theory_internal_max : 20);
            setVal('.js-t-int-pass', useIF ? s.theory_internal_pass : 8);
            setVal('.js-t-fin-max', useIF ? s.theory_final_max : 80);
            setVal('.js-t-fin-pass', useIF ? s.theory_final_pass : 32);

            setVal('.js-p-int-max', (useIF && s.has_practical) ? s.practical_internal_max : 30);
            setVal('.js-p-int-pass', (useIF && s.has_practical) ? s.practical_internal_pass : 15);
            setVal('.js-p-fin-max', (useIF && s.has_practical) ? s.practical_final_max : 20);
            setVal('.js-p-fin-pass', (useIF && s.has_practical) ? s.practical_final_pass : 10);
            if (s.credit_hour !== undefined) setVal('.js-credit-hour', s.credit_hour);

            refreshSchemeBox(box);
        }

        window.SmsSubjectScheme = { refreshBox: refreshSchemeBox, hydrateBox: hydrateBox };

        document.addEventListener('change', function(e) {
            if (e.target && (
                e.target.classList.contains('js-has-theory-cb')
                || e.target.classList.contains('js-has-practical-cb')
                || e.target.classList.contains('js-use-if-cb')
                || e.target.classList.contains('js-scheme-input')
            )) {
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

        document.addEventListener('click', function(e) {
            var btn = e.target && e.target.closest('.js-clear-final-btn');
            if (!btn) return;
            var box = btn.closest('.js-subject-scheme-box');
            if (!box) return;
            var prefix = btn.getAttribute('data-target') === 'p' ? '.js-p-fin-' : '.js-t-fin-';
            var fMax = box.querySelector(prefix + 'max');
            var fPass = box.querySelector(prefix + 'pass');
            if (fMax) fMax.value = 0;
            if (fPass) fPass.value = 0;
            refreshSchemeBox(box);
        });

        function initAll() {
            var boxes = document.querySelectorAll('.js-subject-scheme-box');
            for (var i = 0; i < boxes.length; i++) {
                refreshSchemeBox(boxes[i]);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    })();
</script>
@endonce
