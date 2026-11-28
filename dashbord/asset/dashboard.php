<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — dashboard.php (adds activeShift / recentShifts)
   ═══════════════════════════════════════════════════════════ */
   date_default_timezone_set('Asia/Kolkata');

/*
|--------------------------------------------------------------------------
| Production error handling
|--------------------------------------------------------------------------
*/
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
/*
|--------------------------------------------------------------------------
| Start PHP session
|--------------------------------------------------------------------------
*/
session_start();
/*
|--------------------------------------------------------------------------
| Database connection
|--------------------------------------------------------------------------
*/
require_once __DIR__ . '/../../db_connect.php';
/*
|--------------------------------------------------------------------------
| Subscription access helper
|--------------------------------------------------------------------------
*/
require_once __DIR__ . '/api/helpers/subscription-check.php';
/*
|--------------------------------------------------------------------------
| Authentication helper
|--------------------------------------------------------------------------
|
| Located at:
|
| dashbord/asset/api/helpers/auth.php
|
|--------------------------------------------------------------------------
*/
require_once __DIR__ . '/api/helpers/auth.php';
/*
|--------------------------------------------------------------------------
| Persistent authentication
|--------------------------------------------------------------------------
|
| If the normal PHP session exists, continue normally.
|
| If the PHP session no longer exists, auth.php checks the persistent
| revlo_auth cookie and restores the user's session automatically.
|
| If neither authentication method is valid, send the user to login.
|--------------------------------------------------------------------------
*/

if (!revloRequireLogin($conn)) {
    header("Location: ../../login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Generate CSRF Token for POST requests
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

/*
|--------------------------------------------------------------------------
| Sanitize vehicle_id
|--------------------------------------------------------------------------
*/
if (isset($_GET['vehicle_id'])) {
    $_GET['vehicle_id'] = (int)$_GET['vehicle_id'];
}

/*
|--------------------------------------------------------------------------
| Refresh subscription/trial state
|--------------------------------------------------------------------------
|
| Keep the existing one-hour subscription revalidation behavior.
|--------------------------------------------------------------------------
*/

$last_checked = $_SESSION['access_checked_at'] ?? 0;



if (time() - $last_checked > 3600
    || !isset($_SESSION['plan_tier'])
    || isset($_GET['subscribed'])) {

    $access = getUserAccessStatus(
        $conn,
        (int)$_SESSION['user_id']
    );

    $_SESSION['access_allowed']    = $access['access_allowed'];
    $_SESSION['access_type']       = $access['access_type'];
    $_SESSION['plan_name']         = $access['plan_name'];
    $_SESSION['access_expires']    = $access['expires'];
    $_SESSION['trial_days_left']   = $access['trial_days_left'];

    $_SESSION['plan_tier']     = $access['tier'];
    $_SESSION['plan_billing']  = $access['billing_period'];
    $_SESSION['vehicle_limit'] = $access['vehicle_limit'];
    $_SESSION['access_checked_at'] = time();

    
}

/*
|--------------------------------------------------------------------------
| Access protection
|--------------------------------------------------------------------------
*/

if (!($_SESSION['access_allowed'] ?? false)) {
    header("Location: pricing.php");
    exit;
}
require __DIR__ . '/api/get-dashboard-data.php';

$isDevEnvironment = false;
$dashState = 'error';
if ($dashData && !empty($dashData['success'])) {
    $dashState = 'live';
} elseif ($isDevEnvironment) {
    $dashState = 'demo';
}
$noVehicles = ($dashState === 'error' && ($dashData['message'] ?? '') === 'No vehicles found');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />
  <title>Revlo — Dashboard</title>

  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

  <!-- Shared design tokens — load first, everything below reads from it -->

  <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
  <link rel="stylesheet" href="css/dashbord-premium.css?v=<?= filemtime(__DIR__ . '/css/dashbord-premium.css') ?>">
  <link rel="stylesheet" href="css/pulse-insights.css?v=<?= filemtime(__DIR__ . '/css/pulse-insights.css') ?>">
</head>
<body>
<div class="fatal-error" id="fatalError">
  <h2 id="fatalErrorTitle">Dashboard Failed to Load</h2>
  <p id="fatalErrorText">We're sorry, something went wrong while rendering your dashboard.</p>
  
   <a href="<?= BASE_URL ?>/dashbord/dashboard.php">Reload Page</a>
</div>
<?php if ($dashState === 'live'): ?>
<script>
  window.revloDashData = <?= json_encode([
      'userName'        => $dashData['userName']        ?? '',
      'activeVehicleId' => $dashData['activeVehicleId'] ?? null,
      'vehicle'         => $dashData['vehicle']         ?? null,
      'vehicles'        => $dashData['vehicles']        ?? [],
      'refuels'         => $dashData['refuels']         ?? [],
      'services'        => $dashData['services']        ?? [],
      'metrics'         => $dashData['metrics']         ?? null,
  ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  window.revloAccess = <?= json_encode([
      'accessAllowed'  => $_SESSION['access_allowed']  ?? false,
      'accessType'     => $_SESSION['access_type']     ?? 'expired',
      'planName'       => $_SESSION['plan_name']        ?? null,
      'accessExpires'  => $_SESSION['access_expires']  ?? null,
      'trialDaysLeft'  => $_SESSION['trial_days_left'] ?? null,

      'planTier'     => $_SESSION['plan_tier']     ?? null,
      'planBilling'  => $_SESSION['plan_billing']  ?? null,
      'vehicleLimit' => $_SESSION['vehicle_limit'] ?? null,
  ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<?php elseif ($dashState === 'demo'): ?>
<script>
  window.revloUseDemoData = true;
</script>
<?php else: ?>
<script>
  window.revloDashData = null;
  window.revloNoVehicles = <?= $noVehicles ? 'true' : 'false' ?>;
</script>
<?php endif; ?>
<script>
  window.APP_BASE = "<?= BASE_URL ?>";
</script>
<div class="app-shell">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="main-area">
<div id="accessBanner"></div>
 <header class="topbar">
      <div class="topbar-left">
        <button class="hamburger" id="hamburger" aria-label="Open menu">
          <span></span><span></span><span></span>
        </button>
        <div class="topbar-greeting">
          <h1 id="greetingText">Good morning </h1>
          <p id="greetingDate">—</p>
        </div>
      </div>
      <div class="topbar-right">
       
        <a id="accessBadge" class="sub-badge" href="profile.php" style="display:none;"></a>
        <button class="topbar-icon-btn" id="alertsBtn" aria-label="Alerts">
          <i class="fa-regular fa-bell"></i>
          <span class="badge-dot" id="alertDot"></span>
        </button>
        <div class="topbar-mode-toggle" id="modeToggle" title="Vehicle category">
          <span class="mode-label" id="modeLabel">Personal</span>
          <i class="fa-solid fa-chevron-down"></i>
        </div>
        <div class="topbar-avatar">
        <img src="<?= BASE_URL ?>/assets/images/avatar.png" alt="User"
         onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 36 36%22><rect fill=%22%231A1A2E%22 width=%2236%22 height=%2236%22 rx=%2218%22/><text x=%2250%25%22 y=%2256%25%22 text-anchor=%22middle%22 fill=%22%23E63946%22 font-size=%2214%22 font-family=%22Outfit%22>R</text></svg>'" />
        </div>
      </div>
    </header>
<!-- for the new top bar card  -->

<section class="overview-section" aria-label="Today at a glance">
    <div class="overview-grid">
 
        <!-- Weather -->
        <article class="tc-card" id="weatherCard">
            <header class="tc-head">
                <span class="tc-icon"><i class="fa-solid fa-cloud-sun" aria-hidden="true"></i></span>
                <h3 class="tc-title">Weather</h3>
                <span class="tc-meta">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span id="weatherCity">Locating…</span>
                </span>
            </header>
 
            <div class="tc-body tc-weather-body">
                <img id="weatherIcon" src="" alt="" hidden>
                <div class="tc-weather-text">
                    <div class="tc-value" id="weatherTemp">--°C</div>
                    <div class="tc-sub" id="weatherCondition">Loading…</div>
                </div>
            </div>
 
            <footer class="tc-foot">
                <div class="tc-stats">
                    <div class="tc-stat">
                        <small><i class="fa-solid fa-droplet" aria-hidden="true"></i> Humidity</small>
                        <strong><span id="weatherHumidity">--</span>%</strong>
                    </div>
                    <div class="tc-stat">
                        <small><i class="fa-solid fa-wind" aria-hidden="true"></i> Wind</small>
                        <strong><span id="weatherWind">--</span> km/h</strong>
                    </div>
                </div>
            </footer>
        </article>
 
        <!-- Fuel Tank -->

        <!-- Fuel Tank -->
<article class="tc-card" id="fuelTankCard">
    <header class="tc-head">
        <span class="tc-icon">
            <i class="fa-solid fa-gas-pump" id="fuelTankIcon" aria-hidden="true"></i>
        </span>
        <h3 class="tc-title" id="fuelTankTitle">Fuel Tank</h3>
    </header>
        
 
            <div class="tc-body">
                <div class="tc-value" id="fuelTankRange">--<span class="ov-unit">km</span></div>
                <div class="tc-sub" id="fuelTankSubtitle">Estimated Range Remaining</div>
 
                <!-- On-demand check-in: this PWA has no GPS, so the range drifts
                     after the last refuel. One manual reading corrects it. -->
                <div class="tc-checkin-link" id="fuelTankCheckinPrompt">
                    <a href="#" id="fuelTankCheckinLink">Update odometer for exact range</a>
                </div>
                <div class="tc-checkin-form hidden" id="fuelTankCheckinForm">
                    <input type="number" id="fuelTankOdoInput" placeholder="Odometer (km)"
                           min="0" step="1" inputmode="numeric" aria-label="Current odometer in km">
                    <button type="button" id="fuelTankOdoSave">Check</button>
                </div>
                <div class="tc-checkin-status hidden" id="fuelTankCheckinStatus"></div>
            </div>


            <footer class="tc-foot">
    <div class="tc-stats">
        <div class="tc-stat">
            <small>
                <i class="fa-solid fa-fill-drip" aria-hidden="true"></i>
                <span id="fuelTankLeftLabel">Fuel left</span>
            </small>
            <strong id="fuelTankLeft">--</strong>
        </div>

        <div class="tc-stat">
            <small>
                <i class="fa-solid fa-road" aria-hidden="true"></i>
                <span id="fuelTankMileageLabel">Avg mileage</span>
            </small>
            <strong id="fuelTankMileage">-- km/L</strong>
        </div>
    </div>
</footer>
 
           
        </article>
 
        <!-- Nearby Fuel -->
        <article class="tc-card">
            <header class="tc-head">
                <span class="tc-icon"><i class="fa-solid fa-gas-pump" id="nearbyIcon" aria-hidden="true"></i></span>
                <h3 class="tc-title" id="nearbyTitle">Nearby Fuel</h3>
                
                <a class="tc-link" href="driveplus.php">View all <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </header>
 
            <div class="tc-body tc-fuel-list">
                <div class="fuel-block recommended">
                    <div class="fuel-label"><i class="fa-solid fa-star" aria-hidden="true"></i> Revlo Recommended</div>
                    <div class="fuel-station" id="recommendedStation">Finding nearby stations…</div>
                    <div class="fuel-meta">
                        <span id="recommendedPrice">—</span>
                        <span id="recommendedDistance"></span>
                        <span id="recommendedQueue"></span>
                    </div>
                </div>
 
                <div class="fuel-block cheapest">
                    <div class="fuel-label"><i class="fa-solid fa-tags" aria-hidden="true"></i> Cheapest Nearby</div>
                    <div class="fuel-station" id="cheapestStation">Finding nearby stations…</div>
                    <div class="fuel-meta">
                        <span id="cheapestPrice">—</span>
                        <span id="cheapestDistance"></span>
                    </div>
                </div>
            </div>
 
            <footer class="tc-foot">
                <a class="tc-btn" id="refuelBtn" href="refuel.php"><i class="fa-solid fa-plus" id="refuelBtnIcon" aria-hidden="true"></i> <span id="refuelBtnText">Refuel</span></a>
                
            </footer>
        </article>
 
        <!-- Destination -->
        <article class="tc-card">
            <header class="tc-head">
                <span class="tc-icon"><i class="fa-solid fa-route" aria-hidden="true"></i></span>
                <h3 class="tc-title">Destination</h3>
            </header>
 
            <div class="tc-body">
                <a class="tc-field" href="driveplus.php">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Where to?</span>
                </a>
                <div class="tc-sub">Choose a destination and see your trip</div>
            </div>
 
            <footer class="tc-foot">
                <a class="tc-btn" href="driveplus.php">Plan trip <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </footer>
        </article>
 
    </div>
</section>
 
    <div class="alerts-bar" id="alertsBar" role="alert" aria-live="assertive"></div>
    <main class="content-scroll" id="contentScroll">

<!-- =========================================================
     VEHICLE CARD
     Replaces the whole <section class="vehicle-hero"> block.

     IDs that dashboard.js writes to (do not rename):
       vh-img  vh-name  vh-reg  vh-fuel  vh-age  vh-ins  vh-puc
       vehiclePhotoUpload
     ========================================================= -->
<section class="vc" aria-label="Vehicle overview">

    <div class="vc-main">

        <!-- Photo -->
        <div class="vc-photo">
            <i class="fa-solid fa-car-side vc-photo-fallback" aria-hidden="true"></i>
            <img id="vh-img"
                 src="<?= BASE_URL ?>/assets/images/default-vehicle.png"
                 alt="Vehicle photo"
                 onload="this.style.visibility=''"
                 onerror="this.style.visibility='hidden'">

            <label for="vehiclePhotoUpload" class="vc-photo-btn" title="Change photo">
                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                <span class="vc-sr">Change vehicle photo</span>
            </label>
            <input type="file" id="vehiclePhotoUpload" accept="image/*" hidden>
        </div>

        <!-- Details -->
        <div class="vc-info">
            <div class="vc-title-row">
                <h2 class="vc-name" id="vh-name">—</h2>
                <span class="vc-status"><span class="vc-status-dot"></span>Active</span>
            </div>

            <span class="vc-plate" id="vh-reg">—</span>

            <dl class="vc-stats">
                <div class="vc-stat">
                    <dt>Fuel</dt>
                    <dd id="vh-fuel">—</dd>
                </div>
                <div class="vc-stat">
                    <dt>Age</dt>
                    <dd id="vh-age">—</dd>
                </div>
                <div class="vc-stat">
                    <dt>Insurance</dt>
                    <dd id="vh-ins">—</dd>
                </div>
                <div class="vc-stat">
                    <dt>PUC</dt>
                    <dd id="vh-puc">—</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Product links -->
    <nav class="vc-nav" aria-label="Revlo products">

        <a class="vc-nav-item" href="vehicle-log.php">
            <span class="vc-nav-icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
            <span class="vc-nav-text">
                <strong>Pulse™</strong>
                <small>Vehicle intelligence</small>
            </span>
            <i class="fa-solid fa-arrow-right vc-nav-arrow" aria-hidden="true"></i>
        </a>

        <a class="vc-nav-item" href="driveplus.php">
            <span class="vc-nav-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
            <span class="vc-nav-text">
                <strong>Drive™</strong>
                <small>Trips &amp; navigation</small>
            </span>
            <i class="fa-solid fa-arrow-right vc-nav-arrow" aria-hidden="true"></i>
        </a>

        <a class="vc-nav-item" href="service.php">
            <span class="vc-nav-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
            <span class="vc-nav-text">
                <strong>Care™</strong>
                <small>Service &amp; maintenance</small>
            </span>
            <i class="fa-solid fa-arrow-right vc-nav-arrow" aria-hidden="true"></i>
        </a>

        <!-- Not a link until garage.php exists -->
        <span class="vc-nav-item is-soon" aria-disabled="true">
            <span class="vc-nav-icon"><i class="fa-solid fa-car-side" aria-hidden="true"></i></span>
            <span class="vc-nav-text">
                <strong>Garage™</strong>
                <small>Vehicle profile</small>
            </span>
            <span class="vc-nav-tag">Soon</span>
        </span>

    </nav>
</section>
<!-- personel insights  -->
      <section id="personalSection" aria-labelledby="personal-insights-heading">
        <div class="section-eyebrow">
          <span class="eyebrow-line"></span>
          <span class="eyebrow-text" id="personal-insights-heading">Personal Vehicle Insights</span>
          <span class="eyebrow-line"></span>
        </div>
        <div class="health-flags">
          <div class="hf-header">
            <i class="fa-solid fa-shield-halved"></i>
            <h3>Revlo Alerts</h3>
          </div>
          <div class="hf-grid" id="hfGrid">
            <div class="hf-empty">
              <i class="fa-solid fa-circle-check"></i>
              <span>No alerts right now
                  Your vehicle is running smoothly.
              </span>
            </div>
          </div>
        </div>
      </section>
      
      <!-- for the tr2 -->
      <section aria-labelledby="service-activity-heading">
        <div class="section-eyebrow">
          <span class="eyebrow-line"></span>
          <span class="eyebrow-text" id="service-activity-heading">Service Activity</span>
          <span class="eyebrow-line"></span>
        </div>
        <div class="service-section">
          <div class="service-list" id="serviceList">
            <div class="si-loading">
              <i class="fa-solid fa-spinner fa-spin"></i> Loading service records...
            </div>
          </div>
          <button class="view-all-services" onclick="location.href='services.php'">
            View all service history <i class="fa-solid fa-arrow-right"></i>
          </button>
        </div>
      </section>

<!-- =========================================================
     REVLO — SMART FUEL CARD RECOMMENDATION
     V1
     ---------------------------------------------------------
     Purpose:
     - Personalized recommendation
     - No bank/provider mentioned
     - No partnership implied
     - No fake savings or match percentage
     - Collects genuine customer interest
     ========================================================= -->

<section
    class="fuel-card-recommendation-section"
    id="fuelCardRecommendation"
    aria-labelledby="fuel-card-recommendation-heading"
>

    <!-- Section Header -->
    <div class="section-eyebrow">

        <span class="eyebrow-line"></span>

        <span class="eyebrow-text">
            Revlo Recommendation
        </span>

        <span class="eyebrow-line"></span>

    </div>


    <!-- Main Recommendation Card -->
    <div class="fuel-card-recommendation">


        <!-- =====================================================
             LEFT SIDE — MESSAGE
             ===================================================== -->

        <div class="fcr-content">


            <!-- Small Label -->
            <div class="fcr-badge">

                <span class="fcr-badge-dot"></span>

                Based on your usage

            </div>


            <!-- Main Heading -->
            <div class="fcr-heading-wrap">

                <h2 id="fuel-card-recommendation-heading">
                    A fuel card could make sense for you.
                </h2>

                <p>
                    Based on the way you use your vehicle and fuel,
                    Revlo thinks you may benefit from exploring
                    a fuel-card option.
                </p>

            </div>


            <!-- =================================================
                 USAGE SIGNALS
                 These values will later be populated by JS
                 from actual dashboard data.
                 ================================================= -->

            <div class="fcr-usage">


                <!-- Fuel Usage -->
                <div class="fcr-usage-item">

                    <div class="fcr-usage-icon">

                        <i class="fa-solid fa-gas-pump"></i>

                    </div>

                    <div class="fcr-usage-info">

                        <span class="fcr-usage-label">
                            Fuel Usage
                        </span>

                        <strong id="fcrFuelUsage">
                            Regular
                        </strong>

                    </div>

                </div>


                <!-- Driving Pattern -->
                <div class="fcr-usage-item">

                    <div class="fcr-usage-icon">

                        <i class="fa-solid fa-route"></i>

                    </div>

                    <div class="fcr-usage-info">
                        <span class="fcr-usage-label">
                            Driving Pattern
                        </span>
                        <strong id="fcrDrivingPattern">
                            Frequent
                        </strong>
                    </div>
                </div>
                <!-- Fuel Spend -->
                <div class="fcr-usage-item">
                    <div class="fcr-usage-icon">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                    <div class="fcr-usage-info">
                        <span class="fcr-usage-label">
                            Fuel Spending
                        </span>
                        <strong id="fcrFuelSpend">
                            — 
                        </strong>
                    </div>
                </div>
            </div>
            <!-- =================================================
                 WHY REVLO IS RECOMMENDING IT
                 ================================================= -->
            <div class="fcr-reason">
                <i class="fa-solid fa-lightbulb"></i>
                <span id="fcrRecommendationReason">
                    Your regular fuel usage suggests that
                    exploring fuel-card benefits may be worthwhile.
                </span>
            </div>
            <!-- =================================================
                 ACTION
                 ================================================= -->
            <div class="fcr-actions">
                <button
                    type="button"
                    class="fcr-primary-btn"
                    id="fcrInterestedBtn"
                >
                    <i class="fa-regular fa-thumbs-up"></i>
                    I'm Interested
                    <i
                        class="fa-solid fa-arrow-right fcr-btn-arrow"
                    ></i>
                </button>
                <span class="fcr-note">
                    No application required
                </span>
            </div>
        </div>
        <!-- =====================================================
             RIGHT SIDE — VISUAL
             ===================================================== -->
        <div class="fcr-visual">
            <!-- Background Glow -->
            <div class="fcr-visual-glow"></div>
            <!-- Generic Revlo Recommendation Visual -->
            <div class="fcr-card-preview">
                <!-- Top -->
                <div class="fcr-card-top">
                    <div class="fcr-card-chip">
                        <i class="fa-solid fa-gas-pump"></i>
                    </div>
                    <span class="fcr-card-label">
                        REVLO
                    </span>
                </div>
                <!-- Center -->
                <div class="fcr-card-center">
                    <span class="fcr-card-small">
                        SMART RECOMMENDATION
                    </span>
                    <strong>
                        FUEL
                    </strong>
                    <span class="fcr-card-sub">
                        An option selected for your usage
                    </span>
                </div>
                <!-- Bottom -->
                <div class="fcr-card-bottom">
                    <span>
                        PERSONAL
                    </span>
                    <div class="fcr-card-status">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>
                            RECOMMENDED
                        </span>
                    </div>
                </div>
            </div>
            <!-- Caption -->
            <div class="fcr-visual-caption">
                <i class="fa-solid fa-shield-halved"></i>
                <span>
                    Revlo recommendation
                </span>
            </div>
        </div>
    </div>
</section>
      <div style="height:2rem;"></div>
    </main>
  </div>
</div>
<!-- =========================================================
     SMART FUEL CARD — INTEREST MODAL
     ---------------------------------------------------------
     IMPORTANT:
     This is NOT a card application.
     It only registers customer interest.
     ========================================================= -->
<div
    class="fcr-modal"
    id="fcrInterestModal"
    aria-hidden="true"
>
    <!-- Modal Background -->
    <div
        class="fcr-modal-backdrop"
        id="fcrModalBackdrop"
    ></div>
    <!-- Modal -->
    <div
        class="fcr-modal-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="fcrModalTitle"
    >
        <!-- Close Button -->
        <button
            type="button"
            class="fcr-modal-close"
            id="fcrModalClose"
            aria-label="Close"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
        <!-- Modal Icon -->
        <div class="fcr-modal-icon">
            <i class="fa-solid fa-credit-card"></i>
        </div>
        <!-- Eyebrow -->
        <span class="fcr-modal-eyebrow">
            REVLO SMART MATCH
        </span>
        <!-- Title -->
        <h3 id="fcrModalTitle">
            Interested in exploring this?
        </h3>
        <!-- Description -->
        <p>
            Revlo is exploring fuel-card options that could benefit
            its users. Register your interest and we'll let you know
            when suitable options become available.
        </p>
        <!-- =====================================================
             INTEREST FORM
             ===================================================== -->
        <form
            id="fcrInterestForm"
            novalidate
        >
            <!-- Name -->
            <div class="fcr-form-group">
                <label for="fcrInterestName">
                    Name
                </label>
                <input
                    type="text"
                    id="fcrInterestName"
                    name="name"
                    placeholder="Enter your name"
                    autocomplete="name"
                    maxlength="100"
                    required
                >
            </div>
            <!-- Contact -->
            <div class="fcr-form-group">
                <label for="fcrInterestContact">
                    Contact
                </label>
                <input
                    type="text"
                    id="fcrInterestContact"
                    name="contact"
                    placeholder="Email or mobile number"
                    autocomplete="email"
                    maxlength="150"
                    required
                >
            </div>
            <!-- Consent -->
            <div class="fcr-consent">
                <input
                    type="checkbox"
                    id="fcrInterestConsent"
                    name="consent"
                    required
                >
                <label for="fcrInterestConsent">
                    I'd like Revlo to contact me when suitable
                    fuel-card options become available.
                </label>
            </div>
            <!-- Submit -->
            <button
                type="submit"
                class="fcr-submit-btn"
                id="fcrInterestSubmit"
            >
                <span class="fcr-submit-text">
                    Register My Interest
                </span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
            <!-- Disclaimer -->
            <p class="fcr-form-note">
                This is not a fuel-card application.
            </p>
        </form>
        <!-- =====================================================
             SUCCESS STATE
             ===================================================== -->
        <div
            class="fcr-success hidden"
            id="fcrInterestSuccess"
        >
            <!-- Success Icon -->
            <div class="fcr-success-icon">
                <i class="fa-solid fa-check"></i>
            </div>
            <!-- Success Heading -->
            <h3>
                You're on the list.
            </h3>
            <!-- Success Message -->
            <p>
                Thanks for your interest. We'll let you know when
                suitable fuel-card options become available.
            </p>
            <!-- Done -->
            <button
                type="button"
                class="fcr-success-close"
                id="fcrSuccessClose"
            >
                Done
            </button>
        </div>
    </div>
</div>
<!-- end bar  -->
<div class="modal-overlay hidden" id="vehicleSwitchModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="modalTitle">Switch Vehicle</h3>
      <button class="modal-close" id="modalClose" aria-label="Close modal"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="vehicleModalList">
      <p class="modal-loading">Loading your vehicles...</p>
    </div>
  </div>
</div>
<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/revlo-location.js?v=<?= filemtime(__DIR__ . '/js/revlo-location.js') ?>"></script>
<script src="js/dashboard.js?v=<?= filemtime(__DIR__ . '/js/dashboard.js') ?>"></script>
<script src="js/nearby-fuel.js?v=<?= filemtime(__DIR__ . '/js/nearby-fuel.js') ?>"></script>
<script src="js/fuel-tank.js?v=<?= filemtime(__DIR__ . '/js/fuel-tank.js') ?>"></script>

</body>
</html>