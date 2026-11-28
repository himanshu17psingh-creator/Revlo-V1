<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — edit-vehicle.php  (PRODUCTION v2)
   v: 2026-06-23-edit-vehicle-v2

   CHANGE FROM v1:
   Added parity for insurance_type/PAYD, road_tax_type, and
   EMI/financing fields — all pre-filled from the DB row so
   editing a vehicle correctly restores its saved state,
   including the tricky PAYD custom-km-slab case (see
   $paydKmSlabIsCustom below).

   Mirrors add-vehicle.php structure exactly.
   All fields are pre-filled from the DB row.
   Submits to api/update-vehicle.php (UPDATE, not INSERT).

   Security:
   - vehicle_id comes from GET, but ownership is verified
     immediately with WHERE id = ? AND user_id = ?
   - user_id comes only from session, never GET/POST
   ═══════════════════════════════════════════════════════════ */
session_start();
require_once __DIR__ . '/../../db_connect.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId    = (int) $_SESSION['user_id'];
$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;

if ($vehicleId <= 0) {
    header("Location: vehicle-log.php");
    exit();
}

/* ── FETCH + OWNERSHIP CHECK in one query ── */
$vStmt = $conn->prepare("
    SELECT
        v.id, v.name, v.reg_no,
        v.vehicle_type_id, v.fuel_type_id,
        v.usage_mode,
        v.purchase_date,
        v.tank_capacity, v.company_mileage,
        v.charge_rate, v.charge_mode,
        v.ex_showroom_price, v.insurance_provider,
        v.policy_number, v.insurance_valid_till,
        v.pollution_expiry, v.insurance_cost,
        v.puc_cost, v.puc_issue_date,
        
        v.road_tax, v.warranty_cost,
        v.insurance_type, v.insurance_policy_start_date,
        v.payd_km_slab, v.payd_rate_per_km,
        v.road_tax_type,
        v.is_financed, v.emi_amount, v.emi_months_remaining,
        v.down_payment, v.loan_principal, v.interest_rate,
        v.loan_start_date, v.loan_tenure_months
    FROM vehicles v
    WHERE v.id = ? AND v.user_id = ?
    LIMIT 1
");
$vStmt->bind_param("ii", $vehicleId, $userId);
$vStmt->execute();
$vehicle = $vStmt->get_result()->fetch_assoc();

if (!$vehicle) {
    /* Not found or not owned by this user */
    header("Location: vehicle-log.php");
    exit();
}

/* ── USAGE MODE + CURRENT ASSIGNMENT ──
   The open assignment is the one with ended_at IS NULL. Its details are
   only used to pre-fill the form when its mode matches the vehicle's
   saved usage_mode (if they ever disagree, show the mode with blank
   details rather than someone else's). */
$usageModeSaved = in_array($vehicle['usage_mode'] ?? 'self', ['self', 'driver', 'rented_out', 'contract'], true)
    ? $vehicle['usage_mode']
    : 'self';

$assign = [];
if ($usageModeSaved !== 'self') {
    $aStmt = $conn->prepare("
        SELECT mode, party_name, party_phone, pay_basis, pay_amount,
               deposit_amount, fuel_paid_by, start_date, end_date
        FROM vehicle_assignments
        WHERE vehicle_id = ? AND user_id = ? AND ended_at IS NULL
        ORDER BY id DESC
        LIMIT 1
    ");
    $aStmt->bind_param("ii", $vehicleId, $userId);
    $aStmt->execute();
    $row = $aStmt->get_result()->fetch_assoc();
    $aStmt->close();
    if ($row && $row['mode'] === $usageModeSaved) {
        $assign = $row;
    }
}

/* ── LOOKUP TABLES (live from DB, same as add-vehicle.php) ── */
$vehicleTypes = [];
$vt = $conn->query("SELECT id, code, display_name, category FROM vehicle_types ORDER BY category, display_name");
while ($row = $vt->fetch_assoc()) {
    $vehicleTypes[] = $row;
}

$fuelTypes = [];
$ft = $conn->query("SELECT id, code, display_name FROM fuel_types ORDER BY id");
while ($row = $ft->fetch_assoc()) {
    $fuelTypes[] = $row;
}

$personalTypes   = array_filter($vehicleTypes, fn($v) => $v['category'] === 'personal');
$commercialTypes = array_filter($vehicleTypes, fn($v) => $v['category'] === 'commercial');

/* Electric fuel_type_id for JS EV toggle — same pattern as add-vehicle.php */
$electricFuelTypeId = null;
foreach ($fuelTypes as $f) {
    if ($f['code'] === 'electric') {
        $electricFuelTypeId = (int) $f['id'];
        break;
    }
}

/* ── HELPER: safely output existing DB value into HTML attribute ── */
function val($v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

/* Dates stored as '0000-00-00' come back from MySQL as that string —
   treat them as empty so the date input renders blank, not invalid. */
function safeDate(?string $d): string {
    if (!$d || $d === '0000-00-00') return '';
    return $d;
}

/* Money: 0.00 should render as blank (user never filled it in),
   not as "0" which looks like they deliberately entered zero. */
function safeMoney($v): string {
    if ($v === null || (float)$v === 0.0) return '';
    return htmlspecialchars((string)(float)$v, ENT_QUOTES, 'UTF-8');
}

function safeFloat($v): string {
    if ($v === null || (float)$v === 0.0) return '';
    return htmlspecialchars((string)(float)$v, ENT_QUOTES, 'UTF-8');
}

/* Determine whether the vehicle's saved payd_km_slab matches one
   of our five standard presets, or whether it's a custom value
   the user typed in — so the dropdown can correctly land on
   "Custom" and pre-fill the custom input, instead of silently
   defaulting to 5000 and losing their actual saved value. */
$paydPresetSlabs    = [2500, 5000, 7500, 10000, 15000];
$paydKmSlabValue    = isset($vehicle['payd_km_slab']) && $vehicle['payd_km_slab'] !== null
    ? (int) $vehicle['payd_km_slab'] : null;
$paydKmSlabIsPreset = $paydKmSlabValue !== null && in_array($paydKmSlabValue, $paydPresetSlabs, true);
$paydKmSlabIsCustom = $paydKmSlabValue !== null && !$paydKmSlabIsPreset;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Vehicle | Revlo</title>
  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
  <!-- REVLO-EDIT-VEHICLE-VERSION: 2026-06-23-edit-vehicle-v2 -->


  <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
   <link rel="stylesheet" href="css/add-vehicle.css?v=<?= filemtime(__DIR__ . '/css/add-vehicle.css') ?>">


  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
</head>
<body>

<div class="ambient">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>
</div>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="content">

  <div class="page-header">
    <div class="breadcrumb">
      <span>Garage</span>
      <i class="fa-solid fa-chevron-right"></i>
      <a href="vehicle-log.php" style="color:inherit;text-decoration:none;">Vehicle Log</a>
      <i class="fa-solid fa-chevron-right"></i>
      <span class="active">Edit Vehicle</span>
    </div>
    <div class="time-badge">
      <i class="fa-regular fa-clock"></i>
      &nbsp;Under a minute
    </div>
  </div>

  <form id="editVehicleForm" method="post" onsubmit="return false">

    <!-- vehicle_id goes in the form body — the API reads it from POST.
         user_id is NEVER here; the API reads it from session only. -->
    <input type="hidden" name="vehicle_id"        value="<?= (int) $vehicle['id'] ?>">
    <input type="hidden" id="electricFuelTypeId"  value="<?= (int) $electricFuelTypeId ?>">

    <!-- ─── HERO ─── -->
    <div class="hero-card">
      <div class="hero-inner">
        <div class="hero-icon"><i class="fa-solid fa-pen-to-square"></i></div>
        <div class="hero-text">
          <h1>Edit Vehicle</h1>
          <p>Fix anything that was entered incorrectly. All changes take effect immediately on your dashboard and logs.</p>
        </div>
        <div class="hero-steps">
          <div class="step active"><span class="step-num">1</span><span>Details</span></div>
          <div class="step-line"></div>
          <div class="step active"><span class="step-num">2</span><span>Cost &amp; Insurance</span></div>
          <div class="step-line"></div>
          <div class="step active"><span class="step-num">3</span><span>Save</span></div>
        </div>
      </div>
      <div class="hero-illustration"><i class="fa-solid fa-car"></i></div>
    </div>

    <!-- ═══════════════════ VEHICLE INFORMATION ═══════════════════ -->
    <div class="form-section">
      <div class="section-header">
        <div class="section-badge required-badge">Required</div>
        <h3 class="section-title">Vehicle Information</h3>
        <p class="section-sub">Core details — registration number, type, and fuel type can all be corrected here</p>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label><i class="fa-solid fa-tag label-icon"></i> Vehicle Type <span class="required-star">*</span></label>
          <div class="select-wrap">
            <select name="vehicle_type_id" id="vehicleTypeId" required>
              <option value="" disabled>Select vehicle type</option>
              <?php if ($personalTypes): ?>
                <optgroup label="Personal">
                  <?php foreach ($personalTypes as $vtype): ?>
                    <option value="<?= (int) $vtype['id'] ?>" data-category="personal"
                      <?= ((int)$vtype['id'] === (int)$vehicle['vehicle_type_id']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($vtype['display_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
              <?php if ($commercialTypes): ?>
                <optgroup label="Commercial">
                  <?php foreach ($commercialTypes as $vtype): ?>
                    <option value="<?= (int) $vtype['id'] ?>" data-category="commercial"
                      <?= ((int)$vtype['id'] === (int)$vehicle['vehicle_type_id']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($vtype['display_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-motorcycle label-icon"></i> Vehicle Name <span class="required-star">*</span></label>
          <div class="input-wrap">
            <input type="text" name="vehicle_name" data-required maxlength="100"
                   placeholder="e.g. Honda Activa 6G"
                   value="<?= val($vehicle['name']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-id-badge label-icon"></i> Registration Number <span class="required-star">*</span></label>
          <div class="input-wrap">
            <input type="text" name="registration_number" data-required maxlength="50"
                   placeholder="e.g. MH12AB1234"
                   value="<?= val($vehicle['reg_no']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-gas-pump label-icon"></i> Fuel Type <span class="required-star">*</span></label>
          <div class="select-wrap">
            <select name="fuel_type_id" id="fuelTypeId" required>
              <option value="" disabled>Select fuel type</option>
              <?php foreach ($fuelTypes as $f): ?>
                <option value="<?= (int) $f['id'] ?>"
                  <?= ((int)$f['id'] === (int)$vehicle['fuel_type_id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($f['display_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar label-icon"></i> Purchase Date</label>
          <div class="input-wrap">
            <input type="date" name="purchase_date"
                   max="<?= date('Y-m-d') ?>"
                   value="<?= val(safeDate($vehicle['purchase_date'])) ?>">
          </div>
        </div>

      </div>
    </div>

    <!-- ═══════════════════ HOW IS IT USED ═══════════════════ -->
    <div class="form-section" id="usageSection">
      <div class="section-header">
        <div class="section-badge required-badge">Required</div>
        <h3 class="section-title">How is this vehicle used?</h3>
        <p class="section-sub">Changing this keeps your earlier arrangement in the history — nothing is deleted.</p>
      </div>

      <div class="usage-options" role="radiogroup" aria-label="How is this vehicle used?">

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="self" required <?= $usageModeSaved === 'self' ? 'checked' : '' ?>>
          <span class="usage-card-body">
            <i class="fa-solid fa-car usage-icon" aria-hidden="true"></i>
            <strong>I drive it myself</strong>
            <small>Personal use, or you drive it for work</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="driver" <?= $usageModeSaved === 'driver' ? 'checked' : '' ?>>
          <span class="usage-card-body">
            <i class="fa-solid fa-user-tie usage-icon" aria-hidden="true"></i>
            <strong>Driver assigned</strong>
            <small>Someone drives it for you</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="rented_out" <?= $usageModeSaved === 'rented_out' ? 'checked' : '' ?>>
          <span class="usage-card-body">
            <i class="fa-solid fa-key usage-icon" aria-hidden="true"></i>
            <strong>On Rent</strong>
            <small>You rent it to someone and earn rent</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="contract" <?= $usageModeSaved === 'contract' ? 'checked' : '' ?>>
          <span class="usage-card-body">
            <i class="fa-solid fa-building usage-icon" aria-hidden="true"></i>
            <strong>Contract to a company</strong>
            <small>Runs for a company on a contract</small>
          </span>
        </label>
      </div>

      <!-- Shown by JS only when the mode is changed away from the saved one -->
      <p class="hint" id="usageChangeNote" hidden style="margin-top:12px;">
        <i class="fa-solid fa-circle-info"></i>
        <span id="usageChangeNoteText"></span>
      </p>

      <!-- Shown for driver / rent / contract. Every field is optional.
           data-saved-mode lets JS tell "editing the same arrangement"
           from "starting a new one". -->
      <div class="form-grid usage-details" id="usageDetails"
           data-saved-mode="<?= htmlspecialchars($usageModeSaved) ?>"
           <?= $usageModeSaved === 'self' ? 'hidden' : '' ?>>

        <div class="form-group">
          <label><i class="fa-solid fa-user label-icon"></i> <span id="usagePartyLabel">Name</span></label>
          <div class="input-wrap">
            <input type="text" name="party_name" id="usagePartyName" maxlength="100"
                   value="<?= val($assign['party_name'] ?? null) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-phone label-icon"></i> <span id="usagePhoneLabel">Phone</span></label>
          <div class="input-wrap">
            <input type="tel" name="party_phone" inputmode="tel" maxlength="15" placeholder="10-digit mobile number"
                   value="<?= val($assign['party_phone'] ?? null) ?>">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> Only add contact details you have their permission to store.</p>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="usageBasisLabel">Pay type</span></label>
          <div class="select-wrap">
            <!-- options are built by JS per mode; data-saved is applied after they exist -->
            <select name="pay_basis" id="usagePayBasis" data-saved="<?= val($assign['pay_basis'] ?? null) ?>"></select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="usageAmountLabel">Amount (₹)</span></label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="pay_amount" id="usagePayAmount" placeholder="e.g. 15000"
                   value="<?= safeMoney($assign['pay_amount'] ?? null) ?>">
          </div>
        </div>

        <div class="form-group usage-rent-only" hidden>
          <label><i class="fa-solid fa-piggy-bank label-icon"></i> Deposit (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="deposit_amount" placeholder="e.g. 10000"
                   value="<?= safeMoney($assign['deposit_amount'] ?? null) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar label-icon"></i> Start Date</label>
          <div class="input-wrap">
            <input type="date" name="assignment_start_date"
                   value="<?= val(safeDate($assign['start_date'] ?? null)) ?>">
          </div>
        </div>

        <div class="form-group usage-end-only" hidden>
          <label><i class="fa-regular fa-calendar-check label-icon"></i> <span id="usageEndLabel">End Date</span></label>
          <div class="input-wrap">
            <input type="date" name="assignment_end_date"
                   value="<?= val(safeDate($assign['end_date'] ?? null)) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-gas-pump label-icon"></i> Who pays for fuel?</label>
          <div class="select-wrap">
            <select name="fuel_paid_by">
              <option value="">Not sure yet</option>
              <option value="owner" <?= (($assign['fuel_paid_by'] ?? '') === 'owner') ? 'selected' : '' ?>>I do (owner)</option>
              <option value="other" <?= (($assign['fuel_paid_by'] ?? '') === 'other') ? 'selected' : '' ?>>The driver / renter / company</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════════════ FUEL / BATTERY ═══════════════ -->
    <div class="form-section">
      <div class="section-header">
        <div class="section-badge optional-badge">Recommended</div>
        <h3 class="section-title" id="fuelSectionTitle">Fuel &amp; Mileage</h3>
        <p class="section-sub" id="fuelSectionSub">Unlocks tank-range tracking and "vs. claimed mileage" insight on your dashboard</p>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label><i class="fa-solid fa-gauge label-icon"></i> <span id="tankLabel">Tank Capacity (Litres)</span></label>
          <div class="input-wrap">
            <input type="number" step="0.1" min="0" name="tank_capacity"
                   id="tankCapacityInput"
                   placeholder="e.g. 8.5"
                   value="<?= safeFloat($vehicle['tank_capacity']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-chart-line label-icon"></i> <span id="mileageLabel">Manufacturer Claimed Mileage (km/l)</span></label>
          <div class="input-wrap">
            <input type="number" step="0.1" min="0" name="company_mileage"
                   id="companyMileageInput"
                   placeholder="e.g. 50"
                   value="<?= safeFloat($vehicle['company_mileage']) ?>">
          </div>
        </div>

        <!-- EV-only — shown/hidden by JS based on fuel type selection -->
        <div class="form-group ev-only" id="chargeRateGroup" hidden>
          <label><i class="fa-solid fa-bolt label-icon"></i> Charging Cost</label>
          <div class="input-wrap">
            <input type="number" step="0.01" min="0" name="charge_rate"
                   id="chargeRateInput"
                   placeholder="e.g. 8.00"
                   value="<?= safeMoney($vehicle['charge_rate']) ?>">
          </div>
        </div>

        <div class="form-group ev-only" id="chargeModeGroup" hidden>
          <label><i class="fa-solid fa-plug-circle-bolt label-icon"></i> Charging Cost Basis</label>
          <div class="select-wrap">
            <select name="charge_mode" id="chargeModeInput">
              <option value="per_kwh" <?= ($vehicle['charge_mode'] === 'per_kwh') ? 'selected' : '' ?>>Per kWh</option>
              <option value="per_km"  <?= ($vehicle['charge_mode'] === 'per_km'  || !$vehicle['charge_mode']) ? 'selected' : '' ?>>Per km</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

      </div>
    </div>

    <!-- ═══════════════════ COST & INSURANCE ═══════════════════ -->
    <div class="form-section optional-section">
      <div class="section-header">
        <div class="section-badge optional-badge">Recommended</div>
        <h3 class="section-title">Cost &amp; Insurance</h3>
        <p class="section-sub">The ex-showroom price is what makes your true cost-per-km accurate — without it, your dashboard only sees running cost, never the bigger picture.</p>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Ex-Showroom Price (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="ex_showroom_price"
                   placeholder="e.g. 85000"
                   value="<?= safeMoney($vehicle['ex_showroom_price']) ?>">
          </div>
        </div>

        <!-- Insurance Type — drives the label swap on Insurance Cost
             and reveals the PAYD-only block below. -->
        <div class="form-group">
          <label><i class="fa-solid fa-shield-heart label-icon"></i> Insurance Type</label>
          <div class="select-wrap">
            <select name="insurance_type" id="insuranceTypeId">
              <option value="comprehensive" <?= ($vehicle['insurance_type'] === 'comprehensive' || !$vehicle['insurance_type']) ? 'selected' : '' ?>>Comprehensive</option>
              <option value="third_party" <?= ($vehicle['insurance_type'] === 'third_party') ? 'selected' : '' ?>>Third-Party</option>
              <option value="payd" <?= ($vehicle['insurance_type'] === 'payd') ? 'selected' : '' ?>>Pay As You Drive (PAYD)</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-shield-halved label-icon"></i> Insurance Provider</label>
          <div class="input-wrap">
            <input type="text" name="insurance_provider" maxlength="100"
                   placeholder="e.g. ICICI Lombard"
                   value="<?= val($vehicle['insurance_provider']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-file-shield label-icon"></i> Policy Number</label>
          <div class="input-wrap">
            <input type="text" name="policy_number" maxlength="100"
                   placeholder="e.g. POL123456789"
                   value="<?= val($vehicle['policy_number']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar-check label-icon"></i> Insurance Valid Till</label>
          <div class="input-wrap">
            <input type="date" name="insurance_valid_till"
                   value="<?= val(safeDate($vehicle['insurance_valid_till'])) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="insuranceCostLabel">Insurance Cost (₹/year)</span></label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="insurance_cost" id="insuranceCostInput"
                   placeholder="e.g. 4500"
                   value="<?= safeMoney($vehicle['insurance_cost']) ?>">
          </div>
        </div>

        <!-- PAYD-only fields, hidden unless Insurance Type = PAYD.
             hidden is hardcoded here (same as chargeRateGroup above) —
             JS removes it on page load if insurance_type is payd. -->
        <div class="form-group payd-only" id="paydStartDateGroup" hidden>
          <label><i class="fa-regular fa-calendar label-icon"></i> Policy Start Date</label>
          <div class="input-wrap">
            <input type="date" name="insurance_policy_start_date" id="paydStartDateInput"
                   value="<?= val(safeDate($vehicle['insurance_policy_start_date'])) ?>">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> The date your current PAYD policy year began — this is what lets us track km against your slab correctly.</p>
        </div>

        <div class="form-group payd-only" id="paydKmSlabGroup" hidden>
          <label><i class="fa-solid fa-gauge-high label-icon"></i> Km Slab</label>
          <div class="select-wrap">
            <select id="paydKmSlabSelect">
              <option value="2500" <?= ($paydKmSlabValue === 2500) ? 'selected' : '' ?>>2,500 km</option>
              <option value="5000" <?= ($paydKmSlabValue === 5000 || $paydKmSlabValue === null) ? 'selected' : '' ?>>5,000 km</option>
              <option value="7500" <?= ($paydKmSlabValue === 7500) ? 'selected' : '' ?>>7,500 km</option>
              <option value="10000" <?= ($paydKmSlabValue === 10000) ? 'selected' : '' ?>>10,000 km</option>
              <option value="15000" <?= ($paydKmSlabValue === 15000) ? 'selected' : '' ?>>15,000 km</option>
              <option value="custom" <?= $paydKmSlabIsCustom ? 'selected' : '' ?>>Custom</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
          <input type="number" step="1" min="0" id="paydKmSlabCustomInput"
                 placeholder="e.g. 6000" style="margin-top:8px;"
                 <?= $paydKmSlabIsCustom ? '' : 'hidden' ?>
                 value="<?= $paydKmSlabIsCustom ? (int) $paydKmSlabValue : '' ?>">
          <input type="hidden" name="payd_km_slab" id="paydKmSlabHidden"
                 value="<?= $paydKmSlabValue !== null ? (int) $paydKmSlabValue : 5000 ?>">
        </div>

        <div class="form-group payd-only" id="paydRateGroup" hidden>
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Rate Per Km (₹)</label>
          <div class="input-wrap">
            <input type="number" step="0.01" min="0" name="payd_rate_per_km" id="paydRateInput"
                   placeholder="e.g. 1.20"
                   value="<?= safeFloat($vehicle['payd_rate_per_km']) ?>">
          </div>
        </div>


        <!-- for the new vehicle  -->

                <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> PUC Cost (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="puc_cost"
                   placeholder="e.g. 150"
                   value="<?= safeMoney($vehicle['puc_cost']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar label-icon"></i> PUC Issue Date</label>
          <div class="input-wrap">
            <input type="date" name="puc_issue_date"
                   value="<?= val(safeDate($vehicle['puc_issue_date'])) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-leaf label-icon"></i> PUC Expiry Date</label>
          <div class="input-wrap">
            <input type="date" name="pollution_expiry"
                   value="<?= val(safeDate($vehicle['pollution_expiry'])) ?>">
          </div>
        </div>

        <!-- <div class="form-group">
          <label><i class="fa-solid fa-leaf label-icon"></i> PUC Expiry Date</label>
          <div class="input-wrap">
            <input type="date" name="pollution_expiry"
                   value="<?= val(safeDate($vehicle['pollution_expiry'])) ?>">
          </div>
        </div> -->

        <div class="form-group">
          <label><i class="fa-solid fa-receipt label-icon"></i> Road Tax (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="road_tax"
                   placeholder="e.g. 1200"
                   value="<?= safeMoney($vehicle['road_tax']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-receipt label-icon"></i> Road Tax Type</label>
          <div class="select-wrap">
            <select name="road_tax_type" id="roadTaxTypeId">
              <option value="one_time" <?= ($vehicle['road_tax_type'] === 'one_time' || !$vehicle['road_tax_type']) ? 'selected' : '' ?>>One-Time (Lifetime)</option>
              <option value="annual" <?= ($vehicle['road_tax_type'] === 'annual') ? 'selected' : '' ?>>Annual</option>
              <option value="quarterly" <?= ($vehicle['road_tax_type'] === 'quarterly') ? 'selected' : '' ?>>Quarterly</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-file-contract label-icon"></i> Warranty Cost (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="warranty_cost"
                   placeholder="e.g. 0"
                   value="<?= safeMoney($vehicle['warranty_cost']) ?>">
          </div>
        </div>

        <!-- EMI / Financing -->
        <div class="form-group">
          <label class="checkbox-label">
            <input type="checkbox" name="is_financed" id="isFinancedCheckbox" value="1"
                   <?= ((int)($vehicle['is_financed'] ?? 0) === 1) ? 'checked' : '' ?>>
            <span>This vehicle has an ongoing EMI / loan</span>
          </label>
        </div>

        <div class="form-group financing-only" id="emiAmountGroup" hidden>
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Monthly EMI (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="emi_amount" id="emiAmountInput"
                   placeholder="e.g. 3500"
                   value="<?= safeMoney($vehicle['emi_amount']) ?>">
          </div>
        </div>

        

              <div class="form-group financing-only" id="emiMonthsGroup" hidden>
          <label><i class="fa-solid fa-calendar-days label-icon"></i> Months Remaining</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="emi_months_remaining" id="emiMonthsInput"
                   placeholder="e.g. 24"
                   value="<?= safeFloat($vehicle['emi_months_remaining']) ?>">
          </div>
        </div>

        <div class="form-group financing-only" id="downPaymentGroup" hidden>
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Down Payment (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="down_payment" id="downPaymentInput"
                   placeholder="e.g. 25000"
                   value="<?= safeMoney($vehicle['down_payment']) ?>">
          </div>
        </div>

        <div class="form-group financing-only" id="loanPrincipalGroup" hidden>
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Loan Amount (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="loan_principal" id="loanPrincipalInput"
                   placeholder="e.g. 60000"
                   value="<?= safeMoney($vehicle['loan_principal']) ?>">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> The amount actually financed — check your loan sanction letter, this is usually not just ex-showroom price minus down payment.</p>
        </div>

        <div class="form-group financing-only" id="interestRateGroup" hidden>
          <label><i class="fa-solid fa-percent label-icon"></i> Interest Rate (% p.a.)</label>
          <div class="input-wrap">
            <input type="number" step="0.01" min="0" name="interest_rate" id="interestRateInput"
                   placeholder="e.g. 10.5"
                   value="<?= safeFloat($vehicle['interest_rate']) ?>">
          </div>
        </div>

        <div class="form-group financing-only" id="loanStartDateGroup" hidden>
          <label><i class="fa-regular fa-calendar label-icon"></i> Loan Start Date</label>
          <div class="input-wrap">
            <input type="date" name="loan_start_date" id="loanStartDateInput"
                   max="<?= date('Y-m-d') ?>"
                   value="<?= val(safeDate($vehicle['loan_start_date'])) ?>">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> If you enter this and Loan Tenure below, we'll calculate months remaining automatically instead of you having to update it manually.</p>
        </div>

        <div class="form-group financing-only" id="loanTenureGroup" hidden>
          <label><i class="fa-solid fa-calendar-days label-icon"></i> Loan Tenure (months)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="1" name="loan_tenure_months" id="loanTenureInput"
                   placeholder="e.g. 36"
                   value="<?= safeFloat($vehicle['loan_tenure_months']) ?>">
          </div>
          <p class="hint" id="interestPreviewText" hidden>
            <i class="fa-solid fa-circle-info"></i>
            <span id="interestPreviewValue"></span>
          </p>
        </div>

      </div>






      <div class="helper-note">
        <i class="fa-solid fa-circle-info"></i>
        Engine number, service dates, and vehicle photo can be updated from the Vehicle Log.
      </div>
    </div>

    <!-- ─── ACTION BAR ─── -->
    <div class="action-bar">
      <a href="vehicle-log.php" class="ghost-btn"><i class="fa-solid fa-xmark"></i> Cancel</a>
      <button type="submit" class="primary-btn">
        <span class="btn-text">Save Changes</span>
        <span class="btn-icon"><i class="fa-solid fa-check"></i></span>
      </button>
    </div>

  </form>

</main>

<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>

<script src="js/edit-vehicle.js?v=<?= filemtime(__DIR__ . '/js/edit-vehicle.js') ?>"></script>
<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/logout-script.js?v=<?= filemtime(__DIR__ . '/js/logout-script.js') ?>"></script>

</body>
</html>