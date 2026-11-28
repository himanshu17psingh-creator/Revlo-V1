<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-dashboard-data.php (v4.0 — checkpoint mileage support)

   CHANGES FROM v3.9:
   • Refuels SELECT now also fetches fill_reference — required by
     shift-fuel-helpers.php's buildCheckpoints() to know which
     fills are confirmed full-tank checkpoints (1.0), half-tank
     (0.5), or unconfirmed/custom (NULL). Without this column,
     buildCheckpoints() sees every row as NULL and can never find
     a checkpoint, so avgMileage stays permanently empty.
   • $refuels[] now includes a "fillReference" key alongside the
     existing "odometerKm" key, cast the same null-safe way.
   • All other logic — vehicle SELECT, all vehicles, services,
     shifts, user name, derived fields, final response — is
     byte-for-byte unchanged from v3.9.
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);

date_default_timezone_set('Asia/Kolkata');

 $isDirectCall = (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME']));

if ($isDirectCall) {
    session_start();
    header('Content-Type: application/json');
}

require __DIR__ . '/../../../db_connect.php';
require __DIR__ . '/shift-fuel-helpers.php';

/* ── AUTH ── */
 $userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    $result = ["success" => false, "message" => "Unauthorized"];
    if ($isDirectCall) { echo json_encode($result); exit; }
    $dashData = $result;
    return;
}

 $userId = (int)$userId;

/* ── ACTIVE VEHICLE ── */


/* ── ACTIVE WORKSPACE ── */

// $workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
// $workspaceId   = (int) ($_SESSION['active_workspace_id'] ?? $userId);

// /* Confirm that this user is allowed to access the selected workspace. */
// $workspaceAllowed = false;

// $availableWorkspaces = $_SESSION['available_workspaces'] ?? [];

// foreach ($availableWorkspaces as $workspace) {
//     if (
//         ($workspace['workspace_type'] ?? '') === $workspaceType &&
//         (int) ($workspace['workspace_id'] ?? 0) === $workspaceId
//     ) {
//         $workspaceAllowed = true;
//         break;
//     }
// }

// if (!$workspaceAllowed) {
//     $workspaceType = 'individual';
//     $workspaceId   = $userId;

//     $_SESSION['active_workspace_type'] = 'individual';
//     $_SESSION['active_workspace_id']   = $userId;
// }



/* ── ACTIVE WORKSPACE ── */

$workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
$workspaceId   = (int) ($_SESSION['active_workspace_id'] ?? $userId);

/* Verify the selected workspace against the database. */

$workspaceAllowed = false;

/* Every user owns exactly one Individual Workspace. */
if ($workspaceType === 'individual') {

    $workspaceAllowed = ($workspaceId === $userId);

}

/* Organisation Workspace: only its active owner is allowed for now. */
elseif ($workspaceType === 'organisation') {

    $orgStmt = $conn->prepare("
        SELECT id
        FROM fleet_organizations
        WHERE id = ?
          AND created_by_user_id = ?
          AND status = 'active'
        LIMIT 1
    ");

    if ($orgStmt) {

        $orgStmt->bind_param("ii", $workspaceId, $userId);
        $orgStmt->execute();

        $workspaceAllowed = ($orgStmt->get_result()->num_rows > 0);

        $orgStmt->close();
    }
}

/* Invalid workspace: safely return to Individual Workspace. */
if (!$workspaceAllowed) {

    $workspaceType = 'individual';
    $workspaceId   = $userId;

    $_SESSION['active_workspace_type'] = 'individual';
    $_SESSION['active_workspace_id']   = $userId;
}


/* ── ACTIVE VEHICLE ── */

if ($workspaceType === 'organisation') {

    $vehicleScopeJoin = "
        INNER JOIN fleet_organization_vehicles fov
            ON fov.vehicle_id = v.id
    ";

    $vehicleScopeCondition = "fov.organization_id = ?";

} else {

    $vehicleScopeJoin = "";

    $vehicleScopeCondition = "v.user_id = ?";
}

/* Get the requested or previously active vehicle. */
// $vehicleId = $_GET['vehicle_id']
//     ?? ($_SESSION['active_vehicle_id'] ?? null);



/* Get the active vehicle separately for each workspace. */

$activeVehicleSessionKey =
    'active_vehicle_id_' . $workspaceType . '_' . $workspaceId;

/* An explicitly requested vehicle takes priority. */
if (isset($_GET['vehicle_id'])) {

    $vehicleId = (int) $_GET['vehicle_id'];

} else {

    $vehicleId = $_SESSION[$activeVehicleSessionKey] ?? null;

    /*
     * Preserve the existing Individual Workspace selection
     * for compatibility with the current dashboard.
     */
    if (!$vehicleId && $workspaceType === 'individual') {
        $vehicleId = $_SESSION['active_vehicle_id'] ?? null;
    }
}


if (!$vehicleId) {

    $sql = "
        SELECT v.id
        FROM vehicles v
        $vehicleScopeJoin
        WHERE $vehicleScopeCondition
        ORDER BY v.created_at ASC
        LIMIT 1
    ";

    $s = $conn->prepare($sql);
    $s->bind_param("i", $workspaceId);
    $s->execute();

    $row = $s->get_result()->fetch_assoc();
    $vehicleId = $row['id'] ?? null;
}

if (!$vehicleId) {
    $result = ["success" => false, "message" => "No vehicles found"];
    if ($isDirectCall) { echo json_encode($result); exit; }
    $dashData = $result;
    return;
}

$vehicleId = (int) $vehicleId;

/* ── VEHICLE ACCESS CHECK ── */

$sql = "
    SELECT v.id
    FROM vehicles v
    $vehicleScopeJoin
    WHERE v.id = ?
      AND $vehicleScopeCondition
    LIMIT 1
";

$chk = $conn->prepare($sql);
$chk->bind_param("ii", $vehicleId, $workspaceId);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    $result = ["success" => false, "message" => "Unauthorized vehicle"];
    if ($isDirectCall) { echo json_encode($result); exit; }
    $dashData = $result;
    return;
}

// $_SESSION['active_vehicle_id'] = $vehicleId;

$_SESSION[$activeVehicleSessionKey] = $vehicleId;

/* Keep the legacy session key for Individual Workspace compatibility. */
if ($workspaceType === 'individual') {
    $_SESSION['active_vehicle_id'] = $vehicleId;
}




/* ── 1. ACTIVE VEHICLE ── */


$vStmt = $conn->prepare("
    SELECT
        v.id,
        v.name,
        v.reg_no,
        ft.code AS fuel_type_code,
        ft.display_name AS fuel_type,
        vt.display_name AS vehicle_type,
        vt.category,
        v.purchase_date,
        v.insurance_valid_till,
        v.pollution_expiry,
        v.puc_cost,
        v.puc_issue_date,
        v.last_service_date,
        v.next_service_date,
        v.company_mileage AS claimed_mileage,
        v.charge_rate,
        v.charge_mode,
        v.earning_mode_enabled,
        v.tank_capacity,
        v.capacity_unit,
        v.image_path,
        v.insurance_cost,
        v.insurance_type,
        v.insurance_policy_start_date,
        v.payd_km_slab,
        v.payd_rate_per_km,
        v.road_tax,
        v.road_tax_type,
        v.is_financed,
        v.emi_amount,
        v.emi_months_remaining,
        v.earning_type,
        v.earnings_frequency,
        v.rent_frequency
    FROM vehicles v
    $vehicleScopeJoin
    LEFT JOIN fuel_types ft
        ON ft.id = v.fuel_type_id
    LEFT JOIN vehicle_types vt
        ON vt.id = v.vehicle_type_id
    WHERE v.id = ?
      AND $vehicleScopeCondition
    LIMIT 1
");

$vStmt->bind_param("ii", $vehicleId, $workspaceId);
$vStmt->execute();
$vehicle = $vStmt->get_result()->fetch_assoc();

if (!$vehicle) {
    $result = ["success" => false, "message" => "Vehicle not found"];
    if ($isDirectCall) { echo json_encode($result); exit; }
    $dashData = $result;
    return;
}

/* ── 2. ALL VEHICLES (switcher) — unchanged ── */

/* ── 2. ALL VEHICLES (switcher) ── */

$allSql = "
    SELECT
        v.id, v.name, v.reg_no,
        ft.display_name AS fuel_type,
        vt.display_name AS vehicle_type,
        vt.category, v.image_path
    FROM vehicles v
    $vehicleScopeJoin
    LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
    LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
    WHERE $vehicleScopeCondition
    ORDER BY v.created_at ASC
";

$allStmt = $conn->prepare($allSql);
$allStmt->bind_param("i", $workspaceId);
$allStmt->execute();

$allRes = $allStmt->get_result();
$vehicles = [];

while ($row = $allRes->fetch_assoc()) {
    $row['fuel_type'] = !empty($row['fuel_type']) ? $row['fuel_type'] : '—';
    $row['vehicle_type'] = !empty($row['vehicle_type']) ? $row['vehicle_type'] : '—';
    $vehicles[] = $row;
}

/* ── 3. REFUELS ── */

$rSql = "
    SELECT
        id,
        fuel_cost,
        fuel_price,
        fuel_liters,
        fuel_unit,
        odometer_km,
        fill_reference,
        DATE_FORMAT(created_at, '%Y-%m-%d') AS created_at
    FROM refuels
    WHERE vehicle_id = ?
      AND user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 60
";

$rStmt = $conn->prepare($rSql);

$rStmt->bind_param("ii", $vehicleId, $userId);

$rStmt->execute();

$rRes = $rStmt->get_result();
$refuels = [];

while ($row = $rRes->fetch_assoc()) {

    $refuels[] = [
        "id"            => (int)$row['id'],
        "fuelCost"      => (float)$row['fuel_cost'],
        "fuelPrice"     => (float)$row['fuel_price'],
        "fuelLiters"    => (float)$row['fuel_liters'],
        "fuelUnit"      => $row['fuel_unit'] ?? 'liter',
        "odometerKm"    => $row['odometer_km'] !== null
            ? (float)$row['odometer_km'] : null,
        "fillReference" => $row['fill_reference'] !== null
            ? (float)$row['fill_reference'] : null,
        "createdAt"     => $row['created_at']
    ];
}

$refuels = array_reverse($refuels);


/* ── 4. SERVICES — unchanged ── */

 $sStmt = $conn->prepare("
    SELECT id, service_type,
           DATE_FORMAT(service_date, '%Y-%m-%d') AS service_date,
           odometer_km, service_cost, status
    FROM services
    WHERE vehicle_id = ? AND user_id = ?
    ORDER BY service_date DESC
    LIMIT 10
");
 $sStmt->bind_param("ii", $vehicleId, $userId);
 $sStmt->execute();
 $sRes     = $sStmt->get_result();
 $services = [];
while ($row = $sRes->fetch_assoc()) {
    $services[] = [
        "id"          => (int)$row['id'],
        "serviceType" => $row['service_type'],
        "serviceDate" => $row['service_date'],
        "odometerKm"  => $row['odometer_km'] !== null ? (float)$row['odometer_km'] : null,
        "serviceCost" => (float)$row['service_cost'],
        "status"      => $row['status']
    ];
}

/* ── 5. ACTIVE SHIFT — unchanged ── */
 $activeShiftStmt = $conn->prepare("
    SELECT id, start_time, start_odo
    FROM shifts
    WHERE vehicle_id = ? AND user_id = ? AND status = 'active'
    ORDER BY start_time DESC
    LIMIT 1
");
 $activeShiftStmt->bind_param("ii", $vehicleId, $userId);
 $activeShiftStmt->execute();
 $activeShiftRow = $activeShiftStmt->get_result()->fetch_assoc();

 $activeShift = $activeShiftRow ? [
    "id"        => (int)$activeShiftRow['id'],
    "startTime" => $activeShiftRow['start_time'],
    "startOdo"  => (int)$activeShiftRow['start_odo'],
 ] : null;

/* ── 6. RECENT COMPLETED SHIFTS — unchanged ── */
 $shiftsStmt = $conn->prepare("
    SELECT id, start_time, end_time, start_odo, end_odo,
           earnings, earnings_frequency,
           rent_paid, rent_frequency
    FROM shifts
    WHERE vehicle_id = ? AND user_id = ? AND status = 'completed'
    ORDER BY end_time DESC
    LIMIT 10
");
 $shiftsStmt->bind_param("ii", $vehicleId, $userId);
 $shiftsStmt->execute();
 $shiftsRes = $shiftsStmt->get_result();
 $recentShifts = [];
while ($row = $shiftsRes->fetch_assoc()) {
    $distance = ($row['end_odo'] !== null)
                ? ((int)$row['end_odo'] - (int)$row['start_odo'])
                : null;
    $recentShifts[] = [
        "id"                 => (int)$row['id'],
        "startTime"          => $row['start_time'],
        "endTime"            => $row['end_time'],
        "startOdo"           => (int)$row['start_odo'],
        "endOdo"             => $row['end_odo'] !== null ? (int)$row['end_odo'] : null,
        "distanceKm"         => $distance,
        "earnings"           => $row['earnings']  !== null ? (float)$row['earnings']  : null,
        "earningsFrequency"  => $row['earnings_frequency'] ?? 'daily',
        "rentPaid"           => $row['rent_paid'] !== null ? (float)$row['rent_paid'] : 0.0,
        "rentFrequency"      => $row['rent_frequency'] ?? 'daily',
    ];
}

/* ── 7. USER NAME — unchanged ── */
 $uStmt = $conn->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
 $uStmt->bind_param("i", $userId);
 $uStmt->execute();
 $uRow     = $uStmt->get_result()->fetch_assoc();
 $userName = $uRow['name'] ?? '';

/* ── DERIVE VEHICLE-LEVEL FIELDS — unchanged ── */
 $vehicleFuelType    = !empty($vehicle['fuel_type'])    ? $vehicle['fuel_type']    : '—';
 $vehicleTypeStr     = !empty($vehicle['vehicle_type']) ? $vehicle['vehicle_type'] : '—';
 $vehicleCategory    = $vehicle['category'] ?? 'personal';
 $energyUnit         = energyUnitForFuelCode($vehicle['fuel_type_code'] ?? null);

 $earningModeRaw     = $vehicle['earning_mode_enabled'] ?? null;
 $earningModeEnabled = ($earningModeRaw === null)
    ? ($vehicleCategory === 'commercial')
    : (bool)((int)$earningModeRaw);


    // for the insurence typel codition 1+


    $insuranceCostYearly = isset($vehicle['insurance_cost'])
    ? (float)$vehicle['insurance_cost']
    : 0.0;

$insuranceValidTill = $vehicle['insurance_valid_till'] ?? null;

$insuranceType = $vehicle['insurance_type'] ?? 'comprehensive';

$insurancePolicyStartDate = $vehicle['insurance_policy_start_date'] ?? null;

$paydKmSlab = isset($vehicle['payd_km_slab'])
    ? (int)$vehicle['payd_km_slab']
    : null;

$paydRatePerKm = isset($vehicle['payd_rate_per_km'])
    ? (float)$vehicle['payd_rate_per_km']
    : null;

$isFinanced = !empty($vehicle['is_financed']);

$emiAmount = isset($vehicle['emi_amount'])
    ? (float)$vehicle['emi_amount']
    : 0.0;

$emiMonthsRemaining = isset($vehicle['emi_months_remaining'])
    ? (int)$vehicle['emi_months_remaining']
    : 0;

$earningType = $vehicle['earning_type'] ?? null;

/* ── ROAD TAX / PUC ── */

$roadTax = isset($vehicle['road_tax'])
    ? (float)$vehicle['road_tax']
    : 0.0;

$roadTaxType = $vehicle['road_tax_type'] ?? 'one_time';

$pucCost = isset($vehicle['puc_cost'])
    ? (float)$vehicle['puc_cost']
    : null;

$pucIssueDate = $vehicle['puc_issue_date'] ?? null;

$pollutionExpiry = $vehicle['pollution_expiry'] ?? null;



 $earningsFrequency = $vehicle['earnings_frequency'] ?? 'daily';
 $rentFrequency     = $vehicle['rent_frequency']     ?? 'daily';



 $metrics = calculateMetrics(
    $refuels,
    $services,
    $insuranceCostYearly,
    $insuranceValidTill,
    $insuranceType,
    $insurancePolicyStartDate,
    $paydKmSlab,
    $paydRatePerKm,
    $isFinanced,
    $emiAmount,
    $emiMonthsRemaining,
    $roadTax,
    $roadTaxType,
    $pucCost,
    $pucIssueDate,
    $pollutionExpiry,
    $energyUnit,
    $vehicleTypeStr,
    $vehicleCategory,

    $vehicle['claimed_mileage'] !== null
        ? (float)$vehicle['claimed_mileage']
        : null
);



/* ── END TEMPORARY TEST ── */




if ($metrics['avgMileage'] !== null) {

    $cacheSql = "
        UPDATE vehicles v
        $vehicleScopeJoin
        SET v.cached_avg_mileage = ?
        WHERE v.id = ?
          AND $vehicleScopeCondition
    ";

    $cacheStmt = $conn->prepare($cacheSql);

    $cacheStmt->bind_param(
        "dii",
        $metrics['avgMileage'],
        $vehicleId,
        $workspaceId
    );

    $cacheStmt->execute();
    $cacheStmt->close();
}


/* ── BUILD FINAL RESPONSE ── */
 $dashData = [
    "success"         => true,
    "userName"        => $userName,
    "activeVehicleId" => $vehicleId,
    "vehicle"         => [
        "id"                 => (int)$vehicle['id'],
        "name"               => $vehicle['name'],
        "regNo"              => $vehicle['reg_no'],
        "fuelType"           => $vehicleFuelType,
        "fuelTypeCode"       => $vehicle['fuel_type_code'] ?? null,
        "energyUnit"         => $energyUnit,
        "vehicleType"        => $vehicleTypeStr,
        "category"           => $vehicleCategory,
        "purchaseDate"       => $vehicle['purchase_date'],
        "insuranceValidTill" => $vehicle['insurance_valid_till'],
        "pollutionExpiry"    => $vehicle['pollution_expiry'],
        "lastServiceDate"    => $vehicle['last_service_date'],
        "nextServiceDate"    => $vehicle['next_service_date'],
        "claimedMileage"     => $vehicle['claimed_mileage'] !== null ? (float)$vehicle['claimed_mileage'] : null,
        "chargeRate"         => $vehicle['charge_rate']     !== null ? (float)$vehicle['charge_rate']     : null,
        "chargeMode"         => $vehicle['charge_mode']     ?? 'per_km',
        "earningModeEnabled" => $earningModeEnabled,
        "tankCapacity"       => $vehicle['tank_capacity']   !== null ? (float)$vehicle['tank_capacity']   : null,
        "capacityUnit"       => $vehicle['capacity_unit']   ?? 'liter',
        "imagePath"          => $vehicle['image_path'],
        
        "insuranceCost"      => $insuranceCostYearly > 0 ? $insuranceCostYearly : null,
        "insuranceType"      => $insuranceType,
        "insurancePolicyStartDate" => $insurancePolicyStartDate,
        "paydKmSlab"         => $paydKmSlab,
        "paydRatePerKm"      => $paydRatePerKm,

        "roadTax"            => isset($vehicle['road_tax']) ? (float)$vehicle['road_tax'] : null,
        "roadTaxType"        => $vehicle['road_tax_type'] ?? null,

       "pucCost"            => isset($vehicle['puc_cost']) ? (float)$vehicle['puc_cost'] : null,
       "pucIssueDate"       => $vehicle['puc_issue_date'] ?? null,
       "pollutionExpiry"    => $vehicle['pollution_expiry'] ?? null,

      "emiAmount"          => $emiAmount,
   "isFinanced"         => $isFinanced,
"emiMonthsRemaining" => $emiMonthsRemaining,


        "earningsFrequency"  => $earningsFrequency,
        "rentFrequency"      => $rentFrequency,
    ],
    "vehicles"    => $vehicles,
    "refuels"     => $refuels,
    "services"    => $services,
    "metrics"     => $metrics,
    "activeShift" => $activeShift,
    "recentShifts" => $recentShifts
];

if ($isDirectCall) {
    echo json_encode($dashData);
}


