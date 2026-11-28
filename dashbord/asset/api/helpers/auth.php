<?php
/*
|--------------------------------------------------------------------------
| REVLO — auth.php
|--------------------------------------------------------------------------
| Central authentication helper for persistent login.
|
| Responsibilities:
|   - Create persistent login token
|   - Store only token hash in database
|   - Store raw token in secure HttpOnly cookie
|   - Restore PHP session from persistent cookie
|   - Refresh session access/subscription state
|   - Clear persistent login token
|
| IMPORTANT:
|   - Never store passwords in cookies/localStorage.
|   - Never store the raw persistent token in the database.
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/subscription-check.php';


/*
|--------------------------------------------------------------------------
| Configuration
|--------------------------------------------------------------------------
*/

define('REVLO_AUTH_COOKIE', 'revlo_auth');
define('REVLO_AUTH_DAYS', 30);


/*
|--------------------------------------------------------------------------
| Cookie helper
|--------------------------------------------------------------------------
*/

function revloSetAuthCookie(string $token, int $expires): void
{
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    setcookie(
        REVLO_AUTH_COOKIE,
        $token,
        [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]
    );
}


/*
|--------------------------------------------------------------------------
| Delete authentication cookie
|--------------------------------------------------------------------------
*/

function revloClearAuthCookie(): void
{
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    setcookie(
        REVLO_AUTH_COOKIE,
        '',
        [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]
    );
}


/*
|--------------------------------------------------------------------------
| Start authenticated session
|--------------------------------------------------------------------------
*/

function revloSetUserSession(mysqli $conn, int $userId, string $userName): void
{
    /*
     * Prevent session fixation.
     */
    session_regenerate_id(true);

    $_SESSION['user_id']   = $userId;
    $_SESSION['user_name'] = $userName;

    /*
     * Refresh subscription/trial access.
     */
    $access = getUserAccessStatus($conn, $userId);

    $_SESSION['access_allowed']    = $access['access_allowed'];
    $_SESSION['access_type']       = $access['access_type'];
    $_SESSION['plan_name']         = $access['plan_name'];
    $_SESSION['access_expires']    = $access['expires'];
    $_SESSION['trial_days_left']   = $access['trial_days_left'];
    
    $_SESSION['plan_tier']     = $access['tier'];
    $_SESSION['plan_billing']  = $access['billing_period'];
    $_SESSION['vehicle_limit'] = $access['vehicle_limit'];
    
    $_SESSION['access_checked_at'] = time();




    /*
     * Generate CSRF token if one does not already exist.
     */
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}


/*
|--------------------------------------------------------------------------
| Create persistent login token
|--------------------------------------------------------------------------
*/

function revloCreatePersistentLogin(mysqli $conn, int $userId): bool
{
    /*
     * Generate a cryptographically secure random token.
     *
     * 64 random bytes = 128 hexadecimal characters.
     */
    $token = bin2hex(random_bytes(64));

    /*
     * NEVER store the raw token in the database.
     */
    $tokenHash = hash('sha256', $token);

    /*
     * Persistent login duration.
     */
    $expiresAtTimestamp = time() + (REVLO_AUTH_DAYS * 86400);
    $expiresAt = date('Y-m-d H:i:s', $expiresAtTimestamp);

    /*
     * Allow multiple devices/browsers to remain logged in.
     */
    $stmt = $conn->prepare(
        "INSERT INTO user_auth_tokens
            (user_id, token_hash, expires_at, created_at, last_used_at)
         VALUES
            (?, ?, ?, NOW(), NOW())"
    );

    if (!$stmt) {
        error_log(
            'REVLO auth: failed to prepare persistent login token insert: '
            . $conn->error
        );

        return false;
    }

    $stmt->bind_param(
        "iss",
        $userId,
        $tokenHash,
        $expiresAt
    );

    $success = $stmt->execute();

    if (!$success) {
        error_log(
            'REVLO auth: failed to create persistent login token: '
            . $stmt->error
        );

        $stmt->close();

        return false;
    }

    $stmt->close();

    /*
     * Store the RAW token only in the browser.
     */
    revloSetAuthCookie($token, $expiresAtTimestamp);

    return true;
}


/*
|--------------------------------------------------------------------------
| Restore login from persistent cookie
|--------------------------------------------------------------------------
*/

function revloRestorePersistentLogin(mysqli $conn): bool
{
    /*
     * Already authenticated through PHP session.
     */
    if (!empty($_SESSION['user_id'])) {
        return true;
    }

    /*
     * No persistent cookie.
     */
    if (
        empty($_COOKIE[REVLO_AUTH_COOKIE])
        ||
        !is_string($_COOKIE[REVLO_AUTH_COOKIE])
    ) {
        return false;
    }

    $rawToken = trim($_COOKIE[REVLO_AUTH_COOKIE]);

    /*
     * Our tokens are 128 hexadecimal characters.
     * Reject anything else immediately.
     */
    if (
        strlen($rawToken) !== 128
        ||
        !ctype_xdigit($rawToken)
    ) {
        revloClearAuthCookie();

        return false;
    }

    /*
     * Hash the browser token and search by hash.
     */
    $tokenHash = hash('sha256', $rawToken);

    $stmt = $conn->prepare(
        "SELECT
            t.id,
            t.user_id,
            u.name
         FROM user_auth_tokens t
         INNER JOIN users u
            ON u.id = t.user_id
         WHERE t.token_hash = ?
           AND t.expires_at > NOW()
         LIMIT 1"
    );

    if (!$stmt) {
        error_log(
            'REVLO auth: failed to prepare persistent login lookup: '
            . $conn->error
        );

        return false;
    }
    

    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();

    $result = $stmt->get_result();
    $auth = $result->fetch_assoc();

    $stmt->close();

    /*
     * Token does not exist or has expired.
     */
    if (!$auth) {
        revloClearAuthCookie();

        return false;
    }

    $tokenId = (int)$auth['id'];
    $userId  = (int)$auth['user_id'];
    $userName = (string)$auth['name'];

    /*
     * Restore normal PHP session.
     */
    revloSetUserSession(
        $conn,
        $userId,
        $userName
    );

    /*
     * Update last-used timestamp.
     */
    $updateStmt = $conn->prepare(
        "UPDATE user_auth_tokens
         SET last_used_at = NOW()
         WHERE id = ?
         LIMIT 1"
    );

    if ($updateStmt) {
        $updateStmt->bind_param("i", $tokenId);
        $updateStmt->execute();
        $updateStmt->close();
    }

    /*
     * Rotate the persistent token.
     *
     * This means every successful restore gets a new token,
     * reducing the useful lifetime of a stolen token.
     */
    revloDeletePersistentTokenById($conn, $tokenId);

    revloCreatePersistentLogin($conn, $userId);

    return true;
}


/*
|--------------------------------------------------------------------------
| Delete one persistent token
|--------------------------------------------------------------------------
*/

function revloDeletePersistentTokenById(mysqli $conn, int $tokenId): void
{
    $stmt = $conn->prepare(
        "DELETE FROM user_auth_tokens
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        return;
    }

    $stmt->bind_param("i", $tokenId);
    $stmt->execute();
    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| Delete all persistent tokens for a user
|--------------------------------------------------------------------------
*/

function revloDeleteAllPersistentLogins(mysqli $conn, int $userId): void
{
    $stmt = $conn->prepare(
        "DELETE FROM user_auth_tokens
         WHERE user_id = ?"
    );

    if (!$stmt) {
        return;
    }

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| Logout current persistent login
|--------------------------------------------------------------------------
*/

function revloLogout(mysqli $conn): void
{
    /*
     * Delete the current persistent token if present.
     */
    if (
        !empty($_COOKIE[REVLO_AUTH_COOKIE])
        &&
        is_string($_COOKIE[REVLO_AUTH_COOKIE])
    ) {
        $rawToken = trim($_COOKIE[REVLO_AUTH_COOKIE]);

        if (
            strlen($rawToken) === 128
            &&
            ctype_xdigit($rawToken)
        ) {
            $tokenHash = hash('sha256', $rawToken);

            $stmt = $conn->prepare(
                "DELETE FROM user_auth_tokens
                 WHERE token_hash = ?
                 LIMIT 1"
            );

            if ($stmt) {
                $stmt->bind_param("s", $tokenHash);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    /*
     * Remove browser cookie.
     */
    revloClearAuthCookie();

    /*
     * Destroy PHP session.
     */
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}


/*
|--------------------------------------------------------------------------
| Require authenticated user
|--------------------------------------------------------------------------
|
| Use this on protected PHP pages.
|
| Returns:
|   true  = authenticated
|   false = not authenticated
|--------------------------------------------------------------------------
*/

function revloRequireLogin(mysqli $conn): bool
{
    /*
     * Normal PHP session.
     */
    if (!empty($_SESSION['user_id'])) {
        return true;
    }

    /*
     * Session disappeared, so attempt persistent login.
     */
    return revloRestorePersistentLogin($conn);
}


/*
|--------------------------------------------------------------------------
| Clean expired tokens
|--------------------------------------------------------------------------
|
| Optional maintenance helper.
|--------------------------------------------------------------------------
*/

function revloCleanupExpiredTokens(mysqli $conn): void
{
    $conn->query(
        "DELETE FROM user_auth_tokens
         WHERE expires_at <= NOW()"
    );
}