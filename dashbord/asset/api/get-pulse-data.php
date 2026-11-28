<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-pulse-data.php  (v2.0 — full metrics inputs)
   Single data source for the Pulse™ page (vehicle-log.php).

   CHANGES FROM v1.x:
   • display_errors is now OFF. With it on, any PHP warning was
     printed into the JSON body and broke res.json() on the page.
     Errors are still logged (log_errors = 1).
   • Vehicle SELECT now also fetches the insurance, PAYD, road tax,
     PUC and EMI columns — the same ones get-dashboard-data.php
     fetches.
   • calculateMetrics() now receives REAL values for all of those
     (previously 0 / null / false), exactly as
     get-dashboard-data.php passes them. This makes Pulse's
     `metrics` object identical to the Dashboard's for the same
     vehicle (thisMonthTotal, thisMonthInsurance, thisMonthEmi,
     thisMonthRoadTax, thisMonthPuc, trueCostKm, etc.).
   • claimedMileage is now passed from v.company_mileage instead of
     null.

   UNCHANGED: auth, ownership check, refuels/services queries,
   compliance text, fuel totals, efficiency insight, full-tank
   range, and every key in the JSON response. The existing Pulse
   page keeps working exactly as before.

   Intentionally NOT done here: the avgMileage cache write
   (UPDATE vehicles SET cached_avg_mileage ...) stays in
   get-dashboard-data.php only. Pulse remains read-only.
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

date_default_timezone_set('Asia/Kolkata');

session_start();
header('Content-Type: application/json');

require __DIR__ . '/../../../db_connect.php';
require __DIR__ . '/shift-fuel-helpers.php';

/* ── AUTH ── */
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$userId = (int)$userId;

/* ── ACTIVE VEHICLE ── */
$vehicleId = $_GET['vehicle_id'] ?? ($_SESSION['active_vehicle_id'] ?? null);

if (!$vehicleId) {
    $s = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? ORDER BY created_at ASC LIMIT 1");
    $s->bind_param("i", $userId);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $vehicleId = $row['id'] ?? null;
}

if (!$vehicleId) {
    echo json_encode(["success" => false, "message" => "No vehicles found"]);
    exit;
}

$vehicleId = (int)$vehicleId;

/* ── OWNERSHIP CHECK ── */
$chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$chk->bind_param("ii", $vehicleId, $userId);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized vehicle"]);
    exit;
}

$_SESSION['active_vehicle_id'] = $vehicleId;

/* ── 1. VEHICLE DETAILS ──
   Includes every column calculateMetrics() needs, matching
   get-dashboard-data.php. */
$vStmt = $conn->prepare("
    SELECT
        v.id, v.name, v.reg_no,
        ft.code           AS fuel_type_code,
        ft.display_name   AS fuel_type,
        vt.display_name   AS vehicle_type,
        vt.category,
        v.purchase_date,
        v.insurance_valid_till,
        v.pollution_expiry,
        v.tank_capacity,
        v.capacity_unit,
        v.image_path,
        v.company_mileage,

        v.puc_cost,
        v.puc_issue_date,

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
        v.loan_tenure_months,
        v.loan_start_date
    FROM vehicles v
    LEFT JOIN fuel_types    ft ON ft.id = v.fuel_type_id
    LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
    WHERE v.id = ? AND v.user_id = ?
    LIMIT 1
");
$vStmt->bind_param("ii", $vehicleId, $userId);
$vStmt->execute();
$vehicle = $vStmt->get_result()->fetch_assoc();

if (!$vehicle) {
    echo json_encode(["success" => false, "message" => "Vehicle not found"]);
    exit;
}

/* ── 2. REFUELS (for mileage/cost math) ── */
$rStmt = $conn->prepare("
    SELECT id, fuel_cost, fuel_price, fuel_liters, fuel_unit, odometer_km,
           fill_reference, battery_start_pct, battery_end_pct,
           DATE_FORMAT(created_at, '%Y-%m-%d') AS created_at
    FROM refuels
    WHERE vehicle_id = ? AND user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 60
");
$rStmt->bind_param("ii", $vehicleId, $userId);
$rStmt->execute();
$rRes    = $rStmt->get_result();
$refuels = [];
while ($row = $rRes->fetch_assoc()) {
    $refuels[] = [
        "id"            => (int)$row['id'],
        "fuelCost"      => (float)$row['fuel_cost'],
        "fuelPrice"     => (float)$row['fuel_price'],
        "fuelLiters"    => (float)$row['fuel_liters'],
        "fuelUnit"      => $row['fuel_unit'] ?? 'liter',
        "odometerKm"    => $row['odometer_km']    !== null ? (float)$row['odometer_km']    : null,
        "fillReference" => $row['fill_reference'] !== null ? (float)$row['fill_reference'] : null,
        "batteryStartPct" => $row['battery_start_pct'] !== null ? (int)$row['battery_start_pct'] : null,
        "batteryEndPct"   => $row['battery_end_pct']   !== null ? (int)$row['battery_end_pct']   : null,
        "createdAt"     => $row['created_at']
    ];
}
$refuels = array_reverse($refuels); // oldest -> newest, same as get-dashboard-data.php

/* ── 3. SERVICES (needed by calculateMetrics for trueCostKm) ── */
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

/* ── 4. COMPLIANCE (insurance / PUC / age text) ── */
$today = new DateTime();

$vehicleAgeText = "—";
if (!empty($vehicle['purchase_date'])) {
    $purchaseDate = new DateTime($vehicle['purchase_date']);
    $diff = $purchaseDate->diff($today);
    if ($diff->y > 0) {
        $vehicleAgeText = $diff->y . " year" . ($diff->y > 1 ? "s" : "");
        if ($diff->m > 0) $vehicleAgeText .= " " . $diff->m . " month" . ($diff->m > 1 ? "s" : "");
    } else {
        $vehicleAgeText = $diff->m . " month" . ($diff->m != 1 ? "s" : "");
    }
}

$insuranceText = "Not added";
if (!empty($vehicle['insurance_valid_till'])) {
    $insuranceDate = new DateTime($vehicle['insurance_valid_till']);
    $daysLeft = (int) $today->diff($insuranceDate)->format("%r%a");
    if ($daysLeft < 0) $insuranceText = "Expired";
    elseif ($daysLeft <= 30) $insuranceText = "Expiring soon (" . $insuranceDate->format("d M Y") . ")";
    else $insuranceText = "Valid (" . $insuranceDate->format("d M Y") . ")";
}

$pucText = "Not added";
if (!empty($vehicle['pollution_expiry'])) {
    $pucDate = new DateTime($vehicle['pollution_expiry']);
    $daysLeft = (int) $today->diff($pucDate)->format("%r%a");
    $pucText = $daysLeft < 0 ? "Expired" : "Valid (" . $pucDate->format("d M Y") . ")";
}

/* ── 5. FUEL TOTALS ── */
$totalStmt = $conn->prepare("
    SELECT
        COALESCE(SUM(fuel_cost), 0)   AS total_fuel_cost,
        COALESCE(SUM(fuel_liters), 0) AS total_liters,
        COUNT(*)                      AS total_refuels
    FROM refuels
    WHERE user_id = ? AND vehicle_id = ?
");
$totalStmt->bind_param("ii", $userId, $vehicleId);
$totalStmt->execute();
$totalRow = $totalStmt->get_result()->fetch_assoc();

/* ── 6. METRICS ──
   Inputs are derived exactly as in get-dashboard-data.php so both
   endpoints feed calculateMetrics() identically. */
$vehicleFuelType = !empty($vehicle['fuel_type'])    ? $vehicle['fuel_type']    : '—';
$vehicleTypeStr  = !empty($vehicle['vehicle_type']) ? $vehicle['vehicle_type'] : '—';
$vehicleCategory = $vehicle['category'] ?? 'personal';
$energyUnit      = energyUnitForFuelCode($vehicle['fuel_type_code'] ?? null);

$insuranceCostYearly = isset($vehicle['insurance_cost'])
    ? (float)$vehicle['insurance_cost']
    : 0.0;

$insuranceValidTill       = $vehicle['insurance_valid_till'] ?? null;
$insuranceType            = $vehicle['insurance_type'] ?? 'comprehensive';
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

$roadTax = isset($vehicle['road_tax'])
    ? (float)$vehicle['road_tax']
    : 0.0;

$roadTaxType = $vehicle['road_tax_type'] ?? 'one_time';

$pucCost = isset($vehicle['puc_cost'])
    ? (float)$vehicle['puc_cost']
    : null;

$pucIssueDate    = $vehicle['puc_issue_date'] ?? null;
$pollutionExpiry = $vehicle['pollution_expiry'] ?? null;

$claimedMileage = $vehicle['company_mileage'] !== null
    ? (float)$vehicle['company_mileage']
    : null;


    $batteryKwh = ($energyUnit === 'kwh' && $vehicle['tank_capacity'] !== null)
    ? (float)$vehicle['tank_capacity']
    : null;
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
    $claimedMileage,
    $batteryKwh
);

/* ── EFFICIENCY INSIGHT ── */
$efficiencyInsight = calculateEfficiencyInsight(
    $metrics['avgMileage'],
    $claimedMileage,
    $metrics['checkpointWindowDistance'],
    $metrics['checkpointWindowLiters'],
    $metrics['checkpointWindowCost'],
    $metrics['mileageConfidence']
);

/* ── 7. FULL TANK RANGE ──
   Deliberately NOT estimateFuelLeft(). Pulse's card is a
   hypothetical — "if you filled up now, how far would you go
   at your current avg mileage" — not a live fuel reading. Live
   current fuel is the Dashboard Fuel Tank card's job
   (get-tank-status.php). */
$fuelEstimate = null;
if ($vehicle['tank_capacity'] !== null && $metrics['avgMileage'] !== null && $metrics['avgMileage'] > 0) {
    $tankCapacity = (float)$vehicle['tank_capacity'];
    $fuelEstimate = [
        "fuelLeft"        => $tankCapacity,
        "tankCapacity"    => $tankCapacity,
        "fuelLeftPercent" => 100,
        "rangeKm"         => round($tankCapacity * $metrics['avgMileage'], 0),
    ];
}


/* ── MONTHLY TREND (new) ──
   Wrapped in try/catch so a problem here can never break the rest
   of the Pulse response — worst case monthlyTrend is null. */
$monthlyTrend = null;
try {
    $monthlyTrend = buildMonthlyTrend($conn, $userId, $vehicleId, $vehicle, $metrics);
} catch (Throwable $e) {
    error_log("monthlyTrend failed: " . $e->getMessage());
}

/* ── FINAL RESPONSE (all existing keys unchanged) ── */
echo json_encode([
    "success"  => true,
    "vehicle"  => [
        "id"             => (int)$vehicle['id'],
        "name"           => $vehicle['name'],
        "regNo"          => $vehicle['reg_no'],
        "fuelType"       => $vehicleFuelType,
        "vehicleType"    => $vehicleTypeStr,
        "energyUnit"     => $energyUnit,
        "fuelTypeCode"   => $vehicle['fuel_type_code'] ?? null,
        "tankCapacity"   => $vehicle['tank_capacity'] !== null ? (float)$vehicle['tank_capacity'] : null,
        "imagePath"      => $vehicle['image_path'],
        "companyMileage" => $claimedMileage,
    ],
    "compliance" => [
        "vehicleAge" => $vehicleAgeText,
        "insurance"  => $insuranceText,
        "puc"        => $pucText
    ],
    "fuelTotals" => [
        "total"        => round((float)$totalRow['total_fuel_cost'], 2),
        "totalLiters"  => round((float)$totalRow['total_liters'], 2),
        "totalRefuels" => (int)$totalRow['total_refuels']
    ],
    "metrics"           => $metrics,
    "fuelEstimate"      => $fuelEstimate,
    "efficiencyInsight" => $efficiencyInsight,
    "monthlyTrend"      => $monthlyTrend
]);