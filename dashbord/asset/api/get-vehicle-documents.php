<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/get-vehicle-documents.php
   v: 2026-08-01-vehicle-documents-v1

   Read-only list endpoint backing all three Workspace cards.
   Called with ?vehicle_id=X&types=rc,invoice,warranty,puc,other
   for Documents, &types=insurance for Insurance, &types=photo
   for Gallery. Omit `types` to get everything for the vehicle.

   Security:
   - user_id from session only
   - vehicle_id ownership verified before any query runs
   - doc_type values whitelisted against the enum before use
     in the IN(...) clause — never interpolated raw
   ═══════════════════════════════════════════════════════════ */

session_start();

// Never let a stray warning/notice leak into JSON output —
// log it instead. Same convention as dashboard.php.
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';


function respond(bool $ok, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    respond(false, 'Not logged in.');
}

$userId    = (int) $_SESSION['user_id'];
$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;

if ($vehicleId <= 0) {
    respond(false, 'Missing vehicle.');
}

/* ── OWNERSHIP CHECK ── */
$ownStmt = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ? LIMIT 1");
$ownStmt->bind_param("ii", $vehicleId, $userId);
$ownStmt->execute();

if (!$ownStmt->get_result()->fetch_assoc()) {
    http_response_code(403);
    respond(false, 'Vehicle not found or not yours.');
}

/* ── doc_type FILTER — whitelisted, never trusted raw ── */
$validTypes = ['rc', 'invoice', 'insurance', 'puc', 'warranty', 'photo', 'other'];

$requestedTypes = isset($_GET['types'])
    ? array_filter(explode(',', $_GET['types']))
    : $validTypes;

$types = array_values(array_intersect($requestedTypes, $validTypes));

if (empty($types)) {
    respond(true, 'No matching document types.', ['documents' => []]);
}

/* Build IN (?, ?, ...) with the right number of placeholders —
   values are still bound, never string-concatenated. */
$placeholders = implode(',', array_fill(0, count($types), '?'));

$sql = "
    SELECT id, doc_type, file_path, file_size, uploaded_at
    FROM vehicle_documents
    WHERE vehicle_id = ?
      AND user_id = ?
      AND doc_type IN ($placeholders)
    ORDER BY uploaded_at DESC
";

$stmt = $conn->prepare($sql);

/* First two params are ii, then one 's' per doc_type string.
   bind_param requires every argument BY REFERENCE — the spread
   operator (...$types) can't do that, it only passes values,
   which throws a PHP warning that corrupts the JSON output.
   Building an explicit reference array instead. */
   
$paramTypes = "ii" . str_repeat("s", count($types));

$bindParams   = [];
$bindParams[] = $paramTypes;
$bindParams[] = &$vehicleId;
$bindParams[] = &$userId;

foreach ($types as $key => $value) {
    $bindParams[] = &$types[$key];
}

call_user_func_array([$stmt, 'bind_param'], $bindParams);
$stmt->execute();

$result = $stmt->get_result();

$documents = [];

while ($row = $result->fetch_assoc()) {
    $documents[] = [
        'id'          => (int) $row['id'],
        'doc_type'    => $row['doc_type'],
        'file_url'    => BASE_URL . '/' . $row['file_path'],
        'file_size'   => (int) $row['file_size'],
        'uploaded_at' => $row['uploaded_at'],
        'uploaded_label' => date('d M Y', strtotime($row['uploaded_at'])),
    ];
}

respond(true, 'OK', ['documents' => $documents]);