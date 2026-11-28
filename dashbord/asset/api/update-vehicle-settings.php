<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — update-vehicle-settings.php (v2 — frequency prefs)

   CHANGES FROM v1:
   • Added write support for earnings_frequency ('daily' |
     'weekly' | 'monthly') and rent_frequency ('daily' |
     'monthly'). These are the driver's preferred payout and
     rent periods, saved back to the vehicles table so the End
     Shift form pre-fills correctly on the next shift.
   • end-shift.php also writes these columns on every shift
     close; this endpoint exists so a driver can update their
     preference without starting a new shift (e.g. their
     platform switches from daily to weekly payouts).
   • All other logic is byte-for-byte unchanged from v1.
   ═══════════════════════════════════════════════════════════ */

ini_set('display_errors', 0);
error_reporting(0);

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";
require __DIR__ . "/csrf-check.php";

/* ── AUTH ── */
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$userId = (int)$userId;

/* ── CSRF ── */
revlo_verify_csrf();

/* ── INPUT ── */
$body      = json_decode(file_get_contents("php://input"), true);
$vehicleId = isset($body['vehicle_id']) ? (int)$body['vehicle_id'] : 0;

if (!$vehicleId) {
    echo json_encode(["success" => false, "message" => "vehicle_id required"]);
    exit;
}

/* ── OWNERSHIP CHECK ── */
$chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$chk->bind_param("ii", $vehicleId, $userId);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized vehicle"]);
    exit;
}

/* ── BUILD UPDATE ── */
$fields = [];
$types  = "";
$values = [];

// Charge rate (earning rate)
if (isset($body['charge_rate'])) {
    $rate = (float)$body['charge_rate'];
    if ($rate > 0) {
        $fields[] = "charge_rate = ?";
        $types   .= "d";
        $values[] = $rate;
    }
}

// Charge mode (per_km | per_day)
if (isset($body['charge_mode'])) {
    $mode     = in_array($body['charge_mode'], ['per_km', 'per_day'])
                ? $body['charge_mode'] : 'per_km';
    $fields[] = "charge_mode = ?";
    $types   .= "s";
    $values[] = $mode;
}

// Claimed / manufacturer mileage
if (isset($body['claimed_mileage'])) {
    $cm = (float)$body['claimed_mileage'];
    if ($cm > 0) {
        $fields[] = "company_mileage = ?";
        $types   .= "d";
        $values[] = $cm;
    }
}

// Earning mode opt-in
if (isset($body['earning_mode_enabled'])) {
    $fields[] = "earning_mode_enabled = ?";
    $types   .= "i";
    $values[] = $body['earning_mode_enabled'] ? 1 : 0;
}

// Earning type (rate_based | gig)
if (isset($body['earning_type'])) {
    if (in_array($body['earning_type'], ['rate_based', 'gig'], true)) {
        $fields[] = "earning_type = ?";
        $types   .= "s";
        $values[] = $body['earning_type'];
    } else {
        echo json_encode(["success" => false, "message" => "Invalid earning_type"]);
        exit;
    }
}

// Earnings frequency preference — which period the platform credits
// ('daily' | 'weekly' | 'monthly')
if (isset($body['earnings_frequency'])) {
    if (in_array($body['earnings_frequency'], ['daily', 'weekly', 'monthly'], true)) {
        $fields[] = "earnings_frequency = ?";
        $types   .= "s";
        $values[] = $body['earnings_frequency'];
    } else {
        echo json_encode(["success" => false, "message" => "Invalid earnings_frequency"]);
        exit;
    }
}

// Rent frequency preference — how often rent/bhada is paid
// ('daily' | 'monthly')
if (isset($body['rent_frequency'])) {
    if (in_array($body['rent_frequency'], ['daily', 'monthly'], true)) {
        $fields[] = "rent_frequency = ?";
        $types   .= "s";
        $values[] = $body['rent_frequency'];
    } else {
        echo json_encode(["success" => false, "message" => "Invalid rent_frequency"]);
        exit;
    }
}

if (empty($fields)) {
    echo json_encode(["success" => false, "message" => "Nothing to update"]);
    exit;
}

/* ── EXECUTE ── */
$sql      = "UPDATE vehicles SET " . implode(", ", $fields)
          . " WHERE id = ? AND user_id = ?";
$types   .= "ii";
$values[] = $vehicleId;
$values[] = $userId;

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$values);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "DB update failed"]);
}