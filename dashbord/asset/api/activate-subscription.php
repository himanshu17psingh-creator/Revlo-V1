<?php
header("Content-Type: application/json");
ini_set('display_errors', 0);
error_reporting(E_ALL);


require_once "../../../db_connect.php";

//  JSON body

$data = json_decode(file_get_contents("php://input"), true);

$payment_id = $data["payment_id"] ?? null;

if (!$payment_id) {
    echo json_encode([
        "success" => false,
        "message" => "Missing payment_id"
    ]);
    exit;
}

/* get payment */

$sqlPay = "SELECT * FROM payments WHERE id = $payment_id LIMIT 1";
$resPay = mysqli_query($conn, $sqlPay);

if (!$pay = mysqli_fetch_assoc($resPay)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid payment"
    ]);
    exit;
}

$user_id = $pay["user_id"];
$plan_id = $pay["plan_id"];

/* get subscription */

$sqlSub = "SELECT * FROM subscriptions 
WHERE user_id = $user_id 
AND plan_id = $plan_id 
AND status = 'pending'
ORDER BY id DESC
LIMIT 1";

$resSub = mysqli_query($conn, $sqlSub);

if (!$sub = mysqli_fetch_assoc($resSub)) {
    echo json_encode([
        "success" => false,
        "message" => "Subscription not found"
    ]);
    exit;
}

$sub_id = $sub["id"];

/* activate subscription */

$sql1 = "UPDATE subscriptions 
SET status = 'active', payment_id = $payment_id
WHERE id = $sub_id";

mysqli_query($conn, $sql1);

/* update payment */

$sql2 = "UPDATE payments 
SET status = 'paid', gateway = 'test'
WHERE id = $payment_id";

mysqli_query($conn, $sql2);

echo json_encode([
    "success" => true
]);