
<?php
/* ==========================================================
   REVLO — SET ACTIVE VEHICLE
   Workspace-aware vehicle switching.
   Supports:
   1. Individual Workspace
   2. Organisation Workspace (active owner only)
   ========================================================== */

session_start();

header('Content-Type: application/json');

require '../../../db_connect.php';
require __DIR__ . '/csrf-check.php';


/* ==========================================================
   1. AUTHENTICATION
   ========================================================== */

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated'
    ]);

    exit;
}


/* ==========================================================
   2. CSRF VALIDATION
   ========================================================== */

revlo_verify_csrf();


/* ==========================================================
   3. READ INPUT
   ========================================================== */

$data = json_decode(
    file_get_contents('php://input'),
    true
);

$vehicleId = (int) ($data['vehicle_id'] ?? 0);

if ($vehicleId <= 0) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid vehicle ID'
    ]);

    exit;
}


/* ==========================================================
   4. GET ACTIVE WORKSPACE
   ========================================================== */

$workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';

$workspaceId = (int) (
    $_SESSION['active_workspace_id'] ?? $userId
);


/* ==========================================================
   5. VALIDATE ACTIVE WORKSPACE
   ========================================================== */

if ($workspaceType === 'individual') {

    if ($workspaceId !== $userId) {
        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid Individual Workspace'
        ]);

        exit;
    }

} elseif ($workspaceType === 'organisation') {

    $orgStmt = $conn->prepare("
        SELECT id
        FROM fleet_organizations
        WHERE id = ?
          AND created_by_user_id = ?
          AND status = 'active'
        LIMIT 1
    ");

    if (!$orgStmt) {
        throw new RuntimeException(
            'Could not prepare organisation validation.'
        );
    }

    $orgStmt->bind_param(
        "ii",
        $workspaceId,
        $userId
    );

    $orgStmt->execute();

    $orgResult = $orgStmt->get_result();

    $organisationAllowed = (
        $orgResult &&
        $orgResult->num_rows > 0
    );

    $orgStmt->close();

    if (!$organisationAllowed) {
        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Organisation Workspace access denied'
        ]);

        exit;
    }

} else {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid workspace type'
    ]);

    exit;
}


/* ==========================================================
   6. VALIDATE VEHICLE AGAINST ACTIVE WORKSPACE
   ========================================================== */

if ($workspaceType === 'individual') {

    $vehicleSql = "
        SELECT v.id
        FROM vehicles v
        WHERE v.id = ?
          AND v.user_id = ?
        LIMIT 1
    ";

} else {

    $vehicleSql = "
        SELECT v.id
        FROM vehicles v

        INNER JOIN fleet_organization_vehicles fov
            ON fov.vehicle_id = v.id

        WHERE v.id = ?
          AND fov.organization_id = ?
          AND fov.status = 'active'

        LIMIT 1
    ";
}

$vehicleStmt = $conn->prepare($vehicleSql);

if (!$vehicleStmt) {
    throw new RuntimeException(
        'Could not prepare vehicle validation.'
    );
}

$vehicleStmt->bind_param(
    "ii",
    $vehicleId,
    $workspaceId
);

$vehicleStmt->execute();

$vehicleResult = $vehicleStmt->get_result();

$vehicleAllowed = (
    $vehicleResult &&
    $vehicleResult->num_rows > 0
);

$vehicleStmt->close();

if (!$vehicleAllowed) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Vehicle does not belong to the active workspace'
    ]);

    exit;
}


/* ==========================================================
   7. SAVE WORKSPACE-SPECIFIC ACTIVE VEHICLE
   ========================================================== */

$activeVehicleSessionKey =
    'active_vehicle_id_' . $workspaceType . '_' . $workspaceId;

$_SESSION[$activeVehicleSessionKey] = $vehicleId;


/* Keep the legacy key for Individual Workspace compatibility. */

if ($workspaceType === 'individual') {
    $_SESSION['active_vehicle_id'] = $vehicleId;
}


/* ==========================================================
   8. SUCCESS RESPONSE
   ========================================================== */

echo json_encode([
    'success' => true,
    'vehicle_id' => $vehicleId,
    'workspace_type' => $workspaceType,
    'workspace_id' => $workspaceId
]);

exit;
