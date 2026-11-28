<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — upload-vehicle-image.php

   ── SECURITY HARDENING (this revision) ──
   PREVIOUSLY: this endpoint accepted a $_POST['user_id'] as a
   fallback identity whenever no PHP session was present (the
   "mobile" branch of a hybrid auth pattern). That meant anyone
   could POST an arbitrary user_id + vehicle_id pair, and as
   long as that pair existed together in the vehicles table,
   the ownership check would pass and the request could
   overwrite that vehicle's photo — with no actual proof of
   identity behind the user_id at all.

   NOW: session auth only. This endpoint is web-only until a
   real mobile auth mechanism (JWT) is designed and wired in
   deliberately — see note below. A POSTed user_id is no longer
   read or trusted anywhere in this file.

   MOBILE TODO: this app has JWT used elsewhere on mobile, but
   not yet wired into this endpoint. When that's ready, add an
   explicit branch here that reads `Authorization: Bearer
   <token>`, verifies the JWT signature, and pulls user_id from
   its verified claims — never from a raw POST field. Bearer
   tokens don't need the CSRF check below (that protection is
   specifically for cookie-based session auth); only gate the
   session branch with revlo_verify_csrf(), as written here.

   Everything below this point — file validation, save path,
   DB update — is unchanged from the previous version.
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(0);

session_start();
header("Content-Type: application/json");

require_once "../../../db_connect.php";
require_once __DIR__ . "/csrf-check.php";

/* ── AUTH (web/session only — see note above) ── */
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id = (int)$user_id;

/* ── CSRF ──
   Checked only after confirming a session exists. The upload
   form in dashboard.php's photo-upload flow sends this as a
   csrf_token field in the same FormData as the image, since
   setting a custom header alongside a multipart file upload is
   extra friction for no real benefit here — see csrf-check.php,
   which reads either the header or this field. ── */
revlo_verify_csrf();

$vehicle_id = isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0;

if (!$vehicle_id || !isset($_FILES['image'])) {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

/* ── OWNERSHIP CHECK ── */
$chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$chk->bind_param("ii", $vehicle_id, $user_id);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized vehicle"]);
    exit;
}

/* ── FILE VALIDATION ── */
$image = $_FILES['image'];

if ($image['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Upload failed"]);
    exit;
}

$allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'];
$ext        = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    echo json_encode(["success" => false, "message" => "Invalid image type"]);
    exit;
}

/* ── SAVE FILE ── */
$baseDir = __DIR__ . "/../../../uploads/users/user_{$user_id}/vehicles/vehicle_{$vehicle_id}/images/cover/";

if (!is_dir($baseDir)) {
    mkdir($baseDir, 0777, true);
}

$fileName   = "cover." . $ext;
$targetPath = $baseDir . $fileName;

if (!move_uploaded_file($image['tmp_name'], $targetPath)) {
    echo json_encode(["success" => false, "message" => "File save failed"]);
    exit;
}

/* ── UPDATE DB ── */
$imagePathForDB = "uploads/users/user_{$user_id}/vehicles/vehicle_{$vehicle_id}/images/cover/{$fileName}";

$stmt = $conn->prepare("UPDATE vehicles SET image_path = ? WHERE id = ? AND user_id = ?");
$stmt->bind_param("sii", $imagePathForDB, $vehicle_id, $user_id);

if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => "DB update failed"]);
    exit;
}

echo json_encode([
    "success"    => true,
    "image_path" => $imagePathForDB
]);
