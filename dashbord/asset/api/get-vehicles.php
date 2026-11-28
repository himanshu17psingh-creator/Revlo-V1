<?php
session_start();
header("Content-Type: application/json");
require_once __DIR__ . "/../../../db_connect.php";




//  Resolve user_id

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id && isset($_GET['user_id'])) {
    $user_id = (int) $_GET['user_id'];
}

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "vehicles" => [],
        "message" => "Unauthorized"
    ]);
    exit;
}

//  Resolve active vehicle for web

$active_vehicle_id = $_SESSION['active_vehicle_id'] ?? null;

$sql = "
    SELECT id, name, reg_no, fuel_type, image_path
    FROM vehicles
    WHERE user_id = ?
    ORDER BY created_at DESC
";




$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$vehicles = [];
while ($row = $result->fetch_assoc()) {
    $vehicles[] = $row;
}

echo json_encode([
    "success" => true,
    "vehicles" => $vehicles
]);
