<?php
session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_id']) && !isset($_GET['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

/* ---------- USER ---------- */
$user_id = $_SESSION['user_id'] ?? (int) $_GET['user_id'];

/* ---------- VEHICLE ---------- */
$vehicle_id =
    $_SESSION['active_vehicle_id']
    ?? ($_GET['vehicle_id'] ?? null);

if (!$vehicle_id) {
    echo json_encode([
        "success" => false,
        "message" => "No active vehicle"
    ]);
    exit;
}

/* ---------- QUERY ---------- */
$stmt = $conn->prepare("
    SELECT
    id,
    service_type,
    DATE(service_date) AS date,
    workshop,
    odometer_km,
    next_service_km,
    service_cost,
    engine_notes,
    brake_notes,
    tyre_notes,
    proof_path
FROM services
WHERE user_id = ?
AND vehicle_id = ?
ORDER BY service_date DESC
");

$stmt->bind_param("ii", $user_id, $vehicle_id);
$stmt->execute();

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $data
]);

$stmt->close();
$conn->close();
