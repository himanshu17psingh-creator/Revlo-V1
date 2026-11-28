<?php
/* 
   SERVICE-BASED MILEAGE API — REVLO*/


declare(strict_types=1);
session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* =========================
   AUTH
========================= */
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* =========================
   VEHICLE CONTEXT
========================= */
$vehicle_id = $_GET['vehicle_id'] ?? ($_SESSION['active_vehicle_id'] ?? null);

if (!$vehicle_id) {
    echo json_encode([
        "success" => false,
        "message" => "vehicle_id required"
    ]);
    exit;
}

$vehicle_id = (int) $vehicle_id;

/* =========================
   STEP 1: GET LAST TWO SERVICES
========================= */
$stmt = $conn->prepare("
    SELECT id, service_date, odometer_km
    FROM services
    WHERE user_id = ?
      AND vehicle_id = ?
      AND odometer_km IS NOT NULL
    ORDER BY service_date DESC
    LIMIT 2
");
$stmt->bind_param("ii", $user_id, $vehicle_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows < 2) {
    echo json_encode([
        "success" => false,
        "reason" => "insufficient_service_data"
    ]);
    exit;
}

$latestService   = $res->fetch_assoc();
$previousService = $res->fetch_assoc();

/* =========================
   STEP 2: DISTANCE
========================= */
$distance_km =
    (int)$latestService['odometer_km'] -
    (int)$previousService['odometer_km'];

if ($distance_km <= 0) {
    echo json_encode([
        "success" => false,
        "reason" => "invalid_odometer_progression"
    ]);
    exit;
}

/* =========================
   STEP 3: FUEL BETWEEN SERVICES
========================= */
$stmt = $conn->prepare("
    SELECT
        SUM(fuel_liters) AS total_fuel,
        SUM(fuel_cost)   AS total_cost
    FROM refuels
    WHERE user_id = ?
      AND vehicle_id = ?
      AND created_at > ?
      AND created_at <= ?
");
$stmt->bind_param(
    "iiss",
    $user_id,
    $vehicle_id,
    $previousService['service_date'],
    $latestService['service_date']
);
$stmt->execute();
$agg = $stmt->get_result()->fetch_assoc();

if (!$agg || $agg['total_fuel'] <= 0) {
    echo json_encode([
        "success" => false,
        "reason" => "no_fuel_between_services"
    ]);
    exit;
}

/* =========================
   STEP 4: CALCULATIONS
========================= */
$avg_mileage  = round($distance_km / $agg['total_fuel'], 2);
$running_cost = round($agg['total_cost'] / $distance_km, 2);

/* =========================
   RESPONSE
========================= */
echo json_encode([
    "success" => true,
    "mode_used" => "service_based_verified",
    "distance_km" => $distance_km,
    "average_mileage_kmpl" => $avg_mileage,
    "running_cost_per_km" => $running_cost,
    "fuel_used_liters" => round($agg['total_fuel'], 2),
    "fuel_cost" => round($agg['total_cost'], 2),
    "last_mileage_update" =>
        date("d M Y", strtotime($latestService['service_date']))
]);
