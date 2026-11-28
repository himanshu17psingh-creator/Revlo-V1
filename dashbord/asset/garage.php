<?php
session_start();
require_once '../../db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}
$userId = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$activeVehicleId = $_SESSION['active_vehicle_id'] ?? 0;

$sql = "
SELECT
    v.id,
    v.name,
    v.reg_no,
    v.purchase_date,
    v.created_at,
    v.insurance_valid_till,
    v.pollution_expiry,
    v.warranty_cost,
    v.image_path,
    v.usage_mode,
    ft.display_name AS fuel_type,
    vt.display_name AS vehicle_type
FROM vehicles v

LEFT JOIN fuel_types ft
    ON ft.id = v.fuel_type_id

LEFT JOIN vehicle_types vt
    ON vt.id = v.vehicle_type_id

WHERE v.user_id = ?

ORDER BY
    CASE WHEN v.id = ? THEN 0 ELSE 1 END,
    v.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $userId, $activeVehicleId);
$stmt->execute();

$result = $stmt->get_result();

$vehicles = [];

while ($row = $result->fetch_assoc()) {
    $vehicles[] = $row;
}

$totalVehicles = count($vehicles);


/*=========================================================
                ACTIVE VEHICLE
=========================================================*/

$activeVehicle = null;

foreach ($vehicles as $vehicle) {

    if ((int)$vehicle['id'] === (int)$activeVehicleId) {

        $activeVehicle = $vehicle;
        break;
    }

}

/* If no active vehicle exists but the user has vehicles,
   use the first one. */

if (!$activeVehicle && !empty($vehicles)) {

    $activeVehicle = $vehicles[0];

}


/*=========================================================
                OWNERSHIP STATUS HELPERS
=========================================================*/

/* Turns an expiry date column into a card state.
   Returns [cssClass, label] — no DB writes, pure read. */
function expiryStatus(?string $date): array {

    if (empty($date) || $date === '0000-00-00') {
        return ['neutral', 'Not Added'];
    }

    $daysLeft = (strtotime($date) - strtotime(date('Y-m-d'))) / 86400;

    if ($daysLeft < 0) {
        return ['warning', 'Expired'];
    }

    if ($daysLeft <= 30) {
        return ['warning', 'Expiring Soon'];
    }

    return ['success', 'Valid'];
}

$insuranceStatus    = $activeVehicle ? expiryStatus($activeVehicle['insurance_valid_till']) : ['neutral', 'Not Added'];
$pucStatus          = $activeVehicle ? expiryStatus($activeVehicle['pollution_expiry'])     : ['neutral', 'Not Added'];

$registrationStatus = ($activeVehicle && !empty($activeVehicle['reg_no']))
    ? ['success', 'Available']
    : ['neutral', 'Not Added'];

$warrantyStatus = ($activeVehicle && (float)($activeVehicle['warranty_cost'] ?? 0) > 0)
    ? ['success', 'Added']
    : ['neutral', 'Not Added'];

/* Option A — "Photo Added" if EITHER source has a photo:
   the legacy single-slot `image_path` (still used by the
   dashboard hero photo), OR at least one Gallery upload in
   `vehicle_documents`. Two sources, one honest status. */
$hasGalleryPhoto = false;

if ($activeVehicle) {
    $photoCheckStmt = $conn->prepare("
        SELECT 1 FROM vehicle_documents
        WHERE vehicle_id = ? AND user_id = ? AND doc_type = 'photo'
        LIMIT 1
    ");
    $photoCheckStmt->bind_param("ii", $activeVehicleId, $userId);
    $photoCheckStmt->execute();
    $hasGalleryPhoto = (bool) $photoCheckStmt->get_result()->fetch_assoc();
}

$photoStatus = ($activeVehicle && (!empty($activeVehicle['image_path']) || $hasGalleryPhoto))
    ? ['success', 'Photo Added']
    : ['neutral', 'No Photos'];


/*=========================================================
                RECENT ACTIVITY (active vehicle only)
=========================================================*/

$recentActivity = [];

if ($activeVehicle) {

    $activityId = (int) $activeVehicle['id'];

    $activityStmt = $conn->prepare("
        (SELECT 'vehicle_added' AS type, v.created_at AS event_time, v.name AS detail
         FROM vehicles v WHERE v.id = ?)
        UNION ALL
        (SELECT 'refuel' AS type, r.created_at AS event_time, r.fuel_cost AS detail
         FROM refuels r WHERE r.vehicle_id = ? ORDER BY r.created_at DESC LIMIT 5)
        UNION ALL
        (SELECT 'service' AS type, s.created_at AS event_time, s.service_type AS detail
         FROM services s WHERE s.vehicle_id = ? ORDER BY s.created_at DESC LIMIT 5)
        ORDER BY event_time DESC
        LIMIT 5
    ");

    $activityStmt->bind_param("iii", $activityId, $activityId, $activityId);
    $activityStmt->execute();
    $activityResult = $activityStmt->get_result();

    while ($row = $activityResult->fetch_assoc()) {
        $recentActivity[] = $row;
    }
}

/* Turns a timestamp into a short relative label. */
function timeAgo(string $datetime): string {

    $days = floor((time() - strtotime($datetime)) / 86400);

    if ($days <= 0) return 'Today';
    if ($days === 1) return 'Yesterday';
    if ($days < 30)  return $days . ' days ago';

    return date('d M Y', strtotime($datetime));
}

/* Usage mode → [pill label, css class, icon]. Unknown values fall back to self. */
function usagePill(?string $mode): array {
    switch ($mode) {
        case 'driver':     return ['Driver Assigned', 'driver',   'fa-user-tie'];
        case 'rented_out': return ['On Rent',         'rent',     'fa-key'];
        case 'contract':   return ['On Contract',     'contract', 'fa-building'];
        default:           return ['Self Driven',     'self',     'fa-car'];
    }
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

    <title>Garage | Revlo</title>

    
    <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
    <link rel="stylesheet" href="css/garage.css?v=<?= filemtime(__DIR__ . '/css/garage.css') ?>">
    <link rel="stylesheet" href="css/vehicle-documents.css?v=<?= filemtime(__DIR__ . '/css/vehicle-documents.css') ?>">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>

<div class="ambient">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="content">

    <!-- Garage Hero Starts Here -->

    <section class="garage-hero">

        <div class="garage-left">

            <div class="hero-badge">
                <i class="fa-solid fa-warehouse"></i>
                Garage™
            </div>

            <h1>
                Your Vehicle's Digital Home
            </h1>


            <p>
              Garage™ is your vehicle's digital home. Manage ownership,
              registration, insurance, warranty and important vehicle
              information from one secure workspace.
           </p>


           <a href="add-vehicle.php" class="add-btn">

        <i class="fa-solid fa-plus"></i>

        Add Vehicle

    </a>

            

        </div>

        <div class="garage-right">



        <div class="hero-actions">

    

    <div class="hero-stat">

        <strong id="heroVehicleCount"><?= $totalVehicles ?></strong>

        <span id="heroVehicleLabel">Vehicle<?= $totalVehicles != 1 ? 's' : '' ?> Registered</span>

    </div>

</div>

            

        </div>

    </section>

    <!-- Next Section Starts Here -->


    <!-- ==========================================
        YOUR VEHICLES
========================================== -->

<section class="garage-section">

    <div class="section-header">

        <div>

            <h2>Your Vehicles</h2>

            <p>
                View and manage every vehicle connected to your Revlo account.
            </p>

        </div>


        <span class="vehicle-count" id="vehicleCountBadge">

    <?= $totalVehicles ?> Vehicle<?= $totalVehicles != 1 ? 's' : '' ?>

</span>

        

    </div>

    

    <div class="vehicle-grid" id="vehicleGrid">

    <!-- Add Vehicle -->

    <a href="add-vehicle.php" class="vehicle-card add-card">

        <div class="card-icon">
            <i class="fa-solid fa-plus"></i>
        </div>

        <h3>Add Vehicle</h3>

        <p>
            Register a new vehicle and unlock Pulse™, Drive™ and Care™.
        </p>

    </a>

    <?php foreach ($vehicles as $vehicle): ?>

        <div class="vehicle-card">

            <div class="vehicle-top">

                <div class="vehicle-icon">
                    <i class="fa-solid fa-car-side"></i>
                </div>

                <?php if ((int)$vehicle['id'] === (int)$activeVehicleId): ?>

                    <span class="active-badge">

                        <i class="fa-solid fa-circle"></i>

                        Active

                    </span>

                <?php endif; ?>

            </div>

            <h3>

                <?= htmlspecialchars($vehicle['name']) ?>

            </h3>

            <p class="vehicle-reg">

                <?= htmlspecialchars($vehicle['reg_no']) ?>

            </p>
            <!-- for the stustus in vehicle card  -->

            <?php [$uLabel, $uClass, $uIcon] = usagePill($vehicle['usage_mode'] ?? 'self'); ?>
            <span class="usage-pill <?= $uClass ?>"><i class="fa-solid <?= $uIcon ?>"></i> <?= $uLabel ?></span>

            <div class="vehicle-meta">

                <div>

                    <span>Fuel</span>

                    <strong>

                        <?= htmlspecialchars($vehicle['fuel_type']) ?>

                    </strong>

                </div>

                <div>

                    <span>Type</span>

                    <strong>

                        <?= htmlspecialchars($vehicle['vehicle_type']) ?>

                    </strong>

                </div>

            </div>

            <div class="vehicle-actions">

                <a href="vehicle-details.php?id=<?= $vehicle['id'] ?>">

                    Open

                </a>

                <a href="edit-vehicle.php?vehicle_id=<?= $vehicle['id'] ?>">

                    Edit

                </a>

            </div>

        </div>

    <?php endforeach; ?>

</div>

</section>

<?php if ($activeVehicle): ?>

<section class="garage-section" id="activeVehicleSection">

    <div class="section-header">

        <div>

            <h2>Active Vehicle</h2>

            <p>
                Overview of your currently selected vehicle.
            </p>

        </div>

    </div>

    <div class="overview-card">

        <div class="overview-header">

            <div>

                <h2 id="overviewName">

                    <?= htmlspecialchars($activeVehicle['name']) ?>

                </h2>

                <p id="overviewRegTop">

                    <?= htmlspecialchars($activeVehicle['reg_no']) ?>

                </p>

            </div>

            <div class="overview-icon">

                <i class="fa-solid fa-car"></i>

            </div>

        </div>

        <div class="overview-grid">

            <div class="overview-item">

                <span>Registration</span>

                <strong id="overviewReg">

                    <?= htmlspecialchars($activeVehicle['reg_no']) ?>

                </strong>

            </div>

            <div class="overview-item">

                <span>Fuel Type</span>

                <strong id="overviewFuel">

                    <?= htmlspecialchars($activeVehicle['fuel_type']) ?>

                </strong>

            </div>

            <div class="overview-item">

                <span>Vehicle Type</span>

                <strong id="overviewType">

                    <?= htmlspecialchars($activeVehicle['vehicle_type']) ?>

                </strong>

            </div>

            <div class="overview-item">

                <span>Purchase Date</span>

                <strong id="overviewPurchase">

                    <?= !empty($activeVehicle['purchase_date'])
                        ? date("d M Y", strtotime($activeVehicle['purchase_date']))
                        : "Not Available"; ?>

                </strong>

            </div>

            <!-- for the status of the vehicle  -->

                        <div class="overview-item">

                <span>Usage</span>

                <strong id="overviewUsage"><?= htmlspecialchars(usagePill($activeVehicle['usage_mode'] ?? 'self')[0]) ?></strong>

            </div>


            <!-- end bar  -->

        </div>

    </div>

    <!-- for the vehicle status card  -->
         <div class="usage-panel" id="usagePanel" hidden></div>

    <!-- end bar  -->

</section>

<?php endif; ?>

<!-- for the insightss -->

<?php if ($activeVehicle): ?>

<section class="garage-section" id="insightsSection">

    <div class="section-header">
        <div>
            <h2>Garage Insights</h2>
            <p id="insightsSubtitle">
                What needs your attention on <?= htmlspecialchars($activeVehicle['name']) ?>.
            </p>
        </div>
    </div>

    <div class="insights-list" id="insightsList">
        <p class="insights-loading">Analysing your vehicle…</p>
    </div>

    <button type="button" class="insights-more" id="insightsMore" hidden>Show more</button>

</section>

<?php endif; ?>

<!-- for the tco-v1 -->

<?php if ($activeVehicle): ?>

<section class="garage-section" id="tcoSection">

    <div class="section-header">

        <div>

            <h2>Total Cost of Ownership</h2>

            <p id="tcoSubtitle">
                Everything spent on <?= htmlspecialchars($activeVehicle['name']) ?> so far.
            </p>

        </div>

        <button type="button" class="tco-info-btn" id="tcoInfoBtn" aria-label="About this number" aria-expanded="false">
            <i class="fa-solid fa-circle-info"></i>
        </button>

    </div>

    <div class="tco-card">

        <div class="tco-total">
            <span>Total Spent</span>
            <strong id="tcoTotalValue">Calculating…</strong>
        </div>


        <div class="tco-breakdown" id="tcoBreakdown">
    <div class="tco-item" data-field="fuel_spend">
        <span>Fuel</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="service_spend">
        <span>Service</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="acquisition_cost">
        <span id="acquisitionCostLabel">Ex-Showroom Price</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="warranty_cost">
        <span>Warranty</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="insurance_cost">
        <span>Insurance</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="road_tax">
        <span>Road Tax</span>
        <strong>—</strong>
    </div>
    <div class="tco-item" data-field="puc_cost">
        <span>PUC</span>
        <strong>—</strong>
    </div>
</div>

<!-- Financing sub-panel — hidden unless the active vehicle has
     resolvable financing data (financing !== null from the API).
     Kept as a visually separate block from tco-breakdown rather
     than folded into it, since "paid so far" vs "projected total"
     are two different kinds of number (actual vs forward-looking)
     and blending them into one flat list of line items would be
     misleading at a glance. -->
<div class="tco-financing" id="tcoFinancing" hidden>
    <div class="tco-financing-row">
        <span>EMIs Paid So Far</span>
        <strong id="tcoEmisPaid">—</strong>
    </div>
    <div class="tco-financing-row">
        <span>Months Remaining</span>
        <strong id="tcoMonthsRemaining">—</strong>
    </div>
    <div class="tco-financing-row">
        <span>Projected Total (incl. interest)</span>
        <strong id="tcoProjectedTotal">—</strong>
    </div>
    <div class="tco-financing-row">
        <span>Total Interest</span>
        <strong id="tcoTotalInterest">—</strong>
    </div>
</div>

<!-- for the tco roi  -->

<!-- Recovery: how fast the vehicle's money comes back -->
<div class="recovery" id="recovery" hidden>

    <button type="button" class="recovery-toggle" id="recoveryToggle"
            aria-expanded="false" aria-controls="recoveryPanel">
        <span class="recovery-toggle-text">
            <i class="fa-solid fa-chart-line"></i>
            See how fast you can recover this vehicle
        </span>
        <i class="fa-solid fa-chevron-down recovery-chevron"></i>
    </button>

    <div class="recovery-panel" id="recoveryPanel" hidden>

        <!-- Earning per km (Self Driven / Driver Assigned vehicles) -->
        <div class="recovery-input-row" id="recoveryPerKmRow">
            <label for="recoveryEarning">What do you earn per km?</label>
            <div class="recovery-input-wrap">
                <span>₹</span>
                <input type="number" id="recoveryEarning" min="0" max="500" step="0.5"
                       inputmode="decimal" placeholder="e.g. 12">
                <span>per km</span>
            </div>
            <small id="recoveryEarningHint"></small>
        </div>

        <!-- One line saying where the income number came from (used by the next step; stays hidden for now) -->
        <p class="recovery-source" id="recoverySource" hidden></p>

        <div class="recovery-message" id="recoveryMessage" hidden></div>

        <div class="recovery-body" id="recoveryBody" hidden>

            <p class="recovery-summary" id="recoverySummary"></p>

            <div class="recovery-block" id="recoveryBlock1">
                <h4 id="recoveryTable1Title">Months to get your money back</h4>
                <p class="recovery-sub" id="recoveryTable1Sub">Rows are how many km you drive in a month. Columns are what you earn per km.</p>
                <div class="recovery-table-wrap">
                    <table class="recovery-table" id="recoveryTable1"></table>
                </div>
            </div>

            <div class="recovery-block" id="recoveryBlock2">
                <h4 id="recoveryTable2Title">What you need to earn per km</h4>
                <p class="recovery-sub" id="recoveryTable2Sub">To get your money back by the date at the top of each column. Green means you already earn enough at that distance.</p>
                <div class="recovery-table-wrap">
                    <table class="recovery-table" id="recoveryTable2"></table>
                </div>
            </div>

            <ul class="recovery-notes" id="recoveryNotes"></ul>
            <p class="recovery-explain" id="recoveryExplain"></p>

        </div>
    </div>
</div>
<!-- end bar  -->
    </div>
    <div class="tco-popover" id="tcoPopover" hidden>
        <div class="tco-popover-section" id="tcoNotices"></div>
        <div class="tco-popover-section" id="tcoCaveats"></div>
    </div>
</section>
<?php endif; ?>
<!-- for the active vehicle overview -->
<section class="garage-section">
    <div class="section-header">
        <div>
            <h2>Ownership Status</h2>
            <p>
                Keep track of important ownership records.
            </p>
        </div>
    </div>
    <div class="status-grid" id="statusGrid">

        <div class="status-card <?= $insuranceStatus[0] ?>" data-status="insurance">

            <i class="fa-solid fa-shield-halved"></i>

            <h3>Insurance</h3>

            <p><?= $insuranceStatus[1] ?></p>

        </div>

        <div class="status-card <?= $registrationStatus[0] ?>" data-status="registration">

            <i class="fa-solid fa-id-card"></i>

            <h3>Registration</h3>

            <p><?= $registrationStatus[1] ?></p>

        </div>

        <div class="status-card <?= $pucStatus[0] ?>" data-status="puc">

            <i class="fa-solid fa-leaf"></i>

            <h3>PUC</h3>

            <p><?= $pucStatus[1] ?></p>

        </div>

        <div class="status-card <?= $warrantyStatus[0] ?>" data-status="warranty">

            <i class="fa-solid fa-file-contract"></i>

            <h3>Warranty</h3>

            <p><?= $warrantyStatus[1] ?></p>

        </div>

        <div class="status-card neutral" data-status="fastag">

            <i class="fa-solid fa-credit-card"></i>

            <h3>FASTag</h3>

            <p>Coming Soon</p>

        </div>

        <div class="status-card <?= $photoStatus[0] ?>" data-status="photo">

            <i class="fa-solid fa-camera"></i>

            <h3>Vehicle Photos</h3>

            <p><?= $photoStatus[1] ?></p>

        </div>

    </div>

</section>


<!-- end bar  -->


<section class="garage-section">

    <div class="section-header">

        <div>

            <h2>Workspace</h2>

            <p>

                Everything related to your vehicle ownership.

            </p>

        </div>

    </div>

    <div class="workspace-grid">

        <button type="button" class="workspace-card" data-doc-group="documents">

            <i class="fa-solid fa-file-lines"></i>

            <h3>Documents</h3>

            <p>RC, invoice and ownership records.</p>

        </button>

        <button type="button" class="workspace-card" data-doc-group="insurance">

            <i class="fa-solid fa-shield-halved"></i>

            <h3>Insurance</h3>

            <p>Policies, renewals and reminders.</p>

        </button>

        <button type="button" class="workspace-card" data-doc-group="gallery">

            <i class="fa-solid fa-camera"></i>

            <h3>Gallery</h3>

            <p>Vehicle photos and documents.</p>

        </button>

        <a href="edit-vehicle.php?vehicle_id=<?= $activeVehicle ? (int)$activeVehicle['id'] : '' ?>" class="workspace-card" id="workspaceSettingsLink">

            <i class="fa-solid fa-gear"></i>

            <h3>Settings</h3>

            <p>Manage vehicle preferences.</p>

        </a>

    </div>

</section>

<!-- ==========================================
    RECENT ACTIVITY (active vehicle only)
========================================== -->

<section class="garage-section">

    <div class="section-header">

        <div>

            <h2>Recent Activity</h2>

            <p id="timelineSubtitle">
                Latest events for <?= $activeVehicle ? htmlspecialchars($activeVehicle['name']) : 'your vehicle' ?>.
            </p>

        </div>

    </div>

    <div class="timeline" id="timeline">

        <?php if (empty($recentActivity)): ?>

            <div class="timeline-item">

                <div class="timeline-icon blue">
                    <i class="fa-solid fa-circle-info"></i>
                </div>

                <div class="timeline-content">
                    <h3>No Activity Yet</h3>
                    <p>Refuels, services and updates for this vehicle will appear here.</p>
                    <span>Waiting</span>
                </div>

            </div>

        <?php else: ?>

            <?php foreach ($recentActivity as $event): ?>

                <?php
                    switch ($event['type']) {
                        case 'refuel':
                            $icon  = 'green';
                            $iconClass = 'fa-gas-pump';
                            $title = 'Refuel Logged';
                            $desc  = '₹' . number_format((float) $event['detail'], 2) . ' spent on fuel.';
                            break;
                        case 'service':
                            $icon  = 'orange';
                            $iconClass = 'fa-screwdriver-wrench';
                            $title = htmlspecialchars($event['detail']);
                            $desc  = 'Service record added.';
                            break;
                        default:
                            $icon  = 'blue';
                            $iconClass = 'fa-car';
                            $title = 'Vehicle Added';
                            $desc  = htmlspecialchars($event['detail']) . ' was added to Garage™.';
                    }
                ?>

                <div class="timeline-item">

                    <div class="timeline-icon <?= $icon ?>">
                        <i class="fa-solid <?= $iconClass ?>"></i>
                    </div>

                    <div class="timeline-content">
                        <h3><?= $title ?></h3>
                        <p><?= $desc ?></p>
                        <span><?= timeAgo($event['event_time']) ?></span>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>

<!-- for the upcomming garage plus  -->

<!-- ==========================================
    PROFESSIONAL GARAGE NETWORK — COMING SOON
========================================== -->

<section class="garage-cta">

    <div class="cta-content">
        <span>REVLO GARAGE™</span>
        <h2>A Professional Garage Network is Coming.</h2>
        <p>
            Soon you'll be able to discover verified garages near you,
            book service slots directly, and get transparent, upfront
            pricing before you even walk in.
        </p>
    </div>

    <div class="cta-button">
        <a href="#">
            Learn More
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>

</section>



<!-- end bar  -->

</main>

<!-- ==========================================
    DOCUMENT MANAGER MODAL (Documents/Insurance/Gallery)
========================================== -->

<div class="doc-modal-overlay hidden" id="docModalOverlay" role="dialog" aria-modal="true">
    <div class="doc-modal-box">

        <div class="doc-modal-header">
            <h3 id="docModalTitle">Documents</h3>
            <button type="button" class="doc-modal-close" id="docModalClose" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="docUploadForm" class="doc-upload-row">

            <select id="docTypeSelect" class="doc-type-select">
                <!-- populated by JS based on which card was opened -->
            </select>

            <input type="file" id="docFileInput" accept=".pdf,image/jpeg,image/png" hidden>

            <label for="docFileInput" class="doc-choose-btn">
                <i class="fa-solid fa-paperclip"></i> Choose File
            </label>

            <span id="docFileName" class="doc-file-name">No file selected</span>

            <button type="submit" class="doc-upload-btn" id="docUploadBtn">
                <i class="fa-solid fa-upload"></i> Upload
            </button>

        </form>

        <p class="doc-modal-hint">PDF, JPG or PNG — 5MB max.</p>

        <div id="docModalStatus" class="doc-modal-status hidden"></div>

        <div class="doc-list" id="docList">
            <p class="doc-list-loading">Loading...</p>
        </div>

    </div>
</div>

<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>

<script>

  /* Bridge for js/vehicle-documents.js — no vehicle-document
     logic lives inline, this just hands over what the page
     already knows server-side. garage.js overwrites this object
     on every vehicle switch, so it always stays in sync. */
     
  window.revloVehicle = {
      id: <?= $activeVehicle ? (int) $activeVehicle['id'] : 0 ?>,
      name: <?= json_encode($activeVehicle['name'] ?? '') ?>
  };
</script>
<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/garage.js?v=<?= filemtime(__DIR__ . '/js/garage.js') ?>"></script>
<script src="js/logout-script.js?v=<?= filemtime(__DIR__ . '/js/logout-script.js') ?>"></script>
<script src="js/vehicle-documents.js?v=<?= filemtime(__DIR__ . '/js/vehicle-documents.js') ?>"></script>

</body>
</html>