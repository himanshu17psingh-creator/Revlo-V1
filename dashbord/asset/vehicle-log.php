<?php
session_start();
include('../../db_connect.php');



if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

/*
   Fallback vehicle selection must match the same logic used in
   get-dashboard-data.php / get-active-vehicle.php (ORDER BY
   created_at ASC), not ORDER BY id ASC.
*/
if (!isset($_SESSION['active_vehicle_id'])) {
    $stmt = $conn->prepare(
        "SELECT id FROM vehicles WHERE user_id = ? ORDER BY created_at ASC LIMIT 1"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $_SESSION['active_vehicle_id'] = $row['id'];
    }
}

$sql = "SELECT name, email FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />
  <title>Pulse™ | Revlo</title>

  <!-- REVLO-VEHICLE-LOG-VERSION: 2026-08-13-drive-shell-v3
       Shell matches driveplus.php exactly: ambient orbs, plain
       .content with margin-left, no .app-shell/.main-area wrapper.
       Brand accent is the red -> orange gradient throughout (badge,
       primary button, hero-stat, analytics icons) — NOT blue.
       Efficiency Score card keeps its full original markup (icon +
       ac-label/ac-amount/ac-sub), just relocated into the hero's
       right column and restyled to sit there. -->

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

  
  <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
  <link rel="stylesheet" href="css/vehicle-log.css?v=<?= filemtime(__DIR__ . '/css/vehicle-log.css') ?>">
  <link rel="stylesheet" href="css/pulse-insights.css?v=<?= filemtime(__DIR__ . '/css/pulse-insights.css') ?>">


</head>

<body>

<div class="ambient">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>






<?php include __DIR__ . '/sidebar.php'; ?>

<!-- <header class="mobile-topbar">
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn"
            aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
    </button>

    <span class="mobile-topbar-title">Pulse™</span>

    <a href="dashboard.php" class="mobile-back-link">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Dashboard</span>
    </a>
</header> -->

<main class="content">

    <!-- ==========================================
         PULSE HERO — matches driveplus.php's
         .drive-hero pattern: badge, heading,
         description, primary action on the left;
         one headline stat (Efficiency Score) on
         the right.
    ========================================== -->
    <section class="pulse-hero">

        <div class="pulse-hero-left">

            <div class="hero-badge">
                <i class="fa-solid fa-bolt"></i>
                Pulse™
            </div>

            <h1>Know Where Every Rupee Goes</h1>

            <p>
                Track fuel expenses, mileage, running cost and vehicle
                performance — all from one intelligent dashboard.
            </p>

            <a id="addRefuelBtn" href="refuel.php" class="btn-primary">
            <i class="fa-solid fa-gas-pump" data-ev-icon="fa-bolt"></i>
            <span data-ev="Add Charge">Add Refuel</span>
             </a>

            <!-- <a id="addRefuelBtn" href="refuel.php" class="btn-primary">
                <i class="fa-solid fa-gas-pump"></i>
                Add Refuel
            </a> -->

        </div>

        <div class="pulse-hero-right">

            <!-- ═══════════════════ EFFICIENCY SCORE ═══════════════════
                 Relocated here from the analytics row — Pulse's
                 headline number, same role Drive's "Est. Cost for
                 This Trip" plays in drive-hero. Score = achieved_
                 mileage ÷ company_mileage × 100, read from
                 AppState.efficiencyInsight. Hidden by default via
                 the "hidden" class — JS reveals it once a non-null
                 insight is available (needs mileageConfidence >=
                 'medium', i.e. 2+ full-tank checkpoints). Render
                 logic lives in renderEfficiencyCard() in
                 vehicle-log.js — NOTE: as of the JS version I've
                 been given, that function doesn't exist yet, so
                 this card will stay hidden until it's written.

                 MARKUP IS THE ORIGINAL — same classes (analytics-card
                 / ac-icon-wrap / ac-body / ac-label / ac-amount /
                 ac-sub) and same IDs, just relocated into the hero
                 and restyled via scoped CSS
                 (.pulse-hero-right .analytics-card--efficiency)
                 rather than replaced with new markup.
            ═══════════════════════════════════════════════════════════ -->
            

            <div class="analytics-row analytics-row--single" id="efficiencyRow">
  <div class="analytics-card analytics-card--accent analytics-card--efficiency is-empty" id="efficiencyCard">
    <div class="ac-icon-wrap"><i class="fa-solid fa-gauge-high"></i></div>

    <div class="ac-body" id="efficiencyBody">
      <p class="ac-label">Efficiency Score</p>
      <p class="ac-amount" id="efficiencyScore">—</p>
      <p class="ac-sub" id="efficiencySub">—</p>
    </div>

    <!-- NEW: shown instead of ac-body while data is insufficient -->
    <div class="ac-body ac-empty-state" id="efficiencyEmptyState">
      <p class="ac-label">Efficiency Score</p>
      <p class="ac-empty-msg" id="efficiencyEmptyMsg">
        Log two full-tank fills to unlock this
      </p>
      <p class="ac-empty-sub" id="efficiencyCompanyMileage"></p>
    </div>
  </div>
</div>
              

        </div>

    </section>

    <!-- ═══════════════════ VEHICLE OVERVIEW CARD ═══════════════════ -->

<section class="pulse-vehicle-card">

    <div class="pulse-hero-grid">

        <div class="pulse-photo">

            <div class="pulse-photo-frame">

                <img
                    id="vehicleImage"
                    src="<?= BASE_URL ?>/assets/images/default-vehicle.png"
                    alt="Vehicle"

                    onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 120 80%22><rect fill=%22%231A1A2E%22 width=%22120%22 height=%2280%22 rx=%2212%22/><text x=%2250%25%22 y=%2256%25%22 text-anchor=%22middle%22 fill=%22%23333860%22 font-size=%2232%22>🚗</text></svg>'"

                />

                <div class="photo-overlay">

                    <label
                        for="uploadVehiclePhoto"
                        class="photo-change-btn">

                        <i class="fa-solid fa-camera"></i>

                        Change Photo

                    </label>

                    <input
                        type="file"
                        id="uploadVehiclePhoto"
                        accept="image/*"
                        hidden>

                </div>

            </div>

        </div>

        <!-- ======================================================
                        VEHICLE DETAILS
        ======================================================= -->


        <div class="pulse-details">

    <!-- Status -->

    <div class="pulse-status">

        <span class="pulse-status-dot"></span>

        Active Vehicle

    </div>

    <!-- Vehicle Name -->

    <h2
        class="pulse-vehicle-name"
        id="vehicleName">

        —

    </h2>

    <!-- Registration -->

    <div
        class="pulse-registration"
        id="vehicleReg">

        <i class="fa-solid fa-id-card"></i>

        <span id="vehicleRegText">

            —
        </span>
    </div>
    <!-- Quick Specs -->
    <div class="pulse-specs">

    <div class="spec-chip">
    <i class="fa-solid fa-gas-pump" data-ev-icon="fa-bolt"></i>
    <span data-ev="Electric Vehicle" data-kg="CNG Vehicle">Fuel Vehicle</span>
</div>
        
        <div class="spec-chip">
            <i class="fa-solid fa-chart-line"></i>
            Revlo Pulse™
        </div>
    </div>
</div>
        <!-- ======================================================
                    VEHICLE HEALTH
======================================================= -->
<div class="pulse-health">
    <div class="section-title">
        <i class="fa-solid fa-heart-pulse"></i>
        <span>Vehicle Health</span>
    </div>
    <div class="health-grid">
        <div class="health-card">
            <div class="health-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="health-content">
                <span>Insurance</span>
                <strong id="vehicleIns">—</strong>
            </div>
        </div>
        <div class="health-card">
            <div class="health-icon">
                <i class="fa-solid fa-leaf"></i>
            </div>
            <div class="health-content">
                <span>PUC Status</span>
                <strong id="vehiclePUC">—</strong>
            </div>
        </div>
        <div class="health-card">
            <div class="health-icon">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="health-content">
                <span>Vehicle Age</span>
                <strong id="vehicleAge">—</strong>
            </div>
        </div>
        <div class="health-card">
            <div class="health-icon">
                <i class="fa-solid fa-gauge-high"></i>
            </div>
            <div class="health-content">
              <span data-ev="Avg Efficiency">Avg Mileage</span>
                
                <strong id="vehicleMileage">—</strong>
            </div>
        </div>
    </div>
</div>
    </div>
</section>

    <!-- ═══════════════════ FUEL ANALYTICS ROW ═══════════════════ -->
    <div class="analytics-row">
      <div class="analytics-card analytics-card--accent">
        <div class="ac-icon-wrap">
          <i class="fa-solid fa-droplet"></i>
        </div>
        <div class="ac-body">
          <p class="ac-label" data-ev="Charging Spend — This Vehicle" data-kg="CNG Spend — This Vehicle">Fuel Spend — This Vehicle</p>
          
          <p class="ac-amount" id="vehicleFuelTotal">₹0.00</p>
          
           <p class="ac-sub" data-ev="Based on recorded charging logs">Based on recorded fuel logs</p>
        </div>
      </div>
      <div class="analytics-card analytics-card--accent">
        <div class="ac-icon-wrap">
          <i class="fa-solid fa-gas-pump"></i>
        </div>
        <div class="ac-body">
          <p class="ac-label" data-ev="Total Charges">Total Refuels</p>
          
          <p class="ac-amount" id="vehicleRefuelCount">0</p>
          
           <p class="ac-sub" data-ev="Number of charging sessions logged">Number of fuel fill-ups logged</p>
        </div>
      </div>
      <div class="analytics-card analytics-card--accent">
        <div class="ac-icon-wrap">
          <i class="fa-solid fa-flask"></i>
        </div>
        <div class="ac-body">
          
           <p class="ac-label" data-ev="Total Energy (kWh)" data-kg="Total Gas (kg)">Total Litres</p>
          <p class="ac-amount" id="vehicleLitersTotal">0.00 L</p>
          
            <p class="ac-sub" data-ev="Energy added across all charges" data-kg="Gas filled across all fill-ups">Fuel volume across all fill-ups</p>
        </div>
      </div>
      <!-- for the fourth card  -->
      <div class="analytics-card analytics-card--accent analytics-card--fuel-left" id="fuelLeftCard">
        <div class="ac-icon-wrap">
          <i class="fa-solid fa-gauge"></i>
        </div>
        <div class="ac-body">
          <p class="ac-label" data-ev="Full Charge Range">Full Tank Range</p>
          
          <p class="ac-amount" id="vehicleRangeLeft">—</p>
          <p class="ac-sub" id="vehicleFuelLeftSub">Based on your avg mileage, at a full tank</p>
        </div>
      </div>
      
    </div>
    <!-- ═══════════════════ LAST REFUEL ═══════════════════
         Shows the most recently logged refuel (any fill type, not
         just full-tank checkpoints) with full detail: cost, price,
         litres, odometer, station, fuel grade, and — only when this
         fill closed a full-tank checkpoint — the km/l for it.
         Derived client-side from the same array vehicle-log.js
         already fetches via get-refuels.php + computeRowMileage()
         for the Fuel History table below — no separate API call.

         Row is NOT hidden by default — it always renders, and
         shows a "no refuels yet" empty state (via the .is-empty
         class on #lastRefuelCard) when the vehicle has zero
         refuel logs.

         Clickable/focusable — opens the same #refuelModal used by
         Fuel History table rows, via openRefuelModal(). Disabled
         (no click/keyboard action) while .is-empty is set.

         Render logic lives in renderLastRefuelCard() in
         vehicle-log.js.
    ═══════════════════════════════════════════════════════════ -->
    <div class="analytics-row analytics-row--single" id="lastRefuelRow">
      <div class="analytics-card analytics-card--accent analytics-card--last-refuel is-empty"
           id="lastRefuelCard"
           tabindex="0"
           role="button"
           aria-label="View last refuel details"
           aria-disabled="true">

        <div class="lrc-header">
          <div class="ac-icon-wrap">
            <i class="fa-solid fa-gas-pump"></i>
          </div>
          <div class="lrc-header-text">
            
             <p class="ac-label" data-ev="Last Charge">Last Refuel</p>
            <p class="lrc-date" id="lastRefuelDate">—</p>
          </div>
          <div class="lrc-mileage-badge is-muted" id="lastRefuelMileageBadge">
            <span id="lastRefuelMileageText">—</span>
          </div>
        </div>

        <div class="lrc-stats" id="lastRefuelStats">
          <div class="lrc-stat">
            <span data-ev="Charging Cost">Fuel Cost</span>
            
            <strong id="lastRefuelCost">—</strong>
          </div>
          <div class="lrc-stat">
            <span data-ev="Price per kWh">Fuel Price</span>
            
             
            <strong id="lastRefuelPrice">—</strong>
          </div>
          <div class="lrc-stat">
            <span data-ev="Energy (kWh)" data-kg="Gas (kg)">Litres</span>
            
            <strong id="lastRefuelLiters">—</strong>
          </div>
          <div class="lrc-stat">
            <span>Odometer</span>
            <strong id="lastRefuelOdo">—</strong>
          </div>
        </div>

        <div class="lrc-station-row" id="lastRefuelStationRow">
          <div class="lrc-station-item">
            
             <i class="fa-solid fa-building" data-ev-icon="fa-car-battery"></i>
            <div>
              
               <span data-ev="Battery">Station</span>
              <strong id="lastRefuelStation">Not recorded</strong>
            </div>
          </div>
          <div class="lrc-station-item">
            <i class="fa-solid fa-droplet"></i>
            <div>
              
               <span data-ev="Paid via">Fuel Grade</span>
              <strong id="lastRefuelGrade">Not recorded</strong>
            </div>
          </div>
        </div>

        <div class="lrc-empty" id="lastRefuelEmpty">
          <i class="fa-solid fa-gas-pump"></i>
          <p>No refuels logged yet for this vehicle</p>
           <p data-ev="No charges logged yet for this vehicle">No refuels logged yet for this vehicle</p>
        </div>

      </div>
    </div>


        <!-- ═══════════════════ SPEND & COST INSIGHTS ═══════════════════
         Filled by js/pulse-insights.js from the "revlo:pulseData"
         event fired by vehicle-log.js. Hidden until data arrives. -->
    <section class="insights-section" id="pulseInsights" style="display:none;" aria-labelledby="universal-insights-heading">

      <div class="section-eyebrow">
        <span class="eyebrow-line"></span>
        <span class="eyebrow-text" id="universal-insights-heading">Spend &amp; Cost Insights</span>
        <span class="eyebrow-line"></span>
      </div>

      <div class="spend-compare-row">
        <div class="sc-card">
          <div class="sc-top">
            <span class="sc-label">This Month</span>
            <span class="sc-tag current">Current</span>
            <button class="sc-toggle-icon" id="thisMonthToggle" type="button" aria-label="View detailed breakdown">
              <i class="fa-solid fa-list"></i>
            </button>
          </div>
          <div class="sc-amount" id="thisMonthSpend">₹0</div>

          <div class="sc-breakdown hidden" id="thisMonthBreakdown">
            <span><i class="fa-solid fa-gas-pump"></i> Fuel <strong id="tmFuel">₹0</strong></span>
            <span><i class="fa-solid fa-wrench"></i> Service <strong id="tmService">₹0</strong></span>
            <span id="tmInsuranceRow" class="hidden sc-insurance-note"><i class="fa-solid fa-shield-halved"></i> Insurance <strong id="tmInsurance">₹0</strong></span>
            <span id="tmEmiRow" class="hidden"><i class="fa-solid fa-credit-card"></i> EMI <strong id="tmEmi">₹0</strong></span>
            <span id="tmRoadTaxRow" class="hidden"><i class="fa-solid fa-road"></i> Road Tax <strong id="tmRoadTax">₹0</strong></span>
            <span id="tmPucRow" class="hidden"><i class="fa-solid fa-certificate"></i> PUC <strong id="tmPuc">₹0</strong></span>
          </div>

          <div class="sc-donut-view" id="thisMonthDonutView">
            <div class="sc-donut-svg" id="thisMonthDonutSvg"></div>
            <div class="sc-donut-legend" id="thisMonthDonutLegend"></div>
            <div class="sc-donut-note hidden" id="thisMonthDonutNote"></div>
          </div>
        </div>

        <div class="sc-divider">
          <div class="sc-vs-circle" id="spendDeltaWrap">
            <span id="spendDelta">VS</span>
          </div>
        </div>

        <div class="sc-card">
          <div class="sc-top">
            <span class="sc-label">Last Month</span>
            <span class="sc-tag prev">Previous</span>
            <button class="sc-toggle-icon" id="lastMonthToggle" type="button" aria-label="View detailed breakdown">
              <i class="fa-solid fa-list"></i>
            </button>
          </div>
          <div class="sc-amount muted" id="lastMonthSpend">₹0</div>

          <div class="sc-breakdown hidden" id="lastMonthBreakdown">
            <span><i class="fa-solid fa-gas-pump"></i> Fuel <strong id="lmFuel">₹0</strong></span>
            <span><i class="fa-solid fa-wrench"></i> Service <strong id="lmService">₹0</strong></span>
            <span id="lmInsuranceRow" class="hidden sc-insurance-note"><i class="fa-solid fa-shield-halved"></i> Insurance <strong id="lmInsurance">₹0</strong></span>
            <span id="lmEmiRow" class="hidden"><i class="fa-solid fa-credit-card"></i> EMI <strong id="lmEmi">₹0</strong></span>
            <span id="lmRoadTaxRow" class="hidden"><i class="fa-solid fa-road"></i> Road Tax <strong id="lmRoadTax">₹0</strong></span>
            <span id="lmPucRow" class="hidden"><i class="fa-solid fa-certificate"></i> PUC <strong id="lmPuc">₹0</strong></span>
          </div>

          <div class="sc-donut-view" id="lastMonthDonutView">
            <div class="sc-donut-svg" id="lastMonthDonutSvg"></div>
            <div class="sc-donut-legend" id="lastMonthDonutLegend"></div>
            <div class="sc-donut-note hidden" id="lastMonthDonutNote"></div>
          </div>
        </div>
      </div>

      

            <!-- ═══════════════════ MONTHLY SPEND TREND ═══════════════════
           Filled by js/pulse-insights.js from the "monthlyTrend" key of
           get-pulse-data.php (via the revlo:pulseData event). Hidden
           until data arrives. -->
      <div class="chart-card" id="monthlyTrendCard" style="display:none;">
        <div class="chart-card-header">
          <div>
            <h3>Monthly Spend Trend</h3>
            <p id="mtSubtitle">All costs per month, stacked by category</p>
          </div>
        </div>

        <div class="mt-controls">
          <div class="mt-seg" role="group" aria-label="Chart metric">
            <button type="button" class="active" data-mt-metric="all" aria-pressed="true">All costs</button>
            <button type="button" id="mtFuelBtn" data-mt-metric="fuel" aria-pressed="false">Fuel</button>
            <button type="button" id="mtLitersBtn" data-mt-metric="liters" aria-pressed="false">Litres</button>
            <button type="button" id="mtPriceBtn" data-mt-metric="price" aria-pressed="false">₹/L</button>
          </div>
          <div class="mt-seg" role="group" aria-label="Time range">
            <button type="button" data-mt-range="6" aria-pressed="false">6M</button>
            <button type="button" class="active" data-mt-range="12" aria-pressed="true">12M</button>
            <button type="button" data-mt-range="0" aria-pressed="false">All</button>
          </div>
        </div>

        <div class="mt-chart-area">
          <canvas id="monthlyTrendChart"></canvas>
          <div class="mt-empty" id="monthlyTrendEmpty">
            <i class="fa-solid fa-chart-column"></i>
            <p>Log a refuel to start your monthly trend</p>
          </div>
        </div>

        <div class="mt-stats" id="monthlyTrendStats"></div>
        <p class="mt-note" id="monthlyTrendNote"></p>
      </div>

      <div class="metrics-grid" id="metricsGrid">
        <!-- trial  -->
        <div class="metric-card" data-pulse="neutral">
          <div class="mc-header">
            <div class="mc-icon-wrap blue"><i class="fa-solid fa-gauge-simple-high"></i></div>
            <span class="mc-badge" id="mileageTrend">—</span>
          </div>
          <div class="mc-body">
            <span class="mc-label">Est·Fuel Efficiency</span>
            <div class="mc-value" id="avgMileage">—<span class="mc-unit">km/l</span></div>
            <span class="mc-sub" id="mileageSub">Last 5 refuels</span>
          </div>
          <div class="mc-pulse-bar"></div>
        </div>

        <div class="metric-card" data-pulse="neutral">
          <div class="mc-header">
            <div class="mc-icon-wrap red"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <span class="mc-badge" id="fuelCostChange">—</span>
          </div>
          <div class="mc-body">
            <span class="mc-label">Running Cost</span>
            <div class="mc-value" id="fuelCostKm">₹—<span class="mc-unit">/km</span></div>
            <span class="mc-sub" id="fuelCostSub">Fuel only · this month</span>
          </div>
          <div class="mc-pulse-bar"></div>
        </div>

        <div class="metric-card" data-pulse="neutral">
          <div class="mc-header">
            <div class="mc-icon-wrap purple"><i class="fa-solid fa-calculator"></i></div>
            <span class="mc-badge" id="trueCostBadge">Fuel only</span>
          </div>
          <div class="mc-body">
            <span class="mc-label">Ownership Cost</span>
            <div class="mc-value" id="trueCostKm">₹—<span class="mc-unit">/km</span></div>
            <span class="mc-sub" id="trueCostSub">Fuel + service + insurance, when available</span>
          </div>
          <div class="mc-pulse-bar"></div>
        </div>

        <div class="metric-card" data-pulse="neutral">
          <div class="mc-header">
            <div class="mc-icon-wrap green"><i class="fa-solid fa-road"></i></div>
            <span class="mc-badge" id="kmBadge">—</span>
          </div>
          <div class="mc-body">
            <span class="mc-label">Distance This Month</span>
            <div class="mc-value" id="distanceMonth">—<span class="mc-unit">km</span></div>
            <span class="mc-sub" id="distanceSub">Based on odometer</span>
          </div>
          <div class="mc-pulse-bar"></div>
        </div>
      </div>

    </section>
    <!-- ═══════════════════ MILEAGE LOSS TABLE ═══════════════════
     Filled by js/pulse-insights.js from "revlo:pulseData".
     Hidden unless real mileage is below claimed mileage. -->
<section class="mileage-impact-section" id="mileageImpactSection" style="display:none;">
    <div class="mileage-impact-header">
        <div>
            <span class="section-eyebrow">Mileage Intelligence</span>
            <h2 data-ev="Where Your Efficiency Loss Costs You">Where Your Mileage Loss Costs You</h2>
            
            <p>See how your current real-world mileage compares with the manufacturer's claimed mileage.</p>
        </div>
    </div>
    <div class="mileage-impact-summary" id="mileageImpactSummary"></div>
    <div class="mileage-impact-table-wrap">
        <table class="mileage-impact-table">
            <thead>
                <tr>
                    <th>Distance</th>
                    
                     <th data-ev="Expected Energy">Expected Fuel</th>
                    
                     <th data-ev="Actual Energy">Actual Fuel</th>
                    
                     <th data-ev="Energy Lost">Fuel Lost</th>
                    <th>Money Lost</th>
                </tr>
            </thead>
            <tbody id="mileageImpactTableBody"></tbody>
        </table>
    </div>
</section>
    

    <!-- for the ave trend chart  -->


    <div class="chart-card">
          <div class="chart-card-header">
            <div>
              <h3>Mileage Trend</h3>
              <p>Per-fill mileage over your last 10 refuels</p>
            </div>
            <div class="chart-legend">
              <span class="cl-dot blue"></span> km/l per fill
            </div>
          </div>
          <div class="chart-area">
            <canvas id="mileageChart" height="180"></canvas>
            <div class="chart-empty" id="mileageChartEmpty">
              <i class="fa-solid fa-chart-line"></i>
              <p>Add more refuel entries to see your mileage trend</p>
            </div>
          </div>
        </div>

    <!-- ═══════════════════ VEHICLE FUEL HISTORY ═══════════════════ -->
    <section class="data-section">
      <div class="ds-header">
        <div class="ds-title-group">
          <div class="ds-icon">
            <i class="fa-solid fa-chart-line"></i>
          </div>
          <div>
            
             <h3 class="ds-title" data-ev="Charging History">Fuel History</h3>
            
             <p class="ds-sub" data-ev="Charging logs for the selected vehicle">Fuel logs for the selected vehicle</p>
          </div>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="data-table" id="fuelTable">
          <thead>
            <tr>
              <th>Date</th>
              
               <th data-ev="Charging Cost (₹)">Fuel Cost (₹)</th>
              
               <th data-ev="Price (₹/kWh)" data-kg="Fuel Price (₹/kg)">Fuel Price (₹/L)</th>
              <th>Litres</th>
              <th data-ev="kWh" data-kg="kg">Litres</th>
              <th class="center">Odometer (km)</th>

              <th class="center">
   <span data-ev="Efficiency (km/kWh)" data-kg="Mileage (km/kg)">Mileage (km/l)</span>
   <i class="fa-solid fa-circle-info ds-info-icon"
      data-ev-title="Distance driven between two charges ÷ battery energy used in between (from battery % before and after). Blank unless both charges have an odometer reading and battery %."
      title="Distance between two full-tank fills ÷ fuel burned in between. Blank unless this fill and the previous one were both marked Full — half-tank and custom fills update your fuel gauge but don't count toward mileage."></i>
</th> 

              <th class="center" style="width: 32px;"></th>

            </tr>
          </thead>
          <tbody id="vehicleFuelTBody"></tbody>
        </table>
        <div class="table-empty-state" id="fuelTableEmpty">
          <i class="fa-solid fa-database"></i>
          
           <p data-ev="No charging records yet for this vehicle">No fuel records yet for this vehicle</p>
        </div>
      </div>
    </section>

    

    <!-- ═══════════════════ UPCOMING — QUICK FEATURES ═══════════════════
     Same role as Drive's "Coming Soon" section — teases features
     not live yet on Pulse™. Kept as its own section (not folded
     into Fuel History) so it can be dropped/reordered independently.
     Markup mirrors Drive's coming-soon-card structure exactly
     (icon + content > h3 + status pill) so the CSS pattern we used
     for Drive can be ported 1:1, just repainted in Pulse's red →
     orange brand instead of Drive's blue.
========================================== -->
<section class="drive-section">

    <div class="section-header">
        <div>
            <h2>Upcoming</h2>
            <p>More ways to understand your fuel spend.</p>
        </div>
    </div>

    <div class="coming-soon-grid">

        <div class="coming-soon-card">
            <div class="coming-soon-icon">
                <i class="fa-solid fa-bell"></i>
            </div>
            <div class="coming-soon-content">
                <h3>Refuel Reminders</h3>
                <span>Coming Soon</span>
            </div>
        </div>

        <div class="coming-soon-card">
            <div class="coming-soon-icon">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
            <div class="coming-soon-content">
                <h3>Monthly Fuel Report</h3>
                <span>Coming Soon</span>
            </div>
        </div>

        <div class="coming-soon-card">
            <div class="coming-soon-icon">
                <i class="fa-solid fa-tags"></i>
            </div>
            <div class="coming-soon-content">
                <h3>Fuel Price Alerts</h3>
                <span>Coming Soon</span>
            </div>
        </div>

    </div>

</section>
    <!-- end bar -->
    <div style="height:2rem;"></div>
</main>

<!-- ═══════════════════════════════════════════════════════════
     REFUEL DETAILS MODAL — opened by clicking a row in the
     Fuel History table.
════════════════════════════════════════════════════════════ -->
<div class="refuel-modal" id="refuelModal">

    <div class="refuel-modal-content">

        <button class="refuel-modal-close" id="closeRefuelModal">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h2 id="rmDate">Refuel Details</h2>

        <div class="refuel-modal-grid">

            <div class="refuel-modal-item">
                
                 <span data-ev="Charging Cost">Fuel Cost</span>
                <strong id="rmCost">--</strong>
            </div>

            <div class="refuel-modal-item">
              <span data-ev="Price per kWh">Fuel Price</span>
                
                <strong id="rmPrice">--</strong>
            </div>

            <div class="refuel-modal-item">
                
                 <span data-ev="Energy (kWh)" data-kg="Gas (kg)">Litres</span>
                <strong id="rmLiters">--</strong>
            </div>

            <div class="refuel-modal-item">
                <span>Odometer</span>
                <strong id="rmOdometer">--</strong>
            </div>

        </div>

        <div class="refuel-modal-station">

            <div class="refuel-modal-station-row">
                <i class="fa-solid fa-building"></i>
                <div>
                    
                     <span data-ev="Battery">Station</span>
                    <strong id="rmCompany">Not recorded</strong>
                </div>
            </div>

            <div class="refuel-modal-station-row">
                <i class="fa-solid fa-droplet"></i>
                <div>
                    
                     <span data-ev="Paid via">Fuel Grade</span>
                    <strong id="rmGrade">Not recorded</strong>
                </div>
            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>

<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/vehicle-log.js?v=<?= filemtime(__DIR__ . '/js/vehicle-log.js') ?>"></script>
<script src="js/pulse-insights.js?v=<?= filemtime(__DIR__ . '/js/pulse-insights.js') ?>"></script>

</body>
</html>