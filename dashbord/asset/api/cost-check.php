<?php
ob_clean();
ini_set('display_errors', 0);
error_reporting(0);

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";


//    AUTH CHECK for both mobil and web

$userId = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

if (!$userId) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$userId = (int)$userId;






// INPUT VALIDATION

$vehicleId = $_GET['vehicle_id'] ?? null;

if (!$vehicleId) {
    echo json_encode([
        "success" => false,
        "message" => "vehicle_id required"
    ]);
    exit;
}

// OWNERSHIP CHECK

$check = $conn->prepare("
    SELECT id FROM vehicles
    WHERE id = ? AND user_id = ?
");
$check->bind_param("ii", $vehicleId, $userId);
$check->execute();

if ($check->get_result()->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized vehicle"
    ]);
    exit;
}

// FUEL COST QUERY

// CURRENT 30 DAYS

$stmt1 = $conn->prepare("
    SELECT COALESCE(SUM(fuel_cost),0) AS total_cost
    FROM refuels
    WHERE user_id = ?
    AND vehicle_id = ?
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");

$stmt1->bind_param("ii", $userId, $vehicleId);
$stmt1->execute();
$res1 = $stmt1->get_result()->fetch_assoc();

$currentCost = (float)$res1['total_cost'];



// PREVIOUS 30 DAYS (30–60 days ago)

$stmt2 = $conn->prepare("
    SELECT COALESCE(SUM(fuel_cost),0) AS total_cost
    FROM refuels
    WHERE user_id = ?
    AND vehicle_id = ?
    AND created_at BETWEEN
        DATE_SUB(CURDATE(), INTERVAL 60 DAY)
        AND DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");

$stmt2->bind_param("ii", $userId, $vehicleId);
$stmt2->execute();
$res2 = $stmt2->get_result()->fetch_assoc();

$lastMonthCost = (float)$res2['total_cost'];




// RESPONSE 

echo json_encode([
    "success" => true,
    "fuel_cost" => round($currentCost, 2),
    "last_month_fuel_cost" => round($lastMonthCost, 2)
]);



