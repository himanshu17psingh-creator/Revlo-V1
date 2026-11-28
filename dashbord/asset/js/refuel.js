/**
 * refuel.js — page logic for refuel.php  (ES module)
 *
 * Location: dashbord/asset/js/refuel.js
 * Imports:  ./qr-scanner.js  (camera + QR decoding, reusable)
 *           ./upi.js         (UPI QR parsing + launch-link builder)
 *
 * Flow:  Stage 1 (amount, price, fill level) → Stage 2 (odometer, fuel details)
 *        → optional skip-confirm → QR scan → confirm payment
 *        → save the fill (keepalive) → open the user's UPI app
 *        → user comes back → "Did the payment go through?" → refuel-confirm.php
 *
 * Rules this file follows:
 *   1. The fill is ALWAYS logged. Paying is separate and never required.
 *   2. The fill is saved BEFORE the user leaves for the UPI app, and a copy
 *      is kept on the phone, so a weak network or a killed tab can't lose it.
 *   3. Every save carries a client_ref, so a retry is recognisable as the
 *      same fill (the server dedupes on it once save-refuel.php supports it).
 *   4. For upi:// pump QRs the original link is passed to the UPI app
 *      untouched. Test/compare with  refuel.php?upimode=rebuild
 *   5. After the UPI app, the user always lands on refuel-confirm.php —
 *      never on a frozen "Saving..." button.
 *   6. A stale/mismatched upi.js can never kill the page: upi.js is imported
 *      as a namespace and every function from it has a safe fallback.
 */

import { QrScanner } from "./qr-scanner.js";
import * as upi from "./upi.js";

/* upi.js is imported as a namespace (not by name) on purpose. With named
   imports, one missing export — e.g. a phone still holding an older cached
   upi.js — makes the browser refuse to run this ENTIRE file, and the page
   goes silently dead. Here a missing helper just falls back to the older
   behaviour (a rebuilt link), so the page keeps working. */
const parseUpiQr    = upi.parseUpiQr;
const isPassThrough = upi.isPassThrough || (() => false);
const buildLaunchUri = upi.buildLaunchUri || ((payee, o = {}) => upi.buildUpiUri({
  vpa: payee.vpa,
  name: payee.name,
  mc: payee.mc,
  amount: o.amount,
  note: o.note
}));

/* Self-hosted jsQR is preferred; the CDN copy is only a safety net. */
const JSQR_LOCAL = "js/vendor/jsQR.min.js";
const JSQR_CDN   = "https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js";

/* How the UPI app is launched for upi:// QRs: "passthrough" | "rebuild".
   Default is pass-through; ?upimode=rebuild flips it for on-the-ground testing. */
const UPI_MODE = (() => {
  const m = new URLSearchParams(window.location.search).get("upimode");
  return (m === "rebuild" || m === "passthrough") ? m : "passthrough";
})();
const PASS_THROUGH = UPI_MODE === "passthrough";

/* A saved-but-unanswered payment is only resumed for this long. */
const PENDING_KEY    = "revlo_refuel_pending";
const PENDING_TTL_MS = 45 * 60 * 1000;

/* If the page never goes to the background after opening the UPI link
   (no UPI app / link ignored), ask the outcome question anyway. */
const LAUNCH_WATCH_MS = 4000;

function loadScript(src) {
  return new Promise((resolve, reject) => {
    const s = document.createElement("script");
    s.src = src;
    s.onload = () => resolve();
    s.onerror = () => { s.remove(); reject(new Error("Failed to load " + src)); };
    document.head.appendChild(s);
  });
}

let jsQrReady = null;
function ensureJsQr() {
  if (typeof window.jsQR === "function") return Promise.resolve();
  if (!jsQrReady) {
    jsQrReady = loadScript(JSQR_LOCAL)
      .catch(() => loadScript(JSQR_CDN))
      .then(() => {
        if (typeof window.jsQR !== "function") throw new Error("jsQR not available");
      })
      .catch((err) => { jsQrReady = null; throw err; });
  }
  return jsQrReady;
}

function newClientRef() {
  if (window.crypto && typeof window.crypto.randomUUID === "function") {
    return window.crypto.randomUUID();
  }
  return "r" + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
}

document.addEventListener("DOMContentLoaded", () => {

  // refuel.php checks this flag: if it never appears, the page shows a "reload" bar
  // instead of leaving the user on a form that silently does nothing.
  window.__refuelReady = true;

  const amountInput   = document.getElementById("fuelAmount");
  const priceInput    = document.getElementById("fuelPrice");
  const odometerInput = document.getElementById("odometerKm");
  const payBtn        = document.getElementById("payNowBtn");

  // Nothing to wire up on the empty / error states of refuel.php.
  if (!payBtn || !amountInput || !priceInput || !odometerInput) return;

    const IS_EV = !!window.isEv;
  const energyInput       = document.getElementById("energyKwh");
  const batteryStartInput = document.getElementById("batteryStartPct");
  const batteryEndInput   = document.getElementById("batteryEndPct");

  /* null = blank, NaN = invalid, otherwise a whole number 0–100 */
  function readPct(input) {
    if (!input || input.value.trim() === "") return null;
    const n = Number(input.value);
    return Number.isInteger(n) && n >= 0 && n <= 100 ? n : NaN;
  }

  function evBatteryError() {
    const s = readPct(batteryStartInput);
    const e = readPct(batteryEndInput);
    if (Number.isNaN(s) || Number.isNaN(e)) return "Battery % must be a whole number from 0 to 100.";
    if (s !== null && e !== null && e <= s) return "Battery % after charging must be higher than before.";
    return null;
  }

  /* EV: price per kWh = amount ÷ kWh, kept in the hidden #fuelPrice so the
     rest of the page (payload, validation) works unchanged. */
  function syncEvPrice() {
    if (!IS_EV || !energyInput) return;
    const amount = parseFloat(amountInput.value);
    const kwh    = parseFloat(energyInput.value);
    const text   = document.getElementById("evPriceText");
    if (amount > 0 && kwh > 0) {
      priceInput.value = (amount / kwh).toFixed(4);
      if (text) text.textContent = "≈ ₹" + (amount / kwh).toFixed(2) + " per kWh";
    } else {
      priceInput.value = "";
      if (text) text.textContent = "Enter the kWh shown on your charger receipt or app.";
    }
  }

  if (IS_EV && energyInput) {
    amountInput.addEventListener("input", syncEvPrice);
    energyInput.addEventListener("input", syncEvPrice);
    syncEvPrice();
  }

  function evSkipMessage(missingOdometer, missingBattery) {
    if (missingOdometer && missingBattery) {
      return "Without today's odometer reading and battery % before and after, this charge won't count toward your efficiency (km/kWh) or range. Charging cost is still saved either way.";
    }
    if (missingOdometer) {
      return "Without today's odometer reading, this charge won't count toward your efficiency or cost/km. Charging cost is still saved either way.";
    }
    return "Without battery % before and after, this charge can't be used to work out your efficiency or charge left. Charging cost is still saved either way.";
  }

  const stageOne = document.querySelector(".refuel-stage-one");
  const stageTwo = document.querySelector(".refuel-stage-two");

  let stageTwoVisible = false;
  let isSaving = false;

  const companySelect = document.getElementById("fuelCompany");
  const gradeSelect   = document.getElementById("fuelGrade");

  /* =========================
     FUEL GRADE FALLBACK OPTION
     Shown for every company, injected client-side rather than
     stored once-per-company in the DB.
  ========================= */
  const REGULAR_FALLBACK = { code: "regular_unspecified", display_name: "Regular / Not sure" };

  /* =========================
     FUEL COMPANY / GRADE WIRING
     Only runs if the fields were rendered (petrol/diesel vehicles).
     window.fuelGradesByCompany is keyed by company CODE, matching the
     <option value="..."> on #fuelCompany.
  ========================= */
  function populateGradesFor(companyCode) {
    if (!gradeSelect) return;

    gradeSelect.innerHTML = "";

    const grades = (companyCode && companyCode !== "other" && window.fuelGradesByCompany)
      ? (window.fuelGradesByCompany[companyCode] || [])
      : [];

    [REGULAR_FALLBACK, ...grades].forEach(g => {
      const opt = document.createElement("option");
      opt.value = g.code;
      opt.textContent = g.display_name;
      gradeSelect.appendChild(opt);
    });

    if (window.lastFuelGrade) {
      const match = Array.from(gradeSelect.options).find(o => o.value === window.lastFuelGrade);
      if (match) gradeSelect.value = window.lastFuelGrade;
    }
  }

  if (window.showFuelVariantFields && companySelect && gradeSelect) {
    populateGradesFor(companySelect.value);
    companySelect.addEventListener("change", () => populateGradesFor(companySelect.value));
  }

  /* =========================
     TAP TO USE MY LOCATION
     Reuses near-byfs.php. Runs only on tap — never on page load.
     Purely a convenience prefill for fuel company / price.
  ========================= */
  const useLocationBtn  = document.getElementById("useLocationBtn");
  const locateStatus    = document.getElementById("locateStatus");
  const stationIdInput  = document.getElementById("stationId");
  const stationLatInput = document.getElementById("stationLat");
  const stationLngInput = document.getElementById("stationLng");

  const BRAND_TO_COMPANY_CODE = {
    "IOCL": "ioc",
    "BPCL": "bpcl",
    "HPCL": "hpcl",
    "Jio-BP": "jio_bp",
    "Shell": "shell",
    "Reliance": "reliance",
    "Nayara": "nayara",
    "Other": "other"
  };

  const AUTO_MATCH_RADIUS_KM = 0.15;

  function setLocateStatus(text) {
    if (!locateStatus) return;
    if (!text) {
      locateStatus.hidden = true;
      return;
    }
    locateStatus.hidden = false;
    locateStatus.textContent = text;
  }

  function resetLocateButton() {
    if (!useLocationBtn) return;
    useLocationBtn.disabled = false;
    useLocationBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Use my location';
  }

  function cheapestGradeAt(station) {
    if (!station || !Array.isArray(station.grades) || station.grades.length === 0) return null;
    return station.grades.reduce((min, g) =>
      g.price_per_litre < min.price_per_litre ? g : min
    );
  }

  /*
====================================================================
 refuel.js — location patch
 Why this is safe to ask here: the user tapped "Use my location", so
 that tap IS the consent moment — no soft-ask card is needed. If they
 already allowed location on the dashboard, no prompt appears at all.

 Also add this line to refuel.php BEFORE the refuel.js module tag:
     <script src="js/revlo-location.js?v=<?= filemtime(__DIR__ . '/js/revlo-location.js') ?>"></script>
====================================================================
*/

  const LOCATE_ERRORS = {
    unsupported: "Location isn't available on this device — pick your company manually.",
    denied: "Location is turned off for Revlo — pick your company manually, or turn it on in your browser settings.",
    timeout: "Couldn't get your location in time — pick your company manually.",
    unavailable: "Couldn't get your location — pick your company manually."
  };

  if (useLocationBtn && window.showFuelVariantFields) {
    useLocationBtn.addEventListener("click", async () => {
      const loc = window.RevloLocation;
      if (!loc) {
        setLocateStatus(LOCATE_ERRORS.unsupported);
        return;
      }

      useLocationBtn.disabled = true;
      useLocationBtn.textContent = "Locating...";
      setLocateStatus("");

      let position;
      try {
        // Pump matching needs a precise fix, but a fix under a minute old is fine.
        position = await loc.getPosition({
          accuracy: "high",
          ask: true,
          maxAgeMs: 60000,
          timeoutMs: 10000
        });
      } catch (err) {
        resetLocateButton();
        setLocateStatus(LOCATE_ERRORS[err && err.code] || LOCATE_ERRORS.unavailable);
        return;
      }

      const lat = position.lat;
      const lng = position.lng;

      useLocationBtn.textContent = "Detecting station...";

      try {
        const url = `${window.nearbyFuelEndpoint}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}&radius_km=1`;
        const res = await fetch(url, { credentials: "include" });
        const data = await res.json();

        resetLocateButton();

        if (!data.success || !Array.isArray(data.stations) || data.stations.length === 0) {
          setLocateStatus("No fuel station detected nearby — pick your company manually.");
          return;
        }

        const closest = data.stations[0];

        if (typeof closest.distance_km !== "number" || closest.distance_km > AUTO_MATCH_RADIUS_KM) {
          setLocateStatus("Nearest station is a bit far to auto-detect — pick your company manually.");
          return;
        }

        const companyCode = BRAND_TO_COMPANY_CODE[closest.brand] || "other";

        const optionExists = Array.from(companySelect.options).some(o => o.value === companyCode);
        if (optionExists) {
          companySelect.value = companyCode;
          populateGradesFor(companyCode);
        }

        if (stationIdInput)  stationIdInput.value  = closest.station_id ?? "";
        if (stationLatInput) stationLatInput.value = lat;
        if (stationLngInput) stationLngInput.value = lng;

        const cheapestGrade = cheapestGradeAt(closest);
        if (
          priceInput.value.trim() === "" &&
          cheapestGrade &&
          typeof cheapestGrade.price_per_litre === "number" &&
          cheapestGrade.price_per_litre > 0
        ) {
          priceInput.value = cheapestGrade.price_per_litre;
        }

        const label = closest.name || closest.brand || "a nearby station";
        setLocateStatus(`Matched: ${label} (${closest.distance_km} km away)`);
      } catch (_) {
        resetLocateButton();
        setLocateStatus("Couldn't detect your station right now — pick your company manually.");
      }
    });
  }

  /* =========================
     FILL-LEVEL SLIDER
     Tap Half or Full; tap again to clear.
  ========================= */
  const fillHalfBtn   = document.getElementById("fillHalf");
  const fillFullBtn   = document.getElementById("fillFull");
  const fillTrackFill = document.getElementById("fillTrackFill");
  let selectedFillReference = null; // 0.5, 1, or null

  function setFillReference(value) {
    selectedFillReference = (selectedFillReference === value) ? null : value;

    if (fillHalfBtn) {
      const on = selectedFillReference === 0.5;
      fillHalfBtn.classList.toggle("active", on);
      fillHalfBtn.setAttribute("aria-pressed", String(on));
    }
    if (fillFullBtn) {
      const on = selectedFillReference === 1;
      fillFullBtn.classList.toggle("active", on);
      fillFullBtn.setAttribute("aria-pressed", String(on));
    }
    if (fillTrackFill) {
      fillTrackFill.style.width = (selectedFillReference ? selectedFillReference * 100 : 0) + "%";
    }
  }

  if (fillHalfBtn) fillHalfBtn.addEventListener("click", () => setFillReference(0.5));
  if (fillFullBtn) fillFullBtn.addEventListener("click", () => setFillReference(1));

  /* =========================
     TAP-PROOF FILL MARKS
     ---------------------------------------------------------
     The Not full / Full marks are tiny, absolutely-positioned buttons whose
     label hangs outside the button's own box. On a phone a finger easily
     lands on the label, next to the dot, or on a layer sitting above it —
     and a normal click listener on the button never fires.

     This safety net listens for taps at the document level (capture phase,
     so nothing above the marks can swallow them) and checks WHERE the tap
     landed: on or near a mark's dot or label counts as tapping that mark.
     Real button clicks are left to the listeners above (no double toggle),
     and taps on inputs, links or other buttons are never touched.
  ========================= */
  const FILL_TAP_SLOP_PX = 16; // extra reach around each mark, in CSS px

  function fillMarkRect(btn) {
    // Union of the button and everything drawn inside it (dot + label),
    // because the label often overflows the button's own box.
    const box = btn.getBoundingClientRect();
    let left = box.left, top = box.top, right = box.right, bottom = box.bottom;

    btn.querySelectorAll("*").forEach((el) => {
      const r = el.getBoundingClientRect();
      if (!r.width && !r.height) return;
      left   = Math.min(left, r.left);
      top    = Math.min(top, r.top);
      right  = Math.max(right, r.right);
      bottom = Math.max(bottom, r.bottom);
    });

    return {
      left:   left   - FILL_TAP_SLOP_PX,
      top:    top    - FILL_TAP_SLOP_PX,
      right:  right  + FILL_TAP_SLOP_PX,
      bottom: bottom + FILL_TAP_SLOP_PX,
      cx: (left + right) / 2,
      cy: (top + bottom) / 2
    };
  }


  function anotherLayerIsOpen() {
    return !!(
      (confirmOverlay && !confirmOverlay.classList.contains("hidden")) ||
      (paymentMethodOverlay && !paymentMethodOverlay.classList.contains("hidden")) ||
      (payConfirmOverlay && !payConfirmOverlay.classList.contains("hidden")) ||
      (qrOverlay && !qrOverlay.hidden) ||
      returnOverlay
    );
  }
//   function anotherLayerIsOpen() {
//     return !!(
//       (confirmOverlay && !confirmOverlay.classList.contains("hidden")) ||
//       (payConfirmOverlay && !payConfirmOverlay.classList.contains("hidden")) ||
//       (qrOverlay && !qrOverlay.hidden) ||
//       returnOverlay
//     );
//   }

  document.addEventListener("click", (e) => {
    if (!fillHalfBtn && !fillFullBtn) return;
    if (!stageOne || stageOne.style.display === "none") return;   // marks not on screen
    if (anotherLayerIsOpen()) return;                              // a dialog is on top
    if (e.target && e.target.closest &&
        e.target.closest("input, select, textarea, a, button, label, summary")) return; // real controls handle themselves
    if (!e.clientX && !e.clientY) return;                          // keyboard-generated click: the button handles it

    let picked = null;
    let pickedDist = Infinity;

    [[fillHalfBtn, 0.5], [fillFullBtn, 1]].forEach(([btn, value]) => {
      if (!btn) return;
      const r = fillMarkRect(btn);
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) return;
      const dist = Math.hypot(e.clientX - r.cx, e.clientY - r.cy);
      if (dist < pickedDist) { picked = value; pickedDist = dist; }
    });

    if (picked !== null) setFillReference(picked);
  }, true);

  /* =========================
     LAST ODOMETER CONTEXT
  ========================= */
  const lastReadingEl  = document.getElementById("odoLastReading");
  const lastReadingVal = document.getElementById("odoLastValue");

  if (lastReadingEl && lastReadingVal) {
    const lastOdoRaw = odometerInput.dataset.lastOdo;
    if (lastOdoRaw && lastOdoRaw.trim() !== "") {
      lastReadingVal.textContent = Number(lastOdoRaw).toLocaleString("en-IN");
      lastReadingEl.hidden = false;
    }
  }

  /* =========================
     UNIFIED SKIP-CONFIRM OVERLAY (odometer / fill-level)
     Toggled with the `hidden` CLASS.
  ========================= */
  const confirmOverlay  = document.getElementById("skipConfirmOverlay");
  const confirmBody     = document.getElementById("skipConfirmBody");
  const confirmBack     = document.getElementById("skipConfirmBack");
  const confirmContinue = document.getElementById("skipConfirmContinue");

  let lastMissing = { odometer: false, fill: false };

  function showConfirmOverlay(missingOdometer, missingFillLevel) {
    lastMissing = { odometer: missingOdometer, fill: missingFillLevel };

    if (!confirmOverlay) {
      startPaymentFlow();
      return;
    }

    let message;
        if (IS_EV) {
      message = evSkipMessage(missingOdometer, missingFillLevel);
    } else if (missingOdometer && missingFillLevel) {
    // if (missingOdometer && missingFillLevel) {
      message = "Without today's odometer reading and fill level, this entry won't count toward your mileage, cost/km, or fuel gauge accuracy. Fuel cost is still saved either way.";
    } else if (missingOdometer) {
      message = "Without today's odometer reading, this fill won't count toward your mileage or cost/km. Fuel cost is still saved either way.";
    } else {
      message = "Without knowing the fill level, your fuel gauge estimate may start to drift. Fuel cost and mileage are still saved either way.";
    }
    if (confirmBody) confirmBody.textContent = message;

    confirmOverlay.classList.remove("hidden");
  }

  function hideConfirmOverlay() {
    if (confirmOverlay) confirmOverlay.classList.add("hidden");
  }

  if (confirmBack) {
    confirmBack.addEventListener("click", () => {
      hideConfirmOverlay();

      if (lastMissing.fill) {
        // The fill-level slider lives in stage one, which is hidden once stage
        // two opens. Bring it back, otherwise "Go back & add it" goes nowhere.
        if (stageOne) stageOne.style.display = "";
        // const slider = document.getElementById("fillSlider");
                const slider = document.getElementById(IS_EV ? "batteryStartPct" : "fillSlider");
        if (slider) slider.scrollIntoView({ behavior: "smooth", block: "center" });
      } else if (odometerInput.value.trim() === "") {
        odometerInput.focus();
      }
    });
  }

  // Continuing from the skip-confirm leads into the payment step (QR scan).
  
    // Continuing from the skip-confirm leads into the payment-method screen.
  if (confirmContinue) {
    confirmContinue.addEventListener("click", () => {
      hideConfirmOverlay();
      showPaymentMethodOverlay();
    });
  }

  /* =========================
     PAYMENT METHOD OVERLAY
     Cash / Card / Net Banking / Other save immediately with that tag.
     UPI continues into the existing scan/pay flow, unchanged.
  ========================= */
  const paymentMethodOverlay = document.getElementById("paymentMethodOverlay");

  function showPaymentMethodOverlay() {
    if (!paymentMethodOverlay) {
      // No payment-method UI available — fall back to the old behaviour.
      startPaymentFlow();
      return;
    }
    paymentMethodOverlay.classList.remove("hidden");
  }

  function hidePaymentMethodOverlay() {
    if (paymentMethodOverlay) paymentMethodOverlay.classList.add("hidden");
  }

  const payMethodCash       = document.getElementById("payMethodCash");
  const payMethodUpi        = document.getElementById("payMethodUpi");
  const payMethodCard       = document.getElementById("payMethodCard");
  const payMethodNetbanking = document.getElementById("payMethodNetbanking");
  const payMethodOther      = document.getElementById("payMethodOther");
  const paymentMethodBack   = document.getElementById("paymentMethodBack");

  if (payMethodCash) {
    payMethodCash.addEventListener("click", () => {
      hidePaymentMethodOverlay();
      saveWithoutPaying("cash");
    });
  }
  if (payMethodCard) {
    payMethodCard.addEventListener("click", () => {
      hidePaymentMethodOverlay();
      saveWithoutPaying("card");
    });
  }
  if (payMethodNetbanking) {
    payMethodNetbanking.addEventListener("click", () => {
      hidePaymentMethodOverlay();
      saveWithoutPaying("netbanking");
    });
  }
  if (payMethodOther) {
    payMethodOther.addEventListener("click", () => {
      hidePaymentMethodOverlay();
      saveWithoutPaying("other");
    });
  }
  if (payMethodUpi) {
    payMethodUpi.addEventListener("click", () => {
      hidePaymentMethodOverlay();
      startPaymentFlow();
    });
  }
  if (paymentMethodBack) {
    paymentMethodBack.addEventListener("click", hidePaymentMethodOverlay);
  }
//   if (confirmContinue) {
//     confirmContinue.addEventListener("click", () => {
//       hideConfirmOverlay();
//       startPaymentFlow();
//     });
//   }

  /* =========================
     STAGE 2 REVEAL
  ========================= */
  function showStageTwo() {
    if (!stageTwo || stageTwoVisible) return;
    stageTwoVisible = true;
    stageTwo.classList.add("active");
    payBtn.textContent = "Continue to Pay";
    if (stageOne) stageOne.style.display = "none";

    requestAnimationFrame(() => {
      const firstField = stageTwo.querySelector("input, select");
      if (firstField) {
        firstField.scrollIntoView({ behavior: "smooth", block: "center" });
        setTimeout(() => firstField.focus(), 250);
      }
    });
  }

  /* =========================================================
     SAVING
     ---------------------------------------------------------
     collectPayload()  reads the form into the JSON the server expects.
     saveFill()        POSTs it; keepalive lets the request finish even
                       while the browser is in the background behind the
                       UPI app.
  ========================================================= */
  const SAVE_URL    = `${window.BASE_URL}/dashbord/asset/save-refuel.php`;
  const CONFIRM_URL = `${window.BASE_URL}/dashbord/asset/refuel-confirm.php`;

//   function collectPayload(clientRef) {
  function collectPayload(clientRef, paymentMethod = null) {
    const amount = parseFloat(amountInput.value);
    const price  = parseFloat(priceInput.value);

    let odometer = null;
    if (odometerInput.value.trim() !== "") {
      const parsed = parseInt(odometerInput.value, 10);
      if (!isNaN(parsed) && parsed > 0) odometer = parsed;
    }

    const fuelCompany = (window.showFuelVariantFields && companySelect) ? companySelect.value : null;
    const fuelGrade   = (window.showFuelVariantFields && gradeSelect)   ? gradeSelect.value   : null;

    let stationId = null;
    let latitude  = null;
    let longitude = null;

    if (stationIdInput && stationIdInput.value.trim() !== "") {
      const v = parseInt(stationIdInput.value, 10);
      if (!isNaN(v)) stationId = v;
    }
    if (stationLatInput && stationLatInput.value.trim() !== "") {
      const v = parseFloat(stationLatInput.value);
      if (!isNaN(v)) latitude = v;
    }
    if (stationLngInput && stationLngInput.value.trim() !== "") {
      const v = parseFloat(stationLngInput.value);
      if (!isNaN(v)) longitude = v;
    }

    return {
      client_ref: clientRef,
      vehicle_id: window.activeVehicleId,
      amount: amount,
      price: price,
      odometer: odometer,
      fuel_company: fuelCompany,
      fuel_grade: fuelGrade,
      station_id: stationId,
      latitude: latitude,
      longitude: longitude,
      fill_reference: selectedFillReference,
      payment_method: paymentMethod,
      battery_start_pct: IS_EV ? readPct(batteryStartInput) : null,
      battery_end_pct: IS_EV ? readPct(batteryEndInput) : null
    };
   
  }



async function saveFill(payload, { keepalive = false } = {}) {

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!csrfToken) {
        throw new Error("Security token missing. Please refresh the page and try again.");
    }

    const res = await fetch(SAVE_URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken
        },
        credentials: "include",
        keepalive: keepalive,
        body: JSON.stringify(payload)
    });

    if (!res.ok) {
        throw new Error("The server couldn't save this fill (error " + res.status + "). Please try again.");
    }

    const data = await res.json();

    if (!data.success) {
        throw new Error(data.message || "Failed to save refuel");
    }

    return data;
}


  // async function saveFill(payload, { keepalive = false } = {}) {
  //   const res = await fetch(SAVE_URL, {
  //     method: "POST",
  //     headers: { "Content-Type": "application/json" },
  //     credentials: "include",
  //     keepalive: keepalive,
  //     body: JSON.stringify(payload)
  //   });
  //   if (!res.ok) {
  //     throw new Error("The server couldn't save this fill (error " + res.status + "). Please try again.");
  //   }
  //   const data = await res.json();
  //   if (!data.success) {
  //     throw new Error(data.message || "Failed to save refuel");
  //   }
  //   return data;
  // }

  /* Saving with NO payment step (skipped / declined / camera trouble).
     The fill is logged and the user goes straight to the confirm page. */
     
     
//   function saveWithoutPaying() {
//     if (isSaving) return;
//     isSaving = true;

//     payBtn.disabled = true;
//     payBtn.innerText = "Saving...";

//     saveFill(collectPayload(newClientRef()))



  // function saveWithoutPaying(paymentMethod = "upi") {
  //   if (isSaving) return;
  //   isSaving = true;

  //   payBtn.disabled = true;
  //   payBtn.innerText = "Saving...";

  //   saveFill(collectPayload(newClientRef(), paymentMethod))
    
  //     .then(() => { window.location.href = CONFIRM_URL; })
  //     .catch(err => {
  //       isSaving = false;
  //       alert(err instanceof TypeError
  //         ? "Couldn't reach the server. Check your connection and try again."
  //         : err.message);
  //       payBtn.disabled = false;
  //       payBtn.innerText = "Continue to Pay";
  //     });
  // }

function saveWithoutPaying(paymentMethod = "upi") {
    if (isSaving) return;
    isSaving = true;

    payBtn.disabled = true;
    payBtn.innerText = "Saving...";

    // Create and retain a unique reference for this refuel
    const ref = newClientRef();
    const payload = collectPayload(ref, paymentMethod);

    saveFill(payload)
      .then(() => {
        window.location.href = `${CONFIRM_URL}?ref=${encodeURIComponent(ref)}`;
      })
      .catch(err => {
        isSaving = false;
        alert(err instanceof TypeError
          ? "Couldn't reach the server. Check your connection and try again."
          : err.message);
        payBtn.disabled = false;
        payBtn.innerText = "Continue to Pay";
      });
}

  /* =========================================================
     PENDING PAYMENT RECORD
     ---------------------------------------------------------
     Written right before the user is sent to the UPI app. Lives in
     localStorage (in-memory fallback) so that if the browser reloads
     or kills this tab while the UPI app is open, the return flow can
     still finish and the fill can still be saved.
       { ref, vehicleId, payload, saved, ts }
  ========================================================= */
  let memoryRecord = null;

  function writePending(record) {
    memoryRecord = record;
    try { localStorage.setItem(PENDING_KEY, JSON.stringify(record)); } catch (_) { /* private mode etc. */ }
  }

  function readPending() {
    try {
      const raw = localStorage.getItem(PENDING_KEY);
      if (raw) return JSON.parse(raw);
    } catch (_) { /* fall through */ }
    return memoryRecord;
  }

  function clearPending() {
    memoryRecord = null;
    try { localStorage.removeItem(PENDING_KEY); } catch (_) {}
  }

  /* =========================================================
     RETURN FLOW — after the UPI app
     ---------------------------------------------------------
     A small sheet, built here from the existing odo-confirm-* styles
     (no extra markup or CSS needed):
       saving → "Did the payment go through?"
                  Yes  → refuel-confirm.php?pay=paid
                  No   → "We've logged your fuel. Pay from your UPI
                          app's scanner."  → refuel-confirm.php?pay=unpaid
     The fill is logged in every branch. If logging itself fails
     (no network), the sheet says so and offers Try again.
  ========================================================= */
  let activeRecord = null;   // the payment record for this visit
  let inflightSave = null;   // the keepalive save started before leaving
  let handedOff    = false;  // we opened the UPI link
  let sawHidden    = false;  // the page went to the background afterwards
  let returnShown  = false;
  let launchWatch  = null;
  let returnOverlay = null;

  function getReturnOverlay() {
    if (!returnOverlay) {
      returnOverlay = document.createElement("div");
      returnOverlay.className = "odo-confirm-overlay";
      returnOverlay.setAttribute("role", "dialog");
      returnOverlay.setAttribute("aria-modal", "true");
      returnOverlay.setAttribute("aria-labelledby", "payReturnTitle");

      const box = document.createElement("div");
      box.className = "odo-confirm-box";

      const title = document.createElement("h3");
      title.id = "payReturnTitle";
      const body = document.createElement("p");
      body.id = "payReturnBody";
      const actions = document.createElement("div");
      actions.className = "odo-confirm-actions";
      actions.id = "payReturnActions";

      box.append(title, body, actions);
      returnOverlay.appendChild(box);
      document.body.appendChild(returnOverlay);
    }
    return returnOverlay;
  }

  /** actions: [{ label, cls: "primary" | "ghost", onClick }] */
  function setReturnSheet(titleText, bodyText, actions) {
    const overlay = getReturnOverlay();
    overlay.querySelector("#payReturnTitle").textContent = titleText;
    overlay.querySelector("#payReturnBody").textContent  = bodyText;

    const actionsEl = overlay.querySelector("#payReturnActions");
    actionsEl.innerHTML = "";
    (actions || []).forEach(a => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "btn " + a.cls;
      btn.textContent = a.label;
      btn.addEventListener("click", a.onClick);
      actionsEl.appendChild(btn);
    });
  }

  /** Resolves once the fill is confirmed saved; rejects if it can't be. */
  async function ensureSaved(record) {
    if (record.saved) return;

    // The keepalive save from before we left may still be in flight (page kept alive).
    if (inflightSave) {
      try { await inflightSave; } catch (_) { /* fall through to retry */ }
      if (record.saved) return;
    }

    // Tab was reloaded, or the first attempt failed: save again with the SAME client_ref.
    await saveFill(record.payload);
    record.saved = true;
    writePending(record);
  }


function finishReturn(result) {
    const ref = activeRecord?.ref;

    clearPending();

    if (!ref) {
        alert("Refuel reference is missing. Please check your vehicle log.");
        window.location.href = "vehicle-log.php";
        return;
    }

    window.location.href =
        `${CONFIRM_URL}?ref=${encodeURIComponent(ref)}&pay=${encodeURIComponent(result)}`;
}


  // function finishReturn(result) {
  //   clearPending();
  //   window.location.href = `${CONFIRM_URL}?pay=${encodeURIComponent(result)}`;
  // }

  function showNotPaid() {
    setReturnSheet(
      "We've logged your fuel",
      "Please pay from your UPI app's scanner. Some pumps only accept a direct QR scan.",
      [{ label: "Done", cls: "primary", onClick: () => finishReturn("unpaid") }]
    );
  }

  function askPaymentOutcome() {
    setReturnSheet(
      "Did the payment go through?",
      "Your fill is logged either way.",
      [
        { label: "No / didn't work", cls: "ghost",   onClick: showNotPaid },
        { label: "Yes, paid",        cls: "primary", onClick: () => finishReturn("paid") }
      ]
    );
  }

  async function runReturnFlow() {
    setReturnSheet("Logging your fill…", "Just a moment.", []);
    try {
      await ensureSaved(activeRecord);
    } catch (err) {
      setReturnSheet(
        "Couldn't log your fill",
        err instanceof TypeError ? "Check your connection and try again." : err.message,
        [
          { label: "Leave for now", cls: "ghost",   onClick: () => { window.location.href = "vehicle-log.php"; } },
          { label: "Try again",     cls: "primary", onClick: runReturnFlow }
        ]
      );
      return;
    }
    askPaymentOutcome();
  }

  function showReturnSheet() {
    if (returnShown || !activeRecord) return;
    returnShown = true;
    clearTimeout(launchWatch);
    runReturnFlow();
  }

  // The page goes to the background when the UPI app opens and comes back when the user returns.
  document.addEventListener("visibilitychange", () => {
    if (!handedOff) return;
    if (document.hidden) {
      sawHidden = true;
    } else if (sawHidden) {
      showReturnSheet();
    }
  });

  // Restored from the back/forward cache instead of being reloaded.
  window.addEventListener("pageshow", (e) => {
    if (e.persisted && handedOff) showReturnSheet();
  });

  /** Save first, then open the UPI app — both inside the confirming tap. */
  function handOffToUpi(payee, upiUri) {
      
    // const ref     = newClientRef();
    // const payload = collectPayload(ref, "upi");
    
    
    const ref     = newClientRef();
    const payload = collectPayload(ref, "upi");
    
    

    const record = {
      ref: ref,
      vehicleId: window.activeVehicleId,
      payload: payload,
      saved: false,
      ts: Date.now()
    };
    activeRecord = record;
    writePending(record);

    // 1. Start the save FIRST (keepalive → survives the app switch).
    inflightSave = saveFill(payload, { keepalive: true }).then(() => {
      record.saved = true;
      writePending(record);
    });
    inflightSave.catch(() => { /* handled by ensureSaved() on return */ });

    // 2. Then open the UPI app, synchronously inside this same user tap.
    //    Mobile browsers only allow a upi:// launch right after a real tap.
    handedOff = true;
    sawHidden = false;
    returnShown = false;
    window.location.href = upiUri;

    // 3. If the page never goes to the background, no UPI app opened:
    //    ask the outcome question instead of leaving the user stranded.
    clearTimeout(launchWatch);
    launchWatch = setTimeout(() => {
      if (!sawHidden && !document.hidden) showReturnSheet();
    }, LAUNCH_WATCH_MS);
  }

  /* =========================================================
     PAYMENT — QR SCAN (every visit, nothing cached)
     ---------------------------------------------------------
     1. qr-scanner.js opens the camera and decodes the pump's QR.
     2. upi.js reads the payee VPA + name (and keeps the original QR text).
     3. The confirm screen shows payee + Revlo's own amount.
     4. On confirm we save the fill, then hand off to the UPI app —
        the pump's own link for upi:// QRs, a rebuilt one for EMV QRs.
     Every failure path offers "Save without paying".
  ========================================================= */
  const qrOverlay    = document.getElementById("qrScanOverlay");
  const qrVideo      = document.getElementById("qrVideoPreview");
  const qrStatus     = document.getElementById("qrScanStatus");
  const qrBackBtn    = document.getElementById("qrScanCancelBtn");
  const qrSwitchBtn  = document.getElementById("qrSwitchBtn");
  const qrRetryBtn   = document.getElementById("qrRetryBtn");
  const qrSkipPayBtn = document.getElementById("qrManualFallbackBtn");

  const payConfirmOverlay = document.getElementById("payConfirmOverlay");
  const payConfirmPayee   = document.getElementById("payConfirmPayee");
  const payConfirmVpa     = document.getElementById("payConfirmVpa");
  const payConfirmAmount  = document.getElementById("payConfirmAmount");
  const payConfirmBack    = document.getElementById("payConfirmBack");
  const payConfirmGo      = document.getElementById("payConfirmGo");

  // Open refuel.php?qrdebug=1 on a phone to see decoder / resolution / frame count live.
  const QR_DEBUG  = new URLSearchParams(window.location.search).has("qrdebug");
  const SCAN_HINT = "Point your camera at the pump's UPI QR code.";

  let scanner = null;
  let pendingPayee = null; // { vpa, name, mc, qrAmount, raw, source } from the last accepted scan

  function setScanStatus(text) {
    if (qrStatus) qrStatus.textContent = text;
  }

  function getScanner() {
    if (!scanner) {
      scanner = new QrScanner(qrVideo, {
        jsQrSrc: JSQR_LOCAL,
        onResult: handleDecodedQr,
        onError: handleScanError,
        onSlow: handleScanSlow,
        onDebug: QR_DEBUG
          ? (s) => setScanStatus(`${s.decoder} | ${s.width}x${s.height} | frames ${s.frames} | ${s.camera}`)
          : null,
      });
    }
    return scanner;
  }

  function startPaymentFlow() {
    openQrScanner();
  }

  function openQrScanner() {
    // No scanner UI on the page → never trap the user; just save the fill.
    if (!qrOverlay || !qrVideo) {
      saveWithoutPaying();
      return;
    }

    qrOverlay.hidden    = false;
    qrSkipPayBtn.hidden = true;
    qrSwitchBtn.hidden  = true;
    qrRetryBtn.hidden   = true;
    setScanStatus("Starting camera…");

    // Browsers without a native BarcodeDetector need jsQR; load it first.
    const prepare = ("BarcodeDetector" in window)
      ? Promise.resolve()
      : ensureJsQr().catch(() => { /* qr-scanner.js reports a clear error if it still can't load */ });

    prepare
      .then(() => {
        if (qrOverlay.hidden) return null; // user pressed Back while we were loading
        setScanStatus(SCAN_HINT);
        return getScanner().start();
      })
      .then(() => {
        if (scanner && scanner.running) qrSwitchBtn.hidden = !scanner.canSwitchCamera;
      })
      .catch(() => { /* start() reports its own errors through handleScanError */ });
  }

  function closeQrScanner() {
    if (scanner) scanner.stop();
    if (qrOverlay) qrOverlay.hidden = true;
  }

  function handleScanError(err) {
    setScanStatus(err.message);
    qrSwitchBtn.hidden  = true;
    qrRetryBtn.hidden   = (err.code === "unsupported");
    qrSkipPayBtn.hidden = false;
  }

  function handleScanSlow() {
    setScanStatus("Having trouble? Move closer, hold steady, or switch camera.");
    qrSkipPayBtn.hidden = false;
  }

  // Return false to reject the code and keep scanning; anything else accepts it.
  function handleDecodedQr(rawText) {
    if (QR_DEBUG) console.log("QR raw:", rawText);

    const parsed = parseUpiQr(rawText);
    if (!parsed) {
      setScanStatus("That doesn't look like a UPI QR — try again.");
      return false;
    }

    pendingPayee = parsed;
    qrOverlay.hidden = true; // the scanner stops itself once we accept
    showPayConfirm(parsed);
    return true;
  }

  // "Back" returns to the form. Nothing is saved.
  if (qrBackBtn)    qrBackBtn.addEventListener("click", closeQrScanner);
  if (qrSwitchBtn)  qrSwitchBtn.addEventListener("click", () => { if (scanner) scanner.switchCamera(); });
  if (qrRetryBtn)   qrRetryBtn.addEventListener("click", openQrScanner);
  // Explicit, separate exit: save the fill without paying.
  if (qrSkipPayBtn) qrSkipPayBtn.addEventListener("click", () => { closeQrScanner(); saveWithoutPaying(); });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && qrOverlay && !qrOverlay.hidden) closeQrScanner();
  });

  /* A one-line hint under the amount on the confirm sheet. Created on
     demand so refuel.php doesn't need a new element. */
  function setPayConfirmNote(text) {
    let el = document.getElementById("payConfirmNote");
    if (!el && payConfirmAmount && payConfirmAmount.parentElement) {
      el = document.createElement("p");
      el.id = "payConfirmNote";
      el.className = "hint";
      payConfirmAmount.parentElement.insertAdjacentElement("afterend", el);
    }
    if (el) {
      el.textContent = text || "";
      el.hidden = !text;
    }
  }

  function showPayConfirm(payee) {
    if (!payConfirmOverlay) {
      // No confirm UI available — never redirect to a UPI app without it.
      saveWithoutPaying();
      return;
    }

    const amount = parseFloat(amountInput.value) || 0;

    if (payConfirmPayee)  payConfirmPayee.textContent  = payee.name;
    if (payConfirmVpa)    payConfirmVpa.textContent    = payee.vpa;
    if (payConfirmAmount) payConfirmAmount.textContent = "₹" + amount.toFixed(2);

    // With the pump's own link the UPI app shows whatever the QR carries,
    // so tell the user what to expect there.
    let note = "";
    if (isPassThrough(payee, PASS_THROUGH)) {
      if (!payee.qrAmount) {
        note = `Enter ₹${amount.toFixed(2)} in your UPI app.`;
      } else if (Math.abs(payee.qrAmount - amount) > 0.005) {
        note = `This QR has its own amount (₹${payee.qrAmount.toFixed(2)}). Your UPI app will use that.`;
      }
    }
    setPayConfirmNote(note);

    payConfirmOverlay.classList.remove("hidden");
  }

  function hidePayConfirm() {
    if (payConfirmOverlay) payConfirmOverlay.classList.add("hidden");
  }

  if (payConfirmBack) {
    payConfirmBack.addEventListener("click", () => {
      hidePayConfirm();
      openQrScanner(); // wrong pump / mismatched name → rescan
    });
  }

  if (payConfirmGo) {
    payConfirmGo.addEventListener("click", () => {
      hidePayConfirm();

      const payee  = pendingPayee;
      const amount = parseFloat(amountInput.value);

      if (!payee) {
        saveWithoutPaying();
        return;
      }

      let upiUri = null;
      try {
        upiUri = buildLaunchUri(payee, {
          amount: amount,
          note: "Fuel fill logged via Revlo",
          passThrough: PASS_THROUGH
        });
      } catch (_) { /* handled below */ }

      if (!upiUri) {
        // The link couldn't be built — the fill must still be logged.
        saveWithoutPaying();
        return;
      }

      handOffToUpi(payee, upiUri);
    });
  }

  /* =========================
     CONTINUE / PAY BUTTON
  ========================= */
  payBtn.addEventListener("click", () => {

    // First tap: validate stage 1, then reveal stage 2.
    if (!stageTwoVisible) {
      const amount = parseFloat(amountInput.value);
      const price  = parseFloat(priceInput.value);

      if (!amount || amount <= 0) {
        alert("Please enter the fuel amount.");
        return;
      }

            if (IS_EV) {
        const kwh = parseFloat(energyInput.value);
        if (!kwh || kwh <= 0) {
          alert("Please enter the kWh added.");
          return;
        }
        const batteryError = evBatteryError();
        if (batteryError) {
          alert(batteryError);
          return;
        }
      }
      if (!price || price <= 0) {
        alert("Please enter the fuel price.");
        return;
      }

      showStageTwo();
      return;
    }

    if (!window.activeVehicleId) {
      alert("No active vehicle selected. Please select a vehicle first.");
      return;
    }

    const amount = parseFloat(amountInput.value);
    const price  = parseFloat(priceInput.value);

    if (!amount || amount <= 0 || !price || price <= 0) {
      alert("Please enter a valid amount and fuel price");
      return;
    }

    if (odometerInput.value.trim() !== "") {
      const parsed = parseInt(odometerInput.value, 10);
      if (isNaN(parsed) || parsed <= 0) {
        alert("Please enter a valid odometer reading");
        return;
      }
    }

    const missingOdometer  = odometerInput.value.trim() === "";
    

        const missingFillLevel = IS_EV
      ? (readPct(batteryStartInput) === null || readPct(batteryEndInput) === null)
      : selectedFillReference === null;

    if (missingOdometer || missingFillLevel) {
      showConfirmOverlay(missingOdometer, missingFillLevel);
      return;
    }

        // All good — let the user choose how they're paying.
    showPaymentMethodOverlay();
  });

  /* =========================
     RESUME AFTER A RELOAD
     If the browser reloaded (or killed) this tab while the UPI app was
     open, pick the flow back up: finish saving if needed, then ask the
     outcome question. Stale or foreign records are dropped.
  ========================= */
  const resumed = readPending();
  if (resumed) {
    const fresh = resumed.ts && (Date.now() - resumed.ts) < PENDING_TTL_MS;
    const mine  = Number(resumed.vehicleId) === Number(window.activeVehicleId);

    if (fresh && mine && resumed.payload) {
      activeRecord = resumed;
      handedOff = true;
      showReturnSheet();
    } else {
      clearPending();
    }
  }

});