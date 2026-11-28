<?php
session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";



// Resolve user_id
$user_id = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

// Resolve vehicle_id
$vehicle_id = $_SESSION['active_vehicle_id'] ?? ($_GET['vehicle_id'] ?? null);

// Validate
if (!$user_id || !$vehicle_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized or vehicle not selected"
    ]);
    exit;
}

$user_id    = (int) $user_id;
$vehicle_id = (int) $vehicle_id;

/*
|--------------------------------------------------------------------------
| OWNERSHIP CHECK (SECURITY)
|--------------------------------------------------------------------------
*/
$check = $conn->prepare("
    SELECT id FROM vehicles
    WHERE id = ? AND user_id = ?
");
$check->bind_param("ii", $vehicle_id, $user_id);
$check->execute();

if ($check->get_result()->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized vehicle"
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| VEHICLE FUEL TOTAL
|--------------------------------------------------------------------------
| Extended to also return total_refuels (row count) and total_liters
| (sum of fuel_liters), alongside the original total_fuel_cost — all
| from the same query, same WHERE scope, so the three numbers can
| never disagree with each other.
*/
$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(fuel_cost), 0)   AS total_fuel_cost,
        COALESCE(SUM(fuel_liters), 0) AS total_liters,
        COUNT(*)                      AS total_refuels
    FROM refuels
    WHERE user_id = ?
      AND vehicle_id = ?
");

$stmt->bind_param("ii", $user_id, $vehicle_id);
$stmt->execute();

$result = $stmt->get_result()->fetch_assoc();

echo json_encode([
    "success"       => true,
    "total"         => round((float)$result['total_fuel_cost'], 2),
    "total_liters"  => round((float)$result['total_liters'], 2),
    "total_refuels" => (int)$result['total_refuels']
]);

$stmt->close();
$conn->close();