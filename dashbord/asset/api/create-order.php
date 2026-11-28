<?php
header("Content-Type: application/json");
ini_set('display_errors', 0);
error_reporting(E_ALL);



require_once "../../../db_connect.php";
require_once "helpers/razorpay_config.php";

// 🔥 Read JSON body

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

$sql = "SELECT * FROM payments WHERE id = $payment_id";
$res = mysqli_query($conn, $sql);

$pay = mysqli_fetch_assoc($res);

$amount = $pay["amount"] * 100;

/* create order */

$data = [
    "amount" => $amount,
    "currency" => "INR",
    "receipt" => "pay_$payment_id"
];

$auth = base64_encode(RAZORPAY_KEY_ID . ":" . RAZORPAY_KEY_SECRET);

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "https://api.razorpay.com/v1/orders");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Basic " . $auth
]);

$response = curl_exec($ch);

if ($response === false) {
    echo curl_error($ch);
} else {
    echo $response;
}

curl_close($ch);