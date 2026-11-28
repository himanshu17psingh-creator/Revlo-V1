/*
====================================================================
 REVLO — fuel-tank.js  (v2.1 — production)

 Wires the "Fuel Tank" dashboard card to:
   api/get-tank-status.php        snapshot-based range
   api/update-current-odometer.php on-demand exact check-in

 Fixes vs v1
 - The check-in used window.revloDashData.vehicle FIRST, which is
   frozen at page load. After a vehicle switch it would have saved
   the odometer to the WRONG vehicle. The vehicle id now comes from
   the switch event / AppState, which are always current.
 - A vehicle switch resets the open check-in form and status.
 - Overlapping loads are cancelled (fast switching can't show the
   previous vehicle's range).
 - No innerHTML for server values; HTTP status is checked.

 Fix in v2.1
 - The card could show "0% · 69.04 L" (percentage contradicting the
   litres). That happens when the vehicle's tank capacity is missing or
   wrong on the server, so the percentage is meaningless. The card now
   shows litres only whenever the percentage can't be trusted, and all
   server numbers are validated before display.
====================================================================
*/

(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);

  const els = {
    range:         $('fuelTankRange'),

    title:         $('fuelTankTitle'),
    icon:          $('fuelTankIcon'),
    leftLabel:     $('fuelTankLeftLabel'),
    mileageLabel:  $('fuelTankMileageLabel'),

    subtitle:      $('fuelTankSubtitle'),
    left:          $('fuelTankLeft'),
    mileage:       $('fuelTankMileage'),
    checkinPrompt: $('fuelTankCheckinPrompt'),
    checkinLink:   $('fuelTankCheckinLink'),
    checkinForm:   $('fuelTankCheckinForm'),
    odoInput:      $('fuelTankOdoInput'),
    odoSaveBtn:    $('fuelTankOdoSave'),
    checkinStatus: $('fuelTankCheckinStatus')
  };

  if (!els.range) return;

  const API = Object.freeze({
    STATUS:   'api/get-tank-status.php',
    CHECKIN:  'api/update-current-odometer.php'
  });

  const DEFAULT_SUBTITLE = 'Estimated Range Remaining';
  const REQUEST_TIMEOUT_MS = 12000;


    const COMMON_REASONS = Object.freeze({
    vehicle_not_found: 'No vehicle selected',
    no_vehicle:        'No vehicle selected',
    auth:              'Sign in to see your range'
  });

  const UNIT_COPY = Object.freeze({
    liter: {
      title: 'Fuel Tank', icon: 'fa-gas-pump', leftLabel: 'Fuel Left', mileageLabel: 'Avg Mileage',
      mileageUnit: 'km/L', leftUnit: 'L',
      reasons: {
        insufficient_refuels: 'Log 2 refuels with odometer readings to see your range',
        no_fuel_data:         'Log a refuel with an odometer reading to see your range',
        bad_odometer:         'Check your latest odometer entry'
      }
    },
    kg: {
      title: 'CNG Tank', icon: 'fa-gas-pump', leftLabel: 'Gas Left', mileageLabel: 'Avg Mileage',
      mileageUnit: 'km/kg', leftUnit: 'kg',
      reasons: {
        insufficient_refuels: 'Log 2 refuels with odometer readings to see your range',
        no_fuel_data:         'Log a refuel with an odometer reading to see your range',
        bad_odometer:         'Check your latest odometer entry'
      }
    },
    kwh: {
      title: 'Battery', icon: 'fa-car-battery', leftLabel: 'Charge Left', mileageLabel: 'Avg Efficiency',
      mileageUnit: 'km/kWh', leftUnit: 'kWh',
      reasons: {
        insufficient_charges: 'Log 2 charges with battery % and odometer to see your range',
        no_battery_capacity:  'Add your battery size (kWh) to see your range',
        bad_odometer:         'Check your latest odometer entry'
      }
    }
  });

  let currentUnit = 'liter';

  function unitCopy() { return UNIT_COPY[currentUnit] || UNIT_COPY.liter; }

  function stateUnit() {
    const s = window.AppState;
    return (s && s.vehicle && s.vehicle.energyUnit) || null;
  }

  /** Switches the card's static labels and icon to the vehicle's energy unit. */
  function applyUnit(unit) {
    if (!UNIT_COPY[unit]) return;
    currentUnit = unit;
    const c = UNIT_COPY[unit];
    if (els.title)        els.title.textContent        = c.title;
    if (els.leftLabel)    els.leftLabel.textContent    = c.leftLabel;
    if (els.mileageLabel) els.mileageLabel.textContent = c.mileageLabel;
    if (els.icon)         els.icon.className           = 'fa-solid ' + c.icon;
  }

  // const EMPTY_REASONS = Object.freeze({
  //   insufficient_refuels: 'Log 2 refuels with odometer readings to see your range',
  //   no_fuel_data:         'Log a refuel with an odometer reading to see your range',
  //   bad_odometer:         'Check your latest odometer entry',
  //   vehicle_not_found:    'No vehicle selected',
  //   no_vehicle:           'No vehicle selected',
  //   auth:                 'Sign in to see your fuel range'
  // });

  let hasUsableData = false;
  let loadController = null;
  let switchedVehicleId = null;   // set by revlo:vehicleSwitched


  /* ── helpers ── */

  const show = (el) => { if (el) el.classList.remove('hidden'); };
  const hide = (el) => { if (el) el.classList.add('hidden'); };

  function setRange(value) {
    els.range.textContent = String(value);
    const unit = document.createElement('span');
    unit.className = 'ov-unit';
    unit.textContent = 'km';
    els.range.appendChild(unit);
  }

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
  }

  /** Always-current vehicle id: switch event → AppState → server snapshot. */
  function currentVehicleId() {
    const state = window.AppState;
    return switchedVehicleId
      ?? (state && (state.activeVehicleId ?? (state.vehicle && state.vehicle.id)))
      ?? (window.revloDashData && window.revloDashData.activeVehicleId)
      ?? null;
  }

  async function fetchJson(url, options, timeoutMs) {
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), timeoutMs || REQUEST_TIMEOUT_MS);

    try {
      const res = await fetch(url, { ...options, signal: controller.signal });
      const data = await res.json().catch(() => null);
      return { res, data };
    } finally {
      window.clearTimeout(timer);
    }
  }


  /* ── number formatting (server values may be strings / null) ── */

  function toNum(value) {
    if (value === null || value === undefined || value === '') return null;
    const n = Number(value);
    return Number.isFinite(n) ? n : null;
  }

    function formatFuelLeft(data) {
    const litres = toNum(data.remaining_fuel_liters);
    const pct = toNum(data.fuel_percentage);

    if (litres === null && pct === null) return '--';
    if (litres === null) return Math.round(pct) + '%';

    const litreText = (Math.round(litres * 10) / 10) + ' ' + unitCopy().leftUnit;
    const pctTrusted = pct !== null && pct >= 0 && pct <= 100 && !(pct === 0 && litres > 0);

    return pctTrusted ? Math.round(pct) + '% · ' + litreText : litreText;
  }

  function setEmptyState(reason) {
    hasUsableData = false;
    setRange('--');
    els.subtitle.textContent = COMMON_REASONS[reason] || unitCopy().reasons[reason] || 'Not enough data yet';
    els.left.textContent = '--';
    els.mileage.textContent = '-- ' + unitCopy().mileageUnit;
    hide(els.checkinPrompt);
    hide(els.checkinForm);
  }

  function setLoadingState() {
    setRange('--');
    els.subtitle.textContent = 'Loading…';
    els.left.textContent = '--';
    els.mileage.textContent = '-- ' + unitCopy().mileageUnit;
  }

  function render(data, subtitleText) {
    hasUsableData = true;

    const range = toNum(data.remaining_range_km);
    const mileage = toNum(data.average_mileage_kmpl);

    setRange(range === null ? '--' : Math.round(range));
    els.subtitle.textContent = subtitleText || DEFAULT_SUBTITLE;
    els.left.textContent = formatFuelLeft(data);
    els.mileage.textContent = mileage === null
      ? '-- ' + unitCopy().mileageUnit
      : (Math.round(mileage * 10) / 10) + ' ' + unitCopy().mileageUnit;
    show(els.checkinPrompt);
  }

  /**
   * "63% · 40.2 L" normally. When the percentage contradicts the litres
   * (0% with fuel left, or over 100%) the tank capacity is missing or
   * wrong on the server — show litres only rather than a wrong percent.
   */
  // function formatFuelLeft(data) {
  //   const litres = toNum(data.remaining_fuel_liters);
  //   const pct = toNum(data.fuel_percentage);

  //   if (litres === null && pct === null) return '--';
  //   if (litres === null) return Math.round(pct) + '%';

  //   const litreText = (Math.round(litres * 10) / 10) + ' L';
  //   const pctTrusted = pct !== null && pct >= 0 && pct <= 100 && !(pct === 0 && litres > 0);

  //   return pctTrusted ? Math.round(pct) + '% · ' + litreText : litreText;
  // }

  /* ── card states ── */

  // function setEmptyState(reason) {
  //   hasUsableData = false;
  //   setRange('--');
  //   els.subtitle.textContent = EMPTY_REASONS[reason] || 'Not enough data yet';
  //   els.left.textContent = '--';
  //   els.mileage.textContent = '-- km/L';
  //   hide(els.checkinPrompt);
  //   hide(els.checkinForm);
  // }

  // function setLoadingState() {
  //   setRange('--');
  //   els.subtitle.textContent = 'Loading…';
  //   els.left.textContent = '--';
  //   els.mileage.textContent = '-- km/L';
  // }

  // function render(data, subtitleText) {
  //   hasUsableData = true;

  //   const range = toNum(data.remaining_range_km);
  //   const mileage = toNum(data.average_mileage_kmpl);

  //   setRange(range === null ? '--' : Math.round(range));
  //   els.subtitle.textContent = subtitleText || DEFAULT_SUBTITLE;
  //   els.left.textContent = formatFuelLeft(data);
  //   els.mileage.textContent = mileage === null ? '-- km/L' : (Math.round(mileage * 10) / 10) + ' km/L';
  //   show(els.checkinPrompt);
  // }


  /* ── load tank status ── */

  async function loadTankStatus() {
    if (loadController) loadController.abort();
    const controller = new AbortController();
    loadController = controller;

    setLoadingState();

    try {
      const res = await fetch(API.STATUS, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        signal: controller.signal
      });
      const data = await res.json().catch(() => null);

      // A newer load started while this one was in flight — drop it.
      if (loadController !== controller) return;
            if (data && data.energy_unit) applyUnit(data.energy_unit);

      if (!data || !data.success) {
        setEmptyState(data && data.reason);
        return;
      }

      render(data);
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      console.error('Tank status fetch failed:', err);
      setEmptyState(null);
    } finally {
      if (loadController === controller) loadController = null;
    }
  }


  /* ── check-in flow ── */

  function showCheckinStatus(message, isError) {
    if (!els.checkinStatus) return;
    els.checkinStatus.textContent = message;
    els.checkinStatus.classList.remove('hidden');
    els.checkinStatus.classList.toggle('error', !!isError);
    els.checkinStatus.classList.toggle('success', !isError);
  }

  function resetCheckin() {
    hide(els.checkinForm);
    if (els.odoInput) els.odoInput.value = '';
    if (els.checkinStatus) {
      els.checkinStatus.textContent = '';
      els.checkinStatus.classList.add('hidden');
    }
  }

  if (els.checkinStatus) els.checkinStatus.setAttribute('role', 'status');

  if (els.checkinLink) {
    els.checkinLink.addEventListener('click', (e) => {
      e.preventDefault();
      if (!hasUsableData) return;
      hide(els.checkinPrompt);
      show(els.checkinForm);
      if (els.odoInput) els.odoInput.focus();
    });
  }

  if (els.odoInput) {
    els.odoInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && els.odoSaveBtn) {
        e.preventDefault();
        els.odoSaveBtn.click();
      }
    });
  }

  if (els.odoSaveBtn) {
    els.odoSaveBtn.addEventListener('click', async () => {
      const vehicleId = currentVehicleId();
      const currentOdometer = parseFloat(els.odoInput ? els.odoInput.value : '');

      if (!Number.isFinite(currentOdometer) || currentOdometer <= 0) {
        showCheckinStatus('Enter a valid odometer reading.', true);
        return;
      }
      if (!vehicleId) {
        showCheckinStatus('No vehicle selected.', true);
        return;
      }

      const csrfToken = getCsrfToken();
      const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
      if (csrfToken) headers['X-CSRF-Token'] = csrfToken;

      els.odoSaveBtn.disabled = true;
      els.odoSaveBtn.textContent = 'Checking...';

      try {
        const { res, data } = await fetchJson(API.CHECKIN, {
          method: 'POST',
          headers,
          credentials: 'same-origin',
          body: JSON.stringify({
            vehicle_id: vehicleId,
            current_odometer: currentOdometer,
            csrf_token: csrfToken
          })
        });

        if (!res.ok || !data || !data.success) {
          showCheckinStatus((data && data.message) || 'Could not check range.', true);
          return;
        }

        // The user may have switched vehicles while this was in flight.
        if (String(vehicleId) !== String(currentVehicleId())) return;

                if (data.energy_unit) applyUnit(data.energy_unit);

        render(data, 'Range as of your last check-in');
        hide(els.checkinForm);
        if (els.odoInput) els.odoInput.value = '';
        showCheckinStatus('Updated.', false);
      } catch (err) {
        console.error('Odometer check-in failed:', err);
        showCheckinStatus(
          err && err.name === 'AbortError'
            ? 'The request timed out — please try again.'
            : 'Connection error — please try again.',
          true
        );
      } finally {
        els.odoSaveBtn.disabled = false;
        els.odoSaveBtn.textContent = 'Check';
      }
    });
  }


  /* ── lifecycle ── */

  // dashboard.js fires this after every render, with AppState already updated,
  // so the labels are right before the tank request even returns.
  document.addEventListener('revlo:dashboardRendered', () => {
    const unit = stateUnit();
    if (unit) applyUnit(unit);
  });

  document.addEventListener('revlo:vehicleSwitched', (event) => {
    switchedVehicleId = (event.detail && event.detail.id) || null;
    resetCheckin();
    loadTankStatus();
  });

  if (document.readyState === 'complete') {
    loadTankStatus();
  } else {
    window.addEventListener('load', loadTankStatus);
  }
})();