<?php
ob_clean();
ini_set('display_errors', 0);
error_reporting(0);

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

// auth 

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$userId = $_SESSION['user_id'];

// input validation

$vehicleId = $_GET['vehicle_id'] ?? null;

if (!$vehicleId) {
    echo json_encode([
        "success" => false,
        "message" => "vehicle_id required"
    ]);
    exit;
}

// ownership checkment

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

// fuel cost summary

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(fuel_cost), 0) AS total_cost
    FROM refuels
    WHERE user_id = ?
      AND vehicle_id = ?
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");

$stmt->bind_param("ii", $userId, $vehicleId);
$stmt->execute();

$result = $stmt->get_result()->fetch_assoc();

$totalCost = (float)$result['total_cost'];




// for the response 

echo json_encode([
    "success" => true,
    "fuel_cost" => round($totalCost, 2)
]);
