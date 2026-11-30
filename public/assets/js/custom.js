document.addEventListener('DOMContentLoaded', function() {

    if (typeof $ !== 'undefined' && $.fn && $.fn.datepicker) {
        $('.date-pick').datepicker();
    }

    // Subtle top progress bar on navigation & form submit
    var dohertyBar = document.createElement('div');
    dohertyBar.id = 'sms-doherty-bar';
    document.body.appendChild(dohertyBar);

    var triggerDohertyBar = function() {
        dohertyBar.classList.add('active');
    };

    document.addEventListener('click', function(e) {
        var link = e.target.closest('a[href]');
        if (!link) return;
        var href = link.getAttribute('href') || '';
        if (
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.getAttribute('target') === '_blank' ||
            link.hasAttribute('download') ||
            link.dataset.toggle ||
            e.metaKey || e.ctrlKey || e.shiftKey
        ) {
            return;
        }
        triggerDohertyBar();
    });

    // Prevent accidental duplicate submit during standard form submissions
    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || form.dataset.noLoading === 'true' || form.getAttribute('target') === '_blank') {
            return;
        }
        setTimeout(function() {
            if (e.defaultPrevented) {
                return;
            }
            triggerDohertyBar();
            var submitBtn = form.querySelector('button[type="submit"]:not(:disabled), input[type="submit"]:not(:disabled)');
            if (submitBtn && !submitBtn.classList.contains('sms-btn-loading')) {
                submitBtn.classList.add('sms-btn-loading');
            }
        }, 0);
    });

    // Reset loading states & progress bar if restored from browser back-forward cache
    window.addEventListener('pageshow', function() {
        dohertyBar.classList.remove('active');
        document.querySelectorAll('.sms-btn-loading').forEach(function(btn) {
            btn.classList.remove('sms-btn-loading');
        });
    });

    // Auto-dismiss success flash alerts after 6s (paused on hover)
    document.querySelectorAll('.alert-success.alert-dismissible').forEach(function(alertEl) {
        if (alertEl.querySelector('code.user-select-all')) {
            return;
        }
        var timer = null;
        var startDismissTimer = function() {
            timer = setTimeout(function() {
                if (typeof $ !== 'undefined' && $(alertEl).alert) {
                    $(alertEl).alert('close');
                } else {
                    alertEl.remove();
                }
            }, 6000);
        };
        startDismissTimer();
        alertEl.addEventListener('mouseenter', function() { clearTimeout(timer); });
        alertEl.addEventListener('mouseleave', startDismissTimer);
    });

    // Prevent DataTable / .table-responsive containers from clipping action dropdown menus
    if (typeof $ !== 'undefined') {
        $(document).on('show.bs.dropdown', '.table-responsive .dropdown, .dataTables_wrapper .dropdown', function() {
            var $toggle = $(this).find('[data-toggle="dropdown"]');
            if ($toggle.length && !$toggle.attr('data-boundary')) {
                $toggle.attr('data-boundary', 'window');
            }
        });
    }

});
