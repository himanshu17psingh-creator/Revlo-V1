<?php

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false
    ]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$vehicle_id = (int)($_SESSION['active_vehicle_id'] ?? 0);

$stmt = $conn->prepare("
    SELECT MAX(odometer_km) AS current_odometer
    FROM refuels
    WHERE user_id = ?
    AND vehicle_id = ?
");

$stmt->bind_param("ii", $user_id, $vehicle_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

echo json_encode([
    "success" => true,
    "current_odometer" => (int)($row['current_odometer'] ?? 0)
]);