<?php

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* =========================
   AUTH
========================= */

$user_id = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

if(!$user_id){
    echo json_encode(["success"=>false]);
    exit;
}

$user_id = (int)$user_id;

/* =========================
   VEHICLE
========================= */

$vehicle_id = $_GET['vehicle_id'] ?? ($_SESSION['active_vehicle_id'] ?? null);

if(!$vehicle_id){
    echo json_encode(["success"=>false]);
    exit;
}

$vehicle_id = (int)$vehicle_id;

/* =========================
   VEHICLE INFO
========================= */

$stmt = $conn->prepare("
SELECT tank_capacity, company_mileage
FROM vehicles
WHERE id = ? AND user_id = ?
");

$stmt->bind_param("ii",$vehicle_id,$user_id);
$stmt->execute();

$vehicle = $stmt->get_result()->fetch_assoc();

if(!$vehicle){
    echo json_encode(["success"=>false]);
    exit;
}

$tank_capacity   = (float)$vehicle['tank_capacity'];
$company_mileage = (float)$vehicle['company_mileage'];


   // LAST TWO ODOMETER


$stmt = $conn->prepare("
SELECT id, odometer_km, created_at
FROM refuels
WHERE vehicle_id = ?
AND odometer_km IS NOT NULL
ORDER BY id DESC
LIMIT 2
");

$stmt->bind_param("i",$vehicle_id);
$stmt->execute();

$res = $stmt->get_result();

if($res->num_rows < 2){
    echo json_encode(["success"=>false]);
    exit;
}

$latest = $res->fetch_assoc();
$previous = $res->fetch_assoc();

$distance = $latest['odometer_km'] - $previous['odometer_km'];

if($distance <= 0){
    echo json_encode(["success"=>false]);
    exit;
}

/* =========================
   FUEL BETWEEN REFUELS
========================= */

$stmt = $conn->prepare("
SELECT
SUM(fuel_liters) total_fuel,
SUM(fuel_cost) total_cost
FROM refuels
WHERE vehicle_id = ?
AND id > ?
AND id <= ?
");

$stmt->bind_param(
"iii",
$vehicle_id,
$previous['id'],
$latest['id']
);

$stmt->execute();

$agg = $stmt->get_result()->fetch_assoc();

$total_fuel = (float)$agg['total_fuel'];
$total_cost = (float)$agg['total_cost'];

$avg_mileage = $distance / $total_fuel;

$running_cost = $total_cost / $distance;

/* =========================
   CURRENT TANK
========================= */

$stmt = $conn->prepare("
SELECT virtual_fuel_liters
FROM refuels
WHERE vehicle_id = ?
ORDER BY id DESC
LIMIT 1
");

$stmt->bind_param("i",$vehicle_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$remaining_fuel = (float)$row['virtual_fuel_liters'];

/* =========================
   RANGE
========================= */

$remaining_range = $remaining_fuel * $avg_mileage;

$fuel_percentage = 0;

if($tank_capacity > 0){
$fuel_percentage =
($remaining_fuel / $tank_capacity) * 100;
}

/* =========================
   EFFICIENCY
========================= */

$efficiency_score = null;

if($company_mileage > 0){
$efficiency_score =
min(round(($avg_mileage/$company_mileage)*100),100);
}

/* =========================
   RESPONSE
========================= */

echo json_encode([

"success"=>true,

"average_mileage_kmpl"=>round($avg_mileage,2),

"running_cost_per_km"=>round($running_cost,2),

"remaining_fuel_liters"=>round($remaining_fuel,2),

"remaining_range_km"=>round($remaining_range),

"fuel_percentage"=>round($fuel_percentage,1),

"tank_capacity"=>$tank_capacity,

"efficiency_score"=>$efficiency_score

]);