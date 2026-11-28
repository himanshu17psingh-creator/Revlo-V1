<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/upload-vehicle-document.php
   v: 2026-08-01-vehicle-documents-v1

   Single upload endpoint backing all three Workspace cards
   (Documents / Insurance / Gallery) — they differ only by
   the doc_type sent from the form.

   Security:
   - user_id from session only, never POST
   - vehicle_id ownership verified before any file touches disk
   - MIME type verified from file content (finfo), not filename
   - Random filename on disk — original name never trusted
   - CSRF token required (shared helper, same pattern as the
     other four audited endpoints)
   ═══════════════════════════════════════════════════════════ */

session_start();

// Never let a stray warning/notice leak into JSON output —
// log it instead. Same convention as dashboard.php.
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/../../../config.php';

function respond(bool $ok, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    respond(false, 'Not logged in.');
}

$userId = (int) $_SESSION['user_id'];

/* CSRF — same session-token pattern used in add-vehicle.php /
   edit-vehicle.php (meta tag + $_SESSION['csrf_token']).
   Inlined here so this endpoint has no dependency on an
   external helper file whose location wasn't confirmed. */
$submittedToken = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(403);
    respond(false, 'Invalid or expired session. Please refresh and try again.');
}

/* ── INPUT ── */
$vehicleId = isset($_POST['vehicle_id']) ? (int) $_POST['vehicle_id'] : 0;
$docType   = $_POST['doc_type'] ?? '';

$allowedDocTypes = ['rc', 'invoice', 'insurance', 'puc', 'warranty', 'photo', 'other'];

if ($vehicleId <= 0) {
    respond(false, 'Missing vehicle.');
}

if (!in_array($docType, $allowedDocTypes, true)) {
    respond(false, 'Invalid document type.');
}

/* ── OWNERSHIP CHECK — before touching the filesystem ── */
$ownStmt = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ? LIMIT 1");
$ownStmt->bind_param("ii", $vehicleId, $userId);
$ownStmt->execute();

if (!$ownStmt->get_result()->fetch_assoc()) {
    http_response_code(403);
    respond(false, 'Vehicle not found or not yours.');
}

/* ── FILE VALIDATION ── */
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    respond(false, 'No valid file received.');
}

$file = $_FILES['document'];

$maxBytes = 5 * 1024 * 1024; // 5MB

if ($file['size'] > $maxBytes) {
    respond(false, 'File too large — 5MB max.');
}

/* Verify actual file content, never trust the extension or
   the browser-supplied Content-Type header. */
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowedMimes = [
    'application/pdf' => 'pdf',
    'image/jpeg'       => 'jpg',
    'image/png'        => 'png',
];

if (!isset($allowedMimes[$mimeType])) {
    respond(false, 'Only PDF, JPG, or PNG files are allowed.');
}

$extension = $allowedMimes[$mimeType];

/* ── SAVE — random filename, never the user-supplied one ── */
$uploadDir = __DIR__ . '/../../../uploads/vehicle-documents/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$randomName = bin2hex(random_bytes(16)) . '.' . $extension;
$destPath   = $uploadDir . $randomName;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    respond(false, 'Could not save file.');
}

/* Path stored in DB is relative — matches the existing
   'uploads/services/...' convention used by services.proof_path */
$relativePath = 'uploads/vehicle-documents/' . $randomName;

/* ── INSERT ── */
$insertStmt = $conn->prepare("
    INSERT INTO vehicle_documents (vehicle_id, user_id, doc_type, file_path, file_size)
    VALUES (?, ?, ?, ?, ?)
");
$insertStmt->bind_param("iissi", $vehicleId, $userId, $docType, $relativePath, $file['size']);

if (!$insertStmt->execute()) {
    /* Insert failed — remove the orphaned file rather than
       leave it on disk with no DB record pointing to it. */
    @unlink($destPath);
    respond(false, 'Could not save document record.');
}

respond(true, 'Document uploaded.', [
    'document' => [
        'id'          => $insertStmt->insert_id,
        'doc_type'    => $docType,
        'file_path'   => $relativePath,
        'uploaded_at' => date('c'),
    ],
]);