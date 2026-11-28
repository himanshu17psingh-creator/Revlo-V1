<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/update-vehicle.php  (PRODUCTION v2)
   v: 2026-06-23-edit-vehicle-v2

   CHANGE FROM v1:
   Added insurance_type/PAYD, road_tax_type, and EMI/financing
   fields to the UPDATE — mirrors the exact same additions and
   defensive "null out what doesn't apply" pattern already in
   api/add-vehicle.php v3, just as UPDATE instead of INSERT.

   Mirrors api/add-vehicle.php validation rules exactly:
   - Same nullableDate / nullableFloat / nullableString / nullableInt helpers
   - Same insuranceValidTill < purchaseDate cross-check
   - Same insurancePolicyStartDate < purchaseDate cross-check
   - Same EV force-null rule for charge_rate / charge_mode
   - Same PAYD force-null rule for insurance_policy_start_date /
     payd_km_slab / payd_rate_per_km when insurance_type isn't payd
   - Same is_financed force-null rule for emi_amount / emi_months_remaining
   - Same legacy enum mapping for dead vehicle_type/fuel_type cols
   - Same negative-value guards on all money/numeric fields

   Key differences from add-vehicle:
   - Reads vehicle_id from POST (not creating a new row)
   - Ownership check: WHERE id = ? AND user_id = ? before anything
   - Duplicate reg_no check excludes the current row with AND id != ?
   - Runs UPDATE ... WHERE id = ? AND user_id = ?  (not INSERT)
   - Returns {"success": true, "vehicle_id": N} on success

   Security:
   - user_id comes ONLY from session — never trust POST for identity
   - vehicle_id from POST, but the WHERE clause re-verifies ownership
     at the DB level as a belt-and-suspenders second check
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/../../../db_connect.php";

/* ---------- HELPER ---------- */
function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

/* ---------- DB CHECK ---------- */
if (!$conn) {
    jsonResponse(false, "Database connection failed");
}

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, "Unauthorized — please log in again");
}
$userId = (int) $_SESSION['user_id'];

/* ---------- VEHICLE ID ---------- */
$vehicleId = isset($_POST['vehicle_id']) ? (int) $_POST['vehicle_id'] : 0;
if ($vehicleId <= 0) {
    jsonResponse(false, "Missing vehicle ID");
}

/* ---------- OWNERSHIP CHECK ----------
   Do this before any other work — if this vehicle doesn't belong
   to this user, stop immediately and reveal nothing. */
$own = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$own->bind_param("ii", $vehicleId, $userId);
$own->execute();
if ($own->get_result()->num_rows === 0) {
    jsonResponse(false, "Unauthorized");
}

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

/* ---------- FOREIGN KEY VALIDATION ---------- */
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

/* ---------- DUPLICATE REGISTRATION CHECK ----------
   Same as add-vehicle.php BUT excludes the current row with
   AND id != ? — otherwise saving without changing reg_no would
   incorrectly trigger this check against itself. */
$dupStmt = $conn->prepare(
    "SELECT id FROM vehicles WHERE user_id = ? AND reg_no = ? AND id != ?"
);
$dupStmt->bind_param("isi", $userId, $regNo, $vehicleId);
$dupStmt->execute();
if ($dupStmt->get_result()->num_rows > 0) {
    jsonResponse(false, "Another one of your vehicles already uses this registration number");
}

/* ---------- LEGACY ENUM MAPPING (identical to add-vehicle.php) ---------- */


function legacyVehicleTypeEnum(string $code): string {
    return match ($code) {
        'bike'                      => '2_wheeler',
        'car', 'suv', 'van'         => '4_wheeler',
        'pickup', 'light_truck', 'heavy_truck',
        'mini_truck'                => 'truck',
        'bus', 'tempo_traveller'    => 'bus',
        'three_wheeler_goods', 'auto_rickshaw' => '3_wheeler',
        default                     => '4_wheeler',
    };
}
// function legacyVehicleTypeEnum(string $code): string {
//     return match ($code) {
//         'bike'                          => '2_wheeler',
//         'car', 'suv', 'van'             => '4_wheeler',
//         'pickup', 'light_truck',
//         'heavy_truck'                   => 'truck',
//         'bus'                           => 'bus',
//         default                         => '4_wheeler',
//     };
// }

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

/* ---------- HELPERS (identical to add-vehicle.php) ---------- */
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

/* ---------- DATES ---------- */


$purchaseDate       = nullableDate($_POST['purchase_date']        ?? null);
$insuranceValidTill = nullableDate($_POST['insurance_valid_till'] ?? null);
$pollutionExpiry    = nullableDate($_POST['pollution_expiry']     ?? null);
$pucIssueDate       = nullableDate($_POST['puc_issue_date']       ?? null);

if ($insuranceValidTill && $purchaseDate && $insuranceValidTill < $purchaseDate) {
    jsonResponse(false, "Insurance valid-till date can't be before the purchase date");
}
/* ---------- TEXT ---------- */
$insuranceProvider = nullableString($_POST['insurance_provider'] ?? null);
$policyNumber      = nullableString($_POST['policy_number']      ?? null);

/* ---------- MONEY / NUMERIC ---------- */


$exShowroomPrice = nullableFloat($_POST['ex_showroom_price'] ?? null) ?? 0.00;
$insuranceCost   = nullableFloat($_POST['insurance_cost']    ?? null) ?? 0.00;
$roadTax         = nullableFloat($_POST['road_tax']          ?? null) ?? 0.00;
$warrantyCost    = nullableFloat($_POST['warranty_cost']     ?? null) ?? 0.00;
$pucCost         = nullableFloat($_POST['puc_cost']          ?? null) ?? 0.00;

foreach ([
    'ex_showroom_price' => $exShowroomPrice,
    'insurance_cost'    => $insuranceCost,
    'road_tax'          => $roadTax,
    'warranty_cost'     => $warrantyCost,
    'puc_cost'          => $pucCost,
] as $label => $val) {
    if ($val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}

/* ---------- FUEL / EV FIELDS ----------
   Same rule as add-vehicle.php: charge_rate / charge_mode are
   force-nulled for non-EV vehicles to prevent stale values from
   a fuel-type switch in the UI from being saved into the row. */
   
$tankCapacity   = nullableFloat($_POST['tank_capacity']   ?? null);
$companyMileage = nullableFloat($_POST['company_mileage'] ?? null);

if ($isElectric) {
    $chargeRate = nullableFloat($_POST['charge_rate'] ?? null);
    $chargeMode = in_array($_POST['charge_mode'] ?? '', ['per_km', 'per_kwh'], true)
        ? $_POST['charge_mode']
        : 'per_kwh';
} else {
    $chargeRate = null;
    $chargeMode = 'per_km';
}

foreach ([
    'tank_capacity'   => $tankCapacity,
    'company_mileage' => $companyMileage,
    'charge_rate'     => $chargeRate,
] as $label => $val) {
    if ($val !== null && $val < 0) {
        jsonResponse(false, "$label cannot be negative");
    }
}

/* ---------- INSURANCE TYPE / PAYD FIELDS ----------
   Identical logic to api/add-vehicle.php v3. insurance_type
   falls back to 'comprehensive' if missing/invalid. PAYD-only
   fields are force-nulled whenever insurance_type isn't 'payd',
   so switching insurance type on the edit form can never leave
   a stale PAYD value behind for a Comprehensive/Third-Party policy.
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

/* ---------- ROAD TAX TYPE ----------
   Falls back to 'one_time' if missing or invalid — same
   forgiving pattern as insurance_type and charge_mode above.
*/
$roadTaxType = in_array($_POST['road_tax_type'] ?? '', ['one_time', 'annual', 'quarterly'], true)
    ? $_POST['road_tax_type']
    : 'one_time';

/* ---------- EMI / FINANCING ----------
   is_financed drives whether emi_amount / emi_months_remaining
   are meaningful. Same defensive pattern as PAYD fields — forced
   to NULL whenever is_financed is false, so a stale value left
   over from toggling the checkbox in the UI can never get saved
   for a vehicle marked as not financed.
*/


$isFinanced = isset($_POST['is_financed']) && $_POST['is_financed'] === '1';

if ($isFinanced) {
    $emiAmount          = nullableFloat($_POST['emi_amount']         ?? null);
    $emiMonthsRemaining = nullableInt($_POST['emi_months_remaining'] ?? null);
    $downPayment        = nullableFloat($_POST['down_payment']       ?? null);
    $loanPrincipal      = nullableFloat($_POST['loan_principal']     ?? null);
    $interestRate       = nullableFloat($_POST['interest_rate']      ?? null);
    $loanStartDate      = nullableDate($_POST['loan_start_date']     ?? null);
    $loanTenureMonths   = nullableInt($_POST['loan_tenure_months']   ?? null);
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

/* ---------- USAGE MODE ----------
   Same validation as api/add-vehicle.php. Everything is checked HERE,
   before the UPDATE, so a bad value can never leave a half-saved vehicle. */
$usageUntouched = !array_key_exists('usage_mode', $_POST);

if ($usageUntouched) {
    // Any caller that doesn't send usage_mode (an older form, a quick-edit)
    // must not change it: keep the saved mode and skip the assignment step.
    $curModeStmt = $conn->prepare("SELECT usage_mode FROM vehicles WHERE id = ? AND user_id = ?");
    $curModeStmt->bind_param("ii", $vehicleId, $userId);
    $curModeStmt->execute();
    $curModeRow = $curModeStmt->get_result()->fetch_assoc();
    $curModeStmt->close();
    $usageMode = $curModeRow['usage_mode'] ?? 'self';
} else {
    $usageMode = $_POST['usage_mode'];
    if (!in_array($usageMode, ['self', 'driver', 'rented_out', 'contract'], true)) {
        jsonResponse(false, "Please choose how this vehicle is used");
    }
}

$partyName = $partyPhone = $payBasis = $payAmount = $depositAmount = null;
$fuelPaidBy = $assignStart = $assignEnd = null;

if (!$usageUntouched && $usageMode !== 'self') {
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

/* ---------- UPDATE ----------
   AND user_id = ? in the WHERE clause is the second ownership
   check at the DB level — belt and suspenders. Even if something
   upstream went wrong, this UPDATE can only ever touch rows that
   belong to this user.

   insurance_type / insurance_policy_start_date / payd_km_slab /
   payd_rate_per_km / road_tax_type / is_financed / emi_amount /
   emi_months_remaining are appended at the end of the SET list
   (rather than interleaved near their related fields) so the
   original 19-column order above is untouched — lower risk of a
   silent bind-position mistake on a file this size.

   Columns intentionally NOT updated here (same reasoning as
   add-vehicle.php — these are handled by other dedicated flows):
   engine_number, last_service_date, next_service_date, image_path,
   mileage_mode, created_at
*/
$sql = "
UPDATE vehicles SET
    vehicle_type      = ?,
    fuel_type         = ?,
    name              = ?,
    reg_no            = ?,
    purchase_date     = ?,
    insurance_provider  = ?,
    policy_number       = ?,
    insurance_valid_till = ?,
    pollution_expiry    = ?,
    puc_cost           = ?,
    puc_issue_date    = ?,
    ex_showroom_price = ?,
    insurance_cost    = ?,
    road_tax          = ?,
    warranty_cost     = ?,
    vehicle_type_id   = ?,
    fuel_type_id      = ?,
    tank_capacity     = ?,
    company_mileage   = ?,
    charge_rate       = ?,
    charge_mode       = ?,
    insurance_type    = ?,
    insurance_policy_start_date = ?,
    payd_km_slab      = ?,
    payd_rate_per_km  = ?,
    road_tax_type     = ?,
    is_financed       = ?,
    emi_amount        = ?,
    emi_months_remaining = ?,
    down_payment       = ?,
    loan_principal     = ?,
    interest_rate      = ?,
    loan_start_date    = ?,
    loan_tenure_months = ?,
    capacity_unit      = ?,
    usage_mode         = ?
WHERE id = ? AND user_id = ?
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    jsonResponse(false, "Prepare failed: " . $conn->error);
}

/*  Type string — in column order above:
    s  vehicle_type        s  fuel_type          s  name           s  reg_no
    s  purchase_date
    s  insurance_provider  s  policy_number
    s  insurance_valid_till s pollution_expiry
    d  ex_showroom_price   d  insurance_cost     d  road_tax       d  warranty_cost
    i  vehicle_type_id     i  fuel_type_id
    d  tank_capacity       d  company_mileage
    d  charge_rate         s  charge_mode
    s  insurance_type      s  insurance_policy_start_date
    i  payd_km_slab        d  payd_rate_per_km
    s  road_tax_type
    i  is_financed         d  emi_amount         i  emi_months_remaining
    i  id (WHERE)          i  user_id (WHERE)

    Total: 36 params. The string below is checked against the value
    list at runtime; capacity_unit + usage_mode are the last two SET
    columns (s, s), then the WHERE id / user_id (i, i).
*/
// $types = "sssssssssddddii" . "ddd" . "s" . "ssidsidi" . "ii";

$types = "sssssssss"  ."ds".  "ddddii" . "ddd" . "s" . "ssidsidi" . "dddsi" . "ss" . "ii";

$vars = [
    $legacyVehicleType,
    $legacyFuelType,
    $vehicleName,
    $regNo,
    $purchaseDate,
    $insuranceProvider,
    $policyNumber,
    $insuranceValidTill,
    $pollutionExpiry,
    $pucCost,
    $pucIssueDate,
    $exShowroomPrice,
    $insuranceCost,
    $roadTax,
    $warrantyCost,
    $vehicleTypeId,
    $fuelTypeId,
    $tankCapacity,
    $companyMileage,
    $chargeRate,
    $chargeMode,
    $insuranceType,
    $insurancePolicyStartDate,
    $paydKmSlab,
    $paydRatePerKm,
    $roadTaxType,
    (int) $isFinanced,
    $emiAmount,
    $emiMonthsRemaining,
    $downPayment,
    $loanPrincipal,
    $interestRate,
    $loanStartDate,
    $loanTenureMonths,
    $capacityUnit,
    $usageMode,
    $vehicleId,
    $userId,
];

if (strlen($types) !== count($vars)) {
    jsonResponse(false, "Internal error: bind type/value count mismatch (" . strlen($types) . " types, " . count($vars) . " values)");
}

$stmt->bind_param($types, ...$vars);

// Vehicle row + assignment rows are saved together or not at all.
$conn->begin_transaction();

if (!$stmt->execute()) {
    $conn->rollback();
    jsonResponse(false, "Could not update vehicle: " . $stmt->error);
}

if ($stmt->affected_rows === 0) {
    /* Could mean: nothing actually changed (all values identical).
       That's not an error — the user just hit Save without editing.
       Return success so the UI redirects normally. */
}

$stmt->close();

/* ---------- ASSIGNMENT HISTORY ----------
   One row per period in vehicle_assignments; the current one has
   ended_at IS NULL. Rows are never deleted or overwritten when the
   mode changes — the old one is closed, a new one is opened.

     same mode as the open row  -> update that row in place
     different mode             -> close the open row, open a new one
     switched to 'self'         -> close the open row, open nothing
     self -> self               -> nothing to do                       */
$today = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');

if (!$usageUntouched):

$curStmt = $conn->prepare(
    "SELECT id, mode FROM vehicle_assignments
      WHERE vehicle_id = ? AND user_id = ? AND ended_at IS NULL
      ORDER BY id DESC LIMIT 1 FOR UPDATE"
);
if (!$curStmt) {
    $conn->rollback();
    jsonResponse(false, "Prepare failed: " . $conn->error);
}
$curStmt->bind_param("ii", $vehicleId, $userId);
$curStmt->execute();
$current = $curStmt->get_result()->fetch_assoc();
$curStmt->close();

$sameMode = $current && $current['mode'] === $usageMode;

if ($sameMode) {
    $uSql = "UPDATE vehicle_assignments SET
                party_name = ?, party_phone = ?, pay_basis = ?,
                pay_amount = ?, deposit_amount = ?, fuel_paid_by = ?,
                start_date = ?, end_date = ?
              WHERE id = ? AND vehicle_id = ? AND user_id = ?";
    $uStmt = $conn->prepare($uSql);
    if (!$uStmt) {
        $conn->rollback();
        jsonResponse(false, "Prepare failed: " . $conn->error);
    }
    $curId = (int) $current['id'];
    // s name, s phone, s basis, d amount, d deposit, s fuel_paid_by,
    // s start, s end, i id, i vehicle_id, i user_id
    $uStmt->bind_param(
        "sssddsssiii",
        $partyName, $partyPhone, $payBasis,
        $payAmount, $depositAmount, $fuelPaidBy,
        $assignStart, $assignEnd, $curId, $vehicleId, $userId
    );
    if (!$uStmt->execute()) {
        $conn->rollback();
        jsonResponse(false, "Could not save usage details: " . $uStmt->error);
    }
    $uStmt->close();
} else {
    if ($current) {
        // Close the old arrangement on the new start date (today if blank).
        // If the new start date is earlier than the old one began, close it
        // on its own start date instead, so it never ends before it began.
        $closeOn = $assignStart ?: $today;
        $cStmt = $conn->prepare(
            "UPDATE vehicle_assignments
                SET ended_at = CASE
                      WHEN start_date IS NOT NULL AND start_date > ? THEN start_date
                      ELSE ?
                    END
              WHERE vehicle_id = ? AND user_id = ? AND ended_at IS NULL"
        );
        if (!$cStmt) {
            $conn->rollback();
            jsonResponse(false, "Prepare failed: " . $conn->error);
        }
        $cStmt->bind_param("ssii", $closeOn, $closeOn, $vehicleId, $userId);
        if (!$cStmt->execute()) {
            $conn->rollback();
            jsonResponse(false, "Could not close the previous arrangement: " . $cStmt->error);
        }
        $cStmt->close();
    }

    if ($usageMode !== 'self') {
        $iSql = "INSERT INTO vehicle_assignments
                    (vehicle_id, user_id, mode, party_name, party_phone, pay_basis,
                     pay_amount, deposit_amount, fuel_paid_by, start_date, end_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $iStmt = $conn->prepare($iSql);
        if (!$iStmt) {
            $conn->rollback();
            jsonResponse(false, "Prepare failed: " . $conn->error);
        }
        // i vehicle_id, i user_id, s mode, s name, s phone, s basis,
        // d amount, d deposit, s fuel_paid_by, s start, s end
        $iStmt->bind_param(
            "iissssddsss",
            $vehicleId, $userId, $usageMode, $partyName, $partyPhone, $payBasis,
            $payAmount, $depositAmount, $fuelPaidBy, $assignStart, $assignEnd
        );
        if (!$iStmt->execute()) {
            $conn->rollback();
            jsonResponse(false, "Could not save usage details: " . $iStmt->error);
        }
        $iStmt->close();
    }
}

endif; // !$usageUntouched

$conn->commit();

jsonResponse(true, "Vehicle updated successfully", ["vehicle_id" => $vehicleId]);