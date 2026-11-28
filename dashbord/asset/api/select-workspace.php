
<?php
session_start();

// header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/auth.php';

revloRequireLogin($conn);

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
// for the csrf validation 

// Validate CSRF token.
$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($submittedToken) ||
    $sessionToken === '' ||
    $submittedToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid security token. Please refresh and try again.');
}

$userId = (int) ($_SESSION['user_id'] ?? 0);

$workspaceType = strtolower(trim($_POST['workspace_type'] ?? ''));
$workspaceId = filter_input(INPUT_POST, 'workspace_id', FILTER_VALIDATE_INT);

if ($userId <= 0 || !$workspaceId || $workspaceId <= 0) {
    http_response_code(400);
    exit('Invalid workspace request.');
}

// Validate Individual Workspace.
if ($workspaceType === 'individual') {

    if ($workspaceId !== $userId) {
        http_response_code(403);
        exit('You cannot access this workspace.');
    }

// Validate Organisation Workspace.
} elseif ($workspaceType === 'organisation') {

    $stmt = $conn->prepare(
        "SELECT o.id
         FROM fleet_organizations AS o
         LEFT JOIN fleet_organization_users AS ou
            ON ou.organization_id = o.id
            AND ou.user_id = ?
            AND ou.status = 'active'
         WHERE o.id = ?
           AND o.status = 'active'
           AND (
                o.created_by_user_id = ?
                OR ou.user_id IS NOT NULL
           )
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Workspace selection query failed: ' . $conn->error);
        http_response_code(500);
        exit('Unable to verify workspace.');
    }

    $stmt->bind_param('iii', $userId, $workspaceId, $userId);

    if (!$stmt->execute()) {
        error_log('Workspace selection execution failed: ' . $stmt->error);
        $stmt->close();
        http_response_code(500);
        exit('Unable to verify workspace.');
    }

    $result = $stmt->get_result();
    $workspaceExists = $result->num_rows === 1;
    $stmt->close();

    if (!$workspaceExists) {
        http_response_code(403);
        exit('You do not have access to this organisation.');
    }

} else {
    http_response_code(400);
    exit('Invalid workspace type.');
}

// Save the verified active workspace.
$_SESSION['active_workspace_type'] = $workspaceType;
$_SESSION['active_workspace_id'] = (int) $workspaceId;

// Continue to the dashboard.
header('Location: ../dashboard.php');
exit;
