<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-active-vehicle.php (Production Ready)
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json');

require __DIR__ . '/../../../db_connect.php';

 $userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

 $userId = (int)$userId;

 $vehicleId = $_SESSION['active_vehicle_id'] ?? null;

if (!$vehicleId) {
    $s = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? ORDER BY created_at ASC LIMIT 1");
    $s->bind_param("i", $userId);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    $vehicleId = $row['id'] ?? null;
}

if (!$vehicleId) {
    echo json_encode(["success" => false, "message" => "No vehicles found"]);
    exit;
}

 $vehicleId = (int)$vehicleId;

 $chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
 $chk->bind_param("ii", $vehicleId, $userId);
 $chk->execute();

if ($chk->get_result()->num_rows === 0) {
    $_SESSION['active_vehicle_id'] = null;

    $s2 = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? ORDER BY created_at ASC LIMIT 1");
    $s2->bind_param("i", $userId);
    $s2->execute();
    $row2 = $s2->get_result()->fetch_assoc();
    $s2->close();

    if (!$row2) {
        echo json_encode(["success" => false, "message" => "No vehicles found"]);
        exit;
    }

    $vehicleId = (int)$row2['id'];
}

 $_SESSION['active_vehicle_id'] = $vehicleId;

 $vStmt = $conn->prepare("
    SELECT id, name, reg_no, image_path
    FROM vehicles
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
 $vStmt->bind_param("ii", $vehicleId, $userId);
 $vStmt->execute();
 $vehicle = $vStmt->get_result()->fetch_assoc();

if (!$vehicle) {
    echo json_encode(["success" => false, "message" => "Vehicle not found"]);
    exit;
}

echo json_encode([
    "success" => true,
    "vehicle" => [
        "id"         => (int)$vehicle['id'],
        "name"       => $vehicle['name'],
        "reg_no"     => $vehicle['reg_no'],
        "image_path" => $vehicle['image_path']
    ]
]);