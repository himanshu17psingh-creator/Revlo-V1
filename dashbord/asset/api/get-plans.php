<?php
header("Content-Type: application/json");
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once "../../../db_connect.php";

if (!$conn) {
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]);
    exit;
}

$sql = "SELECT * FROM plans WHERE is_active = 1";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        "success" => false,
        "message" => "Query failed"
    ]);
    exit;
}

$plans = [];

while ($row = mysqli_fetch_assoc($result)) {
    $plans[] = $row;
}

echo json_encode([
    "success" => true,
    "plans" => $plans
]);

exit;