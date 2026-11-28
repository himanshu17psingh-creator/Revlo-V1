<?php

ob_clean();
ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json");

require "../../../db_connect.php";

$place_id = $_GET['place_id'] ?? null;

if (!$place_id) {
    echo json_encode([
        "success" => false,
        "message" => "place_id required"
    ]);
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        petrol_price,
        diesel_price,
        cng_price,
        queue_time,
        updated_at
    FROM station_prices
    WHERE place_id = ?
");

$stmt->bind_param("s", $place_id);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    // temporary benchmark to calculate savings
    
    $avg_petrol_price = 105;

    $saving_per_litre = $avg_petrol_price - $row['petrol_price'];

    if ($saving_per_litre < 0) {
        $saving_per_litre = 0;
    }

    $saving_5l = $saving_per_litre * 5;

    echo json_encode([
        "success" => true,
        "data" => [
            "petrol_price" => $row['petrol_price'],
            "diesel_price" => $row['diesel_price'],
            "cng_price" => $row['cng_price'],
            "queue_time" => $row['queue_time'],
            "updated_at" => $row['updated_at'],
            "saving_per_litre" => round($saving_per_litre, 2),
            "saving_5l" => round($saving_5l, 2)
        ]
    ]);

} else {

    echo json_encode([
        "success" => false,
        "data" => null
    ]);

}

$stmt->close();
$conn->close();