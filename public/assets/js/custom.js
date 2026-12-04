function smsCustomBoot() {
    if (document.body && document.body.dataset.smsCustomBooted === '1') return;
    if (document.body) document.body.dataset.smsCustomBooted = '1';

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

    // Desktop Sidebar Hover: expand sub-options on hover in both normal and minimized (sidebar-xs) views
    (function initDesktopSidebarHover() {
        var sidebar = document.querySelector('.sidebar-main.sms-sidebar');
        if (!sidebar) return;

        var isDesktop = function() {
            return window.innerWidth >= 768;
        };
        var isMini = function() {
            return document.body.classList.contains('sidebar-xs') && !document.body.classList.contains('sidebar-mobile-main');
        };

        // 1. Expanded Desktop View: hover shows sub-options cleanly
        var submenuItems = sidebar.querySelectorAll('.nav-item-submenu');
        submenuItems.forEach(function(item) {
            var leaveTimer = null;

            item.addEventListener('mouseenter', function() {
                if (!isDesktop() || isMini()) return;
                clearTimeout(leaveTimer);
                if (!item.classList.contains('nav-item-open')) {
                    item.classList.add('sms-hover-open');
                    var sub = item.querySelector(':scope > .nav-group-sub');
                    if (sub) sub.style.display = 'block';
                }
            });

            item.addEventListener('mouseleave', function() {
                if (!isDesktop() || isMini()) return;
                leaveTimer = setTimeout(function() {
                    item.classList.remove('sms-hover-open');
                    if (!item.classList.contains('nav-item-open')) {
                        var sub = item.querySelector(':scope > .nav-group-sub');
                        if (sub) sub.style.display = '';
                    }
                }, 120);
            });
        });

        // 2. Minimized Desktop View (sidebar-xs): floating fixed flyout showing sub-options on hover
        var flyout = null;
        var flyoutHideTimer = null;

        var removeFlyout = function() {
            if (flyout && flyout.parentNode) {
                flyout.parentNode.removeChild(flyout);
            }
            flyout = null;
        };

        var scheduleHideFlyout = function() {
            clearTimeout(flyoutHideTimer);
            flyoutHideTimer = setTimeout(removeFlyout, 160);
        };

        var appendSubItems = function(ul, targetList, nested) {
            var children = ul.children;
            for (var i = 0; i < children.length; i++) {
                var childLi = children[i];
                if (childLi.style.display === 'none') continue;
                var link = childLi.querySelector(':scope > a.nav-link');
                var nestedUl = childLi.querySelector(':scope > .nav-group-sub');
                if (nestedUl) {
                    var grp = document.createElement('li');
                    grp.className = 'sms-mini-flyout-group-label';
                    grp.textContent = link ? link.textContent.trim() : '';
                    targetList.appendChild(grp);
                    appendSubItems(nestedUl, targetList, true);
                } else if (link) {
                    var li = document.createElement('li');
                    var a = document.createElement('a');
                    a.className = 'sms-mini-flyout-link' + (nested ? ' is-nested' : '') + (link.classList.contains('active') ? ' active' : '');
                    a.href = link.getAttribute('href') || '#';
                    a.textContent = link.textContent.trim();
                    li.appendChild(a);
                    targetList.appendChild(li);
                }
            }
        };

        var showFlyoutForItem = function(item) {
            clearTimeout(flyoutHideTimer);
            removeFlyout();

            var topLink = item.querySelector(':scope > a.nav-link');
            var subUl = item.querySelector(':scope > .nav-group-sub');
            if (!topLink) return;

            var rect = item.getBoundingClientRect();
            var sidebarRect = sidebar.getBoundingClientRect();
            var el = document.createElement('div');
            el.className = 'sms-mini-flyout';
            el.style.left = Math.round(sidebarRect.right) + 'px';

            var labelSpan = topLink.querySelector('span');
            var titleText = (subUl && subUl.getAttribute('data-submenu-title')) || (labelSpan ? labelSpan.textContent.trim() : topLink.textContent.trim());

            if (subUl) {
                var titleDiv = document.createElement('div');
                titleDiv.className = 'sms-mini-flyout-title';
                titleDiv.textContent = titleText;
                el.appendChild(titleDiv);

                var list = document.createElement('ul');
                list.className = 'sms-mini-flyout-list';
                appendSubItems(subUl, list, false);
                el.appendChild(list);
            } else {
                var single = document.createElement('div');
                single.className = 'sms-mini-flyout-single';
                single.textContent = titleText;
                el.appendChild(single);
            }

            el.style.top = Math.max(64, Math.round(rect.top)) + 'px';
            document.body.appendChild(el);

            // Clamp bottom inside viewport
            var fRect = el.getBoundingClientRect();
            var overflowBottom = fRect.bottom - (window.innerHeight - 12);
            if (overflowBottom > 0) {
                el.style.top = Math.max(64, Math.round(rect.top - overflowBottom)) + 'px';
            }

            el.addEventListener('mouseenter', function() {
                clearTimeout(flyoutHideTimer);
            });
            el.addEventListener('mouseleave', scheduleHideFlyout);

            flyout = el;
        };

        var topItems = sidebar.querySelectorAll('.nav-sidebar > .nav-item');
        topItems.forEach(function(item) {
            item.addEventListener('mouseenter', function() {
                if (!isDesktop() || !isMini()) return;
                showFlyoutForItem(item);
            });
            item.addEventListener('mouseleave', function() {
                if (!isDesktop() || !isMini()) return;
                scheduleHideFlyout();
            });
        });

        // Clean up flyout on sidebar toggle or resize
        document.addEventListener('click', function(e) {
            if (e.target && e.target.closest('.sidebar-main-toggle')) {
                removeFlyout();
                sidebar.querySelectorAll('.sms-hover-open').forEach(function(el) {
                    el.classList.remove('sms-hover-open');
                    var sub = el.querySelector(':scope > .nav-group-sub');
                    if (sub) sub.style.display = '';
                });
            }
        });
        window.addEventListener('resize', removeFlyout);
        sidebar.dataset.hoverInit = '1';
    })();

}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', smsCustomBoot);
} else {
    smsCustomBoot();
}
