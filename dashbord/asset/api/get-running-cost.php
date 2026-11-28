<?php
session_start();
header("Content-Type: application/json");
require "../../../db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id    = $_SESSION['user_id'];
$vehicle_id = $_GET['vehicle_id'] ?? null;

if (!$vehicle_id) {
    echo json_encode(["success" => false, "message" => "Vehicle ID required"]);
    exit;
}

/*  Distance from services */

$stmt = $conn->prepare("
    SELECT 
        MIN(odometer_km) AS start_km,
        MAX(odometer_km) AS end_km
    FROM services
    WHERE vehicle_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$distanceRow = $stmt->get_result()->fetch_assoc();

if (!$distanceRow['start_km'] || !$distanceRow['end_km']) {
    echo json_encode([
        "success" => true,
        "enough_data" => false,
        "message" => "At least two services required"
    ]);
    exit;
}

$distance_km = $distanceRow['end_km'] - $distanceRow['start_km'];

/*  Fuel cost  */

$stmt = $conn->prepare("
    SELECT IFNULL(SUM(fuel_cost), 0) AS fuel_cost
    FROM refuels
    WHERE vehicle_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$fuel_cost = $stmt->get_result()->fetch_assoc()['fuel_cost'];

/* --------- Service cost */

$stmt = $conn->prepare("
    SELECT IFNULL(SUM(service_cost), 0) AS service_cost
    FROM services
    WHERE vehicle_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$service_cost = $stmt->get_result()->fetch_assoc()['service_cost'];

/*  Final calculation  */

$total_cost = $fuel_cost + $service_cost;
$running_cost_per_km = $distance_km > 0
    ? round($total_cost / $distance_km, 2)
    : 0;

echo json_encode([
    "success" => true,
    "distance_km" => $distance_km,
    "fuel_cost" => $fuel_cost,
    "service_cost" => $service_cost,
    "total_cost" => $total_cost,
    "running_cost_per_km" => $running_cost_per_km
]);
