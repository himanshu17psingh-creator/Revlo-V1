<?php
/**
 * refuel.php — log a fuel fill for the user's active vehicle.
 *
 * Location:  dashbord/asset/refuel.php
 *
 * Depends on (all relative to this file, i.e. inside dashbord/asset/):
 *   css/refuel.css
 *   css/qr-scanner.css
 *   js/refuel.js                 (ES module — imports the two files below)
 *   js/qr-scanner.js
 *   js/upi.js
 *   js/vendor/jsQR.min.js        (optional but recommended: self-hosted jsQR,
 *                                 used only when the browser has no native
 *                                 BarcodeDetector; a CDN copy is the fallback)
 *   save-refuel.php, refuel-confirm.php, api/near-byfs.php
 *
 * Cache safety: refuel.js is loaded with a file-modified-time query string
 * (rf_asset). The two modules it imports get the same treatment through an
 * import map (see the bottom of this file), so a phone can never run a new
 * refuel.js against a stale cached upi.js / qr-scanner.js.
 */

session_start();

/* ---------------------------------------------------------
   Response headers (must be sent before any output)
   NOTE: if Apache/nginx also sends a Permissions-Policy header,
   make sure it does not say camera=() — that blocks the scanner.
--------------------------------------------------------- */
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: private, no-cache');
header('Permissions-Policy: camera=(self), geolocation=(self), microphone=()');

require_once '../../db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/* =========================================================
   HELPERS
========================================================= */

/** HTML-escape for text and attribute contexts. */
function rf_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** JSON safe to embed inside an inline <script> (no </script> or quote breakouts). */
function rf_json($value): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $out = json_encode($value, $flags);
    return $out === false ? 'null' : $out;
}

/** Asset URL with a file-modified-time cache buster, so phones never run stale JS/CSS after a deploy. */
function rf_asset(string $relativePath): string
{
    $file = __DIR__ . '/' . $relativePath;
    $ver  = is_file($file) ? (int)filemtime($file) : 0;
    return rf_e($relativePath . '?v=' . $ver);
}

/** Same cache buster as rf_asset(), but a raw (not HTML-escaped) URL, for use inside JSON. */
function rf_ver(string $relativePath): string
{
    $file = __DIR__ . '/' . $relativePath;
    $ver  = is_file($file) ? (int)filemtime($file) : 0;
    return $relativePath . '?v=' . $ver;
}

/**
 * Runs a prepared SELECT and returns all rows, or null if the query failed.
 * null (failure) and [] (no rows) are deliberately different: a database
 * hiccup must not be shown to the user as "you have no vehicle".
 */
function rf_fetch_all(mysqli $conn, string $sql, string $types = '', ...$params): ?array
{
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log('refuel.php prepare failed: ' . $conn->error);
            return null;
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        error_log('refuel.php query failed: ' . $e->getMessage());
        return null;
    }
}

/* =========================================================
   ACTIVE VEHICLE
   Use the one in session if it still belongs to this user;
   otherwise fall back to the user's oldest vehicle and
   repair the session.
========================================================= */



/* =========================================================
   ACTIVE VEHICLE — WORKSPACE AWARE
========================================================= */

$userId = (int) $_SESSION['user_id'];

$workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
$workspaceId = (int) ($_SESSION['active_workspace_id'] ?? $userId);

$activeVehicleSessionKey =
    'active_vehicle_id_' . $workspaceType . '_' . $workspaceId;

$sessionVehicleId = (int) (
    $_SESSION[$activeVehicleSessionKey] ?? 0
);

$dbError = false;
$vehicle = null;

/* Validate active workspace and retrieve its vehicles. */

if ($workspaceType === 'individual' && $workspaceId === $userId) {

    $vehicleSql = "
        SELECT
            v.id,
            v.name,
            v.reg_no,
            v.fuel_type,
            v.tank_capacity,
            ft.code AS fuel_code
        FROM vehicles v
        LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
        WHERE v.user_id = ?
        ORDER BY v.created_at ASC
    ";

    $vehicleParams = [$userId];
    $vehicleTypes = 'i';

} elseif ($workspaceType === 'organisation' && $workspaceId > 0) {

    $vehicleSql = "
        SELECT
            v.id,
            v.name,
            v.reg_no,
            v.fuel_type,
            v.tank_capacity,
            ft.code AS fuel_code
        FROM fleet_organization_vehicles fov
        INNER JOIN vehicles v ON v.id = fov.vehicle_id
        LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
        INNER JOIN fleet_organizations fo
            ON fo.id = fov.organization_id
        WHERE fov.organization_id = ?
          AND fov.status = 'active'
          AND fo.created_by_user_id = ?
          AND fo.status = 'active'
        ORDER BY v.created_at ASC
    ";

    $vehicleParams = [$workspaceId, $userId];
    $vehicleTypes = 'ii';

} else {

    $vehicleSql = null;
    $vehicleParams = [];
    $vehicleTypes = '';
}

/* Load vehicles belonging to the active workspace. */

$workspaceVehicles = [];

if ($vehicleSql !== null) {

    $workspaceVehicles = rf_fetch_all(
        $conn,
        $vehicleSql,
        $vehicleTypes,
        ...$vehicleParams
    );

    if ($workspaceVehicles === null) {
        $dbError = true;
        $workspaceVehicles = [];
    }

} else {
    $dbError = true;
}

/* Find the selected vehicle within this workspace. */

if (!$dbError && $sessionVehicleId > 0) {

    foreach ($workspaceVehicles as $row) {

        if ((int) $row['id'] === $sessionVehicleId) {
            $vehicle = $row;
            break;
        }
    }
}

/* Fall back to the first vehicle in this workspace. */

if (!$vehicle && !$dbError && !empty($workspaceVehicles)) {
    $vehicle = $workspaceVehicles[0];
}

/* Update workspace-specific active vehicle session. */

$vehicleId = $vehicle ? (int) $vehicle['id'] : null;

if (!$dbError && $vehicleId !== ($sessionVehicleId ?: null)) {

    $_SESSION[$activeVehicleSessionKey] = $vehicleId;

    if ($workspaceType === 'individual') {
        $_SESSION['active_vehicle_id'] = $vehicleId;
    }
}

$vehicleName = $vehicle['name'] ?? null;
$vehicleReg = $vehicle['reg_no'] ?? null;
$vehicleFuelType = $vehicle['fuel_type'] ?? null;

$isEv = (($vehicle['fuel_code'] ?? $vehicle['fuel_type'] ?? null) === 'electric');

$tankCapacity = (
    $vehicle && $vehicle['tank_capacity'] !== null
)
    ? (float) $vehicle['tank_capacity']
    : null;

/** 'form' | 'empty' | 'error' */
$view = $dbError ? 'error' : ($vehicleId ? 'form' : 'empty');
if ($view === 'error') {
    http_response_code(503);
}

/* =========================================================
   FORM DATA (only needed when we are actually showing the form)
========================================================= */

$lastOdometer         = null;
$lastFuelCompany      = null;
$lastFuelGrade        = null;
$lastFuelPrice        = null;
$fuelDetailsFillCount = 0;

$fuelCompanies         = [];
$fuelGradesByCompany   = [];
$showFuelVariantFields = false;
$fuelBadgeClass        = 'fuel-badge--default';
$autoOpenFuelDetails   = true;
$fullTankLitres        = null;

if ($view === 'form') {

    /* ---- Last fill: pre-fill hints only; failure just means generic hints ---- */
    $lastRows = rf_fetch_all(
        $conn,
        'SELECT odometer_km, fuel_company, fuel_grade, fuel_price
           FROM refuels
          WHERE vehicle_id = ? AND user_id = ?
          ORDER BY created_at DESC
          LIMIT 1',
        'ii',
        $vehicleId,
        $userId
    );
    if (!empty($lastRows)) {
        $last = $lastRows[0];
        if ($last['odometer_km'] !== null) {
            $lastOdometer = (int)$last['odometer_km'];
        }
        $lastFuelCompany = $last['fuel_company'];
        $lastFuelGrade   = $last['fuel_grade'];
        $lastFuelPrice   = $last['fuel_price'] !== null ? (float)$last['fuel_price'] : null;
    }

    // Fills that already have a fuel company recorded: decides whether the
    // fuel-details section starts open (still building history) or closed.
    $cntRows = rf_fetch_all(
        $conn,
        'SELECT COUNT(*) AS cnt FROM refuels WHERE vehicle_id = ? AND user_id = ? AND fuel_company IS NOT NULL',
        'ii',
        $vehicleId,
        $userId
    );
    $fuelDetailsFillCount = !empty($cntRows) ? (int)$cntRows[0]['cnt'] : 0;
    $autoOpenFuelDetails  = $fuelDetailsFillCount < 3;

    /* ---- Fuel company + grade lookup (petrol/diesel only) ---- */
    $showFuelVariantFields = in_array($vehicleFuelType, ['petrol', 'diesel'], true);

    if ($showFuelVariantFields) {
        $vehicleFuelTypeId = $vehicleFuelType === 'petrol' ? 1 : 2;

        $fuelCompanies = rf_fetch_all(
            $conn,
            'SELECT id, code, display_name FROM fuel_companies ORDER BY id ASC'
        ) ?? [];

        $gradeRows = rf_fetch_all(
            $conn,
            'SELECT fc.code AS company_code, fg.code, fg.display_name
               FROM fuel_grades fg
              INNER JOIN fuel_companies fc ON fc.id = fg.company_id
              WHERE fg.fuel_type_id = ?
              ORDER BY fg.id ASC',
            'i',
            $vehicleFuelTypeId
        ) ?? [];

        foreach ($gradeRows as $g) {
            $fuelGradesByCompany[$g['company_code']][] = [
                'code'         => $g['code'],
                'display_name' => $g['display_name'],
            ];
        }
    }

    // Fuel-type badge accent — cosmetic; unknown values fall back to neutral.
    if (in_array($vehicleFuelType, ['petrol', 'diesel', 'cng', 'electric', 'hybrid'], true)) {
        $fuelBadgeClass = 'fuel-badge--' . $vehicleFuelType;
    }

    // "≈ X L" hint on the Full marker — only when tank capacity is known.
    $fullTankLitres = ($tankCapacity !== null && $tankCapacity > 0) ? round($tankCapacity, 1) : null;
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="noindex, nofollow">
    <!-- <title>Re-fuel | Revlo</title> -->

    <title><?= $isEv ? 'Charge' : 'Re-fuel' ?> | Revlo</title>

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    
     <link rel="stylesheet" href="css/refuel.css?v=<?= filemtime(__DIR__ . '/css/refuel.css') ?>">
     <link rel="stylesheet" href="css/qr-scanner.css?v=<?= filemtime(__DIR__ . '/css/qr-scanner.css') ?>">
    
</head>
<body>

<noscript>
    <p style="padding:16px;text-align:center;">Re-fuel needs JavaScript. Please enable it and reload this page.</p>
</noscript>

<?php if ($view !== 'form'): ?>

    <div class="rf-ambient"><div class="rf-orb rf-orb-1"></div><div class="rf-orb rf-orb-2"></div></div>
    <div class="refuel-shell">
        <section class="refuel-page rf-empty-state">
            <div class="rf-empty-card">
                <?php if ($view === 'error'): ?>
                    <span class="rf-empty-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                    <h3>Couldn't load your vehicle</h3>
                    <p>Something went wrong on our side. Please try again in a moment.</p>
                    <a href="refuel.php" class="btn primary">Try again</a>
                <?php else: ?>
                    <span class="rf-empty-icon"><i class="fa-solid fa-car-side"></i></span>
                    <h3>No vehicle on file yet</h3>
                    <p>Add a vehicle first, then you can start logging fuel fills.</p>
                    <a href="add-vehicle.php" class="btn primary">Add a vehicle</a>
                <?php endif; ?>
            </div>
        </section>
    </div>

<?php else: ?>

<!-- BRAND BAR — sticky top identity strip.
     Built with <div>/<span>, not <header>/<a>, because dashboard-core.css
     currently has global rules hiding those semantic tags.
     TODO (tracked separately): fix at the source in dashboard-core.css. -->
<div class="rf-brandbar">
    <div class="rf-brand" role="link" tabindex="0"
         onclick="window.location.href='index.php'"
         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href='index.php'; }">
        <span class="rf-brand-mark">R</span>
        <span class="rf-brand-name">Revlo</span>
    </div>
    <span class="rf-brand-tag">Vehicle Intelligence</span>
</div>

<div class="rf-ambient">
    <div class="rf-orb rf-orb-1"></div>
    <div class="rf-orb rf-orb-2"></div>
</div>

<div class="refuel-shell">

    <section class="refuel-page">

        <!-- SLIM PAGE HEADER — single row, no card. -->
        <div class="rf-page-header">
            <a href="vehicle-log.php" class="rf-back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to Pulse™
            </a>
            <h2 class="rf-page-title">
                <!-- Re-fuel <span class="rf-page-subtitle">Track fuel cost and mileage</span> -->
                 <?= $isEv ? 'Charge' : 'Re-fuel' ?> <span class="rf-page-subtitle"><?= $isEv ? 'Track charging cost and efficiency' : 'Track fuel cost and mileage' ?></span>
            </h2>
        </div>

        <!-- IDENTITY LINE — confirms which vehicle this fill is logged against.
             With multiple vehicles this is the user's only confirmation
             before entering numbers. -->
        <div class="rf-identity-line">
            <span class="fuel-badge <?= rf_e($fuelBadgeClass) ?>">
                <i class="fa-solid fa-car"></i>
                <?= rf_e($vehicleFuelType !== null ? ucfirst((string)$vehicleFuelType) : 'Vehicle') ?>
            </span>
            <span class="rf-identity-name"><?= rf_e($vehicleName ?? '—') ?></span>
            <span class="rf-identity-reg">
                <i class="fa-solid fa-id-card"></i>
                <?= rf_e($vehicleReg ?? '—') ?>
            </span>
        </div>

        <div class="refuel-form">

            <!-- ==========================
                 STAGE 1
            ========================== -->
            <div class="refuel-stage-one">

                <!-- FILL-LEVEL SLIDER — Half and Full are both real calibration
                     points. Tap-target based (not free-drag) on purpose, for
                     one-handed use at a pump. -->

                     <?php if ($isEv): ?>
<div class="form-group">
    <label for="batteryStartPct">
        <span class="field-icon field-icon--green"><i class="fa-solid fa-car-battery"></i></span>
        Battery before charging (%)
    </label>
    <input id="batteryStartPct" type="number" min="0" max="100" step="1"
           placeholder="e.g. 20" inputmode="numeric" autocomplete="off">
</div>
<div class="form-group">
    <label for="batteryEndPct">
        <span class="field-icon field-icon--green"><i class="fa-solid fa-car-battery"></i></span>
        Battery after charging (%)
    </label>
    <input id="batteryEndPct" type="number" min="0" max="100" step="1"
           placeholder="e.g. 80" inputmode="numeric" autocomplete="off">
    <p class="hint"><i class="fa-solid fa-gauge"></i> Optional. Read both off your dashboard. Together they let Revlo work out your real km/kWh.</p>
</div>
<?php else: ?>
                <div class="form-group fill-slider-group">
                    <label>
                        <span class="field-icon field-icon--green"><i class="fa-solid fa-gauge-high"></i></span>
                        How full is it now?
                    </label>

                    <div class="fill-slider" id="fillSlider">
                        <div class="fill-track">
                            <div class="fill-track-fill" id="fillTrackFill"></div>
                            <div class="fill-track-point" style="left:0%"></div>
                            <button type="button" class="fill-point" data-value="0.5" id="fillHalf" aria-pressed="false" style="left:50%">
                                <span class="fill-point-dot"></span>
                                <span class="fill-point-label">Not full</span>
                            </button>
                            <button type="button" class="fill-point" data-value="1" id="fillFull" aria-pressed="false" style="left:100%">
                                <span class="fill-point-dot"></span>
                                <span class="fill-point-label">Full<?php if ($fullTankLitres !== null): ?><em>≈ <?= rf_e($fullTankLitres) ?> L</em><?php endif; ?></span>
                            </button>
                        </div>
                    </div>
                    <p class="hint"><i class="fa-solid fa-gauge"></i> Tap one if it matches — keeps your fuel gauge accurate. Skip if it's neither.</p>
                </div>

                <!-- for the ev part  -->
                 <?php endif; ?>

                <!-- end bar  -->

                <div class="form-group">
                    <label for="fuelAmount">
                        <span class="field-icon field-icon--violet"><i class="fa-solid fa-indian-rupee-sign"></i></span>
                        Amount (₹)
                    </label>
                    <input id="fuelAmount" type="number" min="1" step="0.01" placeholder="e.g. 200"
                           inputmode="decimal" autocomplete="off">
                </div>

                <!-- for the electric part  -->

                <?php if ($isEv): ?>
<div class="form-group">
    <label for="energyKwh">
        <span class="field-icon field-icon--violet"><i class="fa-solid fa-bolt"></i></span>
        Energy added (kWh)
    </label>
    <input id="energyKwh" type="number" min="0.1" step="0.01"
           placeholder="e.g. 30" inputmode="decimal" autocomplete="off">
    <p class="hint"><i class="fa-solid fa-circle-info"></i> <span id="evPriceText">Enter the kWh shown on your charger receipt or app.</span></p>
</div>
<input id="fuelPrice" type="hidden" value="">
<?php else: ?>

                <div class="form-group">
                    <label for="fuelPrice">
                        <span class="field-icon field-icon--violet"><i class="fa-solid fa-gas-pump"></i></span>
                        Fuel Price (₹ / litre)
                    </label>
                    <input id="fuelPrice" type="number" min="0" step="0.01" placeholder="e.g. 104.50"
                           inputmode="decimal" autocomplete="off"
                           value="<?= $lastFuelPrice !== null ? rf_e($lastFuelPrice) : '' ?>">
                    <?php if ($lastFuelPrice !== null): ?>
                        <p class="hint"><i class="fa-solid fa-clock-rotate-left"></i> Pre-filled from your last fill — update if today's price is different.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div> <!-- End Stage One -->

            <!-- ==========================
                 STAGE 2
            ========================== -->
            <div class="refuel-stage-two">

                <div class="form-group odo-group">
                    <div class="odo-label-row">
                        <label for="odometerKm">
                            <span class="field-icon field-icon--orange"><i class="fa-solid fa-gauge-high"></i></span>
                            Odometer Reading (km)
                        </label>
                    </div>
                    <input id="odometerKm" type="number" min="0" step="1" placeholder="e.g. 12450"
                           inputmode="numeric" autocomplete="off"
                           data-last-odo="<?= $lastOdometer !== null ? (int)$lastOdometer : '' ?>">

                    <!-- <p class="odo-hint">Track km/l for this fill</p> -->
                     <p class="odo-hint"><?= $isEv ? 'Track km/kWh for this charge' : 'Track km/l for this fill' ?></p>

                    <p class="odo-last-reading" id="odoLastReading" hidden>
                        Last fill: <strong id="odoLastValue">—</strong> km — enter today's to see your <?= $isEv ? 'km/kWh' : 'km/l' ?>
                    </p>
                </div>

                <?php if ($showFuelVariantFields): ?>
                <!-- COLLAPSIBLE — fuel company / grade / station.
                     Native <details> for accessible expand-collapse without JS.
                     Starts open for a vehicle's first few fills (still building
                     history for future grade recommendations), closed after. -->
                <details class="rf-collapse" <?= $autoOpenFuelDetails ? 'open' : '' ?>>
                    <summary class="rf-collapse-summary">
                        <span class="rf-collapse-summary-text">
                            <i class="fa-solid fa-droplet"></i>
                            Add station &amp; fuel grade
                            <span class="rf-collapse-summary-sub">helps us learn what works best for your vehicle</span>
                        </span>
                        <i class="fa-solid fa-chevron-down rf-collapse-chevron"></i>
                    </summary>

                    <div class="rf-collapse-body">
                        <div class="form-group">
                            <div class="odo-label-row">
                                <label for="fuelCompany">
                                    <span class="field-icon field-icon--blue"><i class="fa-solid fa-building"></i></span>
                                    Fuel Company
                                </label>
                                <button type="button" class="btn-locate" id="useLocationBtn">
                                    <i class="fa-solid fa-location-crosshairs"></i> Use my location
                                </button>
                            </div>
                            <select id="fuelCompany">
                                <?php foreach ($fuelCompanies as $c): ?>
                                    <option value="<?= rf_e($c['code']) ?>"<?= ($lastFuelCompany === $c['code']) ? ' selected' : '' ?>>
                                        <?= rf_e($c['display_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="hint" id="locateStatus" hidden></p>
                        </div>

                        <input type="hidden" id="stationId" value="">
                        <input type="hidden" id="stationLat" value="">
                        <input type="hidden" id="stationLng" value="">

                        <div class="form-group">
                            <label for="fuelGrade">
                                <span class="field-icon field-icon--blue"><i class="fa-solid fa-droplet"></i></span>
                                Fuel Grade
                            </label>
                            <select id="fuelGrade"></select>
                        </div>
                    </div>
                </details>
                <?php endif; ?>

            </div> <!-- End Stage Two -->

            <button type="button" class="btn primary" id="payNowBtn">Continue</button>

            <p class="refuel-note">
                <i class="fa-solid fa-circle-info"></i>
                <?php if ($isEv): ?>
Odometer and battery % are both optional. Charging cost is still tracked either way — but efficiency, cost/km and your charge gauge stay accurate only with them.
<?php else: ?>
Odometer and tank-fill level are both optional. Fuel cost is still tracked either way — but mileage, cost/km, and your fuel gauge stay accurate only with them.
<?php endif; ?>
            </p>

        </div>

    </section>

</div>

<!-- ═══════════════════════════════════════════════════════════
     OVERLAYS
     • skipConfirm / payConfirm are toggled by refuel.js via the
       `hidden` CLASS (existing behaviour).
     • qrScanOverlay is toggled via the `hidden` ATTRIBUTE. Never
       put both on the same element.
═══════════════════════════════════════════════════════════ -->

<!-- Skip-confirmation: shown if odometer and/or fill level is blank on Continue.
     Body text is filled in by refuel.js depending on what's missing. -->
     
     
     <!-- Skip-confirmation: shown if odometer and/or fill level is blank on Continue.
     Body text is filled in by refuel.js depending on what's missing. -->
<div class="odo-confirm-overlay hidden" id="skipConfirmOverlay" role="dialog" aria-modal="true" aria-labelledby="skipConfirmTitle">
    <div class="odo-confirm-box">
        <h3 id="skipConfirmTitle">Skip a couple of details?</h3>
        <p id="skipConfirmBody"></p>
        <div class="odo-confirm-actions">
            <button type="button" class="btn ghost" id="skipConfirmBack">Go back &amp; add it</button>
            <button type="button" class="btn primary" id="skipConfirmContinue">Continue without it</button>
        </div>
    </div>
</div>

<!-- Payment method — shown after skip-confirm resolves (or immediately if
     nothing was missing). UPI continues into the existing scan/pay flow;
     every other choice just saves the fill with that tag and finishes. -->
<div class="odo-confirm-overlay hidden" id="paymentMethodOverlay" role="dialog" aria-modal="true" aria-labelledby="paymentMethodTitle">
    <div class="odo-confirm-box">
        <h3 id="paymentMethodTitle">How are you paying?</h3>
        <p class="hint">Your fill is logged either way.</p>

        <div class="payment-method-list" style="display:flex;flex-direction:column;gap:10px;margin:16px 0;">
            <button type="button" class="btn ghost" id="payMethodCash" style="text-align:left;">
                <i class="fa-solid fa-money-bill-wave"></i> Cash
            </button>
            <button type="button" class="btn ghost" id="payMethodUpi" style="text-align:left;">
                <i class="fa-solid fa-qrcode"></i> UPI (scan &amp; pay)
            </button>
            <button type="button" class="btn ghost" id="payMethodCard" style="text-align:left;">
                <i class="fa-solid fa-credit-card"></i> Card
            </button>
            <button type="button" class="btn ghost" id="payMethodNetbanking" style="text-align:left;">
                <i class="fa-solid fa-building-columns"></i> Net Banking
            </button>
            <button type="button" class="btn ghost" id="payMethodOther" style="text-align:left;">
                <i class="fa-solid fa-ellipsis"></i> Other
            </button>
        </div>

        <div class="odo-confirm-actions">
            <button type="button" class="btn ghost" id="paymentMethodBack">Go back</button>
        </div>
    </div>
</div>



<!-- QR scanner (styled by css/qr-scanner.css, driven by js/qr-scanner.js) -->

<div class="qr-overlay" id="qrScanOverlay" hidden>
    <div class="qr-sheet" role="dialog" aria-modal="true" aria-labelledby="qrScanTitle">
        <h3 id="qrScanTitle">Scan the pump's UPI QR</h3>
        <p class="qr-status" id="qrScanStatus" aria-live="polite">Point your camera at the pump's UPI QR code.</p>

        <div class="qr-frame">
            <video id="qrVideoPreview" autoplay muted playsinline></video>
            <div class="qr-guide" aria-hidden="true"></div>
        </div>

        <div class="qr-tools">
            <button type="button" class="btn ghost" id="qrSwitchBtn" hidden>Switch camera</button>
            <button type="button" class="btn ghost" id="qrRetryBtn" hidden>Try again</button>
        </div>
        <div class="qr-actions">
            <button type="button" class="btn ghost" id="qrScanCancelBtn">Back</button>
            <button type="button" class="btn ghost" id="qrManualFallbackBtn" hidden>Save without paying</button>
        </div>
    </div>
</div>

<!-- Payment confirmation -->
<div class="odo-confirm-overlay hidden" id="payConfirmOverlay" role="dialog" aria-modal="true" aria-labelledby="payConfirmTitle">
    <div class="odo-confirm-box">
        <h3 id="payConfirmTitle">Confirm payment</h3>
        <p class="hint">Paying</p>
        <p class="pay-confirm-payee"><span id="payConfirmPayee">—</span></p>
        <p class="hint pay-confirm-vpa"><span id="payConfirmVpa">—</span></p>
        <p class="pay-confirm-amount"><span id="payConfirmAmount">₹0.00</span></p>

        <div class="odo-confirm-actions">
            <button type="button" class="btn ghost" id="payConfirmBack">Not this pump — rescan</button>
            <button type="button" class="btn primary" id="payConfirmGo">Confirm &amp; Pay</button>
        </div>
    </div>
</div>

<!-- Server → JS data (encoded so no value can break out of the <script>) -->
<script>
    window.BASE_URL              = <?= rf_json(BASE_URL) ?>;
    window.activeVehicleId       = <?= rf_json($vehicleId) ?>;
    window.showFuelVariantFields = <?= rf_json($showFuelVariantFields) ?>;
    window.fuelGradesByCompany   = <?= rf_json($fuelGradesByCompany) ?>;
    window.lastFuelCompany       = <?= rf_json($lastFuelCompany) ?>;
    window.lastFuelGrade         = <?= rf_json($lastFuelGrade) ?>;
    window.nearbyFuelEndpoint    = <?= rf_json(BASE_URL . '/dashbord/asset/api/near-byfs.php') ?>;
</script>

<!-- IMPORT MAP — must come BEFORE the module script below.
     refuel.js is fetched with ?v=<file time>, but the modules it imports
     (./upi.js, ./qr-scanner.js) were fetched without one, so a phone could
     keep an old copy and run it against the new refuel.js. This maps each
     import to a URL carrying its own file-modified time, so every deploy
     forces a fresh copy. -->
<script type="importmap">
<?php /* Keys AND values need the leading "./": without it the browser reads them as bare package names and ignores the map. */ ?>
<?= rf_json([
    'imports' => [
        './js/upi.js'        => './' . rf_ver('js/upi.js'),
        './js/qr-scanner.js' => './' . rf_ver('js/qr-scanner.js'),
    ],
]) ?>
</script>

<script src="js/revlo-location.js?v=<?= filemtime(__DIR__ . '/js/revlo-location.js') ?>"></script>

<!-- ES module: refuel.js imports js/qr-scanner.js and js/upi.js -->
<script type="module" src="<?= rf_asset('js/refuel.js') ?>"></script>

<!-- LOAD-FAILURE BAR — refuel.js sets window.__refuelReady as soon as it runs.
     If it never does (a script failed to load), show a reload bar instead of
     leaving a form that silently does nothing. -->
<script>
    (function () {
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (window.__refuelReady) return;

                var bar = document.createElement('div');
                bar.setAttribute('role', 'alert');
                bar.style.cssText = 'position:fixed;left:0;right:0;bottom:0;z-index:9999;padding:14px 16px;background:#1f1f1f;color:#fff;text-align:center;font:14px/1.4 system-ui,sans-serif;';
                bar.appendChild(document.createTextNode('Re-fuel did not finish loading.'));

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = 'Reload';
                btn.style.cssText = 'margin-left:10px;padding:6px 14px;border:0;border-radius:8px;font:inherit;font-weight:600;';
                btn.addEventListener('click', function () { window.location.reload(); });

                bar.appendChild(btn);
                document.body.appendChild(bar);
            }, 1500);
        });
    })();
</script>

<?php endif; ?>

</body>
</html>