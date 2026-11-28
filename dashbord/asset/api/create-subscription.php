<?php
header("Content-Type: application/json");
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once "../../../db_connect.php";

// read raw JSON

$data = json_decode(file_get_contents("php://input"), true);

$user_id = $data['user_id'] ?? null;
$plan_id = $data['plan_id'] ?? null;

if (!$user_id || !$plan_id) {
    echo json_encode([
        "success" => false,
        "message" => "Missing data"
    ]);
    exit;
}

/* get plan */

$sqlPlan = "SELECT * FROM plans WHERE id = $plan_id LIMIT 1";
$resPlan = mysqli_query($conn, $sqlPlan);

if (!$resPlan || !($plan = mysqli_fetch_assoc($resPlan))) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid plan"
    ]);
    exit;
}

$duration = $plan["duration_days"];

/* dates */

$start = date("Y-m-d H:i:s");
$end = date("Y-m-d H:i:s", strtotime("+$duration days"));

/* insert pending subscription */

$sql = "INSERT INTO subscriptions 
(user_id, plan_id, start_date, end_date, status)
VALUES 
($user_id, $plan_id, '$start', '$end', 'pending')";

if (!mysqli_query($conn, $sql)) {
    echo json_encode([
        "success" => false,
        "message" => "Insert failed"
    ]);
    exit;
}

$sub_id = mysqli_insert_id($conn);

echo json_encode([
    "success" => true,
    "subscription_id" => $sub_id
]);

exit;