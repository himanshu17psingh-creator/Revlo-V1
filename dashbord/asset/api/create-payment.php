<?php
header("Content-Type: application/json");


require_once "../../../db_connect.php";

// 🔥 Read JSON body (IMPORTANT)
$data = json_decode(file_get_contents("php://input"), true);

$user_id = $data["user_id"] ?? null;
$subscription_id = $data["subscription_id"] ?? null;

if (!$user_id || !$subscription_id) {
    echo json_encode([
        "success" => false,
        "message" => "Missing data"
    ]);
    exit;
}

/* get subscription */

$sqlSub = "SELECT * FROM subscriptions WHERE id = $subscription_id LIMIT 1";
$resSub = mysqli_query($conn, $sqlSub);

if (!$sub = mysqli_fetch_assoc($resSub)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid subscription"
    ]);
    exit;
}

/* get plan */

$plan_id = $sub["plan_id"];

$sqlPlan = "SELECT * FROM plans WHERE id = $plan_id LIMIT 1";
$resPlan = mysqli_query($conn, $sqlPlan);

$plan = mysqli_fetch_assoc($resPlan);

$amount = $plan["price"];

/* insert payment */

$sql = "INSERT INTO payments
(user_id, plan_id, amount, gateway, status)
VALUES
($user_id, $plan_id, $amount, 'pending', 'pending')";

mysqli_query($conn, $sql);

$payment_id = mysqli_insert_id($conn);

echo json_encode([
    "success" => true,
    "payment_id" => $payment_id,
    "amount" => $amount
]);