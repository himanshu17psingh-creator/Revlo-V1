<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — csrf-check.php
   Shared CSRF verification for session-authenticated POST
   endpoints. Include AFTER session_start() and AFTER you know
   $_SESSION['user_id'] exists (no point checking CSRF before
   confirming there's even a session to protect).

   Token is read from (in order):
     1. X-CSRF-Token request header   (used by dashboard.js 
        fetch () /safePost() calls — see API object)
     2. csrf_token POST field          (used by multipart
        FormData uploads, e.g. vehicle photo / service proof,
        where setting a custom header is more friction than
        it's worth)

   future failure: emits the same JSON error shape every other
   guard clause in these files uses, and exits. Callers don't
   need to do anything except include this file at the right
   spot.

   NOTE — mobile: this check assumes a PHP session exists
   (cookie-based auth). It is only wired into endpoints that
   are currently session-only. Once JWT-based mobile auth is
   added to a given endpoint, that endpoint's mobile branch
   should skip this file entirely (bearer tokens aren't
   vulnerable to CSRF the way session cookies are) — see the
   per-file notes added alongside this change.
   ═══════════════════════════════════════════════════════════ */

function revlo_verify_csrf(): void {
    $sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    if (!$sessionToken || !$sentToken || !hash_equals($sessionToken, $sentToken)) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid or missing CSRF token"
        ]);
        exit;
    }
}