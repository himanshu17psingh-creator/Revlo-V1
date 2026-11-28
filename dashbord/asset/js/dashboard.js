/*
====================================================================
 REVLO DASHBOARD — dashboard.js
 v11.0 — Production build

 Architecture
 - Everything lives inside one IIFE (no accidental globals).
 - AppState is the single source of truth. renderDashboard() is a
   pure function of AppState and is safe to call any number of times.

 - Every render section runs inside safely(), so one failing section
   (bad data, missing element) can never stop the others.

 - Static listeners are bound exactly once at boot and read AppState
   at event time, so they stay correct after vehicle switches.
 - sidebar.js owns the vehicle switcher and the mobile drawer
   (hamburger, close, overlay) and fires `revlo:vehicleSwitched`;
   this file re-fetches and re-renders in place. Stale/overlapping
   refreshes are cancelled.

 Removed in v11.0
 - Old vehicle-switch modal code, demo data/fallbacks, unused helpers,
   stale changelogs, and the always-visible gig/shift leftovers.

 Compatibility layer (bottom of file)
 - near-by-fuel.js / fuel-tank.js load after this file and may use
   these former globals: AppState, esc, setText, show, hide, fmtINR,
   formatDate, DEFAULT_UNIT_PRICE. They are re-exported on window.
   Once you have confirmed those scripts don't use them, delete the
   block marked "COMPATIBILITY EXPORTS".

 Location
 - Needs js/revlo-location.js loaded BEFORE this file. This file owns the
   dashboard's single location prompt; weather waits for the position.

 Events
   listens : revlo:vehicleSwitched   (from sidebar.js)
           : revlo:location          (from revlo-location.js)
   fires   : revlo:dashboardRendered ({ detail: { vehicleId } })
====================================================================
*/

(function () {
  'use strict';

  /* ══════════════════════════════════════════════════════════
     CONFIG
     ══════════════════════════════════════════════════════════ */

  const API = Object.freeze({
    UPLOAD_IMAGE:   'api/update-vehicle-image.php',
    DASHBOARD_DATA: 'api/get-dashboard-data.php',
    WEATHER:        'api/weather.php',
    FUEL_INTEREST:  'api/save-fuel-card-interest.php'
  });

  const THRESHOLDS = Object.freeze({
    MILEAGE_DIP_PCT:   15,
    EXPIRY_WARN_DAYS:  30,
    SERVICE_WARN_DAYS: 14,
    MAX_PHOTO_SIZE:    5 * 1024 * 1024
  });

  const DEFAULT_UNIT_PRICE = Object.freeze({ liter: 104, kg: 90, kwh: 8 });

  const SPEND_CATEGORIES = Object.freeze([
    { key: 'fuel',      label: 'Fuel',      color: '#3178fc' },
    { key: 'service',   label: 'Service',   color: '#ff5768' },
    { key: 'insurance', label: 'Insurance', color: '#A78BFA' },
    { key: 'emi',       label: 'EMI',       color: '#F59E0B' },
    { key: 'roadTax',   label: 'Road Tax',  color: '#10B981' },
    { key: 'puc',       label: 'PUC',       color: '#64748B' }
  ]);

  const MS_PER_DAY = 86400000;
  const WEATHER_CACHE_KEY = 'revlo_weather_v1';
  const WEATHER_CACHE_TTL = 10 * 60 * 1000;

  const LOCATION_MESSAGES = Object.freeze({
    'prompt-needed': 'Enable location for weather',
    denied:          'Location is turned off',
    unsupported:     'Location not supported',
    timeout:         "Couldn't get your location",
    unavailable:     "Couldn't get your location"
  });


  /* ══════════════════════════════════════════════════════════
     STATE
     ══════════════════════════════════════════════════════════ */

  const AppState = {
    vehicle:         {},
    vehicles:        [],
    refuels:         [],
    services:        [],
    metrics:         {},
    activeVehicleId: null
  };

  function applyDashData(data) {
    const D = data || {};
    AppState.vehicle         = D.vehicle  || {};
    AppState.vehicles        = Array.isArray(D.vehicles) ? D.vehicles : [];
    AppState.refuels         = Array.isArray(D.refuels)  ? D.refuels  : [];
    AppState.services        = Array.isArray(D.services) ? D.services : [];
    AppState.metrics         = D.metrics  || {};
    AppState.activeVehicleId = D.activeVehicleId ?? AppState.vehicle.id ?? null;
  }


  /* ══════════════════════════════════════════════════════════
     HELPERS
     ══════════════════════════════════════════════════════════ */

  const $ = (id) => document.getElementById(id);

  const ESC_MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ESC_MAP[c]);
  }

  function setText(id, value) {
    const el = $(id);
    if (el) el.textContent = value;
  }

  function show(id) { const el = $(id); if (el) el.classList.remove('hidden'); }
  function hide(id) { const el = $(id); if (el) el.classList.add('hidden'); }
  function toggleHidden(id, hidden) { const el = $(id); if (el) el.classList.toggle('hidden', hidden); }

  /** Number coercion that never returns NaN. */
  function num(value, fallback = 0) {
    const n = Number(value);
    return Number.isFinite(n) ? n : fallback;
  }

  /** Server values that may be missing or the literal string "undefined". */
  function clean(value, fallback = '—') {
    return value === null || value === undefined || value === '' || value === 'undefined'
      ? fallback
      : value;
  }

  /** Parses YYYY-MM-DD as a LOCAL date (avoids the UTC off-by-one). */
  function parseDate(str) {
    if (!str) return null;
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(str));
    const d = m ? new Date(+m[1], +m[2] - 1, +m[3]) : new Date(str);
    return Number.isNaN(d.getTime()) ? null : d;
  }

  /** Whole days from today (local midnight) to the date. Negative = past. */
  function daysFromToday(str) {
    const d = parseDate(str);
    if (!d) return null;
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    return Math.round((d - today) / MS_PER_DAY);
  }

  const DATE_FMT = new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
  const LONG_DATE_FMT = new Intl.DateTimeFormat('en-IN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  const INR_FMT = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 });
  

  function formatDate(str) {
    const d = parseDate(str);
    return d ? DATE_FMT.format(d) : '—';
  }

  function fmtINR(n) {
    if (n === null || n === undefined || n === '' || !Number.isFinite(Number(n))) return '₹—';
    return '₹' + INR_FMT.format(Math.round(Number(n)));
  }

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
  }

  /** Runs a render section; a failure is logged and never propagates. */
  function safely(label, fn) {
    try {
      fn();
    } catch (err) {
      console.error('Revlo dashboard — "' + label + '" failed:', err);
    }
  }

  function storageGet(key) {
    try { return window.sessionStorage.getItem(key); } catch (e) { return null; }
  }

  function storageSet(key, value) {
    try { window.sessionStorage.setItem(key, value); } catch (e) { /* storage unavailable */ }
  }

  /** Writes "value<span class=mc-unit>unit</span>" without innerHTML. */
  
  function setValueUnit(el, value, unit) {
    if (!el) return;
    el.textContent = String(value);
    const span = document.createElement('span');
    span.className = 'mc-unit';
    span.textContent = unit;
    el.appendChild(span);
  }

  function setTitle(el, text) {
    if (!el) return;
    if (text) el.title = text; else el.removeAttribute('title');
  }

  function setBadge(id, text, cls) {
    const el = $(id);
    if (!el) return;
    el.textContent = text;
    el.className = cls ? 'mc-badge ' + cls : 'mc-badge';
  }

  function setCardLabel(valueEl, text) {
    const label = valueEl && valueEl.closest('.mc-body')
      ? valueEl.closest('.mc-body').querySelector('.mc-label')
      : null;
    if (label) label.textContent = text;
  }


  /* ══════════════════════════════════════════════════════════
     FATAL ERROR
     ══════════════════════════════════════════════════════════ */

  function showFatalError(opts) {
    const fatalEl = $('fatalError');
    if (!fatalEl) return;

    const link = fatalEl.querySelector('a');

    if (opts && opts.noVehicles) {
      setText('fatalErrorTitle', 'No vehicle on your account yet');
      setText('fatalErrorText', 'Add a vehicle to start tracking mileage, costs, and service history.');
      if (link) {
        link.textContent = 'Add Your First Vehicle';
        link.href = (window.APP_BASE || '') + '/dashbord/asset/add-vehicle.php';
      }
    } else if (opts && opts.message) {
      setText('fatalErrorText', opts.message);
    }

    fatalEl.style.display = 'flex';
  }


  /* ══════════════════════════════════════════════════════════
     BOOT
     ══════════════════════════════════════════════════════════ */

  function boot() {
    const D = window.revloDashData;

    if (!D) {
      showFatalError({ noVehicles: !!window.revloNoVehicles });
      return;
    }

    const access = window.revloAccess || null;

    // Defence in depth — PHP already blocks users without access.
    if (access && access.accessAllowed === false) {
      window.location.href = 'pricing.php';
      return;
    }

    applyDashData(D);

    safely('greeting',       () => initGreeting(D.userName));
    safely('access banner',  () => access && initAccessBanner(access));
    safely('access badge',   () => access && initAccessBadge(access));
    
    safely('location',       initLocation);
    safely('weather',        loadWeather);

    safely('photo upload',   initPhotoUpload);
    safely('spend toggle',   initSpendCardToggle);
    safely('alert dismiss',  initAlertDismiss);
    safely('fuel interest',  initFuelCardInterest);

    renderDashboard();

    document.addEventListener('revlo:vehicleSwitched', refreshDashboard);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }


  /* ══════════════════════════════════════════════════════════
     RENDER — pure function of AppState
     ══════════════════════════════════════════════════════════ */

  function renderDashboard() {
    const { vehicle, services, metrics } = AppState;

    
    safely('vehicle hero',   () => populateVehicleHero(vehicle));
    safely('metrics',        () => renderMetrics(metrics));
    safely('spend',          () => { renderSpendComparison(metrics); resetSpendCardViews(); });
    safely('services',       () => renderServiceList(services, vehicle));
    safely('alerts',         () => { show('personalSection'); renderHealthFlags(vehicle, metrics); });
    safely('mode label',     () => syncModeLabel(vehicle.category));
    safely('fuel card',      renderFuelCardRecommendation);

    safely('energy mode',    applyEnergyMode);

    document.dispatchEvent(new CustomEvent('revlo:dashboardRendered', {
      detail: { vehicleId: AppState.activeVehicleId }
    }));
  }


  /* ══════════════════════════════════════════════════════════
     REFRESH — after sidebar.js switches vehicle
     ══════════════════════════════════════════════════════════ */

  let refreshController = null;

  async function refreshDashboard() {
    // Cancel any in-flight refresh so a slow, older response
    // can never overwrite a newer vehicle's data.
    if (refreshController) refreshController.abort();
    refreshController = new AbortController();
    const controller = refreshController;

    try {
      const res = await fetch(API.DASHBOARD_DATA, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        signal: controller.signal
      });

      if (!res.ok) throw new Error('HTTP ' + res.status);

      const data = await res.json();

      if (!data || !data.success) {
        console.error('Dashboard refresh failed:', data && data.message);
        return;
      }

      applyDashData(data);
      renderDashboard();
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      console.error('Dashboard refresh error:', err);
    } finally {
      if (refreshController === controller) refreshController = null;
    }
  }


  /* ══════════════════════════════════════════════════════════
     GREETING / ACCESS
     ══════════════════════════════════════════════════════════ */

  function initGreeting(userName) {
    const now = new Date();
    const hour = now.getHours();
    const salutation = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    const first = userName ? String(userName).trim().split(/\s+/)[0] : '';

    setText('greetingText', first ? salutation + ', ' + first + ' 👋' : salutation + ' 👋');
    setText('greetingDate', LONG_DATE_FMT.format(now));
  }

  function initAccessBanner(access) {
    const container = $('accessBanner');
    if (!container || access.accessType !== 'trial') return;
    if (storageGet('revlo_banner_dismissed') === '1') return;

    const days = Math.max(0, Math.round(num(access.trialDaysLeft, 14)));
    const urgent = days <= 3;
    const icon = urgent ? 'fa-circle-exclamation' : 'fa-clock';
    const message = days === 1
      ? 'Your free trial ends <strong>tomorrow</strong>.'
      : 'Your free trial ends in <strong>' + days + ' day' + (days === 1 ? '' : 's') + '</strong>.';

    container.innerHTML =
      '<div class="trial-banner"' + (urgent ? ' style="border-bottom-color:rgba(220,38,38,.5);"' : '') + '>' +
        '<div class="tb-left">' +
          '<i class="fa-solid ' + icon + ' tb-icon"' + (urgent ? ' style="color:var(--revlo-red);"' : '') + '></i>' +
          '<span>' + message + ' Subscribe to keep full access.</span>' +
        '</div>' +
        '<div style="display:flex;align-items:center;gap:10px;">' +
          '<a href="pricing.php" class="tb-cta">View plans <i class="fa-solid fa-arrow-right" style="font-size:10px;"></i></a>' +
          '<button type="button" class="tb-dismiss" id="bannerDismiss" aria-label="Dismiss">' +
            '<i class="fa-solid fa-xmark"></i>' +
          '</button>' +
        '</div>' +
      '</div>';

    const dismiss = $('bannerDismiss');
    if (dismiss) {
      dismiss.addEventListener('click', () => {
        container.innerHTML = '';
        storageSet('revlo_banner_dismissed', '1');
      });
    }
  }

  // function initAccessBadge(access) {
  //   const badge = $('accessBadge');
  //   if (!badge) return;

  //   if (access.accessType === 'trial') {
  //     const days = Math.max(0, Math.round(num(access.trialDaysLeft, 14)));
  //     badge.textContent = 'Trial · ' + days + 'd left';
  //     badge.className = 'sub-badge trial';
  //     badge.style.display = '';
  //     badge.style.cursor = 'pointer';
  //     badge.title = 'View subscription plans';
  //     badge.addEventListener('click', () => { window.location.href = 'pricing.php'; });
  //   } else if (access.accessType === 'subscribed') {
  //     badge.textContent = access.planName ? access.planName + ' Plan' : 'Active';
  //     badge.className = 'sub-badge';
  //     badge.style.display = '';
  //   }
  // }

  function initAccessBadge(access) {
  const badge = $('accessBadge');
  if (!badge) return;

  const tier  = String(access.planTier || '').toLowerCase();
  const limit = access.vehicleLimit != null ? num(access.vehicleLimit, null) : null;
  const used  = AppState.vehicles.length;

  let full = '', short = '', cls = '';

  if (access.accessType === 'trial') {
    const days = Math.max(0, Math.round(num(access.trialDaysLeft, 14)));
    cls   = 'trial';
    full  = 'Trial · ' + days + 'd left';
    short = 'Trial · ' + days + 'd';
    if (limit !== null) full += ' · ' + used + '/' + limit + ' vehicles';

  } else if (access.accessType === 'subscribed') {
    const label = tier ? capitalise(tier) : (access.planName || 'Active');
    cls   = tier === 'gold' ? 'gold' : 'owner';
    full  = label;
    short = label;
    if (limit !== null) {
      full  += ' · ' + used + '/' + limit + ' vehicles';
      short += ' · ' + used + '/' + limit;
    }

    const days = daysFromToday(access.accessExpires);
    if (days !== null && days <= 7) {
      const d = Math.max(days, 0);
      cls   += ' warn';
      full  += ' · ' + d + 'd left';
      short += ' · ' + d + 'd';
    }
    if (limit !== null && used > limit && cls.indexOf('warn') === -1) {
      cls += ' warn';
    }

  } else {
    return; // expired users never reach the dashboard (PHP redirects them)
  }

  badge.textContent = '';
  const f = document.createElement('span');
  f.className = 'sb-full';
  f.textContent = full;
  const s = document.createElement('span');
  s.className = 'sb-short';
  s.textContent = short;
  badge.append(f, s);

  badge.className = 'sub-badge ' + cls;
  badge.style.display = '';
  badge.title = (access.accessExpires ? 'Valid till ' + formatDate(access.accessExpires) + ' · ' : '') + 'Click to manage your plan';
}


  /* ══════════════════════════════════════════════════════════
     SIDEBAR TOGGLE (mobile)
     sidebar.js handles the vehicle popover only — it does NOT
     bind the hamburger, close button or overlay, so this file
     is the single owner of those three.
     ══════════════════════════════════════════════════════════ */

  // function initSidebarToggle() {
  //   const sidebar   = $('sidebar');
  //   const hamburger = $('hamburger');
  //   const closeBtn  = $('sidebarClose');
  //   const overlay   = $('sidebarOverlay');

  //   if (!sidebar) return;

  //   const setOpen = (isOpen) => {
  //     sidebar.classList.toggle('open', isOpen);
  //     if (overlay) overlay.classList.toggle('active', isOpen);
  //     if (hamburger) hamburger.setAttribute('aria-expanded', String(isOpen));
  //   };

  //   if (hamburger) {
  //     hamburger.setAttribute('aria-expanded', 'false');
  //     hamburger.setAttribute('aria-controls', 'sidebar');
  //     hamburger.addEventListener('click', () => setOpen(true));
  //   }
  //   if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
  //   if (overlay)  overlay.addEventListener('click', () => setOpen(false));

  //   document.addEventListener('keydown', (e) => {
  //     if (e.key === 'Escape' && sidebar.classList.contains('open')) setOpen(false);
  //   });

  //   // Never leave the mobile drawer "open" after resizing to desktop.
  //   window.addEventListener('resize', () => {
  //     if (window.innerWidth > 768 && sidebar.classList.contains('open')) setOpen(false);
  //   });
  // }


  /* ══════════════════════════════════════════════════════════
     VEHICLE HERO
     ══════════════════════════════════════════════════════════ */

  function populateVehicleHero(v) {
    if (!v) return;

    setText('vh-name', clean(v.name));
    setText('vh-reg',  clean(v.regNo));
    setText('vh-fuel', clean(v.fuelType));
    setText('vh-age',  formatVehicleAge(v.purchaseDate));

    setExpiryField('vh-ins', v.insuranceValidTill);
    setExpiryField('vh-puc', v.pollutionExpiry);

    const img = $('vh-img');
    if (img) {
      const base = window.APP_BASE || '';
      img.src = v.imagePath
        ? base + '/' + String(v.imagePath).replace(/^\/+/, '')
        : base + '/assets/images/default-vehicle.png';
    }
  }

  function formatVehicleAge(purchaseDate) {
    const d = parseDate(purchaseDate);
    if (!d) return '—';

    const now = new Date();
    let months = (now.getFullYear() - d.getFullYear()) * 12 + (now.getMonth() - d.getMonth());
    if (now.getDate() < d.getDate()) months -= 1;
    months = Math.max(0, months);

    const years = Math.floor(months / 12);
    const rem = months % 12;
    if (years > 0) return rem > 0 ? years + 'y ' + rem + 'm' : years + 'y';
    return rem + 'm';
  }

  function setExpiryField(id, dateStr) {
    const el = $(id);
    if (!el) return;

    const days = daysFromToday(dateStr);
    el.style.color = '';

    if (days === null) {
      el.textContent = '—';
    } else if (days < 0) {
      el.textContent = 'Expired';
      el.style.color = 'var(--red)';
    } else if (days <= THRESHOLDS.EXPIRY_WARN_DAYS) {
      el.textContent = days + 'd left';
      el.style.color = 'var(--orange)';
    } else {
      el.textContent = formatDate(dateStr);
    }
  }

  function syncModeLabel(category) {
    setText('modeLabel', category === 'commercial' ? 'Commercial' : 'Personal');
  }


  /* ══════════════════════════════════════════════════════════
     PHOTO UPLOAD (bound once; reads AppState at change-time)
     ══════════════════════════════════════════════════════════ */

  function initPhotoUpload() {
    const input = $('vehiclePhotoUpload');
    if (!input) return;

    input.addEventListener('change', async () => {
      const vehicleId = AppState.vehicle && AppState.vehicle.id;
      const file = input.files && input.files[0];
      input.value = '';

      if (!file || !vehicleId) return;

      if (!file.type.startsWith('image/')) {
        window.alert('Only image files are allowed.');
        return;
      }
      if (file.size > THRESHOLDS.MAX_PHOTO_SIZE) {
        window.alert('File too large. Maximum size is 5MB.');
        return;
      }

      const formData = new FormData();
      formData.append('vehicle_id', vehicleId);
      formData.append('image', file);
      const csrf = getCsrfToken();
      if (csrf) formData.append('csrf_token', csrf);

      try {
        const res = await fetch(API.UPLOAD_IMAGE, {
          method: 'POST',
          credentials: 'same-origin',
          body: formData
        });
        const result = await res.json().catch(() => null);

        if (!res.ok || !result || !result.success) {
          throw new Error((result && result.message) || 'Unknown error');
        }

        // Ignore the result if the user switched vehicles meanwhile.
        if (AppState.vehicle && AppState.vehicle.id === vehicleId) {
          AppState.vehicle.imagePath = result.image_path;
          const img = $('vh-img');
          if (img) {
            const base = window.APP_BASE || '';
            img.src = base + '/' + String(result.image_path).replace(/^\/+/, '') + '?v=' + Date.now();
          }
        }
      } catch (err) {
        console.error('Photo upload failed:', err);
        window.alert('Upload failed: ' + (err.message || 'Please try again.'));
      }
    });
  }


  /* ══════════════════════════════════════════════════════════
     METRIC CARDS
     ══════════════════════════════════════════════════════════ */

  function renderMetrics(m) {
    const efficiencyLabel = m.efficiencyLabel || 'Avg Mileage';
    const efficiencyUnit  = m.efficiencyUnitLabel || 'km/l';
    const costLabel       = m.energyCostLabel || 'Fuel Cost';
    const costShort       = costLabel.replace(' Cost', '');

    const cpCount    = m.checkpointCount ?? (m.mileagePoints || []).length;
    const confidence = m.mileageConfidence || (cpCount >= 5 ? 'high' : cpCount >= 2 ? 'medium' : 'low');
    const isLow      = confidence === 'low';

    /* ── Efficiency ── */
    const mileageEl = $('avgMileage');
    setCardLabel(mileageEl, efficiencyLabel);

    if (m.avgMileage != null) {
      setValueUnit(mileageEl, m.avgMileage, efficiencyUnit);
      setTitle(mileageEl, m.mileageExplain);
      if (mileageEl) mileageEl.style.color = (isLow || m.mileageAnomaly) ? 'var(--orange)' : '';

      const refuelCount = m.refuelCountInWindow ?? cpCount;
      let sub = 'Rolling avg · last ' + cpCount + ' full-tank fill' + (cpCount === 1 ? '' : 's');
      if (refuelCount > cpCount) {
        sub += ' (' + refuelCount + ' refuels — includes half-tank/custom fills in between)';
      }
      if (m.latestMileage != null) sub += ' · Latest fill: ' + m.latestMileage + ' ' + efficiencyUnit;
      if (isLow) sub = 'Limited data · based on ' + cpCount + ' reading — log a few more entries for an accurate number';
      if (m.mileageAnomaly) sub += ' · This number looks unusual — check your latest odometer entry';
      setText('mileageSub', sub);

      if (m.mileageTrendPct != null && !isLow) {
        const pct = num(m.mileageTrendPct);
        setBadge('mileageTrend', (pct >= 0 ? '+' : '') + pct + '%', pct >= 0 ? 'up' : 'down');
      } else {
        setBadge('mileageTrend', isLow ? 'Low confidence' : 'Last ' + cpCount, '');
      }
    } else {
      if (mileageEl) { mileageEl.textContent = '—'; mileageEl.style.color = ''; setTitle(mileageEl, ''); }
      setText('mileageSub', 'Log entries with odometer readings to see ' + efficiencyLabel.toLowerCase());
      setBadge('mileageTrend', '—', '');
    }

    /* ── Running cost ── */
    const fuelCostEl = $('fuelCostKm');

    if (m.fuelCostKm != null) {
      setCardLabel(fuelCostEl, costLabel + ' / km');
      setValueUnit(fuelCostEl, '₹' + m.fuelCostKm, '/km');
      setTitle(fuelCostEl, m.fuelCostExplain);
      if (fuelCostEl) fuelCostEl.style.color = '';

      const costCount = m.costWindowCount ?? cpCount;
      setText('fuelCostSub', costLabel + ' only · last ' + costCount + ' odometer reading' + (costCount === 1 ? '' : 's'));
      setBadge('fuelCostChange', 'Last ' + costCount, '');
    } else {
      if (fuelCostEl) { fuelCostEl.textContent = '₹—'; setTitle(fuelCostEl, ''); }
      setText('fuelCostSub', 'Log an entry with an odometer reading');
      setBadge('fuelCostChange', '—', '');
    }

    /* ── Ownership cost ── */
    const trueCostEl = $('trueCostKm');
    const nudgeEl = ensureNudgeElement();

    if (m.trueCostKm != null) {
      setValueUnit(trueCostEl, '₹' + m.trueCostKm, '/km');
      setTitle(trueCostEl, m.trueCostExplain);
      if (trueCostEl) trueCostEl.style.color = isLow ? 'var(--orange)' : '';

      const labelMap = { fuel: costShort, service: 'Service', insurance: 'Insurance' };
      const includes = Array.isArray(m.trueCostIncludes) && m.trueCostIncludes.length ? m.trueCostIncludes : ['fuel'];
      const badgeText = includes.map((k) => labelMap[k] || k).join(' + ');

      setText('trueCostBadge', badgeText);
      setText('trueCostSub', badgeText + ' combined');

      if (nudgeEl) {
        const showNudge = !!m.trueCostNudge && !isLow;
        nudgeEl.textContent = showNudge ? m.trueCostNudge : '';
        nudgeEl.style.display = showNudge ? 'block' : 'none';
      }
    } else {
      if (trueCostEl) { trueCostEl.textContent = '₹—'; trueCostEl.style.color = ''; setTitle(trueCostEl, ''); }
      setText('trueCostSub', 'Log an entry with an odometer reading');
      setText('trueCostBadge', costShort + ' only');
      if (nudgeEl) nudgeEl.style.display = 'none';
    }

    /* ── Distance ── */
    const distanceEl = $('distanceMonth');

    if (m.distanceThisMonth != null) {
      setValueUnit(distanceEl, m.distanceThisMonth, 'km');
      setText('kmBadge', 'This month');
      setText('distanceSub', 'Based on odometer readings this month');
    } else {
      if (distanceEl) distanceEl.textContent = '—';
      setText('kmBadge', '—');
      setText('distanceSub', 'Log entries with odometer readings');
    }
  }

  function ensureNudgeElement() {
    let el = $('trueCostNudge');
    if (el) return el;

    const sub = $('trueCostSub');
    if (!sub || !sub.parentNode) return null;

    el = document.createElement('span');
    el.id = 'trueCostNudge';
    el.className = 'mc-nudge';
    sub.parentNode.appendChild(el);
    return el;
  }

  /* ══════════════════════════════════════════════════════════
     SPEND COMPARISON + DONUT
     ══════════════════════════════════════════════════════════ */

  const SPEND_MONTHS = Object.freeze([
    { key: 'thisMonth', short: 'tm' },
    { key: 'lastMonth', short: 'lm' }
  ]);

  const CATEGORY_SHORT_IDS = Object.freeze({
    fuel: 'Fuel', service: 'Service', insurance: 'Insurance',
    emi: 'Emi', roadTax: 'RoadTax', puc: 'Puc'
  });

  function capitalise(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

  /** Charted categories for a month; zero/missing amounts are skipped. */
  function buildSpendCategories(m, monthKey) {
    return SPEND_CATEGORIES
      .map((c) => ({ ...c, amount: num(m[monthKey + capitalise(c.key)]) }))
      .filter((c) => c.amount > 0);
  }

  function sumCategories(categories) {
    return categories.reduce((sum, c) => sum + c.amount, 0);
  }

  function renderDonutSVG(categories, total) {
    const size = 92;
    const c = size / 2;
    const r = 36;
    const strokeWidth = 14;
    const circumference = 2 * Math.PI * r;

    if (!categories.length || total <= 0) {
      return '<svg viewBox="0 0 ' + size + ' ' + size + '" role="img" aria-label="No spend logged">' +
        '<circle cx="' + c + '" cy="' + c + '" r="' + r + '" fill="none" stroke="rgba(15,23,42,.08)" stroke-width="' + strokeWidth + '"/>' +
        '<text x="' + c + '" y="' + c + '" text-anchor="middle" dominant-baseline="middle" class="sc-donut-total" ' +
        'style="fill:var(--text-3)" font-size="11">₹0</text></svg>';
    }

    let offset = 0;
    const arcs = categories.map((cat) => {
      const dash = (cat.amount / total) * circumference;
      const arc =
        '<circle cx="' + c + '" cy="' + c + '" r="' + r + '" fill="none" stroke="' + cat.color + '" ' +
        'stroke-width="' + strokeWidth + '" stroke-dasharray="' + dash + ' ' + (circumference - dash) + '" ' +
        'stroke-dashoffset="' + (-offset) + '" transform="rotate(-90 ' + c + ' ' + c + ')" stroke-linecap="butt"/>';
      offset += dash;
      return arc;
    }).join('');

    const label = total >= 100000
      ? '₹' + (total / 100000).toFixed(1) + 'L'
      : '₹' + INR_FMT.format(Math.round(total));

    return '<svg viewBox="0 0 ' + size + ' ' + size + '" role="img" aria-label="Total spend ' + esc(label) + '">' +
      arcs +
      '<text x="' + c + '" y="' + c + '" text-anchor="middle" dominant-baseline="middle" class="sc-donut-total" ' +
      'style="fill:var(--text-1)" font-size="' + (total >= 100000 ? 12 : 14) + '">' + esc(label) + '</text></svg>';
  }

  function renderDonutLegend(categories, total) {
    if (!categories.length) {
      return '<div class="sc-donut-legend-row" style="justify-content:center;">No spend logged</div>';
    }

    return categories.map((c) => {
      const pct = total > 0 ? Math.round((c.amount / total) * 100) : 0;
      return '<div class="sc-donut-legend-row">' +
        '<span class="sc-donut-legend-dot" style="background:' + c.color + ';"></span>' +
        '<span class="sc-donut-legend-label">' + esc(c.label) + '</span>' +
        '<span class="sc-donut-legend-amount">' + fmtINR(c.amount) + '</span>' +
        '<span class="sc-donut-legend-pct">' + pct + '%</span>' +
      '</div>';
    }).join('');
  }

  /**
   * Explains the gap between the ₹ figure above a card and the
   * donut's own total — but ONLY when that gap is exactly the
   * insurance amount. Otherwise the note stays hidden, so it can
   * never contradict the numbers if the server's total changes.
   */
  function setDonutNote(elId, categories, topLineTotal) {
    const el = $(elId);
    if (!el) return;

    const insurance = categories.find((c) => c.key === 'insurance');
    const donutTotal = sumCategories(categories);
    const excluded = insurance && Math.abs(num(topLineTotal) - (donutTotal - insurance.amount)) < 1;

    if (!excluded) {
      el.textContent = '';
      el.classList.add('hidden');
      return;
    }

    el.innerHTML = '<i class="fa-solid fa-circle-info"></i> Insurance ' + fmtINR(insurance.amount) +
      ' is shown in the chart but not in the ₹ total above (amortized cost).';
    el.classList.remove('hidden');
  }

  function renderSpendComparison(m) {
    SPEND_MONTHS.forEach(({ key, short }) => {
      setText(key + 'Spend', fmtINR(m[key + 'Total']));

      SPEND_CATEGORIES.forEach((c) => {
        const suffix = CATEGORY_SHORT_IDS[c.key];
        const amount = num(m[key + capitalise(c.key)]);
        setText(short + suffix, fmtINR(amount));

        // Fuel and Service rows are always visible; the rest only when > 0.
        if (c.key !== 'fuel' && c.key !== 'service') {
          toggleHidden(short + suffix + 'Row', !(amount > 0));
        }
      });

      const categories = buildSpendCategories(m, key);
      const total = sumCategories(categories);

      const svg = $(key + 'DonutSvg');
      const legend = $(key + 'DonutLegend');
      if (svg) svg.innerHTML = renderDonutSVG(categories, total);
      if (legend) legend.innerHTML = renderDonutLegend(categories, total);
      setDonutNote(key + 'DonutNote', categories, m[key + 'Total']);
    });

    // This month vs last month delta
    const vsEl = $('spendDelta');
    const wrapEl = $('spendDeltaWrap');
    if (vsEl) {
      const last = num(m.lastMonthTotal);
      if (last > 0) {
        const pct = Math.round(((num(m.thisMonthTotal) - last) / last) * 100);
        vsEl.textContent = (pct >= 0 ? '+' : '') + pct + '%';
        if (wrapEl) wrapEl.className = 'sc-vs-circle ' + (pct < 0 ? 'down' : pct > 0 ? 'up' : 'neutral');
      } else {
        vsEl.textContent = 'VS';
        if (wrapEl) wrapEl.className = 'sc-vs-circle';
      }
    }
  }

  /** view: 'chart' (default) | 'list' */
  function setSpendView(monthKey, view) {
    const btn = $(monthKey + 'Toggle');
    const breakdown = $(monthKey + 'Breakdown');
    const donut = $(monthKey + 'DonutView');
    if (!btn || !breakdown || !donut) return;

    const showList = view === 'list';
    breakdown.classList.toggle('hidden', !showList);
    donut.classList.toggle('hidden', showList);

    const icon = btn.querySelector('i');
    if (icon) icon.className = showList ? 'fa-solid fa-chart-pie' : 'fa-solid fa-list';
    btn.setAttribute('aria-label', showList ? 'View chart' : 'View detailed breakdown');
    btn.setAttribute('aria-pressed', String(showList));

    const card = btn.closest('.sc-card');
    if (card) card.dataset.view = view;
  }

  function resetSpendCardViews() {
    SPEND_MONTHS.forEach(({ key }) => setSpendView(key, 'chart'));
  }

  function initSpendCardToggle() {
    SPEND_MONTHS.forEach(({ key }) => {
      const btn = $(key + 'Toggle');
      const card = btn && btn.closest('.sc-card');
      if (!card) return;

      card.addEventListener('click', () => {
        setSpendView(key, card.dataset.view === 'list' ? 'chart' : 'list');
      });
    });
  }


  /* ══════════════════════════════════════════════════════════
     ALERTS / HEALTH FLAGS
     ══════════════════════════════════════════════════════════ */

  function buildExpiryFlag(dateStr, labels, icon, warnDays) {
    const days = daysFromToday(dateStr);
    if (days === null) return null;

    if (days < 0) {
      return { type: 'danger', icon, title: labels.expired, sub: labels.expiredSub + ' ' + formatDate(dateStr) };
    }
    if (days <= warnDays) {
      return { type: 'warning', icon, title: labels.soon(days), sub: formatDate(dateStr) };
    }
    return null;
  }

  function collectHealthFlags(vehicle, metrics) {
    const flags = [];
    const electric = (metrics.energyUnit || vehicle.energyUnit || 'liter') === 'kwh';
    const cpCount = metrics.checkpointCount ?? 0;
    const confidence = metrics.mileageConfidence || (cpCount >= 5 ? 'high' : cpCount >= 2 ? 'medium' : 'low');

    const warningTitles = {
      duplicate_odo:  'Duplicate odometer entry',
      backwards_odo:  'Odometer went backwards',
      large_distance: 'Unusually large single-fill distance'
    };

    (metrics.odometerWarnings || []).forEach((w) => {
      flags.push({
        type: 'danger',
        icon: 'fa-solid fa-triangle-exclamation',
        title: warningTitles[w.type] || 'Odometer data issue',
        sub: (w.reason || '') + (w.date ? ' (' + w.date + ')' : ''),
        action: 'vehicle-log.php'
      });
    });

    if (confidence !== 'low' && metrics.latestMileage != null && num(metrics.avgMileage) > 0) {
      const drop = ((num(metrics.avgMileage) - num(metrics.latestMileage)) / num(metrics.avgMileage)) * 100;
      if (drop > THRESHOLDS.MILEAGE_DIP_PCT) {
        flags.push({
          type: 'warning',
          icon: 'fa-solid fa-gauge-simple',
          title: electric ? 'Efficiency dip detected' : 'Mileage dip detected',
          sub: electric
            ? 'Latest charge is ' + drop.toFixed(0) + '% below your rolling average — check tyre pressure, AC use, or driving style'
            : 'Latest fill is ' + drop.toFixed(0) + '% below your rolling average — check tyre pressure or engine'
        });
      }
    }

    const insurance = buildExpiryFlag(vehicle.insuranceValidTill, {
      expired: 'Insurance expired', expiredSub: 'Expired on',
      soon: (d) => 'Insurance expires in ' + d + ' day' + (d === 1 ? '' : 's')
    }, 'fa-solid fa-shield-halved', THRESHOLDS.EXPIRY_WARN_DAYS);

    const puc = buildExpiryFlag(vehicle.pollutionExpiry, {
      expired: 'PUC expired', expiredSub: 'Expired on',
      soon: (d) => 'PUC expires in ' + d + ' day' + (d === 1 ? '' : 's')
    }, 'fa-solid fa-smog', THRESHOLDS.EXPIRY_WARN_DAYS);

    const service = buildExpiryFlag(vehicle.nextServiceDate, {
      expired: 'Service overdue', expiredSub: 'Was due',
      soon: (d) => 'Service due in ' + d + ' day' + (d === 1 ? '' : 's')
    }, 'fa-solid fa-screwdriver-wrench', THRESHOLDS.SERVICE_WARN_DAYS);

    [insurance, puc, service].forEach((f) => { if (f) flags.push(f); });

    return flags;
  }

  function renderHealthFlags(vehicle, metrics) {
    const grid = $('hfGrid');
    if (!grid) return;

    const flags = collectHealthFlags(vehicle, metrics);

    if (!flags.length) {
      grid.innerHTML = '<div class="hf-empty"><i class="fa-solid fa-circle-check"></i><span>All checks clear</span></div>';
    } else {
      grid.innerHTML = flags.map((f) => {
        const fix = f.action ? '<a href="' + f.action + '" class="hf-flag-fix-link">Fix →</a>' : '';
        return '<div class="hf-flag ' + f.type + '">' +
          '<i class="' + f.icon + '"></i>' +
          '<div>' +
            '<div class="hf-flag-title">' + esc(f.title) + ' ' + fix + '</div>' +
            '<div class="hf-flag-sub">' + esc(f.sub) + '</div>' +
          '</div>' +
        '</div>';
      }).join('');
    }

    const bar = $('alertsBar');
    const dot = $('alertDot');

    if (dot) dot.classList.toggle('visible', flags.length > 0);

    if (bar) {
      bar.innerHTML = flags.slice(0, 2).map((f) =>
        '<div class="alert-item ' + (f.type === 'danger' ? 'danger' : 'warning') + '">' +
          '<i class="' + f.icon + '"></i>' +
          '<span>' + esc(f.title) + (f.sub ? ' — ' + esc(f.sub) : '') + '</span>' +
          '<button type="button" class="alert-dismiss" aria-label="Dismiss alert">✕</button>' +
        '</div>'
      ).join('');
    }
  }

  function initAlertDismiss() {
    const bar = $('alertsBar');
    if (!bar) return;

    bar.addEventListener('click', (e) => {
      const btn = e.target.closest('.alert-dismiss');
      if (btn && btn.parentElement) btn.parentElement.remove();
    });
  }


  /* ══════════════════════════════════════════════════════════
     SERVICE LIST
     ══════════════════════════════════════════════════════════ */

  const SERVICE_ICONS = Object.freeze({
    'Brake Service': 'fa-solid fa-circle-stop',
    'Oil Change':    'fa-solid fa-oil-can',
    'Tyre Service':  'fa-solid fa-circle-dot',
    'Battery':       'fa-solid fa-car-battery'
  });

  const SERVICE_TAGS = Object.freeze({
    completed: 'Completed',
    overdue:   'Overdue',
    scheduled: 'Upcoming'
  });

  function renderServiceList(services, vehicle) {
    const list = $('serviceList');
    if (!list) return;

    if (!services.length) {
      list.innerHTML = '<div class="si-loading">No service records yet</div>';
      return;
    }

    const vehicleName = clean(vehicle && vehicle.name);

    list.innerHTML = services.slice(0, 5).map((s) => {
      const status = s.status === 'completed' ? 'completed' : s.status === 'overdue' ? 'overdue' : 'scheduled';
      const icon = SERVICE_ICONS[s.serviceType] || 'fa-solid fa-wrench';

      return '<div class="service-item ' + status + '">' +
        '<div class="si-status-bar"></div>' +
        '<div class="si-icon"><i class="' + icon + '"></i></div>' +
        '<div class="si-body">' +
          '<span class="si-type">' + esc(s.serviceType) + '</span>' +
          '<span class="si-vehicle">' + esc(vehicleName) + '</span>' +
        '</div>' +
        '<div class="si-right">' +
          '<span class="si-date">' + formatDate(s.serviceDate) + '</span>' +
          '<span class="si-tag ' + status + '">' + SERVICE_TAGS[status] + '</span>' +
        '</div>' +
      '</div>';
    }).join('');
  }


  /* ══════════════════════════════════════════════════════════
     WEATHER
     ══════════════════════════════════════════════════════════ */

  function readWeatherCache() {
    try {
      const raw = storageGet(WEATHER_CACHE_KEY);
      if (!raw) return null;
      const cached = JSON.parse(raw);
      return cached && Date.now() - cached.t < WEATHER_CACHE_TTL ? cached.data : null;
    } catch (e) {
      return null;
    }
  }

  function weatherUnavailable(message) {
    setText('weatherCondition', message || 'Weather unavailable');
    setText('weatherCity', '—');
  }

  function renderWeather(data) {
    const cur = data.current;

    setText('weatherCity', data.location.name);
    setText('weatherTemp', Math.round(num(cur.temp_c)) + '°C');
    setText('weatherCondition', (cur.condition && cur.condition.text) || '—');
    setText('weatherHumidity', Math.round(num(cur.humidity)));
    setText('weatherWind', Math.round(num(cur.wind_kph)));

    const icon = $('weatherIcon');
    if (icon) {
      let src = (cur.condition && cur.condition.icon) || '';
      if (src.indexOf('//') === 0) src = 'https:' + src;

      if (/^https:\/\//.test(src)) {
        icon.src = src;
        icon.alt = (cur.condition && cur.condition.text) || '';
        icon.hidden = false;
      } else {
        icon.hidden = true;
      }
    }
  }

  /**
   * The single location prompt for the whole dashboard. Weather and
   * Nearby Fuel never ask the browser themselves — they wait for the
   * position this produces (or the cached one) via RevloLocation.
   */
  function initLocation() {
    const loc = window.RevloLocation;
    if (!loc) return;

    loc.ensure({
      accuracy: 'low',
      mount: document.querySelector('.overview-section'),
      reason: 'Show local weather and nearby fuel prices.'
    }).catch((err) => console.error('Location setup failed:', err));
  }

  function loadWeather() {
    if (!$('weatherCard')) return;

    const cached = readWeatherCache();
    if (cached) {
      renderWeather(cached);
      return;
    }

    const loc = window.RevloLocation;
    if (!loc) {
      weatherUnavailable();
      return;
    }

    let started = false;

    async function fetchWeather(position) {
      if (started) return;
      started = true;

      try {
        const res = await fetch(
          API.WEATHER + '?lat=' + encodeURIComponent(position.lat.toFixed(4)) +
            '&lon=' + encodeURIComponent(position.lng.toFixed(4)),
          { credentials: 'same-origin', headers: { Accept: 'application/json' } }
        );
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const data = await res.json();
        if (!data || !data.location || !data.location.name || !data.current || data.current.temp_c == null) {
          throw new Error('Unexpected weather response');
        }

        storageSet(WEATHER_CACHE_KEY, JSON.stringify({ t: Date.now(), data }));
        renderWeather(data);
      } catch (err) {
        console.error('Weather failed:', err);
        started = false; // allow a later location event to retry
        weatherUnavailable();
      }
    }

    loc.getPosition({ accuracy: 'low' })
      .then(fetchWeather)
      .catch((err) => weatherUnavailable(LOCATION_MESSAGES[err && err.code]));

    // Position arrives later: user taps "Enable location", or turns it on in settings.
    document.addEventListener('revlo:location', (e) => {
      if (!started && e.detail) fetchWeather(e.detail);
    });
  }

  // for the vehicle 

    /* ══════════════════════════════════════════════════════════
     ENERGY MODE — petrol/diesel/CNG vs electric
     ══════════════════════════════════════════════════════════ */

  function applyEnergyMode() {
    const unit = (AppState.vehicle && AppState.vehicle.energyUnit) || 'liter';
    const isEv = unit === 'kwh';

    setText('nearbyTitle',   isEv ? 'Nearby Charging' : 'Nearby Fuel');
    setText('refuelBtnText', isEv ? 'Charge' : 'Refuel');

    const nearbyIcon = $('nearbyIcon');
    if (nearbyIcon) nearbyIcon.className = 'fa-solid ' + (isEv ? 'fa-charging-station' : 'fa-gas-pump');

    const btnIcon = $('refuelBtnIcon');
    if (btnIcon) btnIcon.className = 'fa-solid ' + (isEv ? 'fa-bolt' : 'fa-plus');

    // The fuel-card recommendation is a petrol/diesel idea, so hide it for EVs.
    const rec = $('fuelCardRecommendation');
    if (rec) rec.style.display = isEv ? 'none' : '';
  }


  /* ══════════════════════════════════════════════════════════
     SMART FUEL CARD — PERSONALISED SIGNALS
     No fake match %, no provider names, no assumed savings.
     ══════════════════════════════════════════════════════════ */

  function classifyFuelUsage(refuelCount) {
    if (refuelCount === 0) return { label: 'Getting started', level: 'low' };
    if (refuelCount >= 8)  return { label: 'High',            level: 'high' };
    if (refuelCount >= 4)  return { label: 'Regular',         level: 'medium' };
    return { label: 'Occasional', level: 'low' };
  }

  function classifyDrivingPattern(monthlyDistance, refuelCount) {
    if (monthlyDistance >= 2000) return 'High';
    if (monthlyDistance >= 1000) return 'Frequent';
    if (monthlyDistance >= 400)  return 'Regular';

    // Distance unavailable or small — fall back to refuel activity.
    if (refuelCount >= 8) return 'Frequent';
    if (refuelCount >= 4) return 'Regular';
    if (refuelCount > 0)  return 'Occasional';
    return 'Getting started';
  }

  function buildFuelCardReason(usage, pattern, spend) {
    if (usage.level === 'high' && spend > 0) {
      return 'Your regular fuel activity and fuel spending suggest that exploring fuel-card benefits may be worthwhile.';
    }
    if (usage.level === 'high') {
      return 'Your frequent fuel activity suggests that a fuel-card option may be worth exploring.';
    }
    if (pattern === 'High' && spend > 0) {
      return 'Your driving pattern and fuel spending suggest that a fuel-card option may be useful for you.';
    }
    if (pattern === 'Frequent') {
      return 'You appear to use your vehicle frequently, so exploring fuel-card benefits may be worthwhile.';
    }
    if (spend > 0) {
      return 'Your fuel spending indicates that it may be worth exploring options designed for regular fuel users.';
    }
    // Not enough data — never make a confident recommendation.
    return 'Revlo is still learning your driving pattern. As more usage data becomes available, your recommendations can become more relevant.';
  }

  function renderFuelCardRecommendation() {
    const usageEl   = $('fcrFuelUsage');
    const patternEl = $('fcrDrivingPattern');
    const spendEl   = $('fcrFuelSpend');
    const reasonEl  = $('fcrRecommendationReason');

    if (!usageEl && !patternEl && !spendEl && !reasonEl) return;

    const metrics = AppState.metrics || {};
    const refuelCount = AppState.refuels.length;

    const usage = classifyFuelUsage(refuelCount);
    const pattern = classifyDrivingPattern(num(metrics.distanceThisMonth), refuelCount);
    const spend = num(metrics.thisMonthFuel) > 0 ? num(metrics.thisMonthFuel) : num(metrics.lastMonthFuel);

    if (usageEl)   usageEl.textContent = usage.label;
    if (patternEl) patternEl.textContent = pattern;
    if (spendEl)   spendEl.textContent = spend > 0 ? fmtINR(spend) : '—';
    if (reasonEl)  reasonEl.textContent = buildFuelCardReason(usage, pattern, spend);
  }


  /* ══════════════════════════════════════════════════════════
     SMART FUEL CARD — INTEREST MODAL
     Registers interest only. This is NOT a card application.
     ══════════════════════════════════════════════════════════ */

  function initFuelCardInterest() {
    const section   = $('fuelCardRecommendation');
    const openBtn   = $('fcrInterestedBtn');
    const modal     = $('fcrInterestModal');
    const backdrop  = $('fcrModalBackdrop');
    const closeBtn  = $('fcrModalClose');
    const form      = $('fcrInterestForm');
    const nameInput = $('fcrInterestName');
    const contactInput = $('fcrInterestContact');
    const consentInput = $('fcrInterestConsent');
    const submitBtn = $('fcrInterestSubmit');
    const submitLabel = submitBtn ? submitBtn.querySelector('.fcr-submit-text') : null;
    const successEl = $('fcrInterestSuccess');
    const successClose = $('fcrSuccessClose');

    if (!section || !openBtn || !modal || !form) return;

    const SUBMIT_TEXT = 'Register My Interest';
    const REQUEST_TIMEOUT_MS = 15000;
    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const PHONE_RE = /^[+]?[\d\s()-]{8,16}$/;

    let isSubmitting = false;
    let lastFocused = null;
    let errorEl = null;

    /* ── inline error message (replaces alert()) ── */
    function showFormError(message) {
      if (!errorEl) {
        errorEl = document.createElement('p');
        errorEl.setAttribute('role', 'alert');
        errorEl.style.cssText = 'margin:0 0 12px;color:var(--revlo-red);font-size:9px;font-weight:600;';
        if (submitBtn && submitBtn.parentNode === form) {
          form.insertBefore(errorEl, submitBtn);
        } else {
          form.appendChild(errorEl);
        }
      }
      errorEl.textContent = message || '';
      errorEl.hidden = !message;
    }

    function setSubmitting(flag) {
      isSubmitting = flag;
      if (submitBtn) {
        submitBtn.disabled = flag;
        if (flag) submitBtn.setAttribute('aria-busy', 'true'); else submitBtn.removeAttribute('aria-busy');
      }
      if (submitLabel) submitLabel.textContent = flag ? 'Registering...' : SUBMIT_TEXT;
    }

    function markInvalid(field, message) {
      if (field) {
        field.setAttribute('aria-invalid', 'true');
        field.focus();
      }
      showFormError(message);
      return false;
    }

    /* ── validation ── */
    function validate() {
      [nameInput, contactInput].forEach((f) => f && f.removeAttribute('aria-invalid'));
      showFormError('');

      const name = nameInput ? nameInput.value.trim() : '';
      if (name.length < 2 || name.length > 100) {
        return markInvalid(nameInput, 'Please enter your name (2–100 characters).');
      }

      const contact = contactInput ? contactInput.value.trim() : '';
      const digits = contact.replace(/\D/g, '');
      const validPhone = PHONE_RE.test(contact) && digits.length >= 8 && digits.length <= 13;
      if (!EMAIL_RE.test(contact) && !validPhone) {
        return markInvalid(contactInput, 'Enter a valid email address or mobile number.');
      }

      if (!consentInput || !consentInput.checked) {
        return markInvalid(consentInput, 'Please tick the box so we may contact you.');
      }

      return true;
    }

    /* ── open / close ── */
    function openModal() {
      if (isSubmitting) return;
      lastFocused = document.activeElement;
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('fcr-modal-open');
      window.setTimeout(() => { if (nameInput && !form.classList.contains('hidden')) nameInput.focus(); }, 120);
    }

    function resetForm() {
      form.reset();
      form.querySelectorAll('input').forEach((f) => f.removeAttribute('aria-invalid'));
      showFormError('');
      setSubmitting(false);
      form.classList.remove('hidden');
      if (successEl) successEl.classList.add('hidden');
    }

    function closeModal() {
      if (isSubmitting) return;

      const wasSuccess = successEl && !successEl.classList.contains('hidden');

      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('fcr-modal-open');

      // Never reopen onto a stale success screen.
      if (wasSuccess) resetForm();

      if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
    }

    /* ── submit ── */
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (isSubmitting || !validate()) return;

      setSubmitting(true);

      const controller = new AbortController();
      const timer = window.setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

      try {
        const formData = new FormData(form);
        const csrf = getCsrfToken();

        if (AppState.activeVehicleId) formData.set('vehicle_id', AppState.activeVehicleId);
        if (csrf) formData.set('csrf_token', csrf);

        const headers = { 'X-Requested-With': 'XMLHttpRequest' };
        if (csrf) headers['X-CSRF-Token'] = csrf;

        const res = await fetch(API.FUEL_INTEREST, {
          method: 'POST',
          body: formData,
          credentials: 'same-origin',
          headers,
          signal: controller.signal
        });

        const result = await res.json().catch(() => null);

        if (!res.ok || !result || !result.success) {
          throw new Error((result && result.message) || 'Unable to register your interest.');
        }

        setSubmitting(false);
        form.classList.add('hidden');
        if (successEl) successEl.classList.remove('hidden');
      } catch (err) {
        console.error('Fuel card interest error:', err);
        setSubmitting(false);
        showFormError(
          err && err.name === 'AbortError'
            ? 'The request timed out. Please try again.'
            : (err && err.message) || 'Something went wrong. Please try again.'
        );
      } finally {
        window.clearTimeout(timer);
      }
    });

    /* ── events ── */
    openBtn.addEventListener('click', (e) => { e.preventDefault(); openModal(); });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);
    if (successClose) successClose.addEventListener('click', () => { resetForm(); closeModal(); });

    if (nameInput) nameInput.addEventListener('input', () => {
      const len = nameInput.value.trim().length;
      if (len >= 2 && len <= 100) nameInput.removeAttribute('aria-invalid');
    });
    if (contactInput) contactInput.addEventListener('input', () => {
      if (contactInput.value.trim()) contactInput.removeAttribute('aria-invalid');
    });

    document.addEventListener('keydown', (e) => {
      if (!modal.classList.contains('open')) return;

      if (e.key === 'Escape') {
        closeModal();
        return;
      }

      // Keep keyboard focus inside the dialog.
      if (e.key === 'Tab') {
        const focusable = Array.prototype.filter.call(
          modal.querySelectorAll('button, input, a[href], select, textarea, [tabindex]:not([tabindex="-1"])'),
          (el) => !el.disabled && el.offsetParent !== null
        );
        if (!focusable.length) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('fcr-modal-open');
  }


  /* ══════════════════════════════════════════════════════════
     COMPATIBILITY EXPORTS
     near-by-fuel.js and fuel-tank.js load after this file and may
     rely on these former globals. Delete this block once you've
     confirmed (search those two files) that none are used.
     ══════════════════════════════════════════════════════════ */

  Object.assign(window, {
    AppState,
    esc,
    setText,
    show,
    hide,
    fmtINR,
    formatDate,
    DEFAULT_UNIT_PRICE,
    renderFuelCardRecommendation
  });

})();