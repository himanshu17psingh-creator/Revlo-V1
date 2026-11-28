<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — set-active-vehicle.php
   Sets the active vehicle in session.
   Called when user switches vehicle (select dropdown / modal).
   No DB column changes needed — session-only.

   ── SECURITY HARDENING (this revision) ──
   Added CSRF validation. This endpoint is web-only (session
   auth only, no mobile/JWT path exists or is planned for it
   here) — see csrf-check.php for the shared check. Everything
   else in this file is unchanged from the previous version;
   auth and ownership-check logic here were already correct.
   ═══════════════════════════════════════════════════════════ */

session_start();
header('Content-Type: application/json');

require '../../../db_connect.php';
require __DIR__ . '/csrf-check.php';

/* ── AUTH ── */
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

/* ── CSRF ──
   Checked only after confirming a session exists. ── */
revlo_verify_csrf();

/* ── INPUT ── */
$data       = json_decode(file_get_contents("php://input"), true);
$vehicle_id = isset($data['vehicle_id']) ? (int)$data['vehicle_id'] : 0;

if (!$vehicle_id) {
    echo json_encode(['success' => false, 'message' => 'Vehicle ID missing']);
    exit;
}

/* ── OWNERSHIP CHECK ── */
$stmt = $conn->prepare(
    "SELECT id FROM vehicles WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $vehicle_id, $userId);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized vehicle']);
    exit;
}

/* ── SET SESSION ── */
$_SESSION['active_vehicle_id'] = $vehicle_id;

echo json_encode(['success' => true]);