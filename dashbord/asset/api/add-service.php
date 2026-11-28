<?php

// for the checking the error 

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// for the session

session_start();
header("Content-Type: application/json");

//  path 

require "../../../db_connect.php";

// authentication

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// input

$data = json_decode(file_get_contents("php://input"), true);

$vehicle_id   = $data['vehicle_id']   ?? null;
$service_date = $data['service_date'] ?? null;
$odometer_km  = $data['odometer_km']  ?? null;
$service_cost = $data['service_cost'] ?? 0;
$notes        = $data['notes']        ?? null;

if (!$vehicle_id || !$service_date || !$odometer_km) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields"
    ]);
    exit;
}

// ownership verification

$stmt = $conn->prepare(
    "SELECT id FROM vehicles WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized vehicle"
    ]);
    exit;
}


// Always validate against highest odometer reading

$stmt = $conn->prepare(
    "SELECT odometer_km
     FROM services
     WHERE vehicle_id = ?
     ORDER BY odometer_km DESC
     LIMIT 1"
);
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    if ((float)$odometer_km <= (float)$row['odometer_km']) {
        echo json_encode([
            "success" => false,
            "message" => "Odometer must be greater than last recorded reading"
        ]);
        exit;
    }
}

// for the transaction ( of data modelling )

$conn->begin_transaction();

try { 
// inserting the data 

    $stmt = $conn->prepare("
        INSERT INTO services
            (user_id, vehicle_id, service_date, odometer_km, service_cost, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

// CORRECT TYPES:
    // i i s d d s
    $stmt->bind_param(
        "iisdds",
        $user_id,
        $vehicle_id,
        $service_date,
        $odometer_km,
        $service_cost,
        $notes
    );

    if (!$stmt->execute()) {
        throw new Exception("Service insert failed");
    }

    // vehicle summary

    $stmt2 = $conn->prepare(
        "UPDATE vehicles
         SET last_service_date = ?
         WHERE id = ?"
    );
    $stmt2->bind_param("si", $service_date, $vehicle_id);

    if (!$stmt2->execute()) {
        throw new Exception("Vehicle update failed");
    }

    // commit
    $conn->commit(
        
    );

    echo json_encode([
        "success" => true,
        "message" => "Service saved successfully"
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
