<?php
/*
|--------------------------------------------------------------------------
| REVLO — logout.php
|--------------------------------------------------------------------------
| Completely logs out the user from the current browser/device.
|
| This does ALL of the following:
| 1. Deletes the current persistent-login token from the database
| 2. Clears the persistent-login cookie
| 3. Clears the PHP session
| 4. Destroys the PHP session
| 5. Redirects the user to login.php
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/dashbord/asset/api/helpers/auth.php';

// Completely log out the current device/browser.
revloLogout($conn);

// Redirect to login page.
header('Location: login.php');
exit;