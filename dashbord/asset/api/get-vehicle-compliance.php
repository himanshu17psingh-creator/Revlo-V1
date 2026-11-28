<?php
// ===================================
// Get Vehicle Compliance Status
// ===================================

ini_set('display_errors', 0);
error_reporting(0);

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* =========================
   AUTH CHECK
========================= */
$userId = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);
$vehicleId = $_SESSION['active_vehicle_id'] ?? ($_GET['vehicle_id'] ?? null);

if (!$userId || !$vehicleId) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$userId = (int) $userId;
$vehicleId = (int) $vehicleId;


// fetching the vehicle data 

$stmt = $conn->prepare("
    SELECT 
        purchase_date,
        insurance_valid_till,
        pollution_expiry
    FROM vehicles
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $vehicleId, $userId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    echo json_encode([
        "success" => false,
        "message" => "Vehicle not found"
    ]);
    exit;
}

// helpers for the 

$today = new DateTime();

/*  VEHICLE AGE  */

$vehicleAgeText = "—";
if (!empty($result['purchase_date'])) {
    $purchaseDate = new DateTime($result['purchase_date']);
    $diff = $purchaseDate->diff($today);

    if ($diff->y > 0) {
        $vehicleAgeText = $diff->y . " year" . ($diff->y > 1 ? "s" : "");
        if ($diff->m > 0) {
            $vehicleAgeText .= " " . $diff->m . " month" . ($diff->m > 1 ? "s" : "");
        }
    } else {
        $vehicleAgeText = $diff->m . " month" . ($diff->m != 1 ? "s" : "");
    }
}

/* ---- INSURANCE STATUS ---- */

$insuranceText = "Not added";

if (!empty($result['insurance_valid_till'])) {
    $insuranceDate = new DateTime($result['insurance_valid_till']);
    $daysLeft = (int) $today->diff($insuranceDate)->format("%r%a");

    if ($daysLeft < 0) {
        $insuranceText = "Expired";
    } elseif ($daysLeft <= 30) {
        $insuranceText = "Expiring soon (" . $insuranceDate->format("d M Y") . ")";
    } else {
        $insuranceText = "Valid (" . $insuranceDate->format("d M Y") . ")";
    }
}

/* ---- PUC STATUS ---- */

$pucText = "Not added";

if (!empty($result['pollution_expiry'])) {
    $pucDate = new DateTime($result['pollution_expiry']);
    $daysLeft = (int) $today->diff($pucDate)->format("%r%a");

    if ($daysLeft < 0) {
        $pucText = "Expired";
    } else {
        $pucText = "Valid (" . $pucDate->format("d M Y") . ")";
    }
}

// for the response

echo json_encode([
    "success" => true,
    "data" => [
        "vehicle_age" => $vehicleAgeText,
        "insurance"   => $insuranceText,
        "puc"         => $pucText
    ]
]);
