<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/save-earning-input.php  (v1)

   Saves the owner's average take-home earning per km for the
   Garage recovery section. Writes ONLY vehicles.recovery_earning_per_km
   — never charge_rate (that belongs to shift tracking).

   Rules (same shape as the other write endpoints):
     - POST only
     - user_id from the session only
     - CSRF token checked (header X-CSRF-Token or POST csrf_token)
     - ownership enforced in the UPDATE itself (WHERE id AND user_id)
     - empty value clears the saved number; otherwise 0 < value <= 500

   CSRF NOTE: your CSRF audit mentions a shared csrf-check.php helper.
   I haven't seen its interface, so the check below is self-contained and
   compares against $_SESSION['csrf_token'] (the same token garage.php puts
   in its <meta name="csrf-token">). If you'd rather use the shared helper,
   swap it in for the block marked "CSRF".
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/../../../db_connect.php";

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, "Method not allowed");
}

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    respond(false, "Unauthorized — please log in again");
}
$userId = (int) $_SESSION['user_id'];

/* ---------- CSRF ---------- */
$sentToken     = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
$expectedToken = $_SESSION['csrf_token'] ?? '';

if ($expectedToken === '' || !hash_equals($expectedToken, (string) $sentToken)) {
    http_response_code(403);
    respond(false, "Security check failed — please refresh the page and try again");
}

if (!$conn) {
    respond(false, "Database connection failed");
}

/* ---------- INPUT ---------- */
$vehicleId = isset($_POST['vehicle_id']) ? (int) $_POST['vehicle_id'] : 0;
if ($vehicleId <= 0) {
    respond(false, "No vehicle specified");
}

$raw = isset($_POST['earning_per_km']) ? trim((string) $_POST['earning_per_km']) : '';

try {

    if ($raw === '') {
        /* Empty = clear the saved number */
        $stmt = $conn->prepare("UPDATE vehicles SET recovery_earning_per_km = NULL WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $vehicleId, $userId);
        $stmt->execute();

        respond(true, "Cleared", ["earning_per_km" => null]);
    }

    if (!is_numeric($raw)) {
        respond(false, "Please enter a number");
    }

    $earning = round((float) $raw, 2);

    if ($earning <= 0 || $earning > 500) {
        respond(false, "Enter an amount between ₹0 and ₹500 per km");
    }

    $stmt = $conn->prepare("UPDATE vehicles SET recovery_earning_per_km = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("dii", $earning, $vehicleId, $userId);
    $stmt->execute();

    /* affected_rows is 0 both for "not your vehicle" and "same value as before",
       so confirm ownership explicitly instead of guessing from it. */
    $chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
    $chk->bind_param("ii", $vehicleId, $userId);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) {
        respond(false, "Vehicle not found");
    }

    respond(true, "Saved", ["earning_per_km" => $earning]);

} catch (Throwable $e) {
    error_log("save-earning-input error: " . $e->getMessage());
    respond(false, "Could not save right now");
}