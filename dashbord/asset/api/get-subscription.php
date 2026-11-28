<?php
header("Content-Type: application/json");

require_once "../../db_connect.php";

$user_id = $_GET["user_id"] ?? 0;

$sql = "SELECT * FROM subscriptions 
        WHERE user_id = $user_id 
        AND status = 'active'
        AND end_date > NOW()
        LIMIT 1";

$result = mysqli_query($conn, $sql);

if ($row = mysqli_fetch_assoc($result)) {

    echo json_encode([
        "active" => true,
        "subscription" => $row
    ]);

} else {

    echo json_encode([
        "active" => false
    ]);

}