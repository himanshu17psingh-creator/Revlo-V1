/* ═══════════════════════════════════════════════════════════
   REVLO — js/garage.js
   Client-side render for garage.php, driven entirely by
   api/get-garage-data.php — same fetch/render/listener pattern
   as vehicle-log.js, so garage.php no longer goes stale when
   the sidebar vehicle switcher fires revlo:vehicleSwitched.

   TCO CARD (v1) — added as a second, independent fetch to
   api/get-tco.php, kept OUT of get-garage-data.php on purpose:
   TCO has its own dedicated endpoint (already built/tested
   separately) and its own failure mode shouldn't block the
   rest of the Garage page from rendering if it errors. Fired
   from the same loadGarage() cycle and the same
   revlo:vehicleSwitched listener so it never goes stale
   alongside everything else on this page.

   PHASE 1 UPDATE —
     - status cards now show a detail line (days left + date)
       and a red "danger" state for expired documents
     - timeline shows litres / odometer / cost for refuels and
       services instead of a bare amount
     - request-id guards on loadGarage() and loadTco() so a slow
       response for the previous vehicle can never overwrite the
       one the user just switched to
     - timeAgo() parses MySQL "YYYY-MM-DD HH:MM:SS" safely on Safari
     - overview section found by id, not by DOM position
   ═══════════════════════════════════════════════════════════ */

console.log("garage.js loaded");

document.addEventListener("DOMContentLoaded", () => {

  const vehicleGrid     = document.querySelector(".vehicle-grid");
  const overviewSection = document.getElementById("activeVehicleSection");
  const statusGrid      = document.querySelector(".status-grid");
  const timeline        = document.querySelector(".timeline");
  const vehicleCountEls = document.querySelectorAll(".vehicle-count, .hero-stat strong");

  // TCO card elements
  const tcoSection    = document.getElementById("tcoSection");
  const tcoSubtitle   = document.getElementById("tcoSubtitle");
  const tcoTotalValue = document.getElementById("tcoTotalValue");
  const tcoBreakdown  = document.getElementById("tcoBreakdown");
  const tcoInfoBtn    = document.getElementById("tcoInfoBtn");
  const tcoPopover    = document.getElementById("tcoPopover");
  const tcoNotices    = document.getElementById("tcoNotices");
  const tcoCaveats    = document.getElementById("tcoCaveats");

  // Insights section elements
  const insightsSection  = document.getElementById("insightsSection");
  const insightsSubtitle = document.getElementById("insightsSubtitle");
  const insightsList     = document.getElementById("insightsList");
  const insightsMore     = document.getElementById("insightsMore");

  const INSIGHTS_COLLAPSED_COUNT = 4;
  let insightsExpanded = false;
  let lastInsights     = [];

  // Recovery section elements ("how fast can I get my vehicle's money back?")
  const recoveryBox     = document.getElementById("recovery");
  const recoveryToggle  = document.getElementById("recoveryToggle");
  const recoveryPanel   = document.getElementById("recoveryPanel");
  const recoveryEarning = document.getElementById("recoveryEarning");
  const recoveryHint    = document.getElementById("recoveryEarningHint");
  const recoveryMessage = document.getElementById("recoveryMessage");
  const recoveryBody    = document.getElementById("recoveryBody");
  const recoverySummary = document.getElementById("recoverySummary");
  const recoveryTable1  = document.getElementById("recoveryTable1");
  const recoveryTable2  = document.getElementById("recoveryTable2");
  const recoveryNotes   = document.getElementById("recoveryNotes");
  const recoveryExplain = document.getElementById("recoveryExplain");

  let recoveryReqId     = 0;
  let recoveryData      = null;   // inputs from api/get-recovery.php for the active vehicle
  let recoveryVehicleId = 0;

  // Request counters — only the most recent request is allowed to render.
  // Declared before loadGarage() runs so they are initialised in time.
  let garageReqId = 0;
  let tcoReqId    = 0;
  let insightsReqId = 0;

  loadGarage();
  setupTcoPopoverToggle();
  setupInsightsInteractions();
  setupRecoveryInteractions();

  document.addEventListener("revlo:vehicleSwitched", () => {
    loadGarage();
  });

  function loadGarage() {
    const reqId = ++garageReqId;

    fetch("api/get-garage-data.php", { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (reqId !== garageReqId) return; // a newer request superseded this one

        if (!res.success) {
          console.error("Garage data error:", res.message);
          return;
        }
        renderVehicleGrid(res.vehicles, res.activeVehicleId);
        renderCounts(res.totalVehicles);
        renderActiveVehicleOverview(res.activeVehicle);
        renderUsage(res.activeVehicle, res.assignment);
        renderStatusGrid(res.status);
        renderTimeline(res.recentActivity, res.activeVehicle);
        syncDocumentModal(res.activeVehicle);

        loadTco(res.activeVehicleId, res.activeVehicle);
        loadInsights(res.activeVehicleId, res.activeVehicle);
        resetRecovery(res.activeVehicle);
      })
      .catch(err => console.error("Garage fetch error:", err));
  }

  /* ── VEHICLE GRID ── */

  function renderVehicleGrid(vehicles, activeVehicleId) {
    if (!vehicleGrid) return;

    // Keep the "Add Vehicle" card, remove only vehicle cards

    vehicleGrid.querySelectorAll(".vehicle-card:not(.add-card)").forEach(el => el.remove());

    vehicles.forEach(v => {
      const isActive = Number(v.id) === Number(activeVehicleId);
      const vid = Number(v.id);

      const card = document.createElement("div");
      card.className = "vehicle-card";
      card.innerHTML = `
        <div class="vehicle-top">
          <div class="vehicle-icon"><i class="fa-solid fa-car-side"></i></div>
          ${isActive ? `<span class="active-badge"><i class="fa-solid fa-circle"></i> Active</span>` : ""}
        </div>
        <h3>${escapeHtml(v.name)}</h3>
          <p class="vehicle-reg">${escapeHtml(v.reg_no)}</p>
        ${usagePillHtml(v.usage_mode)}
        <div class="vehicle-meta">
          <div><span>Fuel</span><strong>${escapeHtml(v.fuel_type)}</strong></div>
          <div><span>Type</span><strong>${escapeHtml(v.vehicle_type)}</strong></div>
        </div>
        <div class="vehicle-actions">
          <a href="vehicle-details.php?id=${vid}">Open</a>
          <a href="edit-vehicle.php?vehicle_id=${vid}">Edit</a>
        </div>
      `;
      vehicleGrid.appendChild(card);
    });
  }

  function renderCounts(total) {
    vehicleCountEls.forEach(el => {
      if (el.classList.contains("vehicle-count")) {
        el.textContent = `${total} Vehicle${total !== 1 ? "s" : ""}`;
      } else {
        el.textContent = total;
      }
    });
    document.querySelectorAll(".hero-stat span").forEach(el => {
      el.textContent = `Vehicle${total !== 1 ? "s" : ""} Registered`;
    });
  }

  /* ── ACTIVE VEHICLE OVERVIEW CARD ── */

  function renderActiveVehicleOverview(v) {
    if (!overviewSection) return;

    if (!v) {
      overviewSection.style.display = "none";
      return;
    }
    overviewSection.style.display = "";

    const nameEl = overviewSection.querySelector(".overview-header h2");
    const items  = overviewSection.querySelectorAll(".overview-item strong");

    if (nameEl) nameEl.textContent = v.name;

    const regTop = overviewSection.querySelector(".overview-header p");
    if (regTop) regTop.textContent = v.reg_no;

    if (items.length >= 4) {
      items[0].textContent = v.reg_no || "—";
      items[1].textContent = v.fuel_type || "—";
      items[2].textContent = v.vehicle_type || "—";
      items[3].textContent = v.purchase_date
        ? new Date(v.purchase_date).toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" })
        : "Not Available";
    }
  }

  /* ── STATUS GRID ──
     Each status entry from the API is [cssClass, label, meta]:
       cssClass — success | warning | danger | neutral
       label    — the headline ("Expiring Soon")
       meta     — the detail line ("12 days left · 03 Nov 2026") */

  function renderStatusGrid(status) {
    if (!statusGrid || !status) return;

    const cards = statusGrid.querySelectorAll(".status-card");
    // Order in the DOM: Insurance, Registration, PUC, Warranty, FASTag (static), Photos

    const map = [
      { key: "insurance",    card: cards[0] },
      { key: "registration", card: cards[1] },
      { key: "puc",          card: cards[2] },
      { key: "warranty",     card: cards[3] },
      // cards[4] = FASTag, always "Coming Soon" — skip
      { key: "photo",        card: cards[5] }
    ];

    map.forEach(({ key, card }) => {
      if (!card || !status[key]) return;

      const [cssClass, label, meta] = status[key];
      card.className = `status-card ${cssClass}`;

      const p = card.querySelector("p");
      if (p) p.textContent = label;

      let metaEl = card.querySelector(".status-meta");
      if (!metaEl) {
        metaEl = document.createElement("small");
        metaEl.className = "status-meta";
        card.appendChild(metaEl);
      }
      metaEl.textContent = meta || "";
    });
  }

  /* ── TIMELINE ── */

  function renderTimeline(activity, activeVehicle) {
    if (!timeline) return;

    const subtitleEl = timeline.closest(".garage-section")?.querySelector(".section-header p");
    if (subtitleEl) {
      subtitleEl.textContent = `Latest events for ${activeVehicle ? activeVehicle.name : "your vehicle"}.`;
    }

    if (!activity || !activity.length) {
      timeline.innerHTML = `
        <div class="timeline-item">
          <div class="timeline-icon blue"><i class="fa-solid fa-circle-info"></i></div>
          <div class="timeline-content">
            <h3>No Activity Yet</h3>
            <p>Refuels, services and updates for this vehicle will appear here.</p>
            <span>Waiting</span>
          </div>
        </div>`;
      return;
    }

    timeline.innerHTML = activity.map(event => {
      let icon = "blue", iconClass = "fa-car", title = "Vehicle Added",
          desc = `${escapeHtml(event.detail)} was added to Garage™.`;

      if (event.type === "refuel") {
        icon = "green";
        iconClass = "fa-gas-pump";
        title = "Refuel Logged";

        const parts = [formatRupees(event.cost ?? event.detail, 2)];
        if (Number(event.quantity) > 0) {
          parts.push(`${Number(event.quantity)} ${unitLabel(event.unit)}`);
        }
        if (Number(event.odometerKm) > 0) {
          parts.push(`${Number(event.odometerKm).toLocaleString("en-IN")} km`);
        }
        desc = parts.join(" · ");

      } else if (event.type === "service") {
        icon = "orange";
        iconClass = "fa-screwdriver-wrench";
        title = escapeHtml(event.detail);

        const parts = [];
        if (Number(event.cost) > 0) {
          parts.push(formatRupees(event.cost, 2));
        }
        if (Number(event.odometerKm) > 0) {
          parts.push(`at ${Number(event.odometerKm).toLocaleString("en-IN")} km`);
        }
        desc = parts.length ? parts.join(" · ") : "Service record added.";
      }

      return `
        <div class="timeline-item">
          <div class="timeline-icon ${icon}"><i class="fa-solid ${iconClass}"></i></div>
          <div class="timeline-content">
            <h3>${title}</h3>
            <p>${desc}</p>
            <span>${timeAgo(event.eventTime)}</span>
          </div>
        </div>`;
    }).join("");
  }

  /* ── TOTAL COST OF OWNERSHIP (v1) ──
     Independent fetch to api/get-tco.php, called with the
     activeVehicleId we already have from get-garage-data.php
     (passed explicitly as a query param rather than relying on
     the session's active_vehicle_id, so there's no race between
     a fast vehicle switch and a slightly-stale session value). */

  function loadTco(activeVehicleId, activeVehicle) {
    if (!tcoSection) return;

    if (!activeVehicleId) {
      tcoSection.style.display = "none";
      return;
    }
    tcoSection.style.display = "";

    if (tcoSubtitle && activeVehicle) {
      tcoSubtitle.textContent = `Everything spent on ${activeVehicle.name} so far.`;
    }

    if (tcoTotalValue) tcoTotalValue.textContent = "Calculating…";
    closeTcoPopover();

    const reqId = ++tcoReqId;

    fetch(`api/get-tco.php?vehicle_id=${encodeURIComponent(activeVehicleId)}`, { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (reqId !== tcoReqId) return; // stale response for a previous vehicle

        if (!res.success) {
          console.error("TCO error:", res.message);
          if (tcoTotalValue) tcoTotalValue.textContent = "Unavailable";
          return;
        }
        renderTco(res);
      })
      .catch(err => {
        if (reqId !== tcoReqId) return;
        console.error("TCO fetch error:", err);
        if (tcoTotalValue) tcoTotalValue.textContent = "Unavailable";
      });
  }


  function renderTco(res) {
    if (tcoTotalValue) {
      tcoTotalValue.textContent = formatRupees(res.tco_total);
    }

    if (tcoBreakdown && res.breakdown) {
      const incompleteFields = new Set((res.notices || []).map(n => n.field));

      Object.keys(res.breakdown).forEach(field => {
        const item = tcoBreakdown.querySelector(`.tco-item[data-field="${field}"]`);
        if (!item) return;

        const strong = item.querySelector("strong");
        if (strong) strong.textContent = formatRupees(res.breakdown[field]);

        item.classList.toggle("incomplete", incompleteFields.has(field));
      });
    }

    // Acquisition-cost label swaps depending on financing status —
    // "Ex-Showroom Price" is misleading once the number is actually
    // down-payment + EMIs-paid-so-far, same label-swap pattern used
    // for Insurance Cost -> Base Premium on the Add Vehicle form.
    const acquisitionLabel = document.getElementById("acquisitionCostLabel");
    if (acquisitionLabel) {
      acquisitionLabel.textContent = res.is_financed ? "Amount Paid (Loan)" : "Ex-Showroom Price";
    }

    renderTcoFinancing(res.financing);
    renderTcoInfoPanel(res.notices || [], res.caveats || []);
  }

  function renderTcoFinancing(financing) {
    const tcoFinancing       = document.getElementById("tcoFinancing");
    const tcoEmisPaid        = document.getElementById("tcoEmisPaid");
    const tcoMonthsRemaining = document.getElementById("tcoMonthsRemaining");
    const tcoProjectedTotal  = document.getElementById("tcoProjectedTotal");
    const tcoTotalInterest   = document.getElementById("tcoTotalInterest");

    if (!tcoFinancing) return;

    if (!financing) {
      tcoFinancing.hidden = true;
      return;
    }

    tcoFinancing.hidden = false;

    if (tcoEmisPaid) tcoEmisPaid.textContent = financing.emis_paid_so_far ?? "—";
    if (tcoMonthsRemaining) tcoMonthsRemaining.textContent = financing.months_remaining ?? "—";
    if (tcoProjectedTotal) {
      tcoProjectedTotal.textContent = financing.projected_total !== null
        ? formatRupees(financing.projected_total)
        : "Not available";
    }
    if (tcoTotalInterest) {
      tcoTotalInterest.textContent = financing.total_interest !== null
        ? formatRupees(financing.total_interest)
        : "Not available";
    }
  }


  function renderTcoInfoPanel(notices, caveats) {
    if (tcoNotices) {
      tcoNotices.className = "tco-popover-section tco-notices-list";
      tcoNotices.innerHTML = notices
        .map(n => `<p><i class="fa-solid fa-triangle-exclamation"></i>${escapeHtml(n.message)}</p>`)
        .join("");
    }

    if (tcoCaveats) {
      tcoCaveats.className = "tco-popover-section tco-caveats-list";
      tcoCaveats.innerHTML = caveats
        .map(c => `<p><i class="fa-solid fa-circle-info"></i>${escapeHtml(c)}</p>`)
        .join("");
    }
  }

  function setupTcoPopoverToggle() {
    if (!tcoInfoBtn || !tcoPopover) return;

    tcoInfoBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isOpen = !tcoPopover.hidden;
      isOpen ? closeTcoPopover() : openTcoPopover();
    });

    document.addEventListener("click", (e) => {
      if (!tcoPopover.hidden && !tcoPopover.contains(e.target) && e.target !== tcoInfoBtn) {
        closeTcoPopover();
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") closeTcoPopover();
    });
  }

  function openTcoPopover() {
    if (!tcoPopover || !tcoInfoBtn) return;
    tcoPopover.hidden = false;
    tcoInfoBtn.setAttribute("aria-expanded", "true");
  }

  function closeTcoPopover() {
    if (!tcoPopover || !tcoInfoBtn) return;
    tcoPopover.hidden = true;
    tcoInfoBtn.setAttribute("aria-expanded", "false");
  }

  /* ── GARAGE INSIGHTS ──
     Independent fetch to api/get-garage-insights.php (same pattern as
     TCO: its own endpoint, its own failure mode, its own request guard).
     Each insight: { id, severity, title, message, action }
       action = { label, href }   → plain link
              | { label, modal }  → opens the Documents/Insurance/Gallery
                                    modal by clicking its workspace card */

  const INSIGHT_ICONS = {
    critical: "fa-circle-exclamation",
    warning:  "fa-triangle-exclamation",
    info:     "fa-lightbulb",
    success:  "fa-circle-check"
  };
  const ALLOWED_MODALS = ["documents", "insurance", "gallery"];

  function loadInsights(activeVehicleId, activeVehicle) {
    if (!insightsSection) return;

    if (!activeVehicleId) {
      insightsSection.style.display = "none";
      return;
    }
    insightsSection.style.display = "";

    if (insightsSubtitle && activeVehicle) {
      insightsSubtitle.textContent = `What needs your attention on ${activeVehicle.name}.`;
    }
    if (insightsList) {
      insightsList.innerHTML = `<p class="insights-loading">Analysing your vehicle…</p>`;
    }
    if (insightsMore) insightsMore.hidden = true;
    insightsExpanded = false;

    const reqId = ++insightsReqId;

    fetch(`api/get-garage-insights.php?vehicle_id=${encodeURIComponent(activeVehicleId)}`, { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (reqId !== insightsReqId) return; // stale response for a previous vehicle

        if (!res.success) {
          console.error("Insights error:", res.message);
          renderInsightsError();
          return;
        }
        lastInsights = res.insights || [];
        renderInsights();
      })
      .catch(err => {
        if (reqId !== insightsReqId) return;
        console.error("Insights fetch error:", err);
        renderInsightsError();
      });
  }

  function renderInsightsError() {
    if (insightsList) {
      insightsList.innerHTML = `<p class="insights-empty">Insights are unavailable right now.</p>`;
    }
    if (insightsMore) insightsMore.hidden = true;
  }

  function renderInsights() {
    if (!insightsList) return;

    const items = lastInsights;

    if (!items.length) {
      insightsList.innerHTML = `<p class="insights-empty">Nothing to flag right now.</p>`;
      if (insightsMore) insightsMore.hidden = true;
      return;
    }

    const visible = insightsExpanded ? items : items.slice(0, INSIGHTS_COLLAPSED_COUNT);
    insightsList.innerHTML = visible.map(insightCardHtml).join("");

    if (insightsMore) {
      if (items.length > INSIGHTS_COLLAPSED_COUNT) {
        insightsMore.hidden = false;
        insightsMore.textContent = insightsExpanded
          ? "Show less"
          : `Show ${items.length - INSIGHTS_COLLAPSED_COUNT} more`;
      } else {
        insightsMore.hidden = true;
      }
    }
  }

  function insightCardHtml(insight) {
    const sev  = INSIGHT_ICONS[insight.severity] ? insight.severity : "info";
    const icon = INSIGHT_ICONS[sev];

    let actionHtml = "";
    const a = insight.action;
    if (a && a.label) {
      if (a.modal && ALLOWED_MODALS.includes(a.modal)) {
        actionHtml = `<button type="button" class="insight-action" data-insight-modal="${a.modal}">${escapeHtml(a.label)}</button>`;
      } else if (a.href) {
        actionHtml = `<a class="insight-action" href="${safeHref(a.href)}">${escapeHtml(a.label)}</a>`;
      }
    }

    return `
      <div class="insight-card ${sev}">
        <div class="insight-icon"><i class="fa-solid ${icon}"></i></div>
        <div class="insight-body">
          <h3>${escapeHtml(insight.title)}</h3>
          <p>${escapeHtml(insight.message)}</p>
        </div>
        ${actionHtml}
      </div>`;
  }

  // Only plain relative links like "edit-vehicle.php?vehicle_id=5" are allowed.
  function safeHref(href) {
    return /^[A-Za-z0-9_\-.\/?=&]+$/.test(String(href)) ? href : "#";
  }

  function setupInsightsInteractions() {
    if (insightsMore) {
      insightsMore.addEventListener("click", () => {
        insightsExpanded = !insightsExpanded;
        renderInsights();
      });
    }

    if (insightsList) {
      insightsList.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-insight-modal]");
        if (!btn) return;

        const group = btn.dataset.insightModal;
        if (!ALLOWED_MODALS.includes(group)) return;

        const card = document.querySelector(`.workspace-card[data-doc-group="${group}"]`);
        if (card) card.click();
      });
    }
  }

  /* ── RECOVERY — "how fast can I get my vehicle's money back?" ──
     Only for earning-mode vehicles. api/get-recovery.php returns the INPUTS
     (money to recover, cost per km, fixed monthly cost, driving pace); the two
     tables are worked out here, live, as the owner types their earning per km:

       monthly profit    = km × (earning − variable cost per km) − fixed monthly cost
       months to recover = money to recover ÷ monthly profit
       earning needed    = variable cost per km + (money ÷ target months + fixed) ÷ km

     The owner's number is saved separately (vehicles.recovery_earning_per_km),
     never into charge_rate, which belongs to shift tracking. */

  const PRESET_KM        = [2000, 3000, 4000, 5000, 6000];
  const FALLBACK_RATES   = [8, 10, 12, 14, 16];
  const TARGET_MONTHS    = [12, 24, 36, 48];
  const MAX_MONTHS_SHOWN = 120;
  const DEFAULT_EARNING_HINT =
    "Your average take-home per km driven, empty km included. Not sure? Divide one month's take-home income by the km you drove that month.";

  // Mirrors the server rule: earning_mode_enabled NULL → commercial counts as on.
  function isEarningVehicle(v) {
    if (!v) return false;
    if (v.earning_mode_enabled === null || v.earning_mode_enabled === undefined) {
      return v.vehicle_category === "commercial";
    }
    return Number(v.earning_mode_enabled) === 1;
  }

  function resetRecovery(activeVehicle) {
    recoveryReqId++;                       // cancel any request still in flight
    recoveryData = null;
    recoveryVehicleId = activeVehicle ? Number(activeVehicle.id) : 0;

    if (!recoveryBox) return;

    recoveryBox.hidden = !isEarningVehicle(activeVehicle);
    setRecoveryOpen(false);
    if (recoveryEarning) recoveryEarning.value = "";
    if (recoveryBody) recoveryBody.hidden = true;
    if (recoveryMessage) recoveryMessage.hidden = true;
    setRecoveryHint("");
  }

  function setRecoveryOpen(open) {
    if (recoveryPanel) recoveryPanel.hidden = !open;
    if (recoveryToggle) recoveryToggle.setAttribute("aria-expanded", open ? "true" : "false");
  }

  function setRecoveryHint(text, isError) {
    if (!recoveryHint) return;
    recoveryHint.textContent = text || DEFAULT_EARNING_HINT;
    recoveryHint.classList.toggle("is-error", !!isError);
  }

  function showRecoveryMessage(text) {
    if (recoveryMessage) {
      recoveryMessage.textContent = text;
      recoveryMessage.hidden = false;
    }
    if (recoveryBody) recoveryBody.hidden = true;
  }

  function setupRecoveryInteractions() {
    if (recoveryToggle) {
      recoveryToggle.addEventListener("click", () => {
        const opening = recoveryPanel ? recoveryPanel.hidden : false;
        setRecoveryOpen(opening);
        if (opening && !recoveryData) loadRecovery(recoveryVehicleId);
      });
    }

    if (recoveryEarning) {
      // Live tables while typing; save once the owner is done (blur / Enter).
      recoveryEarning.addEventListener("input", () => {
        setRecoveryHint("");
        if (recoveryData) renderRecovery();
      });
      recoveryEarning.addEventListener("change", saveRecoveryEarning);
    }
  }

  function loadRecovery(vehicleId) {
    if (!vehicleId) return;

    const reqId = ++recoveryReqId;
    showRecoveryMessage("Working it out…");

    fetch(`api/get-recovery.php?vehicle_id=${encodeURIComponent(vehicleId)}`, { credentials: "include" })
      .then(res => res.json())
      .then(res => {
        if (reqId !== recoveryReqId) return;   // stale response for a previous vehicle

        if (!res.success) {
          showRecoveryMessage("This section is unavailable right now. Please try again in a moment.");
          return;
        }
        if (res.status !== "ok") {
          showRecoveryMessage(res.message || "We can't work this out yet.");
          return;
        }

        recoveryData = res;
        if (recoveryEarning && res.saved_earning_per_km !== null && res.saved_earning_per_km !== undefined) {
          recoveryEarning.value = res.saved_earning_per_km;
        }
        if (recoveryMessage) recoveryMessage.hidden = true;
        renderRecovery();
      })
      .catch(err => {
        if (reqId !== recoveryReqId) return;
        console.error("Recovery fetch error:", err);
        showRecoveryMessage("This section is unavailable right now. Please try again in a moment.");
      });
  }

  function saveRecoveryEarning() {
    if (!recoveryVehicleId || !recoveryEarning) return;

    const raw = recoveryEarning.value.trim();
    const num = raw === "" ? null : Number(raw);

    if (num !== null && (!isFinite(num) || num <= 0 || num > 500)) {
      setRecoveryHint("Enter an amount between ₹0 and ₹500 per km, or leave it empty.", true);
      return;
    }

    const forVehicle = recoveryVehicleId;
    const token = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const body = new URLSearchParams();
    body.set("vehicle_id", String(forVehicle));
    body.set("earning_per_km", raw);

    fetch("api/save-earning-input.php", {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/x-www-form-urlencoded", "X-CSRF-Token": token },
      body: body.toString()
    })
      .then(res => res.json())
      .then(res => {
        if (forVehicle !== recoveryVehicleId) return;
        if (res.success) {
          setRecoveryHint("Saved.");
          setTimeout(() => { if (forVehicle === recoveryVehicleId) setRecoveryHint(""); }, 2000);
        } else {
          setRecoveryHint(res.message || "Could not save that. Please try again.", true);
        }
      })
      .catch(err => {
        console.error("Save earning error:", err);
        setRecoveryHint("Could not save that. Please check your connection.", true);
      });
  }

  /* ── the maths (kept tiny and in one place) ── */

  function readEarning() {
    const raw = recoveryEarning ? recoveryEarning.value.trim() : "";
    const n = Number(raw);
    return raw !== "" && isFinite(n) && n > 0 && n <= 500 ? n : null;
  }

  function monthlyProfit(d, km, earning) {
    return km * (earning - d.variable_cost_per_km) - d.fixed_monthly_cost;
  }

  function monthsToRecover(d, km, earning) {
    const profit = monthlyProfit(d, km, earning);
    return profit > 0 ? d.money_to_recover / profit : null;   // null = never
  }

  function earningNeeded(d, km, months) {
    return d.variable_cost_per_km + (d.money_to_recover / months + d.fixed_monthly_cost) / km;
  }

  function breakEvenEarning(d, km) {
    return d.variable_cost_per_km + d.fixed_monthly_cost / km;
  }

  /* ── formatting ── */

  function fmtInt(n) {
    return Number(n).toLocaleString("en-IN", { maximumFractionDigits: 0 });
  }

  function fmtRate(n) {
    return "₹" + Number(Number(n).toFixed(2)) + "/km";
  }

  function roundUpTenth(n) {
    return Math.ceil(n * 10 - 1e-9) / 10;
  }

  function humanMonths(m) {
    if (m > MAX_MONTHS_SHOWN) return "more than 10 years";
    if (m < 12) return `${m} month${m === 1 ? "" : "s"}`;
    const y = Math.floor(m / 12);
    const r = m % 12;
    return `${y} year${y === 1 ? "" : "s"}` + (r ? ` ${r} month${r === 1 ? "" : "s"}` : "");
  }

  function monthsCell(months) {
    if (months === null) {
      return `<td class="is-never"><strong>Never</strong><small>at this rate</small></td>`;
    }
    const m = Math.ceil(months - 1e-9);
    if (m > MAX_MONTHS_SHOWN) {
      return `<td class="is-never"><strong>10+ yrs</strong></td>`;
    }
    const sub = m >= 12
      ? `<small>${Math.floor(m / 12)} yr${m % 12 ? " " + (m % 12) + " mo" : ""}</small>`
      : "";
    return `<td><strong>${m} mo</strong>${sub}</td>`;
  }

  /* ── building the section ── */

  function buildKmRows(d) {
    const rows = [];
    if (d.pace_km_per_month) {
      rows.push({ km: Number(d.pace_km_per_month), label: `You: ${fmtInt(d.pace_km_per_month)} km`, isPace: true });
    }
    PRESET_KM.forEach(km => rows.push({ km, label: `${fmtInt(km)} km`, isPace: false }));
    return rows;
  }

  function buildSummary(d, earning, rows) {
    const money = formatRupees(d.money_to_recover);
    const basis = d.money_basis === "total_payable"
      ? "the total you will pay, including loan interest"
      : "the vehicle's price";

    if (earning === null) {
      return `To get back ${money} (${basis}), the tables below show a range. Type what you earn per km above to see your own answer.`;
    }

    const ref = rows.find(r => r.isPace) || rows.find(r => r.km === 4000) || rows[0];
    const months = monthsToRecover(d, ref.km, earning);

    if (months === null) {
      const be = roundUpTenth(breakEvenEarning(d, ref.km));
      return `At ${fmtRate(earning)} and ${fmtInt(ref.km)} km a month, you earn less than it costs to run and own this vehicle, so the money does not come back. You would need to earn more than ₹${be} per km just to break even at that distance.`;
    }

    const m = Math.ceil(months - 1e-9);
    return `At ${fmtRate(earning)} and ${fmtInt(ref.km)} km a month, you would get back ${money} (${basis}) in about ${humanMonths(m)}.` +
      (ref.isPace ? " That uses the km you actually drive." : " That assumes a typical month, because your own pace can't be measured yet.");
  }

  function buildTable1(d, earning, rows) {
    let cols;
    if (earning !== null) {
      cols = [];
      if (earning - 2 > 0) cols.push({ rate: earning - 2, yours: false });
      cols.push({ rate: earning, yours: true });
      cols.push({ rate: earning + 2, yours: false });
    } else {
      cols = FALLBACK_RATES.map(rate => ({ rate, yours: false }));
    }

    const head = `<thead><tr><th>Km per month</th>${
      cols.map(c => `<th class="${c.yours ? "is-yours" : ""}">${fmtRate(c.rate)}${c.yours ? " (yours)" : ""}</th>`).join("")
    }</tr></thead>`;

    const body = `<tbody>${rows.map(r =>
      `<tr class="${r.isPace ? "is-pace" : ""}"><th>${r.label}</th>${
        cols.map(c => monthsCell(monthsToRecover(d, r.km, c.rate))).join("")
      }</tr>`
    ).join("")}</tbody>`;

    return head + body;
  }

  function buildTable2(d, earning, rows) {
    const head = `<thead><tr><th>Km per month</th>${
      TARGET_MONTHS.map(m => `<th>Back in ${m / 12} yr${m > 12 ? "s" : ""}</th>`).join("")
    }</tr></thead>`;

    const body = `<tbody>${rows.map(r =>
      `<tr class="${r.isPace ? "is-pace" : ""}"><th>${r.label}</th>${
        TARGET_MONTHS.map(m => {
          const needed = roundUpTenth(earningNeeded(d, r.km, m));
          const reachable = earning !== null && earning >= needed;
          return `<td class="${reachable ? "is-reachable" : ""}"><strong>₹${needed}</strong></td>`;
        }).join("")
      }</tr>`
    ).join("")}</tbody>`;

    return head + body;
  }

  function renderRecovery() {
    const d = recoveryData;
    if (!d) return;

    const earning = readEarning();
    const rows = buildKmRows(d);

    if (recoverySummary) recoverySummary.innerHTML = buildSummary(d, earning, rows);
    if (recoveryTable1) recoveryTable1.innerHTML = buildTable1(d, earning, rows);
    if (recoveryTable2) recoveryTable2.innerHTML = buildTable2(d, earning, rows);

    if (recoveryNotes) {
      recoveryNotes.innerHTML = (d.notes || []).map(n => `<li>${escapeHtml(n)}</li>`).join("");
    }

    if (recoveryExplain) {
      recoveryExplain.textContent =
        `How we worked this out: money to get back ${formatRupees(d.money_to_recover)}. ` +
        `Running cost ₹${d.variable_cost_per_km} per km (fuel ₹${d.fuel_cost_per_km}, service ₹${d.service_cost_per_km}), ` +
        `measured over your last ${d.readings_count} odometer reading${d.readings_count === 1 ? "" : "s"}, ` +
        `plus ${formatRupees(d.fixed_monthly_cost)} a month in fixed costs (insurance and recurring road tax). ` +
        `These are estimates: resale value and driver pay are not counted.`;
    }

    if (recoveryBody) recoveryBody.hidden = false;
  }

  /* ── keep the Documents/Insurance/Gallery modal bridge in sync ──
     vehicle-documents.js reads window.revloVehicle fresh every
     time a workspace card is clicked, so we only need to update
     this object — no need to touch vehicle-documents.js itself. */

  function syncDocumentModal(activeVehicle) {
    window.revloVehicle = {
      id: activeVehicle ? Number(activeVehicle.id) : 0,
      name: activeVehicle ? activeVehicle.name : ""
    };

    const settingsLink = document.querySelector('.workspace-card[href^="edit-vehicle.php"]');
    if (settingsLink && activeVehicle) {
      settingsLink.href = `edit-vehicle.php?vehicle_id=${Number(activeVehicle.id)}`;
    }
  }

  // for the vehicle status and usage 

    /* ── USAGE MODE — pill on the vehicle cards + details panel on Active Vehicle ──
     Labels match add-vehicle / edit-vehicle exactly. Blank fields are skipped. */

  const USAGE_PILLS = {
    self:       { label: "Self Driven",     cls: "self",     icon: "fa-car" },
    driver:     { label: "Driver Assigned", cls: "driver",   icon: "fa-user-tie" },
    rented_out: { label: "On Rent",         cls: "rent",     icon: "fa-key" },
    contract:   { label: "On Contract",     cls: "contract", icon: "fa-building" }
  };

  const USAGE_DETAIL_LABELS = {
    driver:     { party: "Driver Name",  phone: "Driver Phone",  basis: "Pay Type",      amount: "Pay Amount",      end: null,               fuelOther: "Driver" },
    rented_out: { party: "Renter Name",  phone: "Renter Phone",  basis: "Rent Period",   amount: "Rent Amount",     end: "Rent Ends On",     fuelOther: "Renter" },
    contract:   { party: "Company Name", phone: "Contact Phone", basis: "Contract Type", amount: "Contract Amount", end: "Contract Ends On", fuelOther: "Company" }
  };

  const PAY_BASIS_LABELS = {
    salary_monthly: "Monthly salary", per_day: "Per day", per_trip: "Per trip", commission: "Commission",
    monthly: "Monthly", weekly: "Weekly", daily: "Daily",
    monthly_fixed: "Fixed monthly", per_km: "Per km"
  };

  const PAY_BASIS_UNITS = {
    salary_monthly: "/month", per_day: "/day", per_trip: "/trip",
    monthly: "/month", weekly: "/week", daily: "/day",
    monthly_fixed: "/month", per_km: "/km"
  };

  function hasKey(obj, key) {
    return Object.prototype.hasOwnProperty.call(obj, key);
  }

  function usagePillHtml(mode) {
    const u = hasKey(USAGE_PILLS, mode) ? USAGE_PILLS[mode] : USAGE_PILLS.self;
    return `<span class="usage-pill ${u.cls}"><i class="fa-solid ${u.icon}"></i> ${u.label}</span>`;
  }

  // Commission is a percentage in the forms, so it must never get a ₹ sign.
  function formatPayAmount(basis, amount) {
    if (!(Number(amount) > 0)) return "";
    if (basis === "commission") return `${Number(amount)}% commission`;
    return formatRupees(amount, 2) + (PAY_BASIS_UNITS[basis] || "");
  }

  function fmtDate(d) {
    if (!d || d === "0000-00-00") return "";
    const p = String(d).split("-");
    const dt = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return isNaN(dt.getTime())
      ? ""
      : dt.toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" });
  }

  function fuelPaidByLabel(value, otherLabel) {
    if (value === "owner") return "Owner";
    if (value === "other") return otherLabel;
    return "";
  }

  function renderUsage(vehicle, assignment) {
    const usageEl = document.getElementById("overviewUsage");
    const panel   = document.getElementById("usagePanel");

    const mode = vehicle ? vehicle.usage_mode : null;
    const pill = hasKey(USAGE_PILLS, mode) ? USAGE_PILLS[mode] : USAGE_PILLS.self;

    if (usageEl) usageEl.textContent = vehicle ? pill.label : "—";
    if (!panel) return;

    const labels = hasKey(USAGE_DETAIL_LABELS, mode) ? USAGE_DETAIL_LABELS[mode] : null;

    // Self-driven (or unknown) → no details panel
    if (!vehicle || !labels) {
      panel.hidden = true;
      panel.innerHTML = "";
      return;
    }

    const a = assignment || {};
    const rows = [];
    const add = (label, value) => { if (value) rows.push([label, value]); };

    add(labels.party,  a.party_name);
    add(labels.phone,  a.party_phone);
    add(labels.basis,  PAY_BASIS_LABELS[a.pay_basis]);
    add(labels.amount, formatPayAmount(a.pay_basis, a.pay_amount));
    if (mode === "rented_out" && Number(a.deposit_amount) > 0) {
      add("Deposit", formatRupees(a.deposit_amount, 2));
    }
    add("Start Date", fmtDate(a.start_date));
    if (labels.end) add(labels.end, fmtDate(a.end_date));
    add("Fuel Paid By", fuelPaidByLabel(a.fuel_paid_by, labels.fuelOther));

    const heading = `<h3><i class="fa-solid ${pill.icon}"></i> ${pill.label}</h3>`;

    if (!rows.length) {
      panel.innerHTML = `${heading}
        <p class="usage-panel-empty">Details not added.
          <a href="edit-vehicle.php?vehicle_id=${Number(vehicle.id)}">Add them in Edit Vehicle</a></p>`;
    } else {
      panel.innerHTML = `${heading}
        <div class="usage-panel-grid">
          ${rows.map(([l, v]) =>
            `<div class="usage-panel-item"><span>${escapeHtml(l)}</span><strong>${escapeHtml(v)}</strong></div>`
          ).join("")}
        </div>`;
    }
    panel.hidden = false;
  }

  /* ── helpers (client-side ports of garage.php's PHP helpers) ── */

  function formatRupees(value, maxFraction = 0) {
    const num = Number(value) || 0;
    return "₹" + num.toLocaleString("en-IN", { maximumFractionDigits: maxFraction });
  }

  function unitLabel(unit) {
    if (unit === "kg")  return "kg";
    if (unit === "kwh") return "kWh";
    return "L";
  }

  function timeAgo(datetime) {
    // MySQL gives "YYYY-MM-DD HH:MM:SS" — Safari can't parse the space,
    // so swap it for "T" before handing it to Date.
    const d = new Date(String(datetime).replace(" ", "T"));
    if (isNaN(d.getTime())) return "";

    const days = Math.floor((Date.now() - d.getTime()) / 86400000);
    if (days <= 0) return "Today";
    if (days === 1) return "Yesterday";
    if (days < 30) return `${days} days ago`;
    return d.toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" });
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return "—";
    const div = document.createElement("div");
    div.textContent = String(str);
    return div.innerHTML;
  }

});