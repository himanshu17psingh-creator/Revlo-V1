<?php
/* ═══════════════════════════════════════════════════════════
   
   Vehicle Type and Fuel Type dropdowns are still built LIVE
   from the `vehicle_types` and `fuel_types` lookup tables —
   never hardcoded.

   user_id comes ONLY from the session, never a hidden field.
   ═══════════════════════════════════════════════════════════ */
session_start();

require_once __DIR__ . '/../../db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];


// for the fleet part--10
// Customer segment selected during onboarding.
$allowedCustomerSegments = ['personal', 'commercial'];

if (isset($_GET['segment'])) {
    $requestedSegment = strtolower(trim($_GET['segment']));

    if (in_array($requestedSegment, $allowedCustomerSegments, true)) {
        $_SESSION['customer_segment'] = $requestedSegment;
    }
}

$currentCustomerSegment = $_SESSION['customer_segment'] ?? 'personal';


// end bar 

$hasActiveVehicle = isset($_SESSION['active_vehicle_id']) && (int) $_SESSION['active_vehicle_id'] > 0;

/* ---------- LOOKUP DATA (live from DB) ---------- */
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

// Find the electric fuel_type_id so JS can toggle EV-only fields
// without hardcoding the id anywhere in the page.

$electricFuelTypeId = null;
foreach ($fuelTypes as $f) {
    if ($f['code'] === 'electric') {
        $electricFuelTypeId = (int) $f['id'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />
  <title>Add Vehicle | Revlo</title>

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
      <span class="active">New Vehicle</span>
    </div>

    <div class="page-header-right">

      <?php if ($hasActiveVehicle): ?>
      <a href="edit-vehicle.php?vehicle_id=<?= (int) $_SESSION['active_vehicle_id'] ?>" class="ghost-btn">
        <i class="fa-solid fa-pen-to-square"></i> Edit Vehicle
      </a>
      <?php endif; ?>

      <div class="time-badge">
        <i class="fa-regular fa-clock"></i>
        &nbsp;Less than a minute
      </div>

    </div>
</div>

  <form id="addVehicleForm" method="post" onsubmit="return false">

    <!-- Pass the EV fuel_type_id to JS without hardcoding it client-side -->

    <input type="hidden" id="electricFuelTypeId" value="<?php echo (int) $electricFuelTypeId; ?>">

    <!-- ─── HERO ─── -->

    <div class="hero-card">
      <div class="hero-inner">
        <div class="hero-icon"><i class="fa-solid fa-car-side"></i></div>
        <div class="hero-text">
          <h1>
          <?= $currentCustomerSegment === 'commercial'
            ? 'Add Your Commercial Vehicle'
            : 'Add Your Personal Vehicle'
          ?>
         </h1>
          <!-- <h1>Add a Vehicle</h1> -->
          <p>The basics take under a minute. A few extra numbers below turn this into a real cost &amp; mileage dashboard instead of a logbook — fill in what you have now, add the rest anytime from the Vehicle Log.</p>
        </div>
        <div class="hero-steps">
          <div class="step active"><span class="step-num">1</span><span>Required</span></div>
          <div class="step-line"></div>
          <div class="step"><span class="step-num">2</span><span>Cost &amp; Insurance</span></div>
          <div class="step-line"></div>
          <div class="step"><span class="step-num">3</span><span>Done</span></div>
        </div>
      </div>
      <div class="hero-illustration"><i class="fa-solid fa-car"></i></div>
    </div>

    <!-- ═══════════════════ REQUIRED ═══════════════════ -->
    <div class="form-section">
      <div class="section-header">
        <div class="section-badge required-badge">Required</div>
        <h3 class="section-title">Vehicle Information</h3>
        <p class="section-sub">Core details needed to register your vehicle</p>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label><i class="fa-solid fa-tag label-icon"></i> Vehicle Type <span class="required-star">*</span></label>
          <div class="select-wrap">
            <select name="vehicle_type_id" id="vehicleTypeId" required>
              <option value="" disabled selected>Select vehicle type</option>
              <?php if ($personalTypes): ?>
                <optgroup label="Personal">
                  <?php foreach ($personalTypes as $vtype): ?>
                    <option value="<?php echo (int) $vtype['id']; ?>" data-category="personal"><?php echo htmlspecialchars($vtype['display_name']); ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
              <?php if ($commercialTypes): ?>
                <optgroup label="Commercial">
                  <?php foreach ($commercialTypes as $vtype): ?>
                    <option value="<?php echo (int) $vtype['id']; ?>" data-category="commercial"><?php echo htmlspecialchars($vtype['display_name']); ?></option>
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
            <input type="text" name="vehicle_name" placeholder="e.g. Honda Activa 6G" data-required maxlength="100">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-id-badge label-icon"></i> Registration Number <span class="required-star">*</span></label>
          <div class="input-wrap">
            <input type="text" name="registration_number" placeholder="e.g. MH12AB1234" data-required maxlength="50">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-gas-pump label-icon"></i> Fuel Type <span class="required-star">*</span></label>
          <div class="select-wrap">
            <select name="fuel_type_id" id="fuelTypeId" required>
              <option value="" disabled selected>Select fuel type</option>
              <?php foreach ($fuelTypes as $f): ?>
                <option value="<?php echo (int) $f['id']; ?>"><?php echo htmlspecialchars($f['display_name']); ?></option>
              <?php endforeach; ?>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar label-icon"></i> Purchase Date</label>
          <div class="input-wrap">
            <input type="date" name="purchase_date" max="<?php echo date('Y-m-d'); ?>">
          </div>
        </div>

      </div>
    </div>

    <!-- for the status of the vehicle  -->
     <!-- ═══════════════════ HOW IS IT USED ═══════════════════
         Paste this block right AFTER the "Vehicle Information" form-section
         (before the "Fuel & Mileage" section). -->
    <div class="form-section" id="usageSection">
      <div class="section-header">
        <div class="section-badge required-badge">Required</div>
        <h3 class="section-title">How is this vehicle used?</h3>
        <p class="section-sub">Revlo shows different things for a vehicle you drive and one that earns for you. You can change this later from Garage.</p>
      </div>

      <div class="usage-options" role="radiogroup" aria-label="How is this vehicle used?">

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="self" required>
          <span class="usage-card-body">
            <i class="fa-solid fa-car usage-icon" aria-hidden="true"></i>
            <strong>I drive it myself</strong>
            <small>Personal use, or you drive it for work</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="driver">
          <span class="usage-card-body">
            <i class="fa-solid fa-user-tie usage-icon" aria-hidden="true"></i>
            <strong>Driver assigned</strong>
            <small>Someone drives it for you</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="rented_out">
          <span class="usage-card-body">
            <i class="fa-solid fa-key usage-icon" aria-hidden="true"></i>
            <strong>On rent</strong>
            <small>Given to someone for a rent</small>
          </span>
        </label>

        <label class="usage-card">
          <input type="radio" name="usage_mode" value="contract">
          <span class="usage-card-body">
            <i class="fa-solid fa-building usage-icon" aria-hidden="true"></i>
            <strong>Contract to a company</strong>
            <small>Runs for a company on a contract</small>
          </span>
        </label>
      </div>

      <!-- Shown for driver / rent / contract. Every field is optional:
           the owner can finish registering now and fill the rest later. -->
      <div class="form-grid usage-details" id="usageDetails" hidden>

        <div class="form-group">
          <label><i class="fa-solid fa-user label-icon"></i> <span id="usagePartyLabel">Name</span></label>
          <div class="input-wrap">
            <input type="text" name="party_name" id="usagePartyName" maxlength="100">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-phone label-icon"></i> <span id="usagePhoneLabel">Phone</span></label>
          <div class="input-wrap">
            <input type="tel" name="party_phone" inputmode="tel" maxlength="15" placeholder="10-digit mobile number">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> Only add contact details you have their permission to store.</p>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="usageBasisLabel">Pay type</span></label>
          <div class="select-wrap">
            <select name="pay_basis" id="usagePayBasis"></select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="usageAmountLabel">Amount (₹)</span></label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="pay_amount" id="usagePayAmount" placeholder="e.g. 15000">
          </div>
        </div>

        <div class="form-group usage-rent-only" hidden>
          <label><i class="fa-solid fa-piggy-bank label-icon"></i> Deposit (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="deposit_amount" placeholder="e.g. 10000">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar label-icon"></i> Start Date</label>
          <div class="input-wrap">
            <input type="date" name="assignment_start_date">
          </div>
        </div>

        <div class="form-group usage-end-only" hidden>
          <label><i class="fa-regular fa-calendar-check label-icon"></i> <span id="usageEndLabel">End Date</span></label>
          <div class="input-wrap">
            <input type="date" name="assignment_end_date">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-gas-pump label-icon"></i> Who pays for fuel?</label>
          <div class="select-wrap">
            <select name="fuel_paid_by">
              <option value="">Not sure yet</option>
              <option value="owner">I do (owner)</option>
              <option value="other">The driver / renter / company</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════════════ FUEL / BATTERY (label swaps for EV) ═══════════════ -->

    <div class="form-section">
      <div class="section-header">
        <div class="section-badge optional-badge">Strongly Recommended</div>
        <h3 class="section-title" id="fuelSectionTitle">Fuel &amp; Mileage</h3>
        <p class="section-sub" id="fuelSectionSub">Unlocks tank-range tracking and "vs. claimed mileage" insight on your dashboard</p>
      </div>

      <div class="form-grid">

        <!-- Tank capacity (fuel) / Battery capacity (EV) -->


        <div class="form-group">
         <label><i class="fa-solid fa-gauge label-icon"></i> <span id="tankLabel">Tank Capacity (Litres)</span></label>
          <div class="input-wrap">
          <input type="number" step="0.1" min="0" name="tank_capacity" id="tankCapacityInput" placeholder="e.g. 8.5">
        </div>
           <p class="hint" id="tankCapacityHint">
           <i class="fa-solid fa-circle-info"></i> Check your RC book or search "[vehicle name] tank capacity" — this is what makes Full/Half tank fills improve your mileage accuracy.
           </p>
        </div>

        

        <!-- Manufacturer claimed mileage (fuel) / claimed range per kWh (EV) -->

        <div class="form-group">
          <label><i class="fa-solid fa-chart-line label-icon"></i> <span id="mileageLabel">Manufacturer Claimed Mileage (km/l)</span></label>
          <div class="input-wrap">
            <input type="number" step="0.1" min="0" name="company_mileage" id="companyMileageInput" placeholder="e.g. 50">
          </div>
        </div>

        <!-- EV-only fields, hidden unless Fuel Type = Electric -->

        <div class="form-group ev-only" id="chargeRateGroup" hidden>
          <label><i class="fa-solid fa-bolt label-icon"></i> Charging Cost</label>
          <div class="input-wrap">
            <input type="number" step="0.01" min="0" name="charge_rate" id="chargeRateInput" placeholder="e.g. 8.00">
          </div>
        </div>

        <div class="form-group ev-only" id="chargeModeGroup" hidden>
          <label><i class="fa-solid fa-plug-circle-bolt label-icon"></i> Charging Cost Basis</label>
          <div class="select-wrap">
            <select name="charge_mode" id="chargeModeInput">
              <option value="per_kwh">Per kWh</option>
              <option value="per_km">Per km</option>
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
        <p class="section-sub">The ex-showroom price is what makes your true cost-per-km (fuel + depreciation) accurate — without it, your dashboard only ever sees running cost, never the bigger picture.</p>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Ex-Showroom Price (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="ex_showroom_price" placeholder="e.g. 85000">
          </div>
        </div>

        <!-- Insurance Type — drives the label swap on Insurance Cost
             and reveals the PAYD-only block below. Same pattern as
             Fuel Type driving applyFuelTypeUI(). -->

        <div class="form-group">
          <label><i class="fa-solid fa-shield-heart label-icon"></i> Insurance Type</label>
          <div class="select-wrap">
            <select name="insurance_type" id="insuranceTypeId">
              <option value="comprehensive" selected>Comprehensive</option>
              <option value="third_party">Third-Party</option>
              <option value="payd">Pay As You Drive (PAYD)</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-shield-halved label-icon"></i> Insurance Provider</label>
          <div class="input-wrap">
            <input type="text" name="insurance_provider" placeholder="e.g. ICICI Lombard" maxlength="100">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-file-shield label-icon"></i> Policy Number</label>
          <div class="input-wrap">
            <input type="text" name="policy_number" placeholder="e.g. POL123456789" maxlength="100">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-regular fa-calendar-check label-icon"></i> Insurance Valid Till</label>
          <div class="input-wrap">
            <input type="date" name="insurance_valid_till">
          </div>
        </div>

        <div class="form-group">
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> <span id="insuranceCostLabel">Insurance Cost (₹/year)</span></label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="insurance_cost" id="insuranceCostInput" placeholder="e.g. 4500">
          </div>
        </div>

        <!-- PAYD-only fields, hidden unless Insurance Type = PAYD -->

        <div class="form-group payd-only" id="paydStartDateGroup" hidden>
          <label><i class="fa-regular fa-calendar label-icon"></i> Policy Start Date</label>
          <div class="input-wrap">
            <input type="date" name="insurance_policy_start_date" id="paydStartDateInput">
          </div>
          <p class="hint"><i class="fa-solid fa-circle-info"></i> The date your current PAYD policy year began — this is what lets us track km against your slab correctly.</p>
        </div>

        <div class="form-group payd-only" id="paydKmSlabGroup" hidden>
          <label><i class="fa-solid fa-gauge-high label-icon"></i> Km Slab</label>
          <div class="select-wrap">
            <select id="paydKmSlabSelect">
              <option value="2500">2,500 km</option>
              <option value="5000" selected>5,000 km</option>
              <option value="7500">7,500 km</option>
              <option value="10000">10,000 km</option>
              <option value="15000">15,000 km</option>
              <option value="custom">Custom</option>
            </select>
            <i class="fa-solid fa-chevron-down select-arrow"></i>
          </div>
          <input type="number" step="1" min="0" id="paydKmSlabCustomInput" placeholder="e.g. 6000" hidden style="margin-top:8px;">
          <input type="hidden" name="payd_km_slab" id="paydKmSlabHidden" value="5000">
        </div>

        <div class="form-group payd-only" id="paydRateGroup" hidden>
          <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Rate Per Km (₹)</label>
          <div class="input-wrap">
            <input type="number" step="0.01" min="0" name="payd_rate_per_km" id="paydRateInput" placeholder="e.g. 1.20">
          </div>
        </div>

        
        <div class="form-group">
  <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> PUC Cost (₹)</label>
  <div class="input-wrap">
    <input type="number" step="1" min="0" name="puc_cost" placeholder="e.g. 150">
  </div>
</div>

<div class="form-group">
  <label><i class="fa-regular fa-calendar label-icon"></i> PUC Issue Date</label>
  <div class="input-wrap">
    <input type="date" name="puc_issue_date">
  </div>
</div>

<div class="form-group">
  <label><i class="fa-solid fa-leaf label-icon"></i> PUC Expiry Date</label>
  <div class="input-wrap">
    <input type="date" name="pollution_expiry">
  </div>
</div>

        <div class="form-group">
          <label><i class="fa-solid fa-receipt label-icon"></i> Road Tax (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="road_tax" placeholder="e.g. 1200">
          </div>
        </div>

        <!-- for the rood tax real mkt based -->

        <div class="form-group">
  <label><i class="fa-solid fa-receipt label-icon"></i> Road Tax Type</label>
  <div class="select-wrap">
    <select name="road_tax_type" id="roadTaxTypeId">
      <option value="one_time" selected>One-Time (Lifetime)</option>
      <option value="annual">Annual</option>
      <option value="quarterly">Quarterly</option>
    </select>
    <i class="fa-solid fa-chevron-down select-arrow"></i>
  </div>
</div>

        <!-- /////// -->

        <div class="form-group">
          <label><i class="fa-solid fa-file-contract label-icon"></i> Warranty Cost (₹)</label>
          <div class="input-wrap">
            <input type="number" step="1" min="0" name="warranty_cost" placeholder="e.g. 0">
          </div>
        </div>

       <!--emi block   -->

       <div class="form-group">
  <label class="checkbox-label">
    <input type="checkbox" name="is_financed" id="isFinancedCheckbox" value="1">
    <span>This vehicle has an ongoing EMI / loan</span>
  </label>
  <p class="hint" style="margin-top:6px;">
    <i class="fa-solid fa-circle-info"></i> EMI amount is enough to get started — the rest sharpens your true cost of ownership number, including interest.
  </p>
</div>

<div class="form-group financing-only" id="emiAmountGroup" hidden>
  <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Monthly EMI (₹)</label>
  <div class="input-wrap">
    <input type="number" step="1" min="0" name="emi_amount" id="emiAmountInput" placeholder="e.g. 3500">
  </div>
</div>

<div class="form-group financing-only" id="emiMonthsGroup" hidden>
  <label><i class="fa-solid fa-calendar-days label-icon"></i> Months Remaining</label>
  <div class="input-wrap">
    <input type="number" step="1" min="0" name="emi_months_remaining" id="emiMonthsInput" placeholder="e.g. 24">
  </div>
</div>


<!-- for the loan details adding more input fiels in the same form  -->

<div class="form-group financing-only" id="downPaymentGroup" hidden>
  <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Down Payment (₹)</label>
  <div class="input-wrap">
    <input type="number" step="1" min="0" name="down_payment" id="downPaymentInput" placeholder="e.g. 25000">
  </div>
</div>

<div class="form-group financing-only" id="loanPrincipalGroup" hidden>
  <label><i class="fa-solid fa-indian-rupee-sign label-icon"></i> Loan Amount (₹)</label>
  <div class="input-wrap">
    <input type="number" step="1" min="0" name="loan_principal" id="loanPrincipalInput" placeholder="e.g. 60000">
  </div>
  <p class="hint"><i class="fa-solid fa-circle-info"></i> The amount actually financed — check your loan sanction letter, this is usually not just ex-showroom price minus down payment.</p>
</div>

<div class="form-group financing-only" id="interestRateGroup" hidden>
  <label><i class="fa-solid fa-percent label-icon"></i> Interest Rate (% p.a.)</label>
  <div class="input-wrap">
    <input type="number" step="0.01" min="0" name="interest_rate" id="interestRateInput" placeholder="e.g. 10.5">
  </div>
</div>

<div class="form-group financing-only" id="loanStartDateGroup" hidden>
  <label><i class="fa-regular fa-calendar label-icon"></i> Loan Start Date</label>
  <div class="input-wrap">
    <input type="date" name="loan_start_date" id="loanStartDateInput" max="<?php echo date('Y-m-d'); ?>">
  </div>
  <p class="hint"><i class="fa-solid fa-circle-info"></i> If you enter this and Loan Tenure below, we'll calculate months remaining automatically instead of you having to update it manually.</p>
</div>

<div class="form-group financing-only" id="loanTenureGroup" hidden>
  <label><i class="fa-solid fa-calendar-days label-icon"></i> Loan Tenure (months)</label>
  <div class="input-wrap">
    <input type="number" step="1" min="1" name="loan_tenure_months" id="loanTenureInput" placeholder="e.g. 36">
  </div>
  <p class="hint" id="interestPreviewText" hidden>
    <i class="fa-solid fa-circle-info"></i>
    <span id="interestPreviewValue"></span>
  </p>
</div>

      </div>
      <div class="helper-note">
        <i class="fa-solid fa-circle-info"></i>
        Engine number, service dates, and a vehicle photo can all be added later from the Vehicle Log.
      </div>
    </div>
    <!-- ─── ACTION BAR ─── -->
    <div class="action-bar">
      <a href="vehicle-log.php" class="ghost-btn"><i class="fa-solid fa-xmark"></i> Cancel</a>
      <button type="submit" class="primary-btn">
        <span class="btn-text">Finish &amp; Go to Dashboard</span>
        <span class="btn-icon"><i class="fa-solid fa-arrow-right"></i></span>
      </button>
    </div>
  </form>
</main>
<script src="js/add-vehicle.js?v=<?= filemtime(__DIR__ . '/js/add-vehicle.js') ?>"></script>
<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/logout-script.js?v=<?= filemtime(__DIR__ . '/js/logout-script.js') ?>"></script>
</body>
</html>