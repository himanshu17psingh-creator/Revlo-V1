<?php
header("Content-Type: application/json; charset=UTF-8");
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . "/../../../db_connect.php";

/* =========================
   AUTH (WEB + MOBILE)
========================= */
session_start();

$user_id =
    $_SESSION['user_id']
    ?? ($_POST['user_id'] ?? null);

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int)$user_id;

/* =========================
   FILE CHECK
========================= */
if (
    !isset($_FILES['image']) ||
    $_FILES['image']['error'] !== UPLOAD_ERR_OK
) {
    echo json_encode([
        "success" => false,
        "message" => "No valid image uploaded"
    ]);
    exit;
}

$image = $_FILES['image'];

/* =========================
   VALIDATE EXTENSION
========================= */
$allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
$ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid image type"
    ]);
    exit;
}

/* =========================
   PATH SETUP
========================= */
$baseDir = __DIR__ . "/../../../uploads/users/user_$user_id/profile/";

if (!is_dir($baseDir)) {
    mkdir($baseDir, 0777, true);
}

/* =========================
   DELETE OLD IMAGE
========================= */
$stmt = $conn->prepare(
    "SELECT profile_image FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();

if (!empty($old['profile_image'])) {
    $oldPath = __DIR__ . "/../../../" . $old['profile_image'];
    if (file_exists($oldPath)) {
        unlink($oldPath);
    }
}

/* =========================
   SAVE FILE
========================= */
$fileName = "avatar.$ext";
$targetPath = $baseDir . $fileName;

if (!move_uploaded_file($image['tmp_name'], $targetPath)) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to save image"
    ]);
    exit;
}

/* =========================
   SAVE DB PATH
========================= */
$imagePath = "uploads/users/user_$user_id/profile/$fileName";

$stmt = $conn->prepare(
    "UPDATE users SET profile_image = ? WHERE id = ?"
);
$stmt->bind_param("si", $imagePath, $user_id);
$stmt->execute();

/* =========================
   RESPONSE
========================= */
echo json_encode([
    "success" => true,
    "profile_image" => $imagePath
]);
exit;
