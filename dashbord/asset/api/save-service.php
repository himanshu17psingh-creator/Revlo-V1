<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — save-service.php

   ── SECURITY HARDENING (this revision) ──
   PREVIOUSLY this endpoint had two separate gaps, stacked on
   top of each other:

     1. It trusted $_POST['user_id'] and $_POST['vehicle_id']
        directly whenever no PHP session was present (the
        "mobile" fallback branch) — meaning anyone could claim
        to be any user_id with zero proof.

     2. Unlike every other endpoint in this app, it never
        checked that the resolved user_id actually owned the
        resolved vehicle_id before inserting. Combined with #1,
        this meant an unauthenticated POST could write a
        fabricated service record onto ANY vehicle, for ANY
        user, just by guessing/knowing two integer IDs.

   NOW: session auth only (web-only, for now), plus the
   ownership check this file was missing entirely. A POSTed
   user_id/vehicle_id is no longer trusted as identity anywhere
   — vehicle_id is still read from POST (it's just *which*
   vehicle*, not *who*), but it's now verified against the
   session's user_id before anything is written.

   MOBILE TODO: same note as upload-vehicle-image.php — this
   app has JWT used elsewhere on mobile, not yet wired into
   this endpoint. When ready, add an explicit branch that reads
   `Authorization: Bearer <token>`, verifies it, and pulls
   user_id from verified claims — never from a raw POST field.
   Bearer-token requests don't need the CSRF check below; only
   the session branch does.

   Also fixed: display_errors/error_reporting were set to
   contradictory values (errors silenced via error_reporting(0)
   but display_errors turned on right after, which does
   nothing once reporting is off) — now both consistently off,
   matching every other production endpoint in this app.

   Everything else — required/optional field handling, file
   upload validation, the INSERT itself — is unchanged from the
   previous version.
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json");

require "../../../db_connect.php";

session_start();
require __DIR__ . "/csrf-check.php";

/* ── AUTH (web/session only — see note above) ── */
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int)$user_id;

/* ── CSRF ──
   Checked only after confirming a session exists. This form
   posts multipart/form-data (it carries an optional file), so
   the token travels as a csrf_token field alongside the other
   fields rather than a custom header — csrf-check.php accepts
   either. ── */
revlo_verify_csrf();

/* ── VEHICLE (which vehicle, not who) ── */
$vehicle_id = isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0;

if ($vehicle_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid vehicle"
    ]);
    exit;
}

/* ── OWNERSHIP CHECK ──
   This was missing entirely before. Every other write endpoint
   in this app checks this; this one now matches them. ── */
$chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$chk->bind_param("ii", $vehicle_id, $user_id);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized vehicle"
    ]);
    exit;
}

/* =========================
   REQUIRED FIELDS
========================= */
$service_type = trim($_POST['service_type'] ?? '');
$service_date = trim($_POST['service_date'] ?? '');
$odometer_km  = (int)($_POST['odometer_km'] ?? 0);

if ($service_type === '' || $service_date === '' || $odometer_km <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields"
    ]);
    exit;
}

/* =========================
   OPTIONAL FIELDS
========================= */
$service_cost = $_POST['service_cost'] ?? null;
$workshop     = $_POST['workshop'] ?? null;
$engine_notes = $_POST['engine_notes'] ?? null;
$brake_notes  = $_POST['brake_notes'] ?? null;
$tyre_notes   = $_POST['tyre_notes'] ?? null;



$next_service_km = !empty($_POST['next_service_km'])
    ? (int)$_POST['next_service_km']
    : null;

/*=========================================================
                    EDIT MODE
=========================================================*/

$service_id = isset($_POST['service_id'])
    ? (int)$_POST['service_id']
    : 0;

$isEdit = ($service_id > 0);

$status = 'completed';

/*=========================================================
            VERIFY SERVICE OWNERSHIP
=========================================================*/

if ($isEdit) {

    $verify = $conn->prepare("
        SELECT id
        FROM services
        WHERE id = ?
          AND user_id = ?
          AND vehicle_id = ?
        LIMIT 1
    ");

    $verify->bind_param(
        "iii",
        $service_id,
        $user_id,
        $vehicle_id
    );

    $verify->execute();

    if ($verify->get_result()->num_rows === 0) {

        echo json_encode([
            "success" => false,
            "message" => "Service not found"
        ]);

        exit;

    }

    $verify->close();

}

/* =========================
   FILE UPLOAD (OPTIONAL)
========================= */
$proof_path = null;

if (!empty($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {

    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/REV/uploads/services/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $ext = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

    if (!in_array($ext, $allowed)) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid file type"
        ]);
        exit;
    }

    $filename = 'service_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $fullPath = $uploadDir . $filename;

    if (!move_uploaded_file($_FILES['proof']['tmp_name'], $fullPath)) {
        echo json_encode([
            "success" => false,
            "message" => "File upload failed"
        ]);
        exit;
    }

    $proof_path = 'uploads/services/' . $filename;
}

/* =========================
   INSERT SERVICE
========================= */
/*=========================================================
                SAVE / UPDATE SERVICE
=========================================================*/

if ($isEdit) {

    /*-----------------------------------------
                UPDATE SERVICE
    -----------------------------------------*/

    if ($proof_path === null) {

        // Keep existing invoice if user didn't upload a new one

        $old = $conn->prepare("
            SELECT proof_path
            FROM services
            WHERE id = ?
            LIMIT 1
        ");

        $old->bind_param("i", $service_id);
        $old->execute();

        $proof_path =
            $old->get_result()->fetch_assoc()['proof_path'] ?? null;

        $old->close();

    }

    $stmt = $conn->prepare("

        UPDATE services

        SET

            service_type = ?,
            service_date = ?,
            odometer_km = ?,
            next_service_km = ?,
            service_cost = ?,
            workshop = ?,
            engine_notes = ?,
            brake_notes = ?,
            tyre_notes = ?,
            proof_path = ?,
            status = ?

        WHERE

            id = ?
            AND user_id = ?
            AND vehicle_id = ?

    ");

    $stmt->bind_param(

        "ssiidssssssiii",

        $service_type,
        $service_date,
        $odometer_km,
        $next_service_km,
        $service_cost,
        $workshop,
        $engine_notes,
        $brake_notes,
        $tyre_notes,
        $proof_path,
        $status,

        $service_id,
        $user_id,
        $vehicle_id

    );

} else {

    /*-----------------------------------------
                INSERT SERVICE
    -----------------------------------------*/

    $stmt = $conn->prepare("

        INSERT INTO services (

            user_id,
            vehicle_id,
            service_type,
            service_date,
            odometer_km,
            next_service_km,
            service_cost,
            workshop,
            engine_notes,
            brake_notes,
            tyre_notes,
            proof_path,
            status,
            created_at

        )

        VALUES (

            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()

        )

    ");

    $stmt->bind_param(

        "iissiidssssss",

        $user_id,
        $vehicle_id,
        $service_type,
        $service_date,
        $odometer_km,
        $next_service_km,
        $service_cost,
        $workshop,
        $engine_notes,
        $brake_notes,
        $tyre_notes,
        $proof_path,
        $status

    );

}

/*=========================================================
                EXECUTE QUERY
=========================================================*/

$success = $stmt->execute();
$error   = $stmt->error;

$stmt->close();
$conn->close();

echo json_encode([
    "success" => $success,
    "error"   => $success ? null : $error
]);