
<?php
/*
|--------------------------------------------------------------------------
| REVLO — save-user.php
|--------------------------------------------------------------------------
| Handles registration after Firebase OTP verification.
|
| Responsibilities:
|   - Find or create the user account
|   - Initialize the standard Revlo PHP session
|   - Load subscription/trial access
|   - Initialize available workspaces
|   - Create persistent login
|   - Determine the correct redirect destination
|--------------------------------------------------------------------------
*/

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/workspace.php';


/*
|--------------------------------------------------------------------------
| 1. READ REQUEST DATA
|--------------------------------------------------------------------------
*/

$data = json_decode(
    file_get_contents('php://input'),
    true
);

$uid = trim($data['uid'] ?? '');
$mobile = trim($data['mobile'] ?? '');
$name = trim($data['name'] ?? '');


/*
|--------------------------------------------------------------------------
| 2. VALIDATE REQUIRED INPUT
|--------------------------------------------------------------------------
*/

if ($uid === '' || $mobile === '') {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| 3. NORMALIZE MOBILE NUMBER
|--------------------------------------------------------------------------
*/

$mobile = preg_replace('/\D/', '', $mobile);
$mobile = substr($mobile, -10);

if (strlen($mobile) !== 10) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid mobile number.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| 4. CHECK EXISTING ACCOUNT
|--------------------------------------------------------------------------
*/

$check = $conn->prepare(
    "SELECT id, name
     FROM users
     WHERE mobile = ?
     LIMIT 1"
);

if (!$check) {
    error_log('REVLO registration lookup error: ' . $conn->error);

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to process registration.'
    ]);

    exit;
}

$check->bind_param("s", $mobile);
$check->execute();

$result = $check->get_result();
$existingUser = $result->fetch_assoc();

$check->close();


/*
|--------------------------------------------------------------------------
| 5. EXISTING OR NEW USER
|--------------------------------------------------------------------------
*/

if ($existingUser) {

    // Existing account: preserve its registered name.
    $userId = (int) $existingUser['id'];
    $userName = (string) $existingUser['name'];

} else {

    /*
    |--------------------------------------------------------------------------
    | CREATE NEW USER
    |--------------------------------------------------------------------------
    |
    | Preserve the existing 30-day trial.
    | mobile_verified remains 1 because the registration flow
    | reaches this API after Firebase OTP confirmation.
    |--------------------------------------------------------------------------
    */

    if ($name === '') {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Please enter your name.'
        ]);

        exit;
    }

    $trialEndsAt = date(
        'Y-m-d H:i:s',
        strtotime('+30 days')
    );

    $insert = $conn->prepare(
        "INSERT INTO users
            (name, mobile, mobile_verified, trial_ends_at, is_trial)
         VALUES
            (?, ?, 1, ?, 1)"
    );

    if (!$insert) {
        error_log('REVLO registration insert error: ' . $conn->error);

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to create your account.'
        ]);

        exit;
    }

    $insert->bind_param(
        "sss",
        $name,
        $mobile,
        $trialEndsAt
    );

    if (!$insert->execute()) {

        error_log(
            'REVLO registration execution error: '
            . $insert->error
        );

        $insert->close();

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ]);

        exit;
    }

    $userId = (int) $insert->insert_id;
    $insert->close();

    $userName = $name;
}


/*
|--------------------------------------------------------------------------
| 6. INITIALIZE STANDARD REVLO AUTHENTICATED SESSION
|--------------------------------------------------------------------------
|
| Reuses auth.php:
|   - Regenerates session ID
|   - Sets user_id and user_name
|   - Loads trial/subscription access
|   - Initializes CSRF token
|--------------------------------------------------------------------------
*/

revloSetUserSession(
    $conn,
    $userId,
    $userName
);


/*
|--------------------------------------------------------------------------
| 7. INITIALIZE WORKSPACES
|--------------------------------------------------------------------------
*/

$userWorkspaces = revloGetAvailableWorkspaces(
    $conn,
    $userId
);

$_SESSION['available_workspaces'] = $userWorkspaces;

$_SESSION['active_workspace_type'] = 'individual';
$_SESSION['active_workspace_id'] = $userId;


/*
|--------------------------------------------------------------------------
| 8. CREATE PERSISTENT LOGIN
|--------------------------------------------------------------------------
*/

$persistentLoginCreated = revloCreatePersistentLogin(
    $conn,
    $userId
);

if (!$persistentLoginCreated) {

    error_log(
        'REVLO registration: persistent login token could not '
        . 'be created for user ID ' . $userId
    );

    // Normal PHP session remains valid.
}


/*
|--------------------------------------------------------------------------
| 9. COUNT USER VEHICLES
|--------------------------------------------------------------------------
*/

$vehicleCount = 0;

$countStmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM vehicles
     WHERE user_id = ?"
);

if (!$countStmt) {

    error_log(
        'REVLO registration vehicle count error: '
        . $conn->error
    );

    http_response_code(500);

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


/*
|--------------------------------------------------------------------------
| 10. DETERMINE REDIRECT
|--------------------------------------------------------------------------
*/

if (count($userWorkspaces) > 1) {

    $redirect = 'dashbord/asset/workspace-select.php';

} elseif ((int) $vehicleCount > 0) {

    $redirect = 'dashbord/asset/dashboard.php';

} else {

    $redirect = 'dashbord/asset/onboarding.php';
}


/*
|--------------------------------------------------------------------------
| 11. SUCCESS RESPONSE
|--------------------------------------------------------------------------
*/

echo json_encode([
    'success' => true,
    'message' => $existingUser
        ? 'Existing account authenticated successfully.'
        : 'Account created successfully.',

    'redirect' => $redirect,

    'user_id' => $userId,

    'vehicle_count' => (int) $vehicleCount,

    'workspace_type' => 'individual'
]);

exit;
