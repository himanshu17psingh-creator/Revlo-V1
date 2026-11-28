<?php
session_start();
header("Content-Type: application/json");
require_once "../../../db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id    = (int)$_SESSION['user_id'];
$vehicle_id = isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0;

if (!$vehicle_id) {
    echo json_encode(["success" => false, "message" => "Invalid vehicle"]);
    exit;
}

/* FETCH IMAGE PATH */

$stmt = $conn->prepare(
    "SELECT image_path FROM vehicles WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res || !$res['image_path']) {
    echo json_encode(["success" => true]);
    exit;
}

/* DELETE FILE */

$filePath = realpath(__DIR__ . "/../../../" . $res['image_path']);

if ($filePath && file_exists($filePath)) {
    unlink($filePath);
}


/*  RESET DB  */

$stmt = $conn->prepare(
    "UPDATE vehicles SET image_path = NULL WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();

echo json_encode(["success" => true]);
exit;
