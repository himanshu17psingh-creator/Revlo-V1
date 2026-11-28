/* ═══════════════════════════════════════════════════════════
   REVLO — pulse-insights.js  (v1.0)
   Renders the spend comparison cards (with donut) and the four
   metric cards on the Pulse™ page.

   DATA SOURCE: none of its own. vehicle-log.js already fetches
   api/get-pulse-data.php and fires a "revlo:pulseData" event with
   { metrics, vehicle }. This file only listens and renders.
   Vehicle switching works automatically, because vehicle-log.js
   re-runs loadPulseData() on revlo:vehicleSwitched, which fires
   the event again.

   SAFETY:
   • Wrapped in an IIFE — declares nothing global, so it cannot
     collide with vehicle-log.js (which has a top-level AppState).
   • Every render is inside try/catch — a failure here can never
     break the rest of the Pulse page; the section just hides.

   The render functions below are copied from dashboard.js
   (v10.2) with no change to their logic.
   ═══════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  /* ── HELPERS (from dashboard.js) ── */
  function esc(str) {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
  }

  function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
  }

  function fmtINR(n) {
    if (n == null || isNaN(n)) return '₹—';
    return '₹' + Math.round(n).toLocaleString('en-IN');
  }

  function getEfficiencyLabel(metrics) { return (metrics && metrics.efficiencyLabel) || 'Avg Mileage'; }
  function getEfficiencyUnitLabel(metrics) { return (metrics && metrics.efficiencyUnitLabel) || 'km/l'; }
  function getEnergyCostLabel(metrics) { return (metrics && metrics.energyCostLabel) || 'Fuel Cost'; }

  /* ── METRIC CARDS (from dashboard.js) ── */

  function setCardLabel(valueEl, text) {
    if (!valueEl) return;
    const body = valueEl.closest('.mc-body');
    const labelEl = body && body.querySelector('.mc-label');
    if (labelEl) labelEl.textContent = text;
  }

  function renderMetrics(m, vehicle) {
    const cards = document.querySelectorAll('#pulseInsights .metric-card');
    const avgCard = cards[0];

    const efficiencyLabel = getEfficiencyLabel(m);
    const efficiencyUnitLabel = getEfficiencyUnitLabel(m);
    const energyCostLabel = getEnergyCostLabel(m);

    const cpCount = m.checkpointCount ?? (m.mileagePoints || []).length;
    const confidence = m.mileageConfidence || (cpCount >= 5 ? 'high' : cpCount >= 2 ? 'medium' : 'low');
    const isLow = confidence === 'low';

    const mileageValueEl = document.getElementById('avgMileage');
    setCardLabel(mileageValueEl, efficiencyLabel);

    if (m.avgMileage != null) {
      if (mileageValueEl) {
        mileageValueEl.innerHTML = `${m.avgMileage}<span class="mc-unit">${efficiencyUnitLabel}</span>`;
        if (m.mileageExplain) mileageValueEl.title = m.mileageExplain;
        mileageValueEl.style.color = (isLow || m.mileageAnomaly) ? 'var(--orange)' : '';
      }

      const refuelCount = m.refuelCountInWindow ?? cpCount;
            const isEvM = m.energyUnit === 'kwh';
      let subtext = isEvM
        ? `Rolling avg · last ${cpCount} charge interval${cpCount === 1 ? '' : 's'}`
        : `Rolling avg · last ${cpCount} full-tank fill${cpCount === 1 ? '' : 's'}`;
      if (!isEvM && refuelCount > cpCount) subtext += ` (${refuelCount} refuels — includes half-tank/custom fills in between)`;
      if (m.latestMileage != null) subtext += ` · ${isEvM ? 'Latest interval' : 'Latest fill'}: ${m.latestMileage} ${efficiencyUnitLabel}`;
      // let subtext = `Rolling avg · last ${cpCount} full-tank fill${cpCount === 1 ? '' : 's'}`;
      // if (refuelCount > cpCount) subtext += ` (${refuelCount} refuels — includes half-tank/custom fills in between)`;
      // if (m.latestMileage != null) subtext += ` · Latest fill: ${m.latestMileage} ${efficiencyUnitLabel}`;
      if (isLow) subtext = `Limited data · based on ${cpCount} reading — log a few more entries for an accurate number`;
      if (m.mileageAnomaly) subtext += ' · This number looks unusual — check your latest odometer entry';
      setText('mileageSub', subtext);

      if (avgCard) avgCard.dataset.pulse = (isLow || m.mileageAnomaly) ? 'warning' : (avgCard.dataset.pulse || 'neutral');

      const trendBadge = document.getElementById('mileageTrend');
      if (m.mileageTrendPct != null && !isLow) {
        const pct = m.mileageTrendPct;
        if (trendBadge) {
          trendBadge.textContent = (pct >= 0 ? '+' : '') + pct + '%';
          trendBadge.className = 'mc-badge ' + (pct >= 0 ? 'up' : 'down');
        }
        if (avgCard) avgCard.dataset.pulse = pct >= 0 ? 'up' : 'down';
      } else if (trendBadge) {
        trendBadge.textContent = isLow ? 'Low confidence' : `Last ${cpCount}`;
        trendBadge.className = 'mc-badge';
      }
    } else {
      setText('avgMileage', '—');
      setText('mileageSub', `Log entries with odometer readings to see ${efficiencyLabel.toLowerCase()}`);
      const trendBadge = document.getElementById('mileageTrend');
      if (trendBadge) { trendBadge.textContent = '—'; trendBadge.className = 'mc-badge'; }
    }

    const fuelCostChangeBadge = document.getElementById('fuelCostChange');
    if (m.fuelCostKm != null) {
      const el = document.getElementById('fuelCostKm');
      setCardLabel(el, `${energyCostLabel} / km`);
      if (el) {
        el.innerHTML = `₹${m.fuelCostKm}<span class="mc-unit">/km</span>`;
        if (m.fuelCostExplain) el.title = m.fuelCostExplain;
        el.style.color = '';
      }
      const costCount = m.costWindowCount ?? cpCount;
      const sub = document.getElementById('fuelCostSub');
      if (sub) {
        sub.textContent = `${energyCostLabel} only · last ${costCount} odometer reading${costCount === 1 ? '' : 's'}`;
      }
      if (fuelCostChangeBadge) {
        fuelCostChangeBadge.textContent = `Last ${costCount}`;
        fuelCostChangeBadge.className = 'mc-badge';
      }
    } else {
      setText('fuelCostKm', '₹—');
      setText('fuelCostSub', 'Log an entry with an odometer reading');
      if (fuelCostChangeBadge) { fuelCostChangeBadge.textContent = '—'; fuelCostChangeBadge.className = 'mc-badge'; }
    }

    if (m.trueCostKm != null) {
      const el = document.getElementById('trueCostKm');
      if (el) {
        el.innerHTML = `₹${m.trueCostKm}<span class="mc-unit">/km</span>`;
        if (m.trueCostExplain) el.title = m.trueCostExplain;
        el.style.color = isLow ? 'var(--orange)' : '';
      }

      const includes = m.trueCostIncludes || ['fuel'];
      const labelMap = { fuel: energyCostLabel.replace(' Cost', ''), service: 'Service', insurance: 'Insurance' };
      const badgeText = includes.map(k => labelMap[k] || k).join(' + ');

      const badge = document.getElementById('trueCostBadge');
      if (badge) badge.textContent = badgeText;

      const sub = document.getElementById('trueCostSub');
      if (sub) sub.textContent = badgeText + ' combined';

      let nudgeEl = document.getElementById('trueCostNudge');
      if (!nudgeEl && sub && sub.parentNode) {
        nudgeEl = document.createElement('span');
        nudgeEl.id = 'trueCostNudge';
        nudgeEl.className = 'mc-nudge';
        sub.parentNode.appendChild(nudgeEl);
      }
      if (nudgeEl) {
        if (m.trueCostNudge && !isLow) {
          nudgeEl.textContent = m.trueCostNudge;
          nudgeEl.style.display = 'block';
        } else {
          nudgeEl.style.display = 'none';
        }
      }
    } else {
      setText('trueCostKm', '₹—');
      setText('trueCostSub', 'Log an entry with an odometer reading');
      const badge = document.getElementById('trueCostBadge');
      if (badge) badge.textContent = `${energyCostLabel.replace(' Cost', '')} only`;
      const nudgeEl = document.getElementById('trueCostNudge');
      if (nudgeEl) nudgeEl.style.display = 'none';
    }

    if (m.distanceThisMonth != null) {
      const el = document.getElementById('distanceMonth');
      if (el) el.innerHTML = `${m.distanceThisMonth}<span class="mc-unit">km</span>`;
      setText('kmBadge', 'This month');
      setText('distanceSub', 'Based on odometer readings this month');
    } else {
      setText('distanceMonth', '—');
      setText('distanceSub', 'Log entries with odometer readings');
    }
  }

  /* ── SPEND DONUT HELPERS (from dashboard.js) ── */
  const SPEND_CATEGORY_COLORS = {
    fuel:      '#3178fc',
    service:   '#ff5768',
    insurance: '#A78BFA',
    emi:       '#F59E0B',
    roadTax:   '#10B981',
    puc:       '#64748B'
  };

  function buildSpendCategories(metrics, monthPrefix) {
    const isThisMonth = monthPrefix === 'thisMonth';

    const fuel      = isThisMonth ? (metrics.thisMonthFuel || 0)      : (metrics.lastMonthFuel || 0);
    const service   = isThisMonth ? (metrics.thisMonthService || 0)   : (metrics.lastMonthService || 0);
    const insurance = isThisMonth ? (metrics.thisMonthInsurance || 0) : (metrics.lastMonthInsurance || 0);
    const emi       = isThisMonth ? (metrics.thisMonthEmi || 0)       : (metrics.lastMonthEmi || 0);
    const roadTax   = isThisMonth ? (metrics.thisMonthRoadTax || 0)   : (metrics.lastMonthRoadTax || 0);
    const puc       = isThisMonth ? (metrics.thisMonthPuc || 0)       : (metrics.lastMonthPuc || 0);

    return [
      { key: 'fuel',      label: getEnergyCostLabel(metrics).replace(' Cost', ''), value: fuel, icon: 'fa-gas-pump' },
      
      { key: 'service',   label: 'Service',   value: service,   icon: 'fa-wrench' },
      { key: 'insurance', label: 'Insurance', value: insurance, icon: 'fa-shield-halved' },
      { key: 'emi',       label: 'EMI',       value: emi,       icon: 'fa-credit-card' },
      { key: 'roadTax',   label: 'Road Tax',  value: roadTax,   icon: 'fa-road' },
      { key: 'puc',       label: 'PUC',       value: puc,       icon: 'fa-certificate' }
    ]
      .filter(item => item.value > 0)
      .map(item => ({
        ...item,
        amount: item.value,
        color: SPEND_CATEGORY_COLORS[item.key]
      }));
  }

  function sumSpendCategories(categories) {
    return categories.reduce((sum, c) => sum + c.value, 0);
  }

  function renderDonutSVG(categories, total) {
    const size = 92;
    const cx = size / 2;
    const cy = size / 2;
    const r = 36;
    const strokeWidth = 14;
    const circumference = 2 * Math.PI * r;

    if (!categories.length || total <= 0) {
      return `
      <svg viewBox="0 0 ${size} ${size}">
        <circle cx="${cx}" cy="${cy}" r="${r}" fill="none"
                stroke="rgba(255,255,255,.06)" stroke-width="${strokeWidth}" />
        <text x="${cx}" y="${cy}" text-anchor="middle" dominant-baseline="middle"
              class="sc-donut-total" fill="var(--text-3)" font-size="11">₹0</text>
      </svg>`;
    }

    let offset = 0;
    const arcs = categories.map(c => {
      const fraction = c.amount / total;
      const dash = fraction * circumference;
      const gap = circumference - dash;
      const arc = `
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none"
              stroke="${c.color}" stroke-width="${strokeWidth}"
              stroke-dasharray="${dash} ${gap}"
              stroke-dashoffset="${-offset}"
              transform="rotate(-90 ${cx} ${cy})"
              stroke-linecap="butt" />`;
      offset += dash;
      return arc;
    }).join('');

    const totalLabel = total >= 100000
      ? '₹' + (total / 100000).toFixed(1) + 'L'
      : '₹' + Math.round(total).toLocaleString('en-IN');

    return `
    <svg viewBox="0 0 ${size} ${size}">
      ${arcs}
      <text x="${cx}" y="${cy}" text-anchor="middle" dominant-baseline="middle"
            class="sc-donut-total" fill="var(--text-1)" font-size="${total >= 100000 ? 12 : 14}">${totalLabel}</text>
    </svg>`;
  }

  function renderDonutLegend(categories, total) {
    if (!categories.length) {
      return `<div class="sc-donut-legend-row" style="justify-content:center;">No spend logged</div>`;
    }
    return categories.map(c => {
      const pct = total > 0 ? Math.round((c.amount / total) * 100) : 0;
      return `
      <div class="sc-donut-legend-row">
        <span class="sc-donut-legend-dot" style="background:${c.color};"></span>
        <span class="sc-donut-legend-label">${esc(c.label)}</span>
        <span class="sc-donut-legend-amount">${fmtINR(c.amount)}</span>
        <span class="sc-donut-legend-pct">${pct}%</span>
      </div>`;
    }).join('');
  }

  function setDonutNote(elId, categories) {
    const el = document.getElementById(elId);
    if (!el) return;

    const insuranceCat = categories.find(c => c.key === 'insurance');
    if (!insuranceCat) {
      el.innerHTML = '';
      el.classList.add('hidden');
      return;
    }

    el.innerHTML = `<i class="fa-solid fa-circle-info"></i> Insurance ${fmtINR(insuranceCat.amount)} is included in your total spend as an amortized ownership cost.`;
    el.classList.remove('hidden');
  }

  // for the helper ev
    function relabelFuelRow(valueId, word) {
    const strong = document.getElementById(valueId);
    const node = strong && strong.previousSibling;
    if (node && node.nodeType === 3) node.nodeValue = ' ' + word + ' ';
  }

  /* ── SPEND COMPARISON (from dashboard.js) ── */

  function renderSpendComparison(m) {

    const fuelWord = getEnergyCostLabel(m).replace(' Cost', '');
    relabelFuelRow('tmFuel', fuelWord);
    relabelFuelRow('lmFuel', fuelWord);
    setText('thisMonthSpend', fmtINR(m.thisMonthTotal));

    setText('tmFuel', fmtINR(m.thisMonthFuel));
    setText('tmService', fmtINR(m.thisMonthService));
    setText('tmInsurance', fmtINR(m.thisMonthInsurance));
    setText('tmEmi', fmtINR(m.thisMonthEmi || 0));
    setText('tmRoadTax', fmtINR(m.thisMonthRoadTax || 0));
    setText('tmPuc', fmtINR(m.thisMonthPuc || 0));

    setText('lastMonthSpend', fmtINR(m.lastMonthTotal));

    setText('lmFuel', fmtINR(m.lastMonthFuel));
    setText('lmService', fmtINR(m.lastMonthService));
    setText('lmInsurance', fmtINR(m.lastMonthInsurance));
    setText('lmEmi', fmtINR(m.lastMonthEmi || 0));
    setText('lmRoadTax', fmtINR(m.lastMonthRoadTax || 0));
    setText('lmPuc', fmtINR(m.lastMonthPuc || 0));

    document.getElementById('tmEmiRow')?.classList.toggle('hidden', !(m.thisMonthEmi > 0));
    document.getElementById('tmRoadTaxRow')?.classList.toggle('hidden', !(m.thisMonthRoadTax > 0));
    document.getElementById('tmPucRow')?.classList.toggle('hidden', !(m.thisMonthPuc > 0));
    document.getElementById('lmEmiRow')?.classList.toggle('hidden', !(m.lastMonthEmi > 0));
    document.getElementById('lmRoadTaxRow')?.classList.toggle('hidden', !(m.lastMonthRoadTax > 0));
    document.getElementById('lmPucRow')?.classList.toggle('hidden', !(m.lastMonthPuc > 0));

    const tmInsRow = document.getElementById('tmInsuranceRow');
    const lmInsRow = document.getElementById('lmInsuranceRow');

    if (m.thisMonthInsurance > 0) {
      setText('tmInsurance', fmtINR(m.thisMonthInsurance));
      if (tmInsRow) tmInsRow.classList.remove('hidden');
    } else if (tmInsRow) tmInsRow.classList.add('hidden');

    if (m.lastMonthInsurance > 0) {
      setText('lmInsurance', fmtINR(m.lastMonthInsurance));
      if (lmInsRow) lmInsRow.classList.remove('hidden');
    } else if (lmInsRow) lmInsRow.classList.add('hidden');

    const vsEl = document.getElementById('spendDelta');
    const wrapEl = document.getElementById('spendDeltaWrap');
    if (vsEl && m.lastMonthTotal > 0) {
      const pctNum = ((m.thisMonthTotal - m.lastMonthTotal) / m.lastMonthTotal * 100);
      const pct = Math.round(pctNum);
      vsEl.textContent = (pct >= 0 ? '+' : '') + pct + '%';
      if (wrapEl) wrapEl.className = 'sc-vs-circle ' + (pct < 0 ? 'down' : (pct > 0 ? 'up' : 'neutral'));
    }

    const tmCategories = buildSpendCategories(m, 'thisMonth');
    const lmCategories = buildSpendCategories(m, 'lastMonth');

    const tmDonutTotal = sumSpendCategories(tmCategories);
    const lmDonutTotal = sumSpendCategories(lmCategories);

    const tmDonutSvg = document.getElementById('thisMonthDonutSvg');
    const tmDonutLegend = document.getElementById('thisMonthDonutLegend');
    if (tmDonutSvg) tmDonutSvg.innerHTML = renderDonutSVG(tmCategories, tmDonutTotal);
    if (tmDonutLegend) tmDonutLegend.innerHTML = renderDonutLegend(tmCategories, tmDonutTotal);
    setDonutNote('thisMonthDonutNote', tmCategories);

    const lmDonutSvg = document.getElementById('lastMonthDonutSvg');
    const lmDonutLegend = document.getElementById('lastMonthDonutLegend');
    if (lmDonutSvg) lmDonutSvg.innerHTML = renderDonutSVG(lmCategories, lmDonutTotal);
    if (lmDonutLegend) lmDonutLegend.innerHTML = renderDonutLegend(lmCategories, lmDonutTotal);
    setDonutNote('lastMonthDonutNote', lmCategories);
  }

  /* ── SPEND CARD TOGGLE (from dashboard.js) — bound once ── */
  function initSpendCardToggleOnce() {
    const pairs = [
      { toggleId: 'thisMonthToggle', breakdownId: 'thisMonthBreakdown', donutId: 'thisMonthDonutView' },
      { toggleId: 'lastMonthToggle', breakdownId: 'lastMonthBreakdown', donutId: 'lastMonthDonutView' }
    ];

    pairs.forEach(({ toggleId, breakdownId, donutId }) => {
      const toggleBtn = document.getElementById(toggleId);
      const card = toggleBtn && toggleBtn.closest('.sc-card');
      if (!card) return;

      card.addEventListener('click', () => {
        const breakdown = document.getElementById(breakdownId);
        const donut = document.getElementById(donutId);
        if (!breakdown || !donut) return;

        const showingBreakdown = !breakdown.classList.contains('hidden');
        if (showingBreakdown) {
          breakdown.classList.add('hidden');
          donut.classList.remove('hidden');
          toggleBtn.querySelector('i').className = 'fa-solid fa-list';
          toggleBtn.setAttribute('aria-label', 'View detailed breakdown');
        } else {
          donut.classList.add('hidden');
          breakdown.classList.remove('hidden');
          toggleBtn.querySelector('i').className = 'fa-solid fa-chart-pie';
          toggleBtn.setAttribute('aria-label', 'View chart');
        }
      });
    });
  }

  function resetSpendCardViews() {
    ['thisMonth', 'lastMonth'].forEach(prefix => {
      const breakdown = document.getElementById(`${prefix}Breakdown`);
      const donut = document.getElementById(`${prefix}DonutView`);
      const toggleBtn = document.getElementById(`${prefix}Toggle`);
      if (breakdown) breakdown.classList.add('hidden');
      if (donut) donut.classList.remove('hidden');
      if (toggleBtn) {
        const icon = toggleBtn.querySelector('i');
        if (icon) icon.className = 'fa-solid fa-list';
        toggleBtn.setAttribute('aria-label', 'View detailed breakdown');
      }
    });
  }


    /* ── MILEAGE IMPACT (moved from dashboard.js) ──
     Returns null when there is nothing meaningful to show. */
  function calculateMileageImpact(claimed, actual, price) {
    claimed = Number(claimed); actual = Number(actual); price = Number(price);
    if (!(claimed > 0 && actual > 0 && price > 0)) return null;
    if (actual >= claimed) return null;

    const rows = [50, 100, 500, 1000].map(function (distance) {
      const expected = distance / claimed;
      const real     = distance / actual;
      return {
        distance: distance,
        expectedLitres: expected,
        actualLitres: real,
        extraLitres: real - expected,
        extraCost: (real - expected) * price
      };
    });

    return {
      rows: rows,
      lossPct: ((claimed - actual) / claimed) * 100,
      extraCostPerKm: ((1 / actual) - (1 / claimed)) * price
    };
  }

  function renderMileageImpact(metrics, vehicle) {
    const section = document.getElementById('mileageImpactSection');
    const tbody   = document.getElementById('mileageImpactTableBody');
    const summary = document.getElementById('mileageImpactSummary');
    if (!section || !tbody) return;

    const impact = calculateMileageImpact(
      vehicle && vehicle.companyMileage,
      metrics && metrics.avgMileage,
      metrics && metrics.effectiveUnitPrice
    );

    if (!impact) {
      section.style.display = 'none';
      tbody.textContent = '';
      if (summary) summary.textContent = '';
      return;
    }

    const unit = { liter: 'L', kg: 'kg', kwh: 'kWh' }[metrics.energyUnit] || 'L';
    const money = function (n) {
      return '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    section.style.display = '';
    tbody.innerHTML = impact.rows.map(function (r) {
      return '<tr>' +
        '<td>' + r.distance.toLocaleString('en-IN') + ' km</td>' +
        '<td>' + r.expectedLitres.toFixed(2) + ' ' + unit + '</td>' +
        '<td>' + r.actualLitres.toFixed(2) + ' ' + unit + '</td>' +
        '<td>+' + r.extraLitres.toFixed(2) + ' ' + unit + '</td>' +
        '<td>' + money(r.extraCost) + '</td>' +
      '</tr>';
    }).join('');

    if (summary) {

            const isEv = metrics.energyUnit === 'kwh';
      summary.innerHTML =
        '<strong>' + impact.lossPct.toFixed(1) + '% lower ' + (isEv ? 'efficiency' : 'mileage') + '</strong> than the claimed figure, ' +
        'costing approximately <strong>' + money(impact.extraCostPerKm) + '/km</strong> in additional ' + (isEv ? 'charging' : 'fuel') + '.';
      // summary.innerHTML =
      //   '<strong>' + impact.lossPct.toFixed(1) + '% lower mileage</strong> than the claimed figure, ' +
      //   'costing approximately <strong>' + money(impact.extraCostPerKm) + '/km</strong> in additional fuel.';
    }
  }

  // for the monthley trend 

    /* ── MONTHLY SPEND TREND ──
     Fed by "monthlyTrend" (from get-pulse-data.php) through the same
     revlo:pulseData event. The current and last month bars carry the
     exact numbers of the This Month / Last Month cards. */
  const MT_MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const MT_SERIES = [
    { key: 'fuel',      label: 'Fuel' },
    { key: 'service',   label: 'Service' },
    { key: 'insurance', label: 'Insurance' },
    { key: 'emi',       label: 'EMI' },
    { key: 'roadTax',   label: 'Road Tax' },
    { key: 'puc',       label: 'PUC' }
  ];
  const mtState = { metric: 'all', range: 12, months: [], unit: 'L', fuelLabel: 'Fuel' };
  let monthlyChart = null;

  function mtLabel(ym) {
    const p = String(ym).split('-');
    const idx = parseInt(p[1], 10) - 1;
    return (MT_MONTHS[idx] || p[1]) + " '" + String(p[0]).slice(2);
  }

  function mtHexToRgba(hex, alpha) {
    const h = String(hex).replace('#', '');
    const r = parseInt(h.substring(0, 2), 16);
    const g = parseInt(h.substring(2, 4), 16);
    const b = parseInt(h.substring(4, 6), 16);
    return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
  }

  function mtCompactINR(v) {
    const n = Number(v) || 0;
    if (n >= 100000) return '₹' + (n / 100000).toFixed(1).replace(/\.0$/, '') + 'L';
    if (n >= 1000)   return '₹' + (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
    return '₹' + Math.round(n);
  }

  function mtMetricValue(m, metric) {
    if (metric === 'fuel')   return m.fuel;
    if (metric === 'liters') return m.liters;
    if (metric === 'price')  return m.avgPrice;
    return m.total;
  }

  function mtFormat(v, metric) {
    if (v == null || isNaN(v)) return '—';
    if (metric === 'liters') {
      return Number(v).toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' ' + mtState.unit;
    }
    if (metric === 'price') return '₹' + Number(v).toFixed(2) + '/' + mtState.unit;
    return fmtINR(v);
  }

  function mtDataset(label, data, color, months, rounded) {
    return {
      label: label,
      data: data,
      backgroundColor: function (ctx) {
        const m = months[ctx.dataIndex];
        return m && m.isCurrent ? mtHexToRgba(color, 0.5) : color;
      },
      borderColor: color,
      borderWidth: function (ctx) {
        const m = months[ctx.dataIndex];
        return m && m.isCurrent ? 1 : 0;
      },
      borderRadius: rounded ? 6 : 0,
      maxBarThickness: 38
    };
  }

  function mtBuildStats(months, metric) {
    const vals = months.map(function (m) {
      return { label: mtLabel(m.month), v: mtMetricValue(m, metric), isCurrent: !!m.isCurrent };
    });
    const usable  = vals.filter(function (x) { return x.v != null && !isNaN(x.v); });
    const nonZero = usable.filter(function (x) { return x.v > 0; });
    if (!nonZero.length) return [];

    const completed = usable.filter(function (x) { return !x.isCurrent; });
    const base      = completed.length ? completed : usable;
    const rankedSrc = completed.filter(function (x) { return x.v > 0; }).length ? completed : usable;
    const ranked    = rankedSrc.filter(function (x) { return x.v > 0; });

    const hi = ranked.reduce(function (a, b) { return b.v > a.v ? b : a; });
    const lo = ranked.reduce(function (a, b) { return b.v < a.v ? b : a; });

    const hiStat = { label: 'Highest', value: mtFormat(hi.v, metric), sub: hi.label };
    const loStat = { label: 'Lowest',  value: mtFormat(lo.v, metric), sub: lo.label };

    if (metric === 'price') {
      const sumFuel = months.reduce(function (s, m) { return s + (m.fuel || 0); }, 0);
      const sumLit  = months.reduce(function (s, m) { return s + (m.liters || 0); }, 0);
      const latest  = nonZero[nonZero.length - 1];
      return [
        { label: 'Average', value: sumLit > 0 ? mtFormat(sumFuel / sumLit, 'price') : '—', sub: 'Weighted by volume' },
        hiStat,
        loStat,
        { label: 'Latest', value: mtFormat(latest.v, metric), sub: latest.label }
      ];
    }

    const total = usable.reduce(function (s, x) { return s + x.v; }, 0);
    const avg   = base.reduce(function (s, x) { return s + x.v; }, 0) / base.length;
    return [
      { label: 'Total', value: mtFormat(total, metric), sub: months.length + ' month' + (months.length === 1 ? '' : 's') },
      { label: 'Monthly avg', value: mtFormat(avg, metric), sub: completed.length ? 'Completed months' : 'This month so far' },
      hiStat,
      loStat
    ];
  }

  function drawMonthlyTrend() {
    const canvas  = document.getElementById('monthlyTrendChart');
    const emptyEl = document.getElementById('monthlyTrendEmpty');
    const statsEl = document.getElementById('monthlyTrendStats');
    const noteEl  = document.getElementById('monthlyTrendNote');
    if (!canvas) return;

    if (monthlyChart) { monthlyChart.destroy(); monthlyChart = null; }

    const metric = mtState.metric;
    const all    = mtState.months || [];
    const months = mtState.range > 0 ? all.slice(-mtState.range) : all;
    const unit   = mtState.unit;

    const subtitles = {
      all:    'All costs per month, stacked by category',
      fuel:   mtState.fuelLabel + ' spend per month',
      liters: 'Quantity filled per month (' + unit + ')',
      price:  'Average price paid per ' + unit + ', by month'
    };
    setText('mtSubtitle', subtitles[metric] || subtitles.all);

    function showEmpty(msg) {
      canvas.style.display = 'none';
      if (emptyEl) {
        emptyEl.style.display = 'flex';
        const p = emptyEl.querySelector('p');
        if (p) p.textContent = msg;
      }
      if (statsEl) statsEl.innerHTML = '';
      if (noteEl) noteEl.innerHTML = '';
    }

    const hasData = months.some(function (m) { return (m.total > 0) || (m.liters > 0); });
    if (!months.length || !hasData) {
      showEmpty('Log a refuel to start your monthly trend');
      return;
    }
    if (typeof Chart === 'undefined') {
      showEmpty('Chart library failed to load. Please check your connection.');
      return;
    }

    canvas.style.display = 'block';
    if (emptyEl) emptyEl.style.display = 'none';

    const labels  = months.map(function (m) { return mtLabel(m.month); });
    const stacked = metric === 'all';
    const isMoney = metric === 'all' || metric === 'fuel';
    let datasets;

    if (stacked) {
      datasets = MT_SERIES
        .filter(function (s) { return months.some(function (m) { return (m[s.key] || 0) > 0; }); })
        .map(function (s) {
          return mtDataset(
            s.key === 'fuel' ? mtState.fuelLabel : s.label,
            months.map(function (m) { return m[s.key] || 0; }),
            SPEND_CATEGORY_COLORS[s.key],
            months,
            false
          );
        });
    } else {
      const names = { fuel: mtState.fuelLabel, liters: unit, price: '₹/' + unit };
      datasets = [mtDataset(
        names[metric],
        months.map(function (m) { const v = mtMetricValue(m, metric); return v == null ? null : v; }),
        SPEND_CATEGORY_COLORS.fuel,
        months,
        true
      )];
    }

    monthlyChart = new Chart(canvas, {
      type: 'bar',
      data: { labels: labels, datasets: datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: {
            display: datasets.length > 1,
            position: 'bottom',
            labels: {
              color: '#8888AA', boxWidth: 10, boxHeight: 10,
              usePointStyle: true, pointStyle: 'rectRounded',
              font: { family: 'Outfit', size: 11 }
            }
          },
          tooltip: {
            backgroundColor: '#1A1A35',
            titleColor: '#8888AA',
            bodyColor: '#F0F0FF',
            footerColor: '#F0F0FF',
            borderColor: 'rgba(255,255,255,0.08)',
            borderWidth: 1,
            padding: 10,
            filter: function (item) { return metric !== 'all' || item.raw > 0; },
            callbacks: {
              title: function (items) {
                const m = months[items[0].dataIndex];
                return mtLabel(m.month) + (m.isCurrent ? ' · month to date' : '');
              },
              label: function (ctx) {
                if (ctx.raw == null) return ' No refuels';
                return ' ' + ctx.dataset.label + ': ' + (metric === 'all' ? fmtINR(ctx.raw) : mtFormat(ctx.raw, metric));
              },
              footer: function (items) {
                if (metric !== 'all' || items.length < 2) return '';
                return 'Total: ' + fmtINR(months[items[0].dataIndex].total);
              }
            }
          }
        },
        scales: {
          x: {
            stacked: stacked,
            grid: { display: false },
            ticks: { color: '#555570', font: { family: 'JetBrains Mono', size: 10 }, maxRotation: 0, autoSkip: true }
          },
          y: {
            stacked: stacked,
            beginAtZero: true,
            grid: { color: 'rgba(255,255,255,0.04)' },
            ticks: {
              color: '#555570',
              font: { family: 'JetBrains Mono', size: 10 },
              callback: function (v) {
                if (isMoney) return mtCompactINR(v);
                return metric === 'price' ? '₹' + v : v;
              }
            }
          }
        }
      }
    });

    const stats = mtBuildStats(months, metric);
    if (statsEl) {
      statsEl.innerHTML = stats.map(function (s) {
        return '<div class="mt-stat"><span>' + esc(s.label) + '</span><strong>' + esc(s.value) +
               '</strong><small>' + esc(s.sub) + '</small></div>';
      }).join('');
    }

    const notes = [];
    if (months.some(function (m) { return m.isCurrent; })) {
      notes.push('The lighter bar is the current month so far.');
    }
    if (metric === 'all') {
      notes.push('Insurance and PUC are counted from your current policy dates, and EMI during your loan period, so earlier months show only what was recorded.');
    }
    if (noteEl) {
      noteEl.innerHTML = notes.length
        ? '<i class="fa-solid fa-circle-info"></i>' + notes.map(esc).join(' ')
        : '';
    }
  }

  function renderMonthlyTrend(trend, metrics) {
    const card = document.getElementById('monthlyTrendCard');
    if (!card) return;

    if (!trend || !Array.isArray(trend.months)) {
      card.style.display = 'none';
      return;
    }

    const unit = (metrics && metrics.quantityUnitLabel) || 'L';
    mtState.unit      = unit;
    mtState.fuelLabel = getEnergyCostLabel(metrics).replace(' Cost', '');
    mtState.months    = trend.months;

    const unitName = { L: 'Litres', kg: 'kg', kWh: 'kWh' }[unit] || unit;
    setText('mtFuelBtn',   mtState.fuelLabel);
    setText('mtLitersBtn', unitName);
    setText('mtPriceBtn',  '₹/' + unit);

    card.style.display = '';
    drawMonthlyTrend();
  }

  /* Bound once: metric + range buttons. */
  function initMonthlyTrendControlsOnce() {
    const card = document.getElementById('monthlyTrendCard');
    if (!card) return;

    card.addEventListener('click', function (e) {
      const mBtn = e.target.closest('[data-mt-metric]');
      const rBtn = e.target.closest('[data-mt-range]');
      if (!mBtn && !rBtn) return;

      if (mBtn) mtState.metric = mBtn.getAttribute('data-mt-metric');
      if (rBtn) mtState.range  = parseInt(rBtn.getAttribute('data-mt-range'), 10) || 0;

      card.querySelectorAll('[data-mt-metric]').forEach(function (b) {
        const on = b.getAttribute('data-mt-metric') === mtState.metric;
        b.classList.toggle('active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      card.querySelectorAll('[data-mt-range]').forEach(function (b) {
        const on = (parseInt(b.getAttribute('data-mt-range'), 10) || 0) === mtState.range;
        b.classList.toggle('active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });

      drawMonthlyTrend();
    });
  }

  /* ── WIRING ──
     Listener is registered immediately (before vehicle-log.js's
     fetch can resolve). The toggle is bound once on DOM ready. */
  document.addEventListener('revlo:pulseData', function (e) {
    const section = document.getElementById('pulseInsights');
    const detail  = (e && e.detail) || {};
    const metrics = detail.metrics;

    if (!metrics) {
      if (section) section.style.display = 'none';
      const mi = document.getElementById('mileageImpactSection');
      if (mi) mi.style.display = 'none';
      return;
    }

    try {
      renderMetrics(metrics, detail.vehicle || {});
      renderSpendComparison(metrics);
      resetSpendCardViews();
      if (section) section.style.display = '';
    } catch (err) {
      console.error('Pulse insights render failed:', err);
      if (section) section.style.display = 'none';
    }

    // Separate try/catch: a failure here can never hide the insights above.
    try {
      renderMileageImpact(metrics, detail.vehicle || {});

          } catch (err) {
      console.error('Mileage impact render failed:', err);
    }

    // Own try/catch again: the trend chart can never hide anything above.
    // Runs after the section is revealed so the canvas has a real size.
    try {
      renderMonthlyTrend(detail.monthlyTrend, metrics);
    } catch (err) {
      console.error('Monthly trend render failed:', err);
      const mtCard = document.getElementById('monthlyTrendCard');
      if (mtCard) mtCard.style.display = 'none';
    }
  });
  

    function initPulseInsightsOnce() {
    initSpendCardToggleOnce();
    initMonthlyTrendControlsOnce();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPulseInsightsOnce);
  } else {
    initPulseInsightsOnce();
  }

  

})();