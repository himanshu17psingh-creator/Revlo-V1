<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/add-vehicle.php  (FINAL — PRODUCTION, v3)
   v: 2026-06-21-add-vehicle-v3 (+ usage_mode, 2026-10-22)

   CHANGE: usage_mode (self / driver / rented_out / contract).
   Saved in vehicles.usage_mode; driver/rent/contract details go to
   vehicle_assignments in the same transaction.

   CHANGE FROM v2:
   Added Pay-As-You-Drive (PAYD) insurance support.
   New columns: insurance_type, insurance_policy_start_date,
   payd_km_slab, payd_rate_per_km. Same "null out fields that
   don't apply" pattern already used for charge_rate/EV — if
   insurance_type isn't 'payd', the three PAYD-only fields are
   forced to NULL regardless of what was POSTed, so a stale
   value left over from switching insurance type in the UI can
   never get saved.

   CHANGE FROM v1 -> v2 (unchanged, kept for history):
   Removed entirely: image upload handling, engine_number,
   last_service_date, next_service_date. These columns still
   exist on `vehicles` and all default to NULL on their own
   (image_path/engine_number/last_service_date/next_service_date
   have no NOT NULL constraint), so they're simply left out of
   the INSERT below — no need to pass NULL explicitly. They can
   still be filled in later from Vehicle Log / Service Form,
   which write to these same columns independently of this file.

   LEGACY ENUM COMPATIBILITY (unchanged from v1)
   ---------------------------------------------------------
   `vehicles.vehicle_type` / `vehicles.fuel_type` are legacy
   ENUM columns, NOT NULL, no default — separate from the real
   vehicle_type_id / fuel_type_id FK columns this form actually
   collects. Because the legacy columns are NOT NULL, we still
   have to supply SOME value for them on every insert or the
   query fails on a strict-mode MySQL server. legacyVehicleTypeEnum()
   and legacyFuelTypeEnum() do that mapping. cng/hybrid have no
   real legacy equivalent, so they fall back to 'petrol' — this
   is ONLY for the dead legacy column; all real logic elsewhere
   in the app must keep reading fuel_type_id, never this value.
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0); // never leak PHP errors as broken JSON in production
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/../../../db_connect.php";

require_once __DIR__ . "/helpers/subscription-check.php";

/* ---------- HELPER ---------- */
function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

/* ---------- DB CHECK ---------- */
if (!$conn) {
    jsonResponse(false, "Database connection failed");
}

/* ---------- AUTH ----------
   user_id comes ONLY from the session — never trust a POSTed
   hidden field for identity; it can be edited in devtools.
*/

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, "Unauthorized — please log in again");
}

$userId = (int) $_SESSION['user_id'];

/* ---------- CSRF VALIDATION ---------- */

$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($submittedToken) ||
    $sessionToken === '' ||
    $submittedToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    jsonResponse(false, "Invalid security token. Please refresh and try again.");
}

/* ---------- ACTIVE WORKSPACE ---------- */

$workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
$workspaceId = (int) ($_SESSION['active_workspace_id'] ?? $userId);

/* Individual Workspace validation */
if ($workspaceType === 'individual') {

    if ($workspaceId !== $userId) {
        jsonResponse(false, "Invalid Individual Workspace.");
    }

/* Organisation Workspace validation */
} elseif ($workspaceType === 'organisation') {

    $orgStmt = $conn->prepare("
        SELECT id
        FROM fleet_organizations
        WHERE id = ?
          AND created_by_user_id = ?
          AND status = 'active'
        LIMIT 1
    ");

    if (!$orgStmt) {
        jsonResponse(false, "Unable to verify Organisation Workspace.");
    }

    $orgStmt->bind_param("ii", $workspaceId, $userId);
    $orgStmt->execute();

    $orgExists = $orgStmt->get_result()->num_rows > 0;
    $orgStmt->close();

    if (!$orgExists) {
        jsonResponse(false, "You are not authorised to use this Organisation Workspace.");
    }

} else {
    jsonResponse(false, "Invalid workspace selection.");
}
// if (!isset($_SESSION['user_id'])) {
//     jsonResponse(false, "Unauthorized — please log in again");
// }
// $userId = (int) $_SESSION['user_id'];

/* ---------- REQUIRED FIELDS ---------- */
$required = ['vehicle_type_id', 'fuel_type_id', 'vehicle_name', 'registration_number'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        jsonResponse(false, "Missing required field: $field");
    }
}

$vehicleTypeId = (int) $_POST['vehicle_type_id'];
$fuelTypeId    = (int) $_POST['fuel_type_id'];
$vehicleName   = trim($_POST['vehicle_name']);
$regNo         = strtoupper(trim($_POST['registration_number']));

if ($vehicleName === '' || $regNo === '') {
    jsonResponse(false, "Vehicle name and registration number cannot be blank");
}

/* ---------- FOREIGN KEY VALIDATION (also fetches code for legacy mapping) ---------- */
$vtStmt = $conn->prepare("SELECT code FROM vehicle_types WHERE id = ?");
$vtStmt->bind_param("i", $vehicleTypeId);
$vtStmt->execute();
$vtResult = $vtStmt->get_result();
if ($vtResult->num_rows === 0) {
    jsonResponse(false, "Invalid vehicle type");
}
$vehicleTypeCode = $vtResult->fetch_assoc()['code'];

$ftStmt = $conn->prepare("SELECT code FROM fuel_types WHERE id = ?");
$ftStmt->bind_param("i", $fuelTypeId);
$ftStmt->execute();
$ftResult = $ftStmt->get_result();
if ($ftResult->num_rows === 0) {
    jsonResponse(false, "Invalid fuel type");
}
$fuelTypeCode = $ftResult->fetch_assoc()['code'];

/* ---------- DUPLICATE REGISTRATION CHECK (per user) ---------- */
$dupStmt = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? AND reg_no = ?");
$dupStmt->bind_param("is", $userId, $regNo);
$dupStmt->execute();
if ($dupStmt->get_result()->num_rows > 0) {
    jsonResponse(false, "You've already added a vehicle with this registration number");
}

/* ---------- LEGACY ENUM MAPPING ---------- */
function legacyVehicleTypeEnum(string $code): string {
    return match ($code) {
        'bike', 'bike_commercial'   => '2_wheeler',
        'car', 'suv', 'van', 'car_commercial', 'suv_commercial' => '4_wheeler',
        'pickup', 'light_truck', 'heavy_truck',
        'mini_truck'                => 'truck',
        'bus', 'tempo_traveller'    => 'bus',
        'three_wheeler_goods', 'auto_rickshaw' => '3_wheeler',
        default                     => '4_wheeler',
    };
}

function legacyFuelTypeEnum(string $code): string {
    return match ($code) {
        'petrol', 'cng', 'hybrid' => 'petrol', 
        'diesel'                  => 'diesel',
        'electric'                => 'electric',
        default                   => 'petrol',
    };
}

$legacyVehicleType = legacyVehicleTypeEnum($vehicleTypeCode);
$legacyFuelType    = legacyFuelTypeEnum($fuelTypeCode);
$isElectric        = ($fuelTypeCode === 'electric');

$capacityUnit = match ($fuelTypeCode) {
    'electric' => 'kwh',
    'cng'      => 'kg',
    default    => 'liter',
};

/* ---------- HELPERS ----------
   Blank string / "0000-00-00" → NULL. The literal zero-date
   has caused real date-math bugs on this project before
   (treated as "expired since year 0"), so it never gets stored.
*/
function nullableDate($value) {
    if ($value === null) return null;
    $value = trim($value);
    if ($value === '' || $value === '0000-00-00') return null;
    return $value;
}
function nullableString($value) {
    if ($value === null) return null;
    $value = trim($value);
    return $value === '' ? null : $value;
}
function nullableFloat($value) {
    if ($value === null) return null;
    $value = trim((string) $value);
    if ($value === '') return null;
    if (!is_numeric($value)) return null;
    return (float) $value;
}
function nullableInt($value) {
    if ($value === null) return null;
    $value = trim((string) $value);
    if ($value === '') return null;
    if (!is_numeric($value)) return null;
    return (int) $value;
}

/* ---------- DATES -for tco addition---------- */

$purchaseDate       = nullableDate($_POST['purchase_date']        ?? null);
$insuranceValidTill = nullableDate($_POST['insurance_valid_till']  ?? null);
$pollutionExpiry    = nullableDate($_POST['pollution_expiry']      ?? null);
$pucIssueDate       = nullableDate($_POST['puc_issue_date']        ?? null);

if ($insuranceValidTill && $purchaseDate && $insuranceValidTill < $purchaseDate) {
    jsonResponse(false, "Insurance valid-till date can't be before the purchase date");
}

/* ---------- TEXT ---------- */
$insuranceProvider = nullableString($_POST['insurance_provider'] ?? null);
$policyNumber      = nullableString($_POST['policy_number']      ?? null);

/* ---------- MONEY / NUMERIC (default 0.00 to match column defaults) ---------- */

$exShowroomPrice = nullableFloat($_POST['ex_showroom_price'] ?? null) ?? 0.00;
$insuranceCost   = nullableFloat($_POST['insurance_cost']    ?? null) ?? 0.00;
$roadTax         = nullableFloat($_POST['road_tax']          ?? null) ?? 0.00;
$warrantyCost    = nullableFloat($_POST['warranty_cost']     ?? null) ?? 0.00;

$pucCost         = nullableFloat($_POST['puc_cost']          ?? null) ?? 0.00;

foreach (['ex_showroom_price' => $exShowroomPrice, 'insurance_cost' => $insuranceCost,
          'road_tax' => $roadTax, 'warranty_cost' => $warrantyCost, 'puc_cost' => $pucCost] as $label => $val) {
    if ($val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}


$tankCapacity   = nullableFloat($_POST['tank_capacity']   ?? null);
$companyMileage = nullableFloat($_POST['company_mileage'] ?? null);

// Defaults for non-EVs
$chargeRate = null;
$chargeMode = 'per_km';

if ($isElectric) {
    $chargeRate = nullableFloat($_POST['charge_rate'] ?? null);
    $chargeMode = in_array($_POST['charge_mode'] ?? '', ['per_km', 'per_kwh'], true)
        ? $_POST['charge_mode']
        : 'per_kwh';

    // EV-only range checks 

    if ($tankCapacity !== null && ($tankCapacity <= 0 || $tankCapacity > 1000)) {
    jsonResponse(false, "Battery capacity looks wrong. Enter it in kWh.");
}
if ($companyMileage !== null && ($companyMileage <= 0 || $companyMileage > 100)) {
    jsonResponse(false, "Claimed efficiency should be km per kWh (claimed range ÷ battery size).");
}
    
    if ($chargeRate !== null) {
        $max = ($chargeMode === 'per_kwh') ? 50 : 10;
        if ($chargeRate > $max) {
            jsonResponse(false, "Charging cost looks too high for " . ($chargeMode === 'per_kwh' ? '₹/kWh' : '₹/km'));
        }
    }
}

foreach (['tank_capacity' => $tankCapacity, 'company_mileage' => $companyMileage,
          'charge_rate' => $chargeRate] as $label => $val) {
    if ($val !== null && $val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}


/* ---------- INSURANCE TYPE / PAYD FIELDS ----------
   insurance_type falls back to 'comprehensive' if missing or
   invalid — same forgiving pattern as charge_mode above, since
   an invalid ENUM value here would otherwise fail the insert
   on a strict-mode server rather than degrading gracefully.

   insurance_policy_start_date / payd_km_slab / payd_rate_per_km
   are ONLY meaningful for PAYD policies. Exactly like charge_rate
   for non-EVs, they're forced to NULL whenever insurance_type
   isn't 'payd', so switching insurance type in the UI can never
   leave a stale PAYD value sitting in the DB for a Comprehensive
   or Third-Party policy.
*/
$insuranceType = in_array($_POST['insurance_type'] ?? '', ['comprehensive', 'third_party', 'payd'], true)
    ? $_POST['insurance_type']
    : 'comprehensive';

$isPayd = ($insuranceType === 'payd');

if ($isPayd) {
    $insurancePolicyStartDate = nullableDate($_POST['insurance_policy_start_date'] ?? null);
    $paydKmSlab               = nullableInt($_POST['payd_km_slab']               ?? null);
    $paydRatePerKm            = nullableFloat($_POST['payd_rate_per_km']           ?? null);
} else {
    $insurancePolicyStartDate = null;
    $paydKmSlab               = null;
    $paydRatePerKm            = null;
}

if ($insurancePolicyStartDate && $purchaseDate && $insurancePolicyStartDate < $purchaseDate) {
    jsonResponse(false, "Insurance policy start date can't be before the purchase date");
}

foreach (['payd_km_slab' => $paydKmSlab, 'payd_rate_per_km' => $paydRatePerKm] as $label => $val) {
    if ($val !== null && $val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}

/* down_payment / loan_principal / interest_rate / loan_start_date /
   loan_tenure_months are all OPTIONAL even when is_financed is true —
   emi_amount + emi_months_remaining alone is still a valid financed
   vehicle, same "fill in what you have" philosophy as the rest of
   this form. loan_start_date is what lets TCO compute months-elapsed
   dynamically instead of relying on emi_months_remaining, which goes
   stale the day after it's entered. */
$isFinanced = isset($_POST['is_financed']) && $_POST['is_financed'] === '1';

if ($isFinanced) {
    $emiAmount          = nullableFloat($_POST['emi_amount']           ?? null);
    $emiMonthsRemaining = nullableInt($_POST['emi_months_remaining']   ?? null);
    $downPayment        = nullableFloat($_POST['down_payment']        ?? null);
    $loanPrincipal      = nullableFloat($_POST['loan_principal']      ?? null);
    $interestRate       = nullableFloat($_POST['interest_rate']       ?? null);
    $loanStartDate      = nullableDate($_POST['loan_start_date']      ?? null);
    $loanTenureMonths   = nullableInt($_POST['loan_tenure_months']    ?? null);
} else {
    $emiAmount          = null;
    $emiMonthsRemaining = null;
    $downPayment        = null;
    $loanPrincipal      = null;
    $interestRate       = null;
    $loanStartDate      = null;
    $loanTenureMonths   = null;
}

foreach ([
    'emi_amount'           => $emiAmount,
    'emi_months_remaining' => $emiMonthsRemaining,
    'down_payment'         => $downPayment,
    'loan_principal'       => $loanPrincipal,
    'interest_rate'        => $interestRate,
    'loan_tenure_months'   => $loanTenureMonths,
] as $label => $val) {
    if ($val !== null && $val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}

if ($loanStartDate && $purchaseDate && $loanStartDate < $purchaseDate) {
    jsonResponse(false, "Loan start date can't be before the purchase date");
}
if ($loanStartDate && $loanStartDate > date('Y-m-d')) {
    jsonResponse(false, "Loan start date can't be in the future");
}

/* ---------- ROAD TAX TYPE ----------
   Falls back to 'one_time' if missing or invalid — same
   forgiving pattern as insurance_type and charge_mode above.
*/
$roadTaxType = in_array($_POST['road_tax_type'] ?? '', ['one_time', 'annual', 'quarterly'], true)
    ? $_POST['road_tax_type']
    : 'one_time';

/* ---------- USAGE MODE (how the owner uses this vehicle) ----------
   'self' is the only mode that needs no extra data. For driver /
   rented_out / contract, the optional details go into
   vehicle_assignments (written after the vehicle insert below).
   Everything is validated HERE, before any INSERT, so a bad value
   can never leave a half-saved vehicle behind.
*/
$usageMode = $_POST['usage_mode'] ?? '';
if (!in_array($usageMode, ['self', 'driver', 'rented_out', 'contract'], true)) {
    jsonResponse(false, "Please choose how this vehicle is used");
}

$partyName = $partyPhone = $payBasis = $payAmount = $depositAmount = null;
$fuelPaidBy = $assignStart = $assignEnd = null;

if ($usageMode !== 'self') {
    $basisByMode = [
        'driver'     => ['salary_monthly', 'per_day', 'per_trip', 'commission'],
        'rented_out' => ['monthly', 'weekly', 'daily'],
        'contract'   => ['monthly_fixed', 'per_km'],
    ];

    $partyName  = nullableString($_POST['party_name'] ?? null);
    $partyPhone = nullableString($_POST['party_phone'] ?? null);
    if ($partyPhone !== null) {
        $partyPhone = preg_replace('/[^0-9+]/', '', $partyPhone);
        if (strlen(ltrim($partyPhone, '+')) < 10 || strlen($partyPhone) > 15) {
            jsonResponse(false, "Enter a valid phone number, or leave it blank");
        }
    }

    $payBasis = in_array($_POST['pay_basis'] ?? '', $basisByMode[$usageMode], true)
        ? $_POST['pay_basis']
        : null;

    $payAmount = nullableFloat($_POST['pay_amount'] ?? null);
    if ($payAmount !== null && $payAmount < 0) {
        jsonResponse(false, "Amount cannot be negative");
    }

    // Deposit only applies when the vehicle is rented out
    $depositAmount = ($usageMode === 'rented_out')
        ? nullableFloat($_POST['deposit_amount'] ?? null)
        : null;
    if ($depositAmount !== null && $depositAmount < 0) {
        jsonResponse(false, "Deposit cannot be negative");
    }

    $fuelPaidBy  = in_array($_POST['fuel_paid_by'] ?? '', ['owner', 'other'], true)
        ? $_POST['fuel_paid_by']
        : null;

    $assignStart = nullableDate($_POST['assignment_start_date'] ?? null);
    // A driver has no end date; rent and contract can have one
    $assignEnd   = ($usageMode === 'driver')
        ? null
        : nullableDate($_POST['assignment_end_date'] ?? null);

    if ($assignStart && $assignEnd && $assignEnd < $assignStart) {
        jsonResponse(false, "End date can't be before the start date");
    }
}

/* ---------- INSERT ----------
   engine_number, last_service_date, next_service_date,
   image_path, and mileage_mode are intentionally NOT included
   here — they all default to NULL (or 'auto' for mileage_mode)
   at the database level, and this form no longer collects them.

   insurance_type / insurance_policy_start_date / payd_km_slab /
   payd_rate_per_km are appended at the end of the column list
   (rather than interleaved near insurance_cost) so the existing
   20-column order above is untouched — lower risk of a silent
   bind-position mistake on a file this size.
*/
$sql = "
INSERT INTO vehicles (
    user_id, vehicle_type, fuel_type, name, reg_no,
    purchase_date, insurance_provider, policy_number,
    insurance_valid_till, pollution_expiry,
    puc_cost, puc_issue_date,
    ex_showroom_price, insurance_cost, road_tax, warranty_cost,
    vehicle_type_id, fuel_type_id,
    tank_capacity, company_mileage,
    charge_rate, charge_mode,
    insurance_type, insurance_policy_start_date,
    payd_km_slab, payd_rate_per_km,
    road_tax_type,
    is_financed, emi_amount, emi_months_remaining,
    down_payment, loan_principal, interest_rate, loan_start_date, loan_tenure_months,
    capacity_unit, usage_mode
) VALUES (
    ?, ?, ?, ?, ?,
    ?, ?, ?,
    ?, ?,
    ?, ?,
    ?, ?, ?, ?,
    ?, ?,
    ?, ?,
    ?, ?,
    ?, ?,
    ?, ?,
    ?,
    ?, ?, ?,
    ?, ?, ?, ?, ?,
    ?, ?
)
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    jsonResponse(false, "Prepare failed: " . $conn->error);
}

/* Type string — one char per column, in the exact order above:
   i  user_id
   s  vehicle_type        s  fuel_type        s  name        s  reg_no
   s  purchase_date
   s  insurance_provider  s  policy_number
   s  insurance_valid_till s pollution_expiry
   d  ex_showroom_price   d  insurance_cost   d  road_tax    d  warranty_cost
   i  vehicle_type_id     i  fuel_type_id
   d  tank_capacity       d  company_mileage
   d  charge_rate         s  charge_mode
   s  insurance_type      s  insurance_policy_start_date
   i  payd_km_slab        d  payd_rate_per_km

   = i(1) + s×9(2-10) + d×4(11-14) + i×2(15-16) + d×3(17-19) + s(20)
     + s(21) + s(22) + i(23) + d(24)  +4 = 28 columns
*/
// puc_cost is bound as s (string) even though it's a float ($pucCost comes from nullableFloat()). 
// It happens to work because MySQL will cast a numeric string into a DECIMAL column fine, but inconsistent in flow later 


$types = "i" . "sssssssss" . "ds" . "dddd" . "ii" . "ddd" . "s" . "ss" . "i" . "d" . "s" . "idi" ."dddsi". "s" . "s";

$vars = [
    $userId,
    $legacyVehicleType, $legacyFuelType, $vehicleName, $regNo,
    $purchaseDate,
    $insuranceProvider, $policyNumber,
    $insuranceValidTill, $pollutionExpiry,
    $pucCost, $pucIssueDate,
    $exShowroomPrice, $insuranceCost, $roadTax, $warrantyCost,
    $vehicleTypeId, $fuelTypeId,
    $tankCapacity, $companyMileage,
    $chargeRate, $chargeMode,
    $insuranceType, $insurancePolicyStartDate,
    $paydKmSlab, $paydRatePerKm,
    $roadTaxType,
    (int) $isFinanced, $emiAmount, $emiMonthsRemaining,
    $downPayment, $loanPrincipal, $interestRate, $loanStartDate, $loanTenureMonths,
    $capacityUnit, $usageMode
];

if (strlen($types) !== count($vars)) {
    jsonResponse(false, "Internal error: bind type/value count mismatch");
}

$stmt->bind_param($types, ...$vars);

// Vehicle row + assignment row are saved together or not at all.
$conn->begin_transaction();
// Lock this user's row so two quick requests can't both pass the limit check
$lockStmt = $conn->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
$lockStmt->bind_param("i", $userId);
$lockStmt->execute();
$lockStmt->get_result();
$lockStmt->close();

$quota = revloVehicleQuota($conn, $userId);

if (!$quota['can_add']) {
    $conn->rollback();

    if ($quota['access_type'] === 'expired') {
        $limitMsg = "Your plan has expired. Renew your plan to add vehicles.";
    } else {
        $limitMsg = "You've reached your plan's limit of " . (int)$quota['limit']
                  . " vehicles. Upgrade your plan to add more.";
    }

    jsonResponse(false, $limitMsg, ['code' => 'vehicle_limit']);
}



if (!$stmt->execute()) {
    $conn->rollback();
    jsonResponse(false, "Could not save vehicle: " . $stmt->error);
}

$newVehicleId = $stmt->insert_id;

// for the fleet 

// Link the newly created vehicle to the active Organisation Workspace.
if ($workspaceType === 'organisation') {

    $orgVehicleStmt = $conn->prepare("
        INSERT INTO fleet_organization_vehicles
            (organization_id, vehicle_id, status)
        VALUES (?, ?, 'active')
    ");

    if (!$orgVehicleStmt) {
        $conn->rollback();
        jsonResponse(false, "Unable to prepare organisation vehicle link.");
    }

    $orgVehicleStmt->bind_param("ii", $workspaceId, $newVehicleId);

    if (!$orgVehicleStmt->execute()) {
        $orgVehicleStmt->close();
        $conn->rollback();
        jsonResponse(false, "Unable to link vehicle to Organisation Workspace.");
    }

    $orgVehicleStmt->close();
}

/* ---------- ASSIGNMENT DETAILS (driver / rented_out / contract) ---------- */
if ($usageMode !== 'self') {
    $aSql = "INSERT INTO vehicle_assignments
                (vehicle_id, user_id, mode, party_name, party_phone, pay_basis,
                 pay_amount, deposit_amount, fuel_paid_by, start_date, end_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $aStmt = $conn->prepare($aSql);
    if (!$aStmt) {
        $conn->rollback();
        jsonResponse(false, "Prepare failed: " . $conn->error);
    }
    // i vehicle_id, i user_id, s mode, s name, s phone, s basis,
    // d amount, d deposit, s fuel_paid_by, s start, s end
    $aStmt->bind_param(
        "iissssddsss",
        $newVehicleId, $userId, $usageMode, $partyName, $partyPhone, $payBasis,
        $payAmount, $depositAmount, $fuelPaidBy, $assignStart, $assignEnd
    );
    if (!$aStmt->execute()) {
        $conn->rollback();
        jsonResponse(false, "Could not save usage details: " . $aStmt->error);
    }
    $aStmt->close();
}

$conn->commit();

// Make this the active vehicle immediately so the dashboard the
// user lands on next shows the vehicle they just added, not an
// old one or a "no active vehicle" empty state.
// $_SESSION['active_vehicle_id'] = $newVehicleId;

$activeVehicleSessionKey = 'active_vehicle_id_' . $workspaceType . '_' . $workspaceId;

$_SESSION[$activeVehicleSessionKey] = $newVehicleId;

// Keep the legacy session key for Individual Workspace compatibility.
if ($workspaceType === 'individual') {
    $_SESSION['active_vehicle_id'] = $newVehicleId;
}

jsonResponse(true, "Vehicle added successfully", ["vehicle_id" => $newVehicleId]);

$stmt->close();
$conn->close();