/**
 * SCOLYVEN Mobile-Only Optical Liquid Glass & Touch Selector Engine
 * - Desktop (>= 992px / >= 768px for controls): Zero blur, zero refraction, zero overhead.
 * - Mobile: Toroidal optical lens displacement map, interactive sliding magnify capsule,
 *   pointer glare tracking, chromatic edge bloom, and Liquid Glass bottom option picker sheet.
 */
(function (window, document) {
  'use strict';

  var isMobileGlassViewport = function () {
    return window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches;
  };

  var isCompactMobileViewport = function () {
    return window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches;
  };

  var prefersReducedMotion = function () {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  };

  /**
   * Generate a smooth rounded-capsule optical bevel normal map as a PNG data URI
   * so SVG feDisplacementMap refracts and magnifies background pixels smoothly
   * around glass borders instead of noisy fractal static.
   */
  function buildToroidalLensDataUrl(width, height, bezelRatio) {
    try {
      var canvas = document.createElement('canvas');
      canvas.width = width;
      canvas.height = height;
      var ctx = canvas.getContext('2d');
      if (!ctx) return null;

      var imgData = ctx.createImageData(width, height);
      var data = imgData.data;
      var cx = width * 0.5;
      var cy = height * 0.5;
      var rx = cx;
      var ry = cy;
      var cornerR = Math.min(rx, ry);

      for (var y = 0; y < height; y++) {
        for (var x = 0; x < width; x++) {
          var idx = (y * width + x) * 4;
          // Signed normalized distance inside pill capsule
          var dx = (x - cx);
          var dy = (y - cy);
          var innerW = Math.max(1, rx - cornerR);
          var qx = Math.max(0, Math.abs(dx) - innerW);
          var qy = Math.abs(dy);
          var distToCenterArc = Math.hypot(qx, qy);
          var edgeNormDist = 1 - Math.min(1, distToCenterArc / cornerR);

          var nx = 0;
          var ny = 0;
          if (edgeNormDist < bezelRatio) {
            // Smooth optical dome curve along curved glass perimeter
            var t = (bezelRatio - edgeNormDist) / bezelRatio;
            var bend = Math.sin(t * Math.PI * 0.5);
            var len = Math.max(1, distToCenterArc);
            nx = (qx === 0 ? 0 : Math.sign(dx) * (qx / len)) * bend;
            ny = (qy / len) * bend;
          } else {
            // Subtle center convex magnification outward
            nx = (dx / rx) * 0.14;
            ny = (dy / ry) * 0.14;
          }

          data[idx] = Math.round(128 + nx * 127);
          data[idx + 1] = Math.round(128 + ny * 127);
          data[idx + 2] = 128;
          data[idx + 3] = 255;
        }
      }
      ctx.putImageData(imgData, 0, 0);
      return canvas.toDataURL('image/png');
    } catch (e) {
      return null;
    }
  }

  function applyOpticalRefractionMaps() {
    if (prefersReducedMotion()) return;
    var dockImg = document.getElementById('sms-glass-refraction-map');
    if (dockImg && !dockImg.getAttribute('data-baked')) {
      var dockUrl = buildToroidalLensDataUrl(240, 72, 0.36);
      if (dockUrl) {
        dockImg.setAttribute('href', dockUrl);
        dockImg.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', dockUrl);
        dockImg.setAttribute('data-baked', '1');
      }
    }
    var pillImg = document.getElementById('sms-glass-pill-refraction-map');
    if (pillImg && !pillImg.getAttribute('data-baked')) {
      var pillUrl = buildToroidalLensDataUrl(120, 64, 0.44);
      if (pillUrl) {
        pillImg.setAttribute('href', pillUrl);
        pillImg.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', pillUrl);
        pillImg.setAttribute('data-baked', '1');
      }
    }
  }

  /**
   * Wire an interactive sliding optical Liquid Glass lens pill across any mobile dock
   */
  function initDockInteractiveLens(dockEl, trackSelector, itemSelector) {
    if (!dockEl || dockEl.dataset.liquidGlassBound === '1') return;
    var track = dockEl.querySelector(trackSelector);
    if (!track) return;
    dockEl.dataset.liquidGlassBound = '1';

    var lens = document.createElement('div');
    lens.className = 'sms-glass-lens-cursor';
    lens.setAttribute('aria-hidden', 'true');
    track.insertBefore(lens, track.firstChild);

    var getItems = function () {
      return Array.prototype.slice.call(track.querySelectorAll(itemSelector));
    };

    var setLensToRect = function (rect, trackRect, glareX, glareY) {
      if (!rect || rect.width === 0) return;
      var left = rect.left - trackRect.left;
      var top = rect.top - trackRect.top;
      lens.style.width = rect.width + 'px';
      lens.style.height = rect.height + 'px';
      lens.style.transform = 'translate3d(' + Math.round(left) + 'px, ' + Math.round(top) + 'px, 0)';
      lens.style.opacity = '1';
      if (typeof glareX === 'number' && typeof glareY === 'number') {
        dockEl.style.setProperty('--lg-gx', glareX.toFixed(1) + '%');
        dockEl.style.setProperty('--lg-gy', glareY.toFixed(1) + '%');
      }
    };

    var settleToActive = function () {
      if (!isMobileGlassViewport()) return;
      var items = getItems();
      items.forEach(function (it) { it.classList.remove('is-glass-magnified'); });
      var activeItem = items.find(function (it) {
        return it.classList.contains('active') || (it.closest('li') && it.closest('li').querySelector('.active') === it);
      }) || items[0];
      if (!activeItem) return;
      var trackRect = track.getBoundingClientRect();
      var itemRect = activeItem.getBoundingClientRect();
      setLensToRect(itemRect, trackRect, 50, 18);
    };

    var highlightUnderPoint = function (clientX, clientY) {
      var items = getItems();
      var trackRect = track.getBoundingClientRect();
      if (trackRect.width <= 0) return null;

      var relX = ((clientX - trackRect.left) / trackRect.width) * 100;
      var relY = ((clientY - trackRect.top) / trackRect.height) * 100;

      var closest = null;
      var minDist = Infinity;
      items.forEach(function (it) {
        var r = it.getBoundingClientRect();
        var center = r.left + r.width * 0.5;
        var d = Math.abs(clientX - center);
        if (d < minDist) {
          minDist = d;
          closest = it;
        }
        it.classList.remove('is-glass-magnified');
      });

      if (closest) {
        closest.classList.add('is-glass-magnified');
        var targetRect = closest.getBoundingClientRect();
        // Blend smoothly between direct finger position and nearest item snap
        var itemCenterX = targetRect.left + targetRect.width * 0.5;
        var followLeft = Math.max(4, Math.min(trackRect.width - targetRect.width - 4,
          (clientX - trackRect.left) - targetRect.width * 0.5));
        var snapLeft = targetRect.left - trackRect.left;
        var blendedLeft = followLeft * 0.45 + snapLeft * 0.55;

        lens.style.width = targetRect.width + 'px';
        lens.style.height = targetRect.height + 'px';
        lens.style.transform = 'translate3d(' + blendedLeft.toFixed(1) + 'px, ' + Math.round(targetRect.top - trackRect.top) + 'px, 0)';
        lens.style.opacity = '1';
      }

      dockEl.style.setProperty('--lg-gx', Math.max(0, Math.min(100, relX)).toFixed(1) + '%');
      dockEl.style.setProperty('--lg-gy', Math.max(0, Math.min(100, relY)).toFixed(1) + '%');
      return closest;
    };

    var isScrubbing = false;
    var activePointerTarget = null;

    var startInteraction = function (clientX, clientY) {
      if (!isMobileGlassViewport() || prefersReducedMotion()) return;
      isScrubbing = true;
      dockEl.classList.add('is-glass-interacting');
      activePointerTarget = highlightUnderPoint(clientX, clientY);
    };

    var moveInteraction = function (clientX, clientY) {
      if (!isScrubbing || !isMobileGlassViewport()) return;
      activePointerTarget = highlightUnderPoint(clientX, clientY);
    };

    var endInteraction = function () {
      if (!isScrubbing) return;
      isScrubbing = false;
      dockEl.classList.remove('is-glass-interacting');
      setTimeout(settleToActive, 90);
    };

    dockEl.addEventListener('dragstart', function (e) {
      e.preventDefault();
    });

    dockEl.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && !isMobileGlassViewport()) return;
      startInteraction(e.clientX, e.clientY);
    }, { passive: true });

    dockEl.addEventListener('pointermove', function (e) {
      moveInteraction(e.clientX, e.clientY);
    }, { passive: true });

    window.addEventListener('pointerup', endInteraction, { passive: true });
    window.addEventListener('pointercancel', endInteraction, { passive: true });

    dockEl.addEventListener('touchstart', function (e) {
      if (!e.touches || !e.touches[0]) return;
      startInteraction(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });

    dockEl.addEventListener('touchmove', function (e) {
      if (!e.touches || !e.touches[0]) return;
      moveInteraction(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });

    dockEl.addEventListener('touchend', endInteraction, { passive: true });
    window.addEventListener('resize', settleToActive, { passive: true });
    setTimeout(settleToActive, 60);
  }

  /**
   * Mobile Sticky Navbar Scroll Sheen (mobile only)
   */
  function initMobileNavbarGlassScroll() {
    var updateScrollState = function () {
      if (isMobileGlassViewport() && window.scrollY > 10) {
        document.body.classList.add('sms-mobile-scrolled');
      } else {
        document.body.classList.remove('sms-mobile-scrolled');
      }
    };
    window.addEventListener('scroll', updateScrollState, { passive: true });
    window.addEventListener('resize', updateScrollState, { passive: true });
    updateScrollState();
  }

  /**
   * Mobile-Only Liquid Glass Bottom Sheet Picker for <select> Controls
   * Leaves desktop <select> / Select2 untouched while offering touch-friendly
   * separated selection sheets on mobile (< 768px).
   */
  var sheetBackdrop = null;
  var sheetPanel = null;
  var activeReturnFocus = null;

  function ensureMobileSheet() {
    if (sheetBackdrop) return;
    sheetBackdrop = document.createElement('div');
    sheetBackdrop.className = 'sms-glass-sheet-backdrop';
    sheetBackdrop.setAttribute('hidden', 'hidden');

    sheetPanel = document.createElement('div');
    sheetPanel.className = 'sms-glass-sheet';
    sheetPanel.setAttribute('role', 'dialog');
    sheetPanel.setAttribute('aria-modal', 'true');
    sheetPanel.innerHTML =
      '<div class="sms-glass-sheet-handle" aria-hidden="true"></div>' +
      '<div class="sms-glass-sheet-head">' +
        '<h5 class="sms-glass-sheet-title mb-0"></h5>' +
        '<button type="button" class="sms-glass-sheet-close" aria-label="Close"><i class="lucide icon-x"></i></button>' +
      '</div>' +
      '<div class="sms-glass-sheet-search-wrap" style="display:none;">' +
        '<input type="search" class="sms-glass-sheet-search" placeholder="Filter options..." autocomplete="off">' +
      '</div>' +
      '<div class="sms-glass-sheet-list"></div>';

    sheetBackdrop.appendChild(sheetPanel);
    document.body.appendChild(sheetBackdrop);

    var closeBtn = sheetPanel.querySelector('.sms-glass-sheet-close');
    closeBtn.addEventListener('click', closeMobileSheet);
    sheetBackdrop.addEventListener('click', function (e) {
      if (e.target === sheetBackdrop) closeMobileSheet();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sheetBackdrop && !sheetBackdrop.hasAttribute('hidden')) {
        closeMobileSheet();
      }
    });
  }

  function closeMobileSheet() {
    if (!sheetBackdrop) return;
    sheetBackdrop.classList.remove('is-open');
    document.body.classList.remove('sms-sheet-open');
    setTimeout(function () {
      if (sheetBackdrop && !sheetBackdrop.classList.contains('is-open')) {
        sheetBackdrop.setAttribute('hidden', 'hidden');
      }
      if (activeReturnFocus && typeof activeReturnFocus.focus === 'function') {
        activeReturnFocus.focus();
      }
      activeReturnFocus = null;
    }, 95);
  }

  function openMobileSelectSheet(selectEl, titleText, triggerBtn) {
    if (!selectEl) return;
    ensureMobileSheet();
    activeReturnFocus = triggerBtn || selectEl;

    var titleEl = sheetPanel.querySelector('.sms-glass-sheet-title');
    var listEl = sheetPanel.querySelector('.sms-glass-sheet-list');
    var searchWrap = sheetPanel.querySelector('.sms-glass-sheet-search-wrap');
    var searchInput = sheetPanel.querySelector('.sms-glass-sheet-search');

    titleEl.textContent = titleText || selectEl.getAttribute('aria-label') || 'Select Option';
    listEl.innerHTML = '';

    var options = Array.prototype.slice.call(selectEl.options || []);
    searchWrap.style.display = options.length > 8 ? 'block' : 'none';
    searchInput.value = '';

    var renderRows = function (filterText) {
      listEl.innerHTML = '';
      var q = (filterText || '').trim().toLowerCase();
      options.forEach(function (opt) {
        if (q && opt.text.toLowerCase().indexOf(q) === -1) return;
        var row = document.createElement('button');
        row.type = 'button';
        row.className = 'sms-glass-sheet-option' + (opt.value === selectEl.value ? ' is-selected' : '');
        if (opt.disabled) row.disabled = true;

        var lbl = document.createElement('span');
        lbl.className = 'sms-glass-sheet-opt-label';
        lbl.textContent = opt.text;
        row.appendChild(lbl);

        if (opt.value === selectEl.value) {
          var check = document.createElement('i');
          check.className = 'lucide icon-check sms-glass-sheet-check';
          check.setAttribute('aria-hidden', 'true');
          row.appendChild(check);
        }

        row.addEventListener('click', function () {
          selectEl.value = opt.value;
          selectEl.dispatchEvent(new Event('change', { bubbles: true }));
          if (window.jQuery) {
            window.jQuery(selectEl).trigger('change');
          }
          if (triggerBtn) {
            var valSpan = triggerBtn.querySelector('.sms-mobile-picker-value');
            if (valSpan) valSpan.textContent = opt.text;
          }
          closeMobileSheet();
        });

        listEl.appendChild(row);
      });
    };

    searchInput.oninput = function () {
      renderRows(searchInput.value);
    };
    renderRows('');

    sheetBackdrop.removeAttribute('hidden');
    document.body.classList.add('sms-sheet-open');
    requestAnimationFrame(function () {
      sheetBackdrop.classList.add('is-open');
      var sel = listEl.querySelector('.is-selected');
      if (sel && typeof sel.scrollIntoView === 'function') {
        sel.scrollIntoView({ block: 'center' });
      }
    });
  }

  /**
   * Separate responsive mobile trigger synced to a real underlying <select>
   */
  function syncTriggerLabel(selectEl, triggerBtn) {
    if (!selectEl || !triggerBtn) return;
    var selectedOpt = selectEl.options[selectEl.selectedIndex];
    var valSpan = triggerBtn.querySelector('.sms-mobile-picker-value');
    if (valSpan) {
      valSpan.textContent = selectedOpt ? selectedOpt.text : '';
    }
  }

  function enhanceSelectWithMobileTrigger(selectEl, options) {
    if (!selectEl || selectEl.dataset.mobilePickerAttached === '1') return null;
    options = options || {};
    selectEl.dataset.mobilePickerAttached = '1';

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'sms-mobile-picker-trigger d-md-none ' + (options.buttonClass || '');
    btn.setAttribute('aria-label', options.title || selectEl.getAttribute('aria-label') || 'Choose option');

    var labelPrefix = options.prefixLabel
      ? '<span class="sms-mobile-picker-prefix">' + options.prefixLabel + '</span>'
      : '';
    btn.innerHTML =
      '<span class="sms-mobile-picker-text">' + labelPrefix + '<span class="sms-mobile-picker-value"></span></span>' +
      '<i class="lucide icon-chevron-down sms-mobile-picker-arrow" aria-hidden="true"></i>';

    syncTriggerLabel(selectEl, btn);

    selectEl.classList.add('sms-select-desktop-only');
    if (selectEl.nextSibling) {
      selectEl.parentNode.insertBefore(btn, selectEl.nextSibling);
    } else {
      selectEl.parentNode.appendChild(btn);
    }

    selectEl.addEventListener('change', function () {
      syncTriggerLabel(selectEl, btn);
    });

    btn.addEventListener('click', function () {
      openMobileSelectSheet(selectEl, options.title || 'Select Option', btn);
    });

    return btn;
  }

  function autoEnhanceDataTableLengthSelects() {
    document.querySelectorAll('.dataTables_length select').forEach(function (sel) {
      if (sel.dataset.mobilePickerAttached === '1') return;
      enhanceSelectWithMobileTrigger(sel, {
        title: 'Rows per page',
        prefixLabel: '',
        buttonClass: 'sms-mobile-picker-compact'
      });
    });
  }

  window.SmsMobilePicker = {
    open: openMobileSelectSheet,
    close: closeMobileSheet,
    enhanceSelect: enhanceSelectWithMobileTrigger,
    syncLabel: syncTriggerLabel
  };

  var mobileBooted = false;

  function bootMobileOnlyFeatures() {
    if (!isMobileGlassViewport() || mobileBooted) return;
    mobileBooted = true;

    applyOpticalRefractionMaps();
    document.querySelectorAll('.sms-mobile-dock').forEach(function (dock) {
      initDockInteractiveLens(dock, '.sms-mobile-dock-inner', '.sms-dock-item');
    });
    document.querySelectorAll('.mobile-bottom-dock').forEach(function (dock) {
      initDockInteractiveLens(dock, '.dock-items', 'a');
    });

    // Attach mobile-only bottom picker triggers for page filter selects & DataTables length
    document.querySelectorAll('select[data-mobile-sheet]').forEach(function (sel) {
      enhanceSelectWithMobileTrigger(sel, {
        title: sel.getAttribute('data-mobile-sheet-title') || sel.getAttribute('aria-label') || 'Select Option',
        prefixLabel: sel.getAttribute('data-mobile-sheet-prefix') || ''
      });
    });

    setTimeout(autoEnhanceDataTableLengthSelects, 250);
    if (window.jQuery) {
      window.jQuery(document).on('init.dt', function () {
        if (isMobileGlassViewport()) {
          autoEnhanceDataTableLengthSelects();
        }
      });
    }
  }

  function boot() {
    initMobileNavbarGlassScroll();
    bootMobileOnlyFeatures();
    window.addEventListener('resize', bootMobileOnlyFeatures, { passive: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window, document);
