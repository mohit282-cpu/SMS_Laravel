<script>

    function getLGA(state_id){
        var url = '{{ route('get_lga', [':id']) }}';
        url = url.replace(':id', state_id);
        var lga = $('#lga_id');

        $.ajax({
            dataType: 'json',
            url: url,
            success: function (resp) {
                //console.log(resp);
                lga.empty();
                $.each(resp, function (i, data) {
                    lga.append($('<option>', {
                        value: data.id,
                        text: data.name
                    }));
                });

            }
        })
    }

    function getClassSections(class_id, destination){
        var url = '{{ route('get_class_sections', [':id']) }}';
        url = url.replace(':id', class_id);
        var section = destination ? $(destination) : $('#section_id');

        $.ajax({
            dataType: 'json',
            url: url,
            success: function (resp) {
                //console.log(resp);
                section.empty();
                $.each(resp, function (i, data) {
                    section.append($('<option>', {
                        value: data.id,
                        text: data.name
                    }));
                });
                section.trigger('change');

            }
        })
    }

    function getClassSubjects(class_id){
        var url = '{{ route('get_class_subjects', [':id']) }}';
        url = url.replace(':id', class_id);
        var section = $('#section_id');
        var subject = $('#subject_id');

        $.ajax({
            dataType: 'json',
            url: url,
            success: function (resp) {
                console.log(resp);
                section.empty();
                subject.empty();
                $.each(resp.sections, function (i, data) {
                    section.append($('<option>', {
                        value: data.id,
                        text: data.name
                    }));
                });
                $.each(resp.subjects, function (i, data) {
                    subject.append($('<option>', {
                        value: data.id,
                        text: data.name
                    }));
                });

            }
        })
    }


    {{--Notifications--}}

    @if (session('pop_error'))
    pop({msg : '{{ session('pop_error') }}', type : 'error'});
    @endif

    @if (session('pop_warning'))
    pop({msg : '{{ session('pop_warning') }}', type : 'warning'});
    @endif

 @if (session('pop_success'))
    pop({msg : '{{ session('pop_success') }}', type : 'success', title: 'GREAT!!'});
    @endif

    @if (session('flash_info'))
      flash({msg : '{{ session('flash_info') }}', type : 'info'});
    @endif

    @if (session('flash_success'))
      flash({msg : '{{ session('flash_success') }}', type : 'success'});
    @endif

    @if (session('flash_warning'))
      flash({msg : '{{ session('flash_warning') }}', type : 'warning'});
    @endif

     @if (session('flash_error') || session('flash_danger'))
      flash({msg : '{{ session('flash_error') ?: session('flash_danger') }}', type : 'danger'});
    @endif

    {{--End Notifications--}}

    function pop(data){
        swal({
            title: data.title ? data.title : 'Oops...',
            text: data.msg,
            icon: data.type
        });
    }

    function flash(data){
        new PNotify({
            text: data.msg,
            type: data.type,
            hide : data.type !== "danger"
        });
    }

    function confirmDelete(id) {
        swal({
            title: "Are you sure?",
            text: "Once deleted, you will not be able to recover this item!",
            icon: "warning",
            buttons: true,
            dangerMode: true
        }).then(function(willDelete){
            if (willDelete) {
             $('form#item-delete-'+id).submit();
            }
        });
    }

    function confirmReset(id) {
        swal({
            title: "Are you sure?",
            text: "This will reset this item to default state",
            icon: "warning",
            buttons: true,
            dangerMode: true
        }).then(function(willDelete){
            if (willDelete) {
             $('form#item-reset-'+id).submit();
            }
        });
    }

    $('form#ajax-reg').not('.ajax-store').on('submit', function(ev){
        ev.preventDefault();
        submitForm($(this), 'store');
    });

    $('form.ajax-pay').on('submit', function(ev){
        ev.preventDefault();
        var form = $(this);
        var btn = form.find('button[type=submit]');
        disableBtn(btn);

        var form_id = form.attr('id');
        var td_amt = $('td#amt-' + form_id);
        var td_amt_paid = $('td#amt_paid-' + form_id);
        var td_bal = $('td#bal-' + form_id);
        var input = $('#val-' + form_id);

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: new FormData(form[0]),
            cache: false,
            contentType: false,
            processData: false,
            success: function (resp) {
                enableBtn(btn);
                if (resp && resp.ok === true) {
                    var amt = parseFloat(td_amt.data('amount')) || 0;
                    var paidBefore = parseFloat(td_amt_paid.data('amount')) || 0;
                    var paidNow = parseFloat(input.val()) || 0;
                    var balBefore = parseFloat(td_bal.text()) || amt;
                    var paidAfter = Math.round((paidBefore + paidNow) * 100) / 100;
                    var balAfter = Math.max(0, Math.round((balBefore - paidNow) * 100) / 100);

                    td_bal.text(balAfter.toFixed(2));
                    td_amt_paid.text(paidAfter.toFixed(2)).data('amount', paidAfter.toFixed(2));
                    input.attr('max', balAfter.toFixed(2)).val('');
                    if (balAfter <= 0.001) {
                        $('#' + form_id).fadeOut(90, function() { $(this).remove(); });
                    }
                    flash({msg: resp.msg, type: 'success'});
                    if (!form.data('no-reload') && form.data('reload') !== 'none') {
                        setTimeout(function () { window.location.reload(); }, 600);
                    }
                } else {
                    flash({msg: (resp && resp.msg) ? resp.msg : 'Payment failed.', type: 'danger'});
                }
            },
            error: function (xhr) {
                enableBtn(btn);
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Payment request failed.';
                flash({msg: msg, type: 'danger'});
            }
        });
    });

    $('form.ajax-store').on('submit', function(ev){
        ev.preventDefault();
        submitForm($(this), 'store');
    });

    $('form.ajax-update').on('submit', function(ev){
        ev.preventDefault();
        submitForm($(this));
    });

    $('.download-receipt').on('click', function(ev){
        ev.preventDefault();
        $.get($(this).attr('href'));
        flash({msg : '{{ 'Download in Progress' }}', type : 'info'});
    });

    function reloadDiv(div){
        if (div === 'page') {
            window.location.reload();
            return;
        }
        var url = window.location.href;
        url = url + ' '+ div;
        $(div).load( url );
    }

    function submitForm(form, formType){
        var btn = form.find('button[type=submit]');
        disableBtn(btn);
        var ajaxOptions = {
            url:form.attr('action'),
            type:'POST',
            cache:false,
            processData:false,
            dataType:'json',
            contentType:false,
            data:new FormData(form[0])
        };
        var req = $.ajax(ajaxOptions);
        req.done(function(resp){
            resp.ok && resp.msg
               ? flash({msg:resp.msg, type:'success'})
               : flash({msg:resp.msg, type:'danger'});
            hideAjaxAlert();
            enableBtn(btn);
            if (resp.ok) {
                formType == 'store' ? clearForm(form) : '';
                var div = form.data('reload');
                if (div === 'none' || form.data('no-reload')) {
                    scrollTo('body');
                    return resp;
                }
                if (div && div !== 'page' && div !== '#page-header' && div !== '#ajax-title') {
                    reloadDiv(div);
                    return resp;
                }
                setTimeout(function () {
                    window.location.reload();
                }, div === 'page' ? 0 : 600);
                return resp;
            }
            scrollTo('body');
            return resp;
        });
        req.fail(function(e){
            if (e.status == 422){
                if (e.responseJSON && e.responseJSON.errors) {
                    displayAjaxErr(e.responseJSON.errors);
                } else if (e.responseJSON && e.responseJSON.msg) {
                    displayAjaxErr([e.responseJSON.msg]);
                }
            } else if (e.status == 403){
                var msg403 = (e.responseJSON && e.responseJSON.msg) ? e.responseJSON.msg : 'You are not authorized to perform this action.';
                displayAjaxErr([msg403]);
            } else if (e.status == 419){
                displayAjaxErr(['Session expired (CSRF mismatch). Please refresh the page and try again.']);
            } else if (e.status == 500){
                displayAjaxErr([e.status + ' ' + e.statusText + ' Please Check for Duplicate entry or Contact School Administrator/IT Personnel']);
            } else if (e.status == 404){
                displayAjaxErr([e.status + ' ' + e.statusText + ' - Requested Resource or Record Not Found']);
            } else {
                var fallbackMsg = (e.responseJSON && (e.responseJSON.message || e.responseJSON.msg))
                    ? (e.responseJSON.message || e.responseJSON.msg)
                    : ('Request failed (' + (e.status || 'Network Error') + '). Please check your inputs and try again.');
                displayAjaxErr([fallbackMsg]);
            }
            enableBtn(btn);
            return e.status;
        });
    }

    function disableBtn(btn){
        var btnText = btn.data('text') ? btn.data('text') : 'Submitting';
        btn.prop('disabled', true).html('<i class="icon-spinner mr-2 spinner"></i>' + btnText);
    }

    function enableBtn(btn){
        var btnText = btn.data('text') ? btn.data('text') : 'Submit Form';
        btn.prop('disabled', false).html(btnText + '<i class="icon-paperplane ml-2"></i>');
    }

    function displayAjaxErr(errors){
        $('#ajax-alert').show().html(' <div class="alert alert-danger border-0 alert-dismissible" id="ajax-msg"><button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>');
        $.each(errors, function(k, v){
            $('#ajax-msg').append('<span><i class="icon-arrow-right5"></i> '+ v +'</span><br/>');
        });
        scrollTo('body');
    }

    function scrollTo(el){
        $('html, body').animate({
            scrollTop:$(el).offset().top
        }, 100);
    }

    function hideAjaxAlert(){
        $('#ajax-alert').hide();
    }

    function clearForm(form){
        form.find('.select, .select-search').val([]).select2({ placeholder: 'Select...'});
        form[0].reset();
    }

    $(document).ready(function() {
        // Native iOS Dismissal: Close mobile navigation drawer when tapping outside or touching scrim
        $(document).on('click touchstart', function(e) {
            if ($('body').hasClass('sidebar-mobile-main')) {
                if (!$(e.target).closest('.sidebar-main, .sidebar-mobile-main-toggle, .sms-mobile-dock, .apple-mobile-dock').length) {
                    $('body').removeClass('sidebar-mobile-main');
                }
            }
        });

        // Uiverse-inspired Tab Select Label & State Sync
        $(document).on('click', '.nav-tabs .dropdown-menu .dropdown-item', function() {
            var selectedText = $(this).text().trim();
            var $dropdown = $(this).closest('.nav-item.dropdown');
            var $toggle = $dropdown.find('.dropdown-toggle');
            if (!$toggle.data('default-text')) {
                var def = $toggle.attr('data-default') || $toggle.text().trim();
                $toggle.data('default-text', def);
            }
            var $textSpan = $toggle.find('.selected-text');
            if ($textSpan.length) {
                $textSpan.text(selectedText);
            } else {
                $toggle.html('<span class="selected-text">' + selectedText + '</span>');
            }
            $toggle.addClass('active');
            $dropdown.find('.dropdown-item').removeClass('active');
            $(this).addClass('active');

            // On mobile, close dropdown smoothly after selection
            if (window.innerWidth < 768) {
                $dropdown.removeClass('show');
                $dropdown.find('.dropdown-menu').removeClass('show');
            }
        });

        // When a non-dropdown tab is clicked, reset the dropdown toggle state to default
        $(document).on('click', '.nav-tabs > .nav-item:not(.dropdown) > .nav-link', function() {
            var $dropdown = $(this).closest('.nav-tabs').find('.nav-item.dropdown');
            var $toggle = $dropdown.find('.dropdown-toggle');
            var defaultText = $toggle.data('default-text') || $toggle.attr('data-default');
            if (defaultText) {
                var $textSpan = $toggle.find('.selected-text');
                if ($textSpan.length) {
                    $textSpan.text(defaultText);
                } else {
                    $toggle.html('<span class="selected-text">' + defaultText + '</span>');
                }
            }
            $toggle.removeClass('active');
            $dropdown.find('.dropdown-item').removeClass('active');
        });

        // Dynamic Liquid Glass Mobile Dock: compress to icons only on interaction/scroll across all pages
        var dockShrinkTimeout;
        var $mobileDock = $('.sms-mobile-dock, .apple-mobile-dock');

        function triggerDockInteraction() {
            if ($mobileDock.length && window.innerWidth < 768) {
                $mobileDock.addClass('dock-shrunk');
                clearTimeout(dockShrinkTimeout);
                dockShrinkTimeout = setTimeout(function() {
                    $mobileDock.removeClass('dock-shrunk');
                }, 1400);
            }
        }

        $(window).on('scroll', triggerDockInteraction);
        $(document).on('scroll touchmove wheel', '.content-wrapper, .content, body', triggerDockInteraction);

        $mobileDock.on('mouseenter touchstart focusin', function() {
            clearTimeout(dockShrinkTimeout);
            $mobileDock.removeClass('dock-shrunk');
        });

        // Nepal Cascading Address Selector (Province -> District -> Local Government -> Ward)
        function resetSelect($el, placeholder) {
            $el.empty().append($('<option>', { value: '', text: placeholder || '' }));
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.trigger('change.select2');
            }
        }

        $(document).on('change', '.sms-nepal-province', function() {
            var $group = $(this).closest('.sms-nepal-address-group');
            var $district = $group.find('.sms-nepal-district');
            var $local = $group.find('.sms-nepal-local');
            var $ward = $group.find('.sms-nepal-ward');
            var provinceId = $(this).val();

            resetSelect($district, '{{ __('Loading...') }}');
            resetSelect($local, $local.data('placeholder') || 'Select Local Government');
            resetSelect($ward, $ward.data('placeholder') || 'Select Ward');

            if (!provinceId) {
                resetSelect($district, $district.data('placeholder') || 'Select District');
                return;
            }

            $.getJSON('{{ route('nepal_locations.districts') }}', { province_id: provinceId }, function(res) {
                resetSelect($district, $district.data('placeholder') || 'Select District');
                var selectedId = String($district.attr('data-selected') || '');
                $.each(res.data || [], function(_, item) {
                    var label = item.name_ne ? (item.name + ' / ' + item.name_ne) : item.name;
                    var $opt = $('<option>', { value: item.id, text: label });
                    if (selectedId && String(item.id) === selectedId) {
                        $opt.prop('selected', true);
                    }
                    $district.append($opt);
                });
                $district.removeAttr('data-selected');
                if ($district.hasClass('select2-hidden-accessible')) {
                    $district.trigger('change.select2');
                }
                if ($district.val()) {
                    $district.trigger('change');
                }
            }).fail(function() {
                resetSelect($district, '{{ __('Failed to load districts') }}');
            });
        });

        $(document).on('change', '.sms-nepal-district', function() {
            var $group = $(this).closest('.sms-nepal-address-group');
            var $local = $group.find('.sms-nepal-local');
            var $ward = $group.find('.sms-nepal-ward');
            var districtId = $(this).val();

            resetSelect($local, '{{ __('Loading...') }}');
            resetSelect($ward, $ward.data('placeholder') || 'Select Ward');

            if (!districtId) {
                resetSelect($local, $local.data('placeholder') || 'Select Local Government');
                return;
            }

            $.getJSON('{{ route('nepal_locations.local_levels') }}', { district_id: districtId }, function(res) {
                resetSelect($local, $local.data('placeholder') || 'Select Local Government');
                var selectedId = String($local.attr('data-selected') || '');
                $.each(res.data || [], function(_, item) {
                    var label = item.name_ne ? (item.name + ' / ' + item.name_ne) : item.name;
                    var $opt = $('<option>', { value: item.id, text: label });
                    if (selectedId && String(item.id) === selectedId) {
                        $opt.prop('selected', true);
                    }
                    $local.append($opt);
                });
                $local.removeAttr('data-selected');
                if ($local.hasClass('select2-hidden-accessible')) {
                    $local.trigger('change.select2');
                }
                if ($local.val()) {
                    $local.trigger('change');
                }
            }).fail(function() {
                resetSelect($local, '{{ __('Failed to load local governments') }}');
            });
        });

        $(document).on('change', '.sms-nepal-local', function() {
            var $group = $(this).closest('.sms-nepal-address-group');
            var $ward = $group.find('.sms-nepal-ward');
            var localLevelId = $(this).val();

            resetSelect($ward, '{{ __('Loading...') }}');

            if (!localLevelId) {
                resetSelect($ward, $ward.data('placeholder') || 'Select Ward');
                return;
            }

            $.getJSON('{{ route('nepal_locations.wards') }}', { local_level_id: localLevelId }, function(res) {
                var items = res.data || [];
                var selectedWard = String($ward.attr('data-selected') || '');
                resetSelect($ward, items.length ? ($ward.data('placeholder') || 'Select Ward') : '{{ __('Ward data unavailable') }}');
                $.each(items, function(_, item) {
                    var wNum = item.ward_number || item.id;
                    var label = item.name_ne ? (item.name + ' / ' + item.name_ne) : (item.name || ('Ward ' + wNum));
                    var $opt = $('<option>', { value: wNum, text: label });
                    if (selectedWard && String(wNum) === selectedWard) {
                        $opt.prop('selected', true);
                    }
                    $ward.append($opt);
                });
                $ward.removeAttr('data-selected');
                if ($ward.hasClass('select2-hidden-accessible')) {
                    $ward.trigger('change.select2');
                }
            }).fail(function() {
                resetSelect($ward, '{{ __('Failed to load wards') }}');
            });
        });

        // Trigger initial cascade if province is preselected (e.g. old() input after validation)
        $('.sms-nepal-province').each(function() {
            if ($(this).val()) {
                $(this).trigger('change');
            }
        });

        // Sidebar Quick Filter
        $('#sms-sidebar-filter').on('input', function() {
            var q = $(this).val().trim().toLowerCase();
            var $nav = $('.sms-sidebar .nav-sidebar');
            if (!q) {
                $nav.find('.nav-item, .sms-sidebar-section-label').show();
                $nav.find('.nav-item-submenu').each(function() {
                    if (!$(this).hasClass('nav-item-open')) {
                        $(this).children('.nav-group-sub').css('display', '');
                    }
                });
                return;
            }
            $nav.find('.sms-sidebar-section-label').hide();
            $nav.children('.nav-item').each(function() {
                var $top = $(this);
                var $sub = $top.children('.nav-group-sub');
                if ($sub.length) {
                    var anyChildMatch = false;
                    $sub.find('.nav-item').each(function() {
                        var $li = $(this);
                        var text = $li.children('a').text().trim().toLowerCase();
                        var match = text.indexOf(q) !== -1;
                        if ($li.children('.nav-group-sub').length) {
                            var deepMatch = false;
                            $li.children('.nav-group-sub').find('.nav-item').each(function() {
                                var m = $(this).text().trim().toLowerCase().indexOf(q) !== -1;
                                $(this).toggle(m);
                                if (m) deepMatch = true;
                            });
                            match = match || deepMatch;
                            $li.children('.nav-group-sub').toggle(deepMatch);
                        }
                        $li.toggle(match);
                        if (match) anyChildMatch = true;
                    });
                    var topMatch = $top.children('a').text().trim().toLowerCase().indexOf(q) !== -1;
                    $top.toggle(anyChildMatch || topMatch);
                    if (anyChildMatch) {
                        $sub.show();
                    }
                } else {
                    var txt = $top.text().trim().toLowerCase();
                    $top.toggle(txt.indexOf(q) !== -1);
                }
            });
        });
    });

    /* =========================
       Universal Smart Search
       ========================= */
    (function(){
        var $searchInput = $('#sms-universal-search');
        if (!$searchInput.length) return;

        var $dropdown = $searchInput.closest('.dropdown');
        var $resultsContainer = $('.sms-search-results');
        var $emptyState = $('.sms-search-empty');
        var $countBadge = $('.sms-search-result-count');
        var $toggle = $('.sms-universal-search-toggle');
        var searchUrl = '{{ route('ajax.search_universal') }}';
        var debounceTimer;
        var currentIndex = -1;
        var resultsData = [];

        function escapeHtml(str) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        }

        function renderResults(results) {
            resultsData = results || [];
            currentIndex = -1;
            $resultsContainer.empty();

            if (resultsData.length === 0) {
                $resultsContainer.hide();
                $emptyState.show();
                $countBadge.addClass('d-none').text('0');
                return;
            }

            $emptyState.hide();
            $resultsContainer.show();
            $countBadge.removeClass('d-none').text(resultsData.length);

            var iconMap = {
                'student': 'icon-user',
                'user': 'icon-user-tie',
                'parent': 'icon-user-tie',
                'class': 'icon-windows2',
                'section': 'icon-fence',
                'book': 'icon-book'
            };

            resultsData.forEach(function(item, index) {
                var iconClass = iconMap[item.type] || 'icon-search4';
                var html =
                    '<a href="' + escapeHtml(item.url || '#') + '" class="dropdown-item sms-search-result-item' + (index === 0 ? ' active' : '') + '" data-index="' + index + '">' +
                    '  <div class="d-flex align-items-center">' +
                    '    <div class="mr-3"><i class="' + escapeHtml(iconClass) + ' text-muted"></i></div>' +
                    '    <div class="flex-grow-1 overflow-hidden">' +
                    '      <div class="font-weight-medium text-dark small">' + escapeHtml(item.title) + '</div>' +
                    '      <div class="text-muted font-size-xs">' + escapeHtml(item.subtitle || '') + '</div>' +
                    '    </div>' +
                    '    <div class="ml-3 font-size-xs text-muted font-weight-semibold">' + escapeHtml(item.type_label || '') + '</div>' +
                    '  </div>' +
                    '</a>';
                $resultsContainer.append(html);
            });
        }

        function performSearch() {
            var q = $searchInput.val().trim();
            if (q.length < 2) {
                $resultsContainer.hide();
                $emptyState.show();
                $countBadge.addClass('d-none').text('0');
                resultsData = [];
                currentIndex = -1;
                return;
            }

            $.ajax({
                url: searchUrl,
                data: { q: q },
                dataType: 'json',
                method: 'GET',
                success: function(resp) {
                    renderResults(resp.results || []);
                },
                error: function() {
                    $resultsContainer.hide();
                    $emptyState.show();
                }
            });
        }

        // Debounced input handler
        $searchInput.on('input', function(){
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(performSearch, 250);
        });

        // Open dropdown on focus
        $searchInput.on('focus', function(){
            if ($searchInput.val().trim().length >= 2) {
                performSearch();
            }
            $dropdown.addClass('show');
        });

        // Keyboard navigation
        $searchInput.on('keydown', function(e){
            var items = $('.sms-search-result-item');
            if (items.length === 0) return;

            if (e.which === 40) { // Down
                e.preventDefault();
                currentIndex = Math.min(currentIndex + 1, items.length - 1);
                setActiveItem(currentIndex);
            } else if (e.which === 38) { // Up
                e.preventDefault();
                currentIndex = Math.max(currentIndex - 1, 0);
                setActiveItem(currentIndex);
            } else if (e.which === 13) { // Enter
                e.preventDefault();
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items.eq(currentIndex)[0].click();
                }
            } else if (e.which === 27) { // Escape
                $dropdown.removeClass('show');
                $searchInput.blur();
            }
        });

        function setActiveItem(index){
            currentIndex = index;
            items = $('.sms-search-result-item');
            items.removeClass('active bg-primary text-white');
            if (index >= 0 && index < items.length) {
                items.eq(index).addClass('active bg-primary text-white');
                // Scroll into view
                var el = items.eq(index)[0];
                var container = $resultsContainer[0];
                var elTop = el.offsetTop;
                var elBottom = elTop + el.offsetHeight;
                var containerTop = container.scrollTop;
                var containerBottom = containerTop + container.offsetHeight;
                if (elTop < containerTop) {
                    container.scrollTop = elTop;
                } else if (elBottom > containerBottom) {
                    container.scrollTop = elBottom - container.offsetHeight;
                }
            }
        }

        // Click outside to close
        $(document).on('click', function(e){
            if (!$dropdown.is(e.target) && $dropdown.has(e.target).length === 0) {
                $dropdown.removeClass('show');
            }
        });

        // Clear link
        $dropdown.find('.dropdown-header a').on('click', function(e){
            e.preventDefault();
            $searchInput.val('');
            $resultsContainer.empty().hide();
            $emptyState.show();
            $countBadge.addClass('d-none').text('0');
            resultsData = [];
            currentIndex = -1;
            $searchInput.focus();
        });
    })();

    /* =========================
       Password Visibility Toggle
       ========================= */
    (function(){
        $(document).on('click', '.sms-password-toggle', function(e){
            e.preventDefault();
            var $btn = $(this);
            var $input = $btn.siblings('input[type="password"], input[type="text"]').first();
            if (!$input.length) return;

            var isHidden = $input.attr('type') === 'password';
            $input.attr('type', isHidden ? 'text' : 'password');
            var $icon = $btn.find('i');
            $icon.attr('class', isHidden ? 'icon-eye-blocked' : 'icon-eye');
            $btn.attr('aria-label', isHidden ? '{{ __('Hide password') }}' : '{{ __('Show password') }}');
            $btn.attr('title', isHidden ? '{{ __('Hide password') }}' : '{{ __('Show password') }}');
        });
    })();

    /* =========================
       Progressive (no-refresh) smart filter helper
       ========================= */
    window.smsAutoFilter = function(formSelector, resultsSelector, filterUrl) {
        var $form = $(formSelector);
        var $results = $(resultsSelector);
        if (!$form.length || !$results.length) {
            return;
        }
        var timer = null;
        var busy = false;

        function doFilter() {
            if (busy) {
                return;
            }
            busy = true;
            $results.addClass('sms-filter-loading');
            var ajaxUrl = filterUrl + (filterUrl.indexOf('?') === -1 ? '?' : '&') + '_ajax=1';
            $.get(ajaxUrl, $form.serialize(), function(resp) {
                busy = false;
                $results.removeClass('sms-filter-loading');
                if (resp && resp.html) {
                    if (window.history && window.history.pushState) {
                        window.history.pushState(null, '', filterUrl + '?' + $form.serialize());
                    }
                    $results.html(resp.html);
                }
            }).fail(function() {
                busy = false;
                $results.removeClass('sms-filter-loading');
            });
        }

        $form.on('change', 'select', function() {
            clearTimeout(timer);
            timer = setTimeout(doFilter, 400);
        });
        $form.on('input', 'input[type="date"], input[type="text"]', function() {
            clearTimeout(timer);
            timer = setTimeout(doFilter, 400);
        });
    };
</script>