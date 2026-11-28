<?php
session_start();
require_once '../../db_connect.php';

if (!isset($_SESSION['user_id'])) {

     header("Location: " . BASE_URL . "/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$activeVehicleId = $_SESSION['active_vehicle_id'] ?? 0;

/* ============================================================
   REAL DATA — pulls from the same source dashboard.php uses.
   No hardcoded vehicle, cost, or station data below this point.
   Fuel-left/range data is fetched client-side by driveplus.js
   from api/get-tank-status.php — same endpoint the dashboard's
   Fuel Tank card already uses.
   ============================================================ */

require __DIR__ . '/api/get-dashboard-data.php';

$metrics = $dashData['metrics'] ?? [];
$costPerKm = (float) ($metrics['trueCostKm'] ?? $metrics['fuelCostKm'] ?? 0);

$activeVehicleFuelType = strtolower($dashData['vehicle']['fuel_type'] ?? 'petrol');
$isEV = in_array($activeVehicleFuelType, ['electric', 'ev'], true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

    <title>Drive | Revlo</title>

    <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
    <link rel="stylesheet" href="css/driveplus.css?v=<?= filemtime(__DIR__ . '/css/driveplus.css') ?>">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_BROWSER_KEY ?>&libraries=places" async defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="ambient">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="content">

    <!-- ==========================================
         DRIVE HERO
    ========================================== -->
    <section class="drive-hero">

        <div class="drive-left">

            <div class="hero-badge">
                <i class="fa-solid fa-location-crosshairs"></i>
                Drive™
            </div>

            <h1>Get There, Smarter</h1>

            <p>
                Your driving companion — find the right fuel or charging
                stop, know what the trip will cost before you leave, and
                hand off to Maps for turn-by-turn.
            </p>
            
            
            <div class="drive-search" role="search">
    <label class="drive-search__field" for="destinationInput">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input
            type="text"
            id="destinationInput"
            placeholder="Where are you headed?"
            autocomplete="off"
            enterkeyhint="go"
            aria-label="Destination">
    </label>

    <button type="button" id="startNavBtn" class="drive-search__btn">
        <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>
        Start Navigation
    </button>
</div>
            
        
        </div>

        <div class="drive-right">

            <div class="hero-stat">
                <strong id="heroCostEstimate">₹—</strong>
                <span>Est. Cost for This Trip</span>
            </div>

        </div>

    </section>

    <!-- ==========================================
         QUICK ACTIONS
    ========================================== -->
    <section class="drive-section">

        <div class="section-header">
            <div>
                <h2>Quick Actions</h2>
                <p>Jump straight to what you need.</p>
            </div>
        </div>

        <div class="quick-grid">

            <button type="button" class="quick-card" id="qaStartNav">
                <div class="quick-icon blue">
                    <i class="fa-solid fa-diamond-turn-right"></i>
                </div>
                <h3>Start Navigation</h3>
                <p>Search a destination and hand off to Maps.</p>
            </button>

            <button type="button" class="quick-card" id="qaStations">
                <div class="quick-icon <?= $isEV ? 'orange' : 'green' ?>">
                    <i class="fa-solid <?= $isEV ? 'fa-bolt' : 'fa-gas-pump' ?>"></i>
                </div>
                <h3><?= $isEV ? 'Charging Stations' : 'Fuel Stations' ?></h3>
                <p>
                    <?= $isEV
                        ? 'Nearby chargers, sorted by distance.'
                        : 'Nearby pumps, sorted by price and distance.' ?>
                </p>
            </button>

        </div>

    </section>

    <!-- ==========================================
         TRIP COST ESTIMATOR
    ========================================== -->

    <section class="drive-section">

        <div class="section-header">
            <div>
                <h2>Trip Cost Estimator</h2>
                <p>Know the fuel cost — and whether you'll need to refuel — before you commit to the drive.</p>
            </div>
        </div>

        <div class="trip-card">

            <div class="trip-inputs">

                <div class="trip-field">
                    <label>Destination</label>
                    <input type="text" id="tripDestination" placeholder="e.g. Airport" readonly>
                </div>

                <div class="trip-field">
                    <label>Distance (km)</label>
                    <input type="number" id="tripDistance" placeholder="0" min="0" step="0.1">
                </div>

                <button type="button" id="tripEstimateBtn" class="estimate-btn">
                    <i class="fa-solid fa-calculator"></i>
                    Estimate
                </button>

            </div>

            <div class="distance-status" id="distanceStatus"></div>

            <div class="trip-result" id="tripResult">
                <div class="trip-result-item">
                    <span>Cost per km</span>
                    <strong id="tripCostPerKm">₹—</strong>
                </div>
                <div class="trip-result-item">
                    <span>Distance</span>
                    <strong id="tripResultDistance">— km</strong>
                </div>
                <div class="trip-result-item total">
                    <span>Estimated Trip Cost</span>
                    <strong id="tripResultTotal">₹—</strong>
                </div>
            </div>

            <div class="fuel-readiness hidden" id="fuelReadiness">

                <div class="fr-row">
                    <div class="fr-stat">
                        <span>Fuel Required</span>
                        <strong id="frRequired">— L</strong>
                    </div>
                    <div class="fr-stat">
                        <span>Fuel Left</span>
                        <strong id="frLeft">— L</strong>
                    </div>
                    <div class="fr-stat">
                        <span>Current Range</span>
                        <strong id="frRange">— km</strong>
                    </div>
                </div>

                <div class="fr-status" id="frStatus">
                    <i class="fa-solid fa-circle-info"></i>
                    <span id="frStatusText">Checking your tank status…</span>
                </div>

            </div>

            <p class="trip-note">
                <i class="fa-solid fa-circle-info"></i>
                Based on your vehicle's running cost per km. Actual cost may vary with traffic and route.
                Pick a destination above to auto-calculate distance, or enter it manually.
            </p>

        </div>

    </section>
    
    <!-- ==========================================
         NEARBY STATIONS — populated live by driveplus.js
         via api/near-byfs.php, same source as the dashboard's
         Nearby Fuel card. No server-side station data here.
    ========================================== -->
    <section class="drive-section" id="stationsSection">

        <div class="section-header">
            <div>
                <h2><?= $isEV ? 'Nearby Charging Stations' : 'Nearby Fuel Stations' ?></h2>
                <p>Sorted by distance and price, live from Revlo's network.</p>
            </div>
        </div>

        <div class="station-grid" id="stationGrid">
            <p class="station-loading">Finding nearby stations…</p>
        </div>

    </section>

    
        <!-- ==========================================
         COMING SOON — QUICK FEATURES
    ========================================== -->
    <section class="drive-section">

        <div class="section-header">
            <div>
                <h2>Coming Soon</h2>
                <p>More ways to find what's around you.</p>
            </div>
        </div>

        <div class="coming-soon-grid">

            <div class="coming-soon-card">
                <div class="coming-soon-icon">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
                <div class="coming-soon-content">
                    <h3>Service Centres</h3>
                    <span>Coming Soon</span>
                </div>
            </div>

            <div class="coming-soon-card">
                <div class="coming-soon-icon">
                    <i class="fa-solid fa-square-parking"></i>
                </div>
                <div class="coming-soon-content">
                    <h3>Parking</h3>
                    <span>Coming Soon</span>
                </div>
            </div>

            <div class="coming-soon-card">
                <div class="coming-soon-icon">
                    <i class="fa-solid fa-mountain-sun"></i>
                </div>
                <div class="coming-soon-content">
                    <h3>Points of Interest</h3>
                    <span>Coming Soon</span>
                </div>
            </div>

        </div>

    </section>

    <!-- ==========================================
         MORE WAYS TO FIND WHAT'S AROUND YOU
    ========================================== -->
    <section class="drive-cta">

        <div class="cta-content">
            <span>REVLO DRIVE™</span>
            <h2>More Ways to Find What's Around You.</h2>
            <p>
                Soon you'll be able to locate service centres, find parking
                near your destination, and discover points of interest —
                all without leaving Drive™.
            </p>
        </div>

        <div class="cta-button">
            <a href="#">
                Learn More
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

    </section>

    <div style="height:2rem;"></div>

    

    <div style="height:2rem;"></div>

</main>

<script>
  window.revloDrive = {
      costPerKm: <?= json_encode($costPerKm) ?>,
      isEV: <?= json_encode($isEV) ?>
  };
</script>

<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/driveplus.js?v=<?= filemtime(__DIR__ . '/js/driveplus.js') ?>"></script>

</body>
</html>