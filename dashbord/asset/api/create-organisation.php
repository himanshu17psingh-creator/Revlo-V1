
<?php
session_start();

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/workspace.php';

// Require authenticated user.
revloRequireLogin($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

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
    exit('Invalid security token. Please go back and try again.');
}

// Get authenticated user.
$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(401);
    exit('Please log in again.');
}

// Collect and validate form data.
$organizationName = trim($_POST['organization_name'] ?? '');
$organizationType = trim($_POST['organization_type'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');
$country = trim($_POST['country'] ?? '');

$allowedTypes = [
    'school',
    'company',
    'transport_operator',
    'other'
];

if (
    $organizationName === '' ||
    strlen($organizationName) > 150 ||
    !in_array($organizationType, $allowedTypes, true) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    $phone === '' ||
    strlen($phone) > 20 ||
    $city === '' ||
    strlen($city) > 100 ||
    $state === '' ||
    strlen($state) > 100 ||
    $country === '' ||
    strlen($country) > 100
) {
    http_response_code(400);
    exit('Please enter valid organisation details.');
}

// Create organisation and Owner membership together.
$conn->begin_transaction();

try {

    // Insert organisation.
    $stmt = $conn->prepare(
        "INSERT INTO fleet_organizations
            (
                organization_name,
                organization_type,
                email,
                phone,
                city,
                state,
                country,
                status,
                created_by_user_id
            )
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)"
    );

    if (!$stmt) {
        throw new Exception('Unable to prepare organisation creation.');
    }

    $stmt->bind_param(
        'sssssssi',
        $organizationName,
        $organizationType,
        $email,
        $phone,
        $city,
        $state,
        $country,
        $userId
    );

    if (!$stmt->execute()) {
        throw new Exception('Unable to create organisation.');
    }

    $organizationId = (int) $conn->insert_id;
    $stmt->close();

    // Add creator as active Owner.
    $stmt = $conn->prepare(
        "INSERT INTO fleet_organization_users
            (
                organization_id,
                user_id,
                role,
                status,
                joined_at
            )
         VALUES (?, ?, 'owner', 'active', NOW())"
    );

    if (!$stmt) {
        throw new Exception('Unable to prepare Owner membership.');
    }

    $stmt->bind_param(
        'ii',
        $organizationId,
        $userId
    );

    if (!$stmt->execute()) {
        throw new Exception('Unable to create Owner membership.');
    }

    $stmt->close();

    // Commit both database records.
    $conn->commit();

    // Activate the newly created Organisation Workspace.
    $_SESSION['active_workspace_type'] = 'organisation';
    $_SESSION['active_workspace_id'] = $organizationId;

    // Refresh available workspaces.
    $_SESSION['available_workspaces'] =
        revloGetAvailableWorkspaces($conn, $userId);

    // Continue to dashboard.
    header('Location: ../dashboard.php');
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log(
        'Revlo organisation creation failed: ' . $e->getMessage()
    );

    http_response_code(500);
    exit('Unable to create your organisation right now. Please try again.');
}
