// vehicle log — Pulse™ page
// REVLO-VEHICLE-LOG-VERSION: 2026-08-14-efficiency-score-v1

// ═══════════════════════════════════════════════════════════
// STAGE 4: AppState pattern.
// One shared object, populated by ONE fetch to
// api/get-pulse-data.php. All render functions read from this
// object instead of doing their own fetch — this is what fixes
// the "5 separate calls racing each other" problem and gives
// new cards (fuel left, efficiency, etc.) a home without adding
// new fetches.
//
// Fuel History table still uses its own fetch to
// api/get-refuels.php, because that needs the FULL row-by-row
// list (with station/grade for the modal) — get-pulse-data.php
// only fetches the last 60 rows for MATH, not full display data.
//
// The Last Refuel card also reads off that same get-refuels.php
// fetch — NOT AppState — because AppState's metrics.mileagePoints
// only contains rows that CLOSE a full-tank checkpoint. A half-tank
// fill can be the vehicle's most recent refuel and simply never
// appear there. The full list from get-refuels.php is the only
// place "the actual last refuel, whatever type it was" lives.
// ═══════════════════════════════════════════════════════════

let AppState = {
  vehicle: null,
  compliance: null,
  fuelTotals: null,
  metrics: null,
  fuelEstimate: null,
  efficiencyInsight: null
};


// for the ev 
/* ── Unit helpers (liter / kg / kwh) ── */
let historyUnitCode = 'liter';   // set by loadFuelHistory() from get-refuels.php

const UNIT_INFO = {
  liter: { qty: 'L',   eff: 'km/l'   },
  kg:    { qty: 'kg',  eff: 'km/kg'  },
  kwh:   { qty: 'kWh', eff: 'km/kWh' }
};
const PAYMENT_LABELS = { cash: 'Cash', upi: 'UPI', card: 'Card', netbanking: 'Net Banking', other: 'Other' };

function unitInfo(code) { return UNIT_INFO[code] || UNIT_INFO.liter; }

function pulseUnitCode() {
  return (AppState.metrics && AppState.metrics.energyUnit)
      || (AppState.vehicle && AppState.vehicle.energyUnit)
      || 'liter';
}

function batteryText(r) {
  const s = r.battery_start_pct, e = r.battery_end_pct;
  const has = (v) => v !== null && v !== undefined;
  if (has(s) && has(e)) return `${s}% → ${e}%`;
  if (has(e)) return `Up to ${e}%`;
  return "Not recorded";
}

function paymentText(r) { return PAYMENT_LABELS[r.payment_method] || "Not recorded"; }

/* Swaps every element tagged data-ev / data-kg (text), data-ev-icon (icon)
   and data-ev-title (tooltip). The original is remembered on first run, so
   switching back to a petrol vehicle restores it. */
function applyStaticLabels(code) {
  const key = code === 'kwh' ? 'ev' : code === 'kg' ? 'kg' : null;

  document.querySelectorAll('[data-ev], [data-kg]').forEach(el => {
    if (el.dataset.def === undefined) el.dataset.def = el.textContent;
    const alt = key ? el.dataset[key] : undefined;
    el.textContent = alt !== undefined ? alt : el.dataset.def;
  });

  document.querySelectorAll('[data-ev-icon]').forEach(el => {
    if (el.dataset.defClass === undefined) el.dataset.defClass = el.className;
    el.className = code === 'kwh' ? 'fa-solid ' + el.dataset.evIcon : el.dataset.defClass;
  });

  document.querySelectorAll('[data-ev-title]').forEach(el => {
    if (el.dataset.defTitle === undefined) el.dataset.defTitle = el.getAttribute('title') || '';
    el.setAttribute('title', code === 'kwh' ? el.dataset.evTitle : el.dataset.defTitle);
  });
}
// console.log("vehicle-log.js loaded — REVLO-VEHICLE-LOG-VERSION: 2026-08-14-efficiency-score-v1");

document.addEventListener("DOMContentLoaded", () => {

  const refuelModal      = document.getElementById("refuelModal");
  const closeRefuelModal = document.getElementById("closeRefuelModal");

  // ── INITIAL LOAD ──
  loadPulseData();
  loadFuelHistory();

  // ── VEHICLE SWITCH — re-run both, same as initial load ──
  document.addEventListener("revlo:vehicleSwitched", () => {
    loadPulseData();
    loadFuelHistory();
  });
  /*=========================================================
              SINGLE DATA SOURCE
  =========================================================*/

  function loadPulseData() {
    fetch("api/get-pulse-data.php", { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (!res.success) {
          console.error("Pulse data error:", res.message);
          return;
        }
        // Store everything into AppState
        AppState.vehicle           = res.vehicle;
        AppState.compliance        = res.compliance;
        AppState.fuelTotals        = res.fuelTotals;
        AppState.metrics           = res.metrics;
        AppState.fuelEstimate      = res.fuelEstimate;

        // NEW — ASSUMPTION FLAGGED: reading res.efficiencyInsight
        // based on the shape described in vehicle-log.php's
        // comments (score / isBeating / mileageConfidence). Not
        // verified against the actual get-pulse-data.php response
        // — if that endpoint returns this data under a different
        // key or field names, update this line and
        // renderEfficiencyCard() below to match.

        AppState.efficiencyInsight = res.efficiencyInsight || null;

        // Now render every card from AppState — no more fetches below this point
        renderVehicleDetails();
        renderHealthCards();
        renderFuelTotals();
        renderMileageChart();
        renderFuelLeftCard();
        renderEfficiencyCard();
        applyStaticLabels(pulseUnitCode());
        // NEW: hand the data to pulse-insights.js
        document.dispatchEvent(new CustomEvent("revlo:pulseData", {
          detail: { metrics: res.metrics, vehicle: res.vehicle, monthlyTrend: res.monthlyTrend || null }
        }));


      })
      .catch(err => console.error("Pulse fetch error:", err));
  }


  /*=========================================================
              RENDER: VEHICLE DETAILS (name, reg, photo)
  =========================================================*/

  function renderVehicleDetails() {
    const v = AppState.vehicle;
    if (!v) return;

    const vehicleName    = document.getElementById("vehicleName");
    const vehicleRegText = document.getElementById("vehicleRegText");
    const vehicleImage   = document.getElementById("vehicleImage");
    const editBtn        = document.getElementById("editVehicleBtn");

    if (vehicleName) vehicleName.textContent = v.name || "—";
    if (vehicleRegText) vehicleRegText.textContent = v.regNo || "—";

    if (vehicleImage) {

      vehicleImage.src = v.imagePath
    ? window.BASE_URL + "/" + v.imagePath.replace(/\\/g, "/")
    : window.BASE_URL + "/assets/images/default-vehicle.png";
    
      
    }

    if (editBtn && v.id) {
      editBtn.href = `edit-vehicle.php?vehicle_id=${v.id}`;
    }
  }


  /*=========================================================
              RENDER:   VEHICLE HEALTH CARDS
              (Insurance / PUC / Age / Avg Mileage)
  =========================================================*/

  function renderHealthCards() {
    const c = AppState.compliance;
    const m = AppState.metrics;

    const vehiclePUC     = document.getElementById("vehiclePUC");
    const vehicleAge     = document.getElementById("vehicleAge");
    const vehicleIns     = document.getElementById("vehicleIns");
    const vehicleMileage = document.getElementById("vehicleMileage");

    if (c) {
      if (vehiclePUC) vehiclePUC.textContent = c.puc || "—";
      if (vehicleAge) vehicleAge.textContent = c.vehicleAge || "—";
      if (vehicleIns) vehicleIns.textContent = c.insurance || "—";
    }

    if (vehicleMileage) {
      vehicleMileage.textContent = (m && m.avgMileage !== null)
        ? `${m.avgMileage} ${m.efficiencyUnitLabel || 'km/l'}`
        : "—";
    }
  }


  /*=========================================================
              RENDER: FUEL TOTALS
              (Fuel Spend / Total Refuels / Total Litres cards)
  =========================================================*/

  function renderFuelTotals() {
    const t = AppState.fuelTotals;
    if (!t) return;

    const costEl        = document.getElementById("vehicleFuelTotal");
    const refuelCountEl = document.getElementById("vehicleRefuelCount");
    const litersTotalEl = document.getElementById("vehicleLitersTotal");

    if (costEl) costEl.textContent = `₹${Number(t.total).toFixed(2)}`;
    if (refuelCountEl) refuelCountEl.textContent = Number(t.totalRefuels || 0).toLocaleString("en-IN");
    
    if (litersTotalEl) litersTotalEl.textContent = `${Number(t.totalLiters || 0).toFixed(2)} ${unitInfo(pulseUnitCode()).qty}`;
  }


  /*=========================================================
              RENDER: FUEL LEFT / RANGE CARD
  =========================================================*/
  
  function renderFuelLeftCard() {
    const est = AppState.fuelEstimate;

    const rangeEl = document.getElementById("vehicleRangeLeft");
    const subEl   = document.getElementById("vehicleFuelLeftSub");

    if (!rangeEl || !subEl) return;

    const code = pulseUnitCode();
    const isEv = code === "kwh";
    const info = unitInfo(code);

    if (!est) {
      rangeEl.textContent = "—";
      subEl.textContent = isEv
        ? "Log charges with battery % and odometer to see this"
        : "Log two full-tank fills to see this";
      return;
    }

    rangeEl.textContent = `${Number(est.rangeKm).toLocaleString("en-IN")} km`;

    const effUnit = (AppState.metrics && AppState.metrics.efficiencyUnitLabel) || info.eff;
    const mileageText = (AppState.metrics && AppState.metrics.avgMileage != null)
      ? `${AppState.metrics.avgMileage} ${effUnit}`
      : null;

    const size = `${Number(est.fuelLeft).toFixed(isEv ? 1 : 0)} ${info.qty} ${isEv ? "battery" : "tank"}`;

    subEl.textContent = mileageText
      ? `At ${mileageText}, on a full ${size}`
      : `On a full ${size}`;
  }

  function renderEfficiencyCard() {
    const insight = AppState.efficiencyInsight;
    const companyMileage = AppState.vehicle && AppState.vehicle.companyMileage;

    const card      = document.getElementById("efficiencyCard");
    const scoreEl   = document.getElementById("efficiencyScore");
    const subEl     = document.getElementById("efficiencySub");
    const emptyMsg  = document.getElementById("efficiencyEmptyMsg");
    const companyEl = document.getElementById("efficiencyCompanyMileage");

    if (!card) return;

    const code    = pulseUnitCode();
    const isEv    = code === "kwh";
    const effUnit = (AppState.metrics && AppState.metrics.efficiencyUnitLabel) || unitInfo(code).eff;

    const hasEnoughData = insight &&
      (insight.mileageConfidence === "medium" || insight.mileageConfidence === "high");

    if (!hasEnoughData) {
      card.classList.add("is-empty");

      if (isEv) {
        emptyMsg.textContent = companyMileage
          ? `Log charges with battery % before and after, plus the odometer, to compare against your claimed ${companyMileage} ${effUnit}.`
          : `Add your vehicle's claimed efficiency and log charges with battery % and odometer to unlock this.`;
      } else if (companyMileage) {
        emptyMsg.textContent = `Add one more full-tank fill to see how you compare against your claimed ${companyMileage} ${effUnit}.`;
      } else {
        emptyMsg.textContent = `Add your vehicle's claimed mileage and log two full-tank fills to unlock this.`;
      }
      if (companyEl) {
        companyEl.textContent = companyMileage
          ? `${isEv ? "Claimed efficiency" : "Claimed mileage"} on file: ${companyMileage} ${effUnit}`
          : "";
      }
      return;
    }

    card.classList.remove("is-empty");

    const scoreNum = Number(insight.score);
    scoreEl.textContent = Number.isFinite(scoreNum) ? `${Math.round(scoreNum)}%` : "—";

    const word = isEv ? "efficiency" : "mileage";
    if (insight.isBeating) {
      const pct = Number(insight.beatingPercent);
      subEl.textContent = Number.isFinite(pct)
        ? `Beating claimed ${word} by ${pct.toFixed(1)}%`
        : `Beating your vehicle's claimed ${word}`;
    } else {
      const loss = Number(insight.rupeeLoss);
      subEl.textContent = Number.isFinite(loss)
        ? (isEv
            ? `Costing you ₹${loss.toFixed(2)} extra over your recent charges`
            : `Costing you ₹${loss.toFixed(2)} extra per full tank`)
        : `Falling short of claimed ${word}`;
    }
  }

  /*=========================================================
              RENDER: MILEAGE TREND CHART
              (now reads AppState.metrics instead of its own fetch)
  =========================================================*/

  function renderMileageChart() {
    const metrics = AppState.metrics;
    if (!metrics) return;

    const points = metrics.mileagePoints || [];
    const canvas = document.getElementById('mileageChart');
    const empty  = document.getElementById('mileageChartEmpty');
    if (!canvas) return;

    const efficiencyLabel     = metrics.efficiencyLabel || 'Avg Mileage';
    const efficiencyUnitLabel = metrics.efficiencyUnitLabel || 'km/l';

    const cardHeader = canvas.closest('.chart-card');
    if (cardHeader) {
      const titleEl  = cardHeader.querySelector('.chart-card-header h3');
      const descEl   = cardHeader.querySelector('.chart-card-header p');
      const legendEl = cardHeader.querySelector('.chart-legend');
      if (titleEl) titleEl.textContent = `${efficiencyLabel} Trend`;
      if (descEl) descEl.textContent = `Per-fill ${efficiencyLabel.toLowerCase()} over your last 10 entries`;
      if (legendEl) legendEl.innerHTML = `<span class="cl-dot blue"></span> ${efficiencyUnitLabel} per fill`;
    }

    const last10 = points.slice(-10);

    if (last10.length < 2) {
      canvas.style.display = 'none';
      if (empty) {
        empty.style.display = 'flex';
        const p = empty.querySelector('p');
        if (p) p.textContent = `Add more entries to see your ${efficiencyLabel.toLowerCase()} trend`;
      }
      return;
    }

    if (typeof Chart === 'undefined') {
      if (empty) {
        empty.style.display = 'flex';
        const p = empty.querySelector('p');
        if (p) p.textContent = 'Chart library failed to load. Please check your connection.';
      }
      return;
    }

    if (empty) empty.style.display = 'none';
    canvas.style.display = 'block';

    
    const pointWord = metrics.energyUnit === 'kwh' ? 'Interval' : 'Fill';
    const labels = last10.map((_, i) => `${pointWord} ${i + 1}`);



    const data = last10.map(p => p.kmpl);
    const avg = data.reduce((s, v) => s + v, 0) / data.length;

    if (window._mileageChart) window._mileageChart.destroy();

    window._mileageChart = new Chart(canvas, {
      type: 'line',
      data: {
        labels,
        datasets: [
          {
            label: efficiencyUnitLabel,
            data,
            borderColor: '#4361EE',
            backgroundColor: 'rgba(67,97,238,0.08)',
            borderWidth: 2.5,
            pointBackgroundColor: '#4361EE',
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: true,
            tension: 0.4
          },
          {
            label: 'Average',
            data: data.map(() => parseFloat(avg.toFixed(2))),
            borderColor: 'rgba(230,57,70,0.45)',
            borderWidth: 1.5,
            borderDash: [5, 5],
            pointRadius: 0,
            fill: false,
            tension: 0
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#1A1A35',
            titleColor: '#8888AA',
            bodyColor: '#F0F0FF',
            borderColor: 'rgba(255,255,255,0.08)',
            borderWidth: 1,
            padding: 10,
            callbacks: {
              label: ctx => {
                const point = last10[ctx.dataIndex];
                const base = ` ${ctx.raw} ${efficiencyUnitLabel}`;
                if (ctx.dataset.label === efficiencyUnitLabel && point && point.refuelCount > 1) {
                  return base + ` (covers ${point.refuelCount} entries)`;
                }
                return base;
              }
            }
          }
        },
        scales: {
          x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#555570', font: { family: 'JetBrains Mono', size: 10 } } },
          y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#555570', font: { family: 'JetBrains Mono', size: 10 } }, beginAtZero: false }
        }
      }
    });
  }


  /*=========================================================
              RENDER: LAST REFUEL CARD
              Reads the SAME array loadFuelHistory() builds for
              the Fuel History table (post computeRowMileage(),
              oldest → newest) — no separate fetch. Called from
              the tail of loadFuelHistory() below, once per
              successful fetch/vehicle-switch.

              r === null  → vehicle has zero refuels; show the
                             "no refuels yet" empty state and
                             disable the click/keyboard action.
              r !== null  → most recent refuel row, already
                             carrying .kmpl / .isCheckpoint from
                             computeRowMileage(). kmpl is null
                             unless this fill AND the one before
                             it were both full-tank checkpoints —
                             that's expected and rendered as a
                             muted "—", not an error state.
  =========================================================*/

  function renderLastRefuelCard(r) {
    const card = document.getElementById("lastRefuelCard");
    if (!card) return;

    const dateEl      = document.getElementById("lastRefuelDate");
    const costEl      = document.getElementById("lastRefuelCost");
    const priceEl     = document.getElementById("lastRefuelPrice");
    const litersEl    = document.getElementById("lastRefuelLiters");
    const odoEl       = document.getElementById("lastRefuelOdo");
    const stationEl   = document.getElementById("lastRefuelStation");
    const gradeEl     = document.getElementById("lastRefuelGrade");
    const badgeEl     = document.getElementById("lastRefuelMileageBadge");
    const badgeTextEl = document.getElementById("lastRefuelMileageText");
    const isEv = historyUnitCode === "kwh";
    const info = unitInfo(historyUnitCode);

    if (!r) {
      card.classList.add("is-empty");
      card.setAttribute("aria-disabled", "true");
      card.tabIndex = -1;
      delete card.dataset.refuel;

      if (dateEl) dateEl.textContent = "—";
      if (badgeTextEl) badgeTextEl.textContent = "—";
      if (badgeEl) {
        badgeEl.classList.remove("is-checkpoint");
        badgeEl.classList.add("is-muted");
        badgeEl.removeAttribute("title");
      }
      return;
    }

    card.classList.remove("is-empty");
    card.setAttribute("aria-disabled", "false");
    card.tabIndex = 0;
    card.dataset.refuel = encodeURIComponent(JSON.stringify(r));

    if (dateEl) dateEl.textContent = r.date || "—";
    if (costEl) costEl.textContent = `₹${Number(r.fuel_cost).toFixed(2)}`;
    if (priceEl) priceEl.textContent = `₹${Number(r.fuel_price).toFixed(2)}`;
    
    if (litersEl) litersEl.textContent = `${Number(r.fuel_liters).toFixed(2)} ${info.qty}`;

    if (odoEl) {
      odoEl.textContent = (r.odometer_km !== null && r.odometer_km !== undefined)
        ? `${Number(r.odometer_km).toLocaleString("en-IN")} km`
        : "—";
    }

        if (stationEl) {
      stationEl.textContent = isEv
        ? batteryText(r)
        : (r.station_name || r.fuel_company_name || r.fuel_company_code || "Not recorded");
    }
    if (gradeEl) {
      gradeEl.textContent = isEv
        ? paymentText(r)
        : (r.fuel_grade_name || r.fuel_grade_code || "Not recorded");
    }

        if (badgeEl && badgeTextEl) {
      if (r.kmpl !== null && r.kmpl !== undefined) {
        badgeEl.classList.add("is-checkpoint");
        badgeEl.classList.remove("is-muted");
        badgeEl.title = isEv ? "Charge interval measured from battery %" : "Full-tank checkpoint";
        badgeTextEl.textContent = `${r.kmpl} ${info.eff}`;
      } else {
        badgeEl.classList.remove("is-checkpoint");
        badgeEl.classList.add("is-muted");
        badgeEl.title = isEv
          ? "Distance between two charges ÷ battery energy used in between. Blank unless both charges have an odometer reading and battery % before and after."
          : "Distance between two full-tank fills ÷ fuel burned in between. Blank unless this fill and the previous one were both marked Full — half-tank and custom fills update your fuel gauge but don't count toward mileage.";
        badgeTextEl.textContent = "—";
      }
    }


  }


  /*=========================================================
              FUEL HISTORY TABLE + PER-ROW MILEAGE
              (unchanged — still its own fetch to get-refuels.php,
              since it needs full row-level detail for the table +
              the refuel details modal)
  =========================================================*/

  function computeRowMileage(refuelsAsc) {

    const out = new Array(refuelsAsc.length).fill(null);

    let anchorIndex  = null;
    let litersSince  = 0;
    let refuelsSince = 0;

    function isFullCheckpoint(r) {
      return r.fill_reference !== null &&
             r.fill_reference !== undefined &&
             Math.abs(Number(r.fill_reference) - 1) < 0.001;
    }

    for (let i = 0; i < refuelsAsc.length; i++) {
      const r   = refuelsAsc[i];
      const odo = (r.odometer_km === undefined) ? null : r.odometer_km;
      const isCheckpointRow = isFullCheckpoint(r) && odo !== null;

      if (anchorIndex === null) {
        if (isCheckpointRow) {
          anchorIndex  = i;
          litersSince  = 0;
          refuelsSince = 0;
        }
        continue;
      }

      if (!isCheckpointRow) {
        litersSince  += Number(r.fuel_liters) || 0;
        refuelsSince += 1;
        continue;
      }

      const anchorOdo = refuelsAsc[anchorIndex].odometer_km;
      const dist = odo - anchorOdo;

      const litersBurned = litersSince + (Number(r.fuel_liters) || 0);
      const totalRefuels = refuelsSince + 1;

      if (dist > 0 && litersBurned > 0) {
        out[i] = {
          kmpl:        Math.round((dist / litersBurned) * 100) / 100,
          dist,
          liters:      Math.round(litersBurned * 100) / 100,
          refuelCount: totalRefuels
        };
      }

      anchorIndex  = i;
      litersSince  = 0;
      refuelsSince = 0;
    }

    return refuelsAsc.map((r, i) => ({
      ...r,
      kmpl:          out[i] ? out[i].kmpl        : null,
      distSinceLast: out[i] ? out[i].dist        : null,
      refuelCount:   out[i] ? out[i].refuelCount : null,
      isCheckpoint:  isFullCheckpoint(r) && r.odometer_km !== null && r.odometer_km !== undefined
    }));
  }

    function computeEvRowMileage(refuelsAsc, batteryKwh) {
    const MIN_USED_PCT = 5;
    const out = new Array(refuelsAsc.length).fill(null);
    const num = (v) => (v === undefined || v === null) ? null : Number(v);

    if (batteryKwh && batteryKwh > 0) {
      let prev = null, accDist = 0, accPct = 0, accCount = 0;

      refuelsAsc.forEach((r, i) => {
        const odo   = num(r.odometer_km);
        const start = num(r.battery_start_pct);
        const end   = num(r.battery_end_pct);
        let clear = false;

        if (prev !== null && odo !== null && start !== null) {
          const dist = odo - prev.odo;
          const used = prev.end - start;

          if (dist < 0 || (dist > 0 && used < 0)) {
            clear = true;
          } else if (dist > 0) {
            accDist += dist; accPct += used; accCount += 1;
            if (accPct >= MIN_USED_PCT) {
              const kwh = (accPct / 100) * batteryKwh;
              out[i] = { kmpl: Math.round((accDist / kwh) * 100) / 100, dist: accDist, refuelCount: accCount };
              clear = true;
            }
          }
          
        } else {
          clear = true;
        }

        if (clear) { accDist = 0; accPct = 0; accCount = 0; }
        prev = (odo !== null && end !== null) ? { odo, end } : null;
      });
    }

    return refuelsAsc.map((r, i) => ({
      ...r,
      kmpl:          out[i] ? out[i].kmpl        : null,
      distSinceLast: out[i] ? out[i].dist        : null,
      refuelCount:   out[i] ? out[i].refuelCount : null,
      isCheckpoint:  !!out[i]
    }));
  }

  function loadFuelHistory() {

    fetch("api/get-refuels.php", { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (!res.success) return;
            historyUnitCode = res.energy_unit || pulseUnitCode();

        const tbody = document.getElementById("vehicleFuelTBody");
        const emptyState = document.getElementById("fuelTableEmpty");
        if (!tbody) {
          console.error("vehicleFuelTBody not found");
          return;
        }

        tbody.innerHTML = "";

        if (!res.data.length) {
          if (emptyState) emptyState.style.display = "flex";
          renderLastRefuelCard(null);
          return;
        }
        if (emptyState) emptyState.style.display = "none";

        
                const withMileage = historyUnitCode === "kwh"
          ? computeEvRowMileage(res.data, res.battery_kwh ?? null)
          : computeRowMileage(res.data);
        const newestFirst = withMileage.slice().reverse();

        newestFirst.forEach(r => {
          const tr = document.createElement("tr");

          const odoText = (r.odometer_km !== null && r.odometer_km !== undefined)
            ? Number(r.odometer_km).toLocaleString("en-IN")
            : "—";

          const unitEff    = unitInfo(historyUnitCode).eff;
          const checkTitle = historyUnitCode === "kwh" ? "Charge interval" : "Full-tank checkpoint";
          const kmplText = r.kmpl !== null
            ? `${r.kmpl} ${unitEff}${r.isCheckpoint ? ` <span class="cell-hint" title="${checkTitle}">✓</span>` : ''}`
            : `<span class="cell-muted">—</span>`;

          tr.innerHTML = `
            <td>${r.date}</td>
            <td>₹${Number(r.fuel_cost).toFixed(2)}</td>
            <td>₹${Number(r.fuel_price).toFixed(2)}</td>
            <td>${Number(r.fuel_liters).toFixed(2)}</td>
            <td class="center">${odoText}</td>
            <td class="center">${kmplText}</td>
            <td class="center"><i class="fa-solid fa-chevron-right row-chevron"></i></td>
          `;

          tr.dataset.refuel = encodeURIComponent(JSON.stringify(r));

          tbody.appendChild(tr);
        });

        // Newest entry — same array the table just rendered from,
        // last element since withMileage is oldest → newest.
        renderLastRefuelCard(withMileage[withMileage.length - 1]);
      })
      .catch(err => console.error("Fuel history error:", err));
  }


  /*=========================================================
              REFUEL DETAILS MODAL
              + LAST REFUEL CARD click/keyboard trigger
              Both paths funnel into the same openRefuelModal(),
              so the modal itself needed zero changes.
  =========================================================*/

  document.addEventListener("click", (e) => {
    const row = e.target.closest("#vehicleFuelTBody tr");
    if (row && row.dataset.refuel) {
      const refuel = JSON.parse(decodeURIComponent(row.dataset.refuel));
      openRefuelModal(refuel);
      return;
    }

    const lastRefuelCard = e.target.closest("#lastRefuelCard");
    if (lastRefuelCard && !lastRefuelCard.classList.contains("is-empty") && lastRefuelCard.dataset.refuel) {
      const refuel = JSON.parse(decodeURIComponent(lastRefuelCard.dataset.refuel));
      openRefuelModal(refuel);
    }
  });

  // Keyboard activation (Enter / Space) for #lastRefuelCard, since
  // it's a role="button" div, not a native <button>.
  document.addEventListener("keydown", (e) => {
    if (e.key !== "Enter" && e.key !== " ") return;

    const lastRefuelCard = document.getElementById("lastRefuelCard");
    if (!lastRefuelCard || document.activeElement !== lastRefuelCard) return;
    if (lastRefuelCard.classList.contains("is-empty") || !lastRefuelCard.dataset.refuel) return;

    e.preventDefault(); 
    const refuel = JSON.parse(decodeURIComponent(lastRefuelCard.dataset.refuel));
    openRefuelModal(refuel);
  });

  function openRefuelModal(r) {
    document.getElementById("rmDate").textContent = r.date || "Refuel Details";
    document.getElementById("rmCost").textContent = `₹${Number(r.fuel_cost).toFixed(2)}`;
    document.getElementById("rmPrice").textContent = `₹${Number(r.fuel_price).toFixed(2)}`;
        document.getElementById("rmLiters").textContent = `${Number(r.fuel_liters).toFixed(2)} ${unitInfo(historyUnitCode).qty}`;
    
    document.getElementById("rmOdometer").textContent =
      (r.odometer_km !== null && r.odometer_km !== undefined)
        ? `${Number(r.odometer_km).toLocaleString("en-IN")} km`
        : "Not recorded";


            if (historyUnitCode === "kwh") {
      document.getElementById("rmCompany").textContent = batteryText(r);
      document.getElementById("rmGrade").textContent   = paymentText(r);
    } else {
      document.getElementById("rmCompany").textContent =
        r.station_name || r.fuel_company_name || r.fuel_company_code || "Not recorded";
      document.getElementById("rmGrade").textContent =
        r.fuel_grade_name || r.fuel_grade_code || "Not recorded";
    }

    
    refuelModal?.classList.add("active");
  }

  closeRefuelModal?.addEventListener("click", () => {
    refuelModal.classList.remove("active");
  });

  refuelModal?.addEventListener("click", (e) => {
    if (e.target === refuelModal) refuelModal.classList.remove("active");
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") refuelModal?.classList.remove("active");
  });

});