<?php
/*
|--------------------------------------------------------------------------
| REVLO — login-user.php
|--------------------------------------------------------------------------
| Handles user login after OTP verification.
|
| Responsibilities:
|   - Validate UID and mobile number
|   - Find the existing user account
|   - Create the normal PHP session
|   - Load subscription/trial access state
|   - Create the persistent login token
|--------------------------------------------------------------------------
*/

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/subscription-check.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/workspace.php';


/*
|--------------------------------------------------------------------------
| Read request data
|--------------------------------------------------------------------------
*/

$data = json_decode(
    file_get_contents('php://input'),
    true
);

$uid = trim($data['uid'] ?? '');

$mobile = trim(
    $data['mobile'] ?? ''
);


/*
|--------------------------------------------------------------------------
| Validate required fields
|--------------------------------------------------------------------------
*/

if (!$uid || !$mobile) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Normalize mobile number
|--------------------------------------------------------------------------
|
| Remove everything except digits and keep the final 10 digits.
|--------------------------------------------------------------------------
*/

$mobile = preg_replace('/\D/', '', $mobile);

$mobile = substr(
    $mobile,
    -10
);


/*
|--------------------------------------------------------------------------
| Validate normalized mobile number
|--------------------------------------------------------------------------
*/

if (strlen($mobile) !== 10) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid mobile number.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Find user account
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT id, name
     FROM users
     WHERE mobile = ?"
);

if (!$stmt) {
    error_log(
        'REVLO login: failed to prepare user lookup. '
        . 'Database error: ' . $conn->error
    );

    echo json_encode([
        'success' => false,
        'message' => 'Unable to process login.'
    ]);

    exit;
}


$stmt->bind_param(
    "s",
    $mobile
);

$stmt->execute();

$stmt->store_result();


/*
|--------------------------------------------------------------------------
| Account not found
|--------------------------------------------------------------------------
*/

if ($stmt->num_rows === 0) {

    $stmt->close();

    echo json_encode([
        'success'  => false,
        'message'  => 'No account found. Please register first.',
        'redirect' => 'register.php'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Get user information
|--------------------------------------------------------------------------
*/

$stmt->bind_result(
    $userId,
    $userName
);

$stmt->fetch();

$stmt->close();


/*
|--------------------------------------------------------------------------
| Create authenticated PHP session
|--------------------------------------------------------------------------
|
| This keeps the existing Revlo session behavior.
|
| revloSetUserSession() also:
|   - Regenerates the session ID
|   - Sets user_id
|   - Sets user_name
|   - Checks subscription/trial access
|   - Stores access information in the session
|   - Creates the CSRF token when required
|--------------------------------------------------------------------------
*/

revloSetUserSession(
    $conn,
    (int) $userId,
    (string) $userName
);

// Load workspaces available to this user.
$userWorkspaces = revloGetAvailableWorkspaces(
    $conn,
    (int) $userId
);

// Start with the Individual Workspace by default.
$_SESSION['available_workspaces'] = $userWorkspaces;
$_SESSION['active_workspace_type'] = 'individual';
$_SESSION['active_workspace_id'] = (int) $userId;

/*
|--------------------------------------------------------------------------
| Create persistent login token
|--------------------------------------------------------------------------
|
| The persistent login system creates:
|
|   Browser:
|       Secure HttpOnly "revlo_auth" cookie
|
|   Database:
|       SHA-256 hash of the token
|
| The actual token is NEVER stored in the database.
|--------------------------------------------------------------------------
*/

$persistentLoginCreated = revloCreatePersistentLogin(
    $conn,
    (int) $userId
);


/*
|--------------------------------------------------------------------------
| Persistent-login failure handling
|--------------------------------------------------------------------------
|
| If the persistent token cannot be created, do NOT reject the login.
|
| The normal PHP session has already been created successfully, so
| the user can continue using Revlo during the current session.
|
| The failure is logged for production diagnostics.
|--------------------------------------------------------------------------
*/

if (!$persistentLoginCreated) {

    error_log(
        'REVLO login: persistent login token could not be created '
        . 'for user ID ' . (int) $userId
    );
}


/*
|--------------------------------------------------------------------------
| Login successful
|--------------------------------------------------------------------------
*/



/*
|--------------------------------------------------------------------------
| Determine the first destination after login
|--------------------------------------------------------------------------
*/

$vehicleCount = 0;

$countStmt = $conn->prepare(
    "SELECT COUNT(*) FROM vehicles WHERE user_id = ?"
);

if (!$countStmt) {
    error_log('REVLO login: vehicle count query failed: ' . $conn->error);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to determine your account setup.'
    ]);

    exit;
}

$countStmt->bind_param("i", $userId);
$countStmt->execute();
$countStmt->bind_result($vehicleCount);
$countStmt->fetch();
$countStmt->close();




// Decide where the user should go after login.
if (count($userWorkspaces) > 1) {

    // User has multiple workspaces.
    $redirect = 'dashbord/asset/workspace-select.php';

} else {

    // User has only one workspace.
    $redirect = ((int) $vehicleCount > 0)
        ? 'dashbord/asset/dashboard.php'
        : 'dashbord/asset/onboarding.php';
}
    

/*
|--------------------------------------------------------------------------
| Login successful
|--------------------------------------------------------------------------
*/

echo json_encode([
    'success'  => true,
    'message'  => 'Login successful.',
    'redirect' => $redirect
]);

exit;