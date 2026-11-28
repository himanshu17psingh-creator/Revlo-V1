<?php

/**
 * ============================================================
 * REVLO — SAVE FUEL CARD INTEREST
 * ============================================================
 *
 * V1:
 * - Captures customer interest only
 * - No bank/provider information
 * - No application processing
 * - Uses logged-in session user
 * - Prevents duplicate active interest
 * ============================================================
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Kolkata');

session_start();

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../../db_connect.php';


/* ============================================================
   RESPONSE HELPER
   ============================================================ */

function sendResponse(
    bool $success,
    string $message,
    array $extra = [],
    int $statusCode = 200
): void {

    http_response_code($statusCode);

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/* ============================================================
   ONLY POST REQUESTS
   ============================================================ */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    sendResponse(
        false,
        'Invalid request method.',
        [],
        405
    );

}


/* ============================================================
   AUTHENTICATION
   ============================================================ */

$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {

    sendResponse(
        false,
        'Your session has expired. Please log in again.',
        [],
        401
    );

}

$userId = (int) $userId;


/* ============================================================
   INPUT
   ============================================================ */

$name = trim(
    (string) ($_POST['name'] ?? '')
);

$contact = trim(
    (string) ($_POST['contact'] ?? '')
);

$vehicleIdRaw = $_POST['vehicle_id'] ?? null;


/* ============================================================
   BASIC VALIDATION
   ============================================================ */

if ($name === '') {

    sendResponse(
        false,
        'Please enter your name.',
        [],
        422
    );

}


if (mb_strlen($name) < 2) {

    sendResponse(
        false,
        'Please enter a valid name.',
        [],
        422
    );

}


if (mb_strlen($name) > 100) {

    sendResponse(
        false,
        'Name is too long.',
        [],
        422
    );

}


if ($contact === '') {

    sendResponse(
        false,
        'Please enter your email or mobile number.',
        [],
        422
    );

}


if (mb_strlen($contact) > 150) {

    sendResponse(
        false,
        'Contact information is too long.',
        [],
        422
    );

}


/* ============================================================
   CONTACT VALIDATION
   Email OR phone
   ============================================================ */

$isValidEmail = filter_var(
    $contact,
    FILTER_VALIDATE_EMAIL
) !== false;


/*
 * Allows:
 * +91 9876543210
 * 9876543210
 * 98765 43210
 * +919876543210
 */
$phoneDigits = preg_replace(
    '/\D/',
    '',
    $contact
);

$isValidPhone = (
    strlen($phoneDigits) >= 10 &&
    strlen($phoneDigits) <= 15
);


if (!$isValidEmail && !$isValidPhone) {

    sendResponse(
        false,
        'Please enter a valid email address or mobile number.',
        [],
        422
    );

}


/* ============================================================
   VEHICLE
   ============================================================ */

/*
 * We prefer the active vehicle stored in the session.
 *
 * The browser may send vehicle_id, but we NEVER trust it
 * without checking ownership below.
 */

$vehicleId = null;

if ($vehicleIdRaw !== null && $vehicleIdRaw !== '') {

    if (
        !ctype_digit(
            (string) $vehicleIdRaw
        )
    ) {

        sendResponse(
            false,
            'Invalid vehicle.',
            [],
            422
        );

    }

    $vehicleId = (int) $vehicleIdRaw;

} elseif (!empty($_SESSION['active_vehicle_id'])) {

    $vehicleId = (int) $_SESSION['active_vehicle_id'];

}


/* ============================================================
   VEHICLE OWNERSHIP + PROFILE
   ============================================================ */

$fuelType = null;
$vehicleType = null;


/*
 * If a vehicle exists, verify that it belongs to
 * the authenticated user.
 */

if ($vehicleId !== null) {

    $vehicleStmt = $conn->prepare("
        SELECT
            v.id,
            ft.display_name AS fuel_type,
            vt.display_name AS vehicle_type
        FROM vehicles v

        LEFT JOIN fuel_types ft
            ON ft.id = v.fuel_type_id

        LEFT JOIN vehicle_types vt
            ON vt.id = v.vehicle_type_id

        WHERE
            v.id = ?
            AND v.user_id = ?

        LIMIT 1
    ");

    if (!$vehicleStmt) {

        error_log(
            'Fuel card interest vehicle prepare failed: ' .
            $conn->error
        );

        sendResponse(
            false,
            'Unable to process your request right now.',
            [],
            500
        );

    }


    $vehicleStmt->bind_param(
        'ii',
        $vehicleId,
        $userId
    );

    $vehicleStmt->execute();

    $vehicleResult =
        $vehicleStmt->get_result();

    $vehicle = $vehicleResult->fetch_assoc();

    $vehicleStmt->close();


    if (!$vehicle) {

        sendResponse(
            false,
            'The selected vehicle could not be verified.',
            [],
            403
        );

    }


    $fuelType =
        !empty($vehicle['fuel_type'])
            ? $vehicle['fuel_type']
            : null;

    $vehicleType =
        !empty($vehicle['vehicle_type'])
            ? $vehicle['vehicle_type']
            : null;

}


/* ============================================================
   DUPLICATE CHECK
   ============================================================ */

/*
 * V1 rule:
 *
 * One active "interested" record per user.
 *
 * If the same user clicks again, we don't create
 * another lead.
 */

$duplicateStmt = $conn->prepare("
    SELECT id
    FROM fuel_card_interests
    WHERE
        user_id = ?
        AND status = 'interested'
    LIMIT 1
");

if (!$duplicateStmt) {

    error_log(
        'Fuel card interest duplicate-check prepare failed: ' .
        $conn->error
    );

    sendResponse(
        false,
        'Unable to process your request right now.',
        [],
        500
    );

}


$duplicateStmt->bind_param(
    'i',
    $userId
);

$duplicateStmt->execute();

$duplicateResult =
    $duplicateStmt->get_result();

$existingInterest =
    $duplicateResult->fetch_assoc();

$duplicateStmt->close();


if ($existingInterest) {

    sendResponse(
        true,
        'Your interest is already registered.',
        [
            'alreadyRegistered' => true
        ]
    );

}


/* ============================================================
   SAVE INTEREST
   ============================================================ */

$insertStmt = $conn->prepare("
    INSERT INTO fuel_card_interests (
        user_id,
        vehicle_id,
        name,
        contact,
        fuel_type,
        vehicle_type,
        status
    )
    VALUES (?, ?, ?, ?, ?, ?, 'interested')
");

if (!$insertStmt) {

    error_log(
        'Fuel card interest insert prepare failed: ' .
        $conn->error
    );

    sendResponse(
        false,
        'Unable to save your interest right now.',
        [],
        500
    );

}


/*
 * vehicle_id may be NULL.
 *
 * bind_param requires a variable.
 * We therefore bind it as integer and convert zero
 * to NULL before insertion using SQL NULLIF.
 *
 * To keep the query simple and reliable, we handle
 * NULL explicitly below.
 */

if ($vehicleId === null) {

    $insertStmt->close();

    $insertStmt = $conn->prepare("
        INSERT INTO fuel_card_interests (
            user_id,
            vehicle_id,
            name,
            contact,
            fuel_type,
            vehicle_type,
            status
        )
        VALUES (?, NULL, ?, ?, ?, ?, 'interested')
    ");

    if (!$insertStmt) {

        error_log(
            'Fuel card interest NULL vehicle prepare failed: ' .
            $conn->error
        );

        sendResponse(
            false,
            'Unable to save your interest right now.',
            [],
            500
        );

    }


    $insertStmt->bind_param(
        'issss',
        $userId,
        $name,
        $contact,
        $fuelType,
        $vehicleType
    );

} else {

    $insertStmt->bind_param(
        'iissss',
        $userId,
        $vehicleId,
        $name,
        $contact,
        $fuelType,
        $vehicleType
    );

}


/* ============================================================
   EXECUTE
   ============================================================ */

if (!$insertStmt->execute()) {

    error_log(
        'Fuel card interest insert failed: ' .
        $insertStmt->error
    );

    $insertStmt->close();

    sendResponse(
        false,
        'Unable to save your interest right now.',
        [],
        500
    );

}


$interestId =
    $insertStmt->insert_id;

$insertStmt->close();


/* ============================================================
   SUCCESS
   ============================================================ */

sendResponse(
    true,
    'Your interest has been registered.',
    [
        'interestId' => (int) $interestId,
        'alreadyRegistered' => false
    ]
);