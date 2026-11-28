<?php
// service-form.php
// Standalone page (Care™), same pattern as vehicle-log.php / refuel.php.
//
// PREMIUM REBUILD — what changed vs. the original:
//   1. Added a "Service Source" step (self / partner / Revlo Care).
//      New fields: service_source (self|partner|revlo), partner_id,
//      revlo_waitlist — NOT YET IN THE `services` TABLE. save-service.php
//      currently ignores unknown POST keys, so this ships safely, but
//      add the columns when ready:
//        ALTER TABLE services ADD COLUMN service_source
//          ENUM('self','partner','revlo') NOT NULL DEFAULT 'self';
//        ALTER TABLE services ADD COLUMN partner_id INT NULL;
//        ALTER TABLE services ADD COLUMN revlo_waitlist TINYINT(1) NOT NULL DEFAULT 0;
//   2. Service Type went from a plain <select> to an icon-card grid.
//      The original <select id="serviceType" name="service_type"> is
//      still in the DOM (visually hidden via .sr-only-select, not
//      display:none) and is what the cards write to + fire a native
//      `change` event on — service-form.js's existing logic (and
//      form.service_type.value in the review handler) needs zero changes.
//   3. Every other field/id/name (serviceDate, odometer, serviceCost,
//      workshop, engine_notes, brake_notes, tyre_notes, serviceInterval,
//      customInterval, nextServiceKm, nextServicePreview, reviewBtn,
//      reviewBox, data-review spans) is UNCHANGED.
//   4. No inline <script> in this file. All new interactivity (source
//      cards, type cards, verified seal) lives in service-form.js.
//   5. No fake partner directory / no fake "book now" button for Revlo
//      Care — both show an honest "coming soon" state instead.
//   6. Dropped the vehicle-log.css <link> — service-form.css is now
//      fully self-contained (own :root, own sidebar-token fallbacks).

session_start();
include('../../db_connect.php');

// require_once __DIR__ . '/../../config.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit();
}


$user_id = $_SESSION['user_id'];

/*=========================================================
                    EDIT MODE
=========================================================*/

$isEdit = false;

$service = [];

$serviceId = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;


    /*=========================================================
                LOAD SERVICE FOR EDIT
=========================================================*/

if ($serviceId > 0) {

    $stmt = $conn->prepare("
        SELECT *
        FROM services
        WHERE id = ?
          AND user_id = ?
          AND vehicle_id = ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "iii",
        $serviceId,
        $user_id,
        $_SESSION['active_vehicle_id']
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows) {

        $service = $result->fetch_assoc();

        $isEdit = true;

    }

    $stmt->close();

}
// Same active-vehicle fallback logic as vehicle-log.php, so this page
// works correctly even if a user lands here without visiting
// vehicle-log.php first (e.g. bookmarked link, direct nav from Care™).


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

// Ensure a CSRF token exists for this session (unchanged from original file).
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Service type -> icon + short descriptor, used by the new card grid.
// Display only — the underlying <option> values are unchanged, so
// nothing downstream (DB column, JS, review summary) needs to know
// this list exists.
$serviceTypeMeta = [
    'General Service'   => ['icon' => 'fa-gears',        'blurb' => 'Full checkup & fluids'],
    'Engine Oil Change'  => ['icon' => 'fa-oil-can',       'blurb' => 'Oil + filter'],
    'Brake Service'      => ['icon' => 'fa-disc',          'blurb' => 'Pads, discs, fluid'],
    'Tyre Service'       => ['icon' => 'fa-circle-notch',  'blurb' => 'Rotation, balance, replace'],
    'Battery Service'    => ['icon' => 'fa-car-battery',   'blurb' => 'Health check / swap'],
    'EV Health Check'    => ['icon' => 'fa-bolt',          'blurb' => 'Battery + motor diagnostics'],
    'Software Update'    => ['icon' => 'fa-microchip',     'blurb' => 'ECU / infotainment'],
    'Accidental Repair'  => ['icon' => 'fa-car-burst',     'blurb' => 'Bodywork & repair'],
    'Other'              => ['icon' => 'fa-ellipsis',      'blurb' => 'Anything else'],
];

$currentServiceType = $service['service_type'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />
  <title>Add Service | Revlo</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

  
  <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
  <link rel="stylesheet" href="css/service-form.css?v=<?= filemtime(__DIR__ . '/css/service-form.css') ?>">
</head>
<body>
<div class="app-shell">

  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="main-area">
  <main class="content">

    <!-- PAGE HEADER -->
    <div class="page-header">
      <div class="page-header-left">

        <div class="page-breadcrumb">
          <span>Dashboard</span>
          <i class="fa-solid fa-chevron-right"></i>
          <span class="active">Care™</span>
        </div>

        <div class="page-title-wrap">
          <div class="page-product-badge">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            Care™
          </div>

          <h1 class="page-title">
            <?= $isEdit ? "Edit Service Record" : "Add Service Record" ?>
          </h1>

          <p class="page-description">
            Log a service and keep your vehicle's maintenance history verified —
            self-serviced, through a partner workshop, or with Revlo Care.
          </p>
        </div>

      </div>
    </div>

    <!-- ── SERVICE FORM ── -->
    <div id="serviceFormContainer" class="service-form-wrapper">

<form id="serviceForm" method="POST" enctype="multipart/form-data">

  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
  <input type="hidden" name="vehicle_id" value="<?= (int)($_SESSION['active_vehicle_id'] ?? 0) ?>">

  <input
    type="hidden"
    name="service_id"
    value="<?= $isEdit ? (int)$service['id'] : 0 ?>">

  <!-- Forward-compatible fields — see header comment for schema notes.
       Handled entirely by service-form.js; ignored today by
       save-service.php until the columns exist. -->
  <input type="hidden" name="service_source" id="serviceSource" value="self">
  <input type="hidden" name="partner_id" id="partnerId" value="">
  <input type="hidden" name="revlo_waitlist" id="revloWaitlist" value="0">

  <h2>
    <?= $isEdit ? "Edit Service" : "Add Service" ?>
  </h2>
  <p class="subtext">Log a service and keep your vehicle history verified</p>

  <!-- ══════════════════════════════════════
       STEP 01 — SERVICE SOURCE
  ══════════════════════════════════════ -->
  <div class="sf-section sf-section--first">
    <div class="sf-eyebrow"><span>01</span> Who did the service</div>

    <div class="source-grid" id="sourceGrid" role="radiogroup" aria-label="Service source">

      <button type="button" class="source-card is-active" data-source="self" role="radio" aria-checked="true">
        <span class="source-icon"><i class="fa-solid fa-user-gear"></i></span>
        <span class="source-name">Self-Serviced</span>
        <span class="source-desc">You or a local garage did the work</span>
      </button>

      <button type="button" class="source-card" data-source="partner" role="radio" aria-checked="false">
        <span class="source-icon"><i class="fa-solid fa-shield-halved"></i></span>
        <span class="source-name">Partner Workshop</span>
        <span class="source-desc">Verified network, stamped record</span>
        <span class="source-tag source-tag--seal">Verified</span>
      </button>

      <button type="button" class="source-card" data-source="revlo" role="radio" aria-checked="false">
        <span class="source-icon"><i class="fa-solid fa-car-side"></i></span>
        <span class="source-name">Revlo Care Service</span>
        <span class="source-desc">Revlo-operated, doorstep or center</span>
        <span class="source-tag source-tag--soon">Coming soon</span>
      </button>

    </div>

    <!-- Partner panel: honest empty state, no fake directory -->
    <div class="source-note" id="partnerNote" hidden>
      <i class="fa-solid fa-circle-info"></i>
      <span>Our verified partner network is expanding city by city. Enter your
      workshop's details below for now — once they're onboarded, this record
      links automatically and earns a Verified Seal.</span>
    </div>

    <!-- Revlo panel: honest waitlist, no fake booking button -->
    <div class="source-note source-note--revlo" id="revloNote" hidden>
      <i class="fa-solid fa-road-circle-exclamation"></i>
      <span>Revlo Care Service (doorstep &amp; owned service centers) is launching
      in select cities soon. You can still log this service manually below.</span>
      <label class="waitlist-check">
        <input type="checkbox" id="waitlistCheck">
        <span>Notify me when Revlo Care launches in my city</span>
      </label>
    </div>
  </div>

  <!-- ══════════════════════════════════════
       STEP 02 — SERVICE DETAILS
  ══════════════════════════════════════ -->
  <div class="sf-section">
    <div class="sf-eyebrow"><span>02</span> Service details</div>

    <div class="form-group">
      <label>Service Type *</label>

      <!-- Original select — kept in the DOM, visually hidden, still the
           source of truth for service-form.js (form.service_type.value)
           and save-service.php. -->
      <select name="service_type" id="serviceType" class="sr-only-select" required>
        <option value="">Select service</option>
        <?php foreach ($serviceTypeMeta as $typeLabel => $meta): ?>
          <option value="<?= htmlspecialchars($typeLabel) ?>"
            <?= $currentServiceType === $typeLabel ? 'selected' : '' ?>>
            <?= htmlspecialchars($typeLabel) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <div class="type-grid" id="typeGrid" role="radiogroup" aria-label="Service type">
        <?php foreach ($serviceTypeMeta as $typeLabel => $meta): ?>
          <button type="button"
                  class="type-card <?= $currentServiceType === $typeLabel ? 'is-active' : '' ?>"
                  data-type="<?= htmlspecialchars($typeLabel, ENT_QUOTES) ?>"
                  role="radio"
                  aria-checked="<?= $currentServiceType === $typeLabel ? 'true' : 'false' ?>">
            <span class="type-icon"><i class="fa-solid <?= $meta['icon'] ?>"></i></span>
            <span class="type-name"><?= htmlspecialchars($typeLabel) ?></span>
            <span class="type-blurb"><?= htmlspecialchars($meta['blurb']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Service Date *</label>
        <input
          type="date"
          name="service_date"
          id="serviceDate"
          value="<?= htmlspecialchars($service['service_date'] ?? '') ?>"
          required>
      </div>

      <div class="form-group">
        <label>Odometer (km) *</label>
        <input
          type="number"
          name="odometer_km"
          id="odometer"
          value="<?= htmlspecialchars($service['odometer_km'] ?? '') ?>"
          required
          placeholder="e.g. 12500">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Service Cost (₹)</label>
        <input
          type="number"
          name="service_cost"
          id="serviceCost"
          value="<?= htmlspecialchars($service['service_cost'] ?? '') ?>"
          placeholder="e.g. 3200">
      </div>

      <div class="form-group">
        <label id="workshopLabel">Workshop</label>
        <input
          type="text"
          name="workshop"
          id="workshop"
          value="<?= htmlspecialchars($service['workshop'] ?? '') ?>"
          placeholder="Service center / garage">
      </div>
    </div>

    <div class="form-group">
      <label>Invoice / Proof</label>
      <input type="file" name="proof" accept="image/*,.pdf">
    </div>
  </div>

  <!-- ══════════════════════════════════════
       STEP 03 — OPTIONAL HEALTH DETAILS
  ══════════════════════════════════════ -->
  <div class="sf-section">
    <details class="optional">
      <summary><span class="sf-eyebrow-inline"><span>03</span></span> Add vehicle health details (optional)</summary>

      <div class="form-group">
        <label>Engine Notes</label>
        <textarea
          name="engine_notes"
          rows="2"><?= htmlspecialchars($service['engine_notes'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Brake Notes</label>
        <textarea
          name="brake_notes"
          rows="2"><?= htmlspecialchars($service['brake_notes'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Tyre Notes</label>
        <textarea
          name="tyre_notes"
          rows="2"><?= htmlspecialchars($service['tyre_notes'] ?? '') ?></textarea>
      </div>
    </details>
  </div>

  <!-- ══════════════════════════════════════
       STEP 04 — NEXT SERVICE
  ══════════════════════════════════════ -->
  <div class="sf-section">
    <div class="sf-eyebrow"><span>04</span> Next service reminder</div>

    <div class="form-group">
      <label>Next Service After *</label>

      <select id="serviceInterval" name="service_interval">
        <option value="">Select Interval</option>
        <option value="3000">3,000 km</option>
        <option value="5000">5,000 km</option>
        <option value="7500">7,500 km</option>
        <option value="10000">10,000 km</option>
        <option value="15000">15,000 km</option>
        <option value="20000">20,000 km</option>
        <option value="custom">Custom</option>
      </select>
    </div>

    <div class="form-group" id="customIntervalGroup" style="display:none;">
      <label>Custom Interval (km)</label>
      <input
        type="number"
        id="customInterval"
        placeholder="Enter custom interval">
    </div>

    <input
      type="hidden"
      name="next_service_km"
      id="nextServiceKm">

    <small class="hint" id="nextServicePreview"></small>
  </div>

  <!-- ══════════════════════════════════════
       STEP 05 — REVIEW & SAVE
  ══════════════════════════════════════ -->
  <div class="sf-section">
    <div class="sf-eyebrow"><span>05</span> Review &amp; save</div>

    <button type="button" class="btn secondary" id="reviewBtn">Review Service</button>

    <div id="reviewBox" class="review-box" hidden>
      <div class="review-box-head">
        <h4>Review Summary</h4>
        <span class="review-seal" id="reviewSeal" hidden>
          <i class="fa-solid fa-stamp"></i> Verified Seal
        </span>
      </div>
      <ul>
        <li><strong>Service:</strong> <span data-review="service"></span></li>
        <li><strong>Date:</strong> <span data-review="date"></span></li>
        <li><strong>Odometer:</strong> <span data-review="odometer"></span> km</li>
        <li><strong>Cost:</strong> ₹<span data-review="cost"></span></li>
        <li><strong>Workshop:</strong> <span data-review="workshop"></span></li>
      </ul>
    </div>

    <button type="submit" class="btn primary">
      <?= $isEdit ? "Update Service" : "Save Service" ?>
    </button>
  </div>

</form>

    </div>
    <!-- ── END SERVICE FORM ── -->

  </main>
  </div>
</div>

<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>

<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/service-form.js?v=<?= filemtime(__DIR__ . '/js/service-form.js') ?>"></script>
</body>
</html>