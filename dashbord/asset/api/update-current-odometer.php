<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/update-current-odometer.php

   On-demand odometer check-in for the Fuel Tank dashboard card.
   get-tank-status.php's remaining_fuel_liters is a snapshot from
   the LAST REFUEL — accurate at that moment, increasingly wrong
   the longer someone drives afterward (no GPS on this PWA, so
   there's no automatic way to know distance driven since).

   This endpoint lets the user supply their current odometer
   on demand, and returns a freshly adjusted range/fuel-left
   using that reading — same formula as get-tank-status.php,
   just fed a corrected fuel-remaining number instead of the
   stale snapshot.

   Also logs the check-in to distance_logs (source='manual'),
   which already existed for exactly this case. The DISTANCE
   STORED is measured from the most recent logged point (last
   refuel OR last manual check-in, whichever is later) — not
   always from the last refuel — so that summing this table
   later never double-counts the same driving twice, even
   though the RANGE CALCULATION below is correctly measured
   from the last refuel every time (mathematically equivalent
   for that purpose, since each check-in is independently
   anchored to the same fixed point).

   No mileage/metrics recalculation happens here — deliberately
   deferred. This endpoint only affects this card's numbers and
   writes one log row.
   ═══════════════════════════════════════════════════════════ */

session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);

header("Content-Type: application/json");

require "../../../db_connect.php";

function respond(bool $ok, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

/* ── AUTH ── */
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    http_response_code(401);
    respond(false, "Not logged in.");
}
$user_id = (int)$user_id;

/* ── CSRF — same inline session-token pattern used elsewhere
   this session (upload-vehicle-document.php), since a shared
   helper's exact location wasn't confirmed for this endpoint's
   folder either. ── */
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$submittedToken = $body['csrf_token'] ?? ($_POST['csrf_token'] ?? '');

if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(403);
    respond(false, "Invalid or expired session. Please refresh and try again.");
}

/* ── INPUT ── */
$vehicle_id       = isset($body['vehicle_id']) ? (int)$body['vehicle_id'] : 0;
$current_odometer = isset($body['current_odometer']) ? (float)$body['current_odometer'] : 0;

if ($vehicle_id <= 0) {
    respond(false, "Missing vehicle.");
}
if ($current_odometer <= 0) {
    respond(false, "Enter a valid odometer reading.");
}

/* ── OWNERSHIP CHECK ── */
$stmt = $conn->prepare("
    SELECT v.tank_capacity, v.company_mileage, v.fuel_type, ft.code AS fuel_code
    FROM vehicles v
    LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
    WHERE v.id = ? AND v.user_id = ?
");
// $stmt = $conn->prepare("
//     SELECT tank_capacity, company_mileage
//     FROM vehicles
//     WHERE id = ? AND user_id = ?
// ");
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();

if (!$vehicle) {
    http_response_code(403);
    respond(false, "Vehicle not found or not yours.");
}

$tank_capacity = (float)$vehicle['tank_capacity'];

$fuel_code   = $vehicle['fuel_code'] ?? $vehicle['fuel_type'] ?? null;
$is_ev       = ($fuel_code === 'electric');
$energy_unit = match ($fuel_code) { 'electric' => 'kwh', 'cng' => 'kg', default => 'liter' };
$unit_label  = ['kwh' => 'km/kWh', 'kg' => 'km/kg', 'liter' => 'km/L'][$energy_unit];

if (!$is_ev) {
/* ── LAST TWO ODOMETER-TAGGED REFUELS — same as get-tank-status.php,
   needed to compute avg_mileage for the range formula. ── */
$stmt = $conn->prepare("
    SELECT id, odometer_km, fuel_liters, fuel_cost, fuel_price
    FROM refuels
    WHERE vehicle_id = ? AND odometer_km IS NOT NULL
    ORDER BY id DESC
    LIMIT 2
");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows < 2) {
    respond(false, "Not enough refuel history yet to calculate range.");
}

$latest_refuel   = $res->fetch_assoc();
$previous_refuel = $res->fetch_assoc();
$window_distance = $latest_refuel['odometer_km'] - $previous_refuel['odometer_km'];

if ($window_distance <= 0) {
    respond(false, "Check your latest odometer entry — something looks off.");
}

$stmt = $conn->prepare("
    SELECT SUM(fuel_liters) AS total_fuel
    FROM refuels
    WHERE vehicle_id = ? AND id > ? AND id <= ?
");
$stmt->bind_param("iii", $vehicle_id, $previous_refuel['id'], $latest_refuel['id']);
$stmt->execute();
$agg = $stmt->get_result()->fetch_assoc();
$total_fuel = (float)$agg['total_fuel'];

if ($total_fuel <= 0) {
    respond(false, "Not enough fuel data yet to calculate range.");
}

$avg_mileage = $window_distance / $total_fuel;

/* ── VIRTUAL FUEL LEVEL AT LAST REFUEL ── */
$stmt = $conn->prepare("
    SELECT virtual_fuel_liters
    FROM refuels
    WHERE vehicle_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$virtual_fuel_at_refuel = (float)$row['virtual_fuel_liters'];

$last_refuel_odometer = (float)$latest_refuel['odometer_km'];

if ($current_odometer < $last_refuel_odometer) {
    respond(false, "Current odometer can't be less than your last refuel's odometer ($last_refuel_odometer km).");
}

/* ── ADJUST FUEL REMAINING USING THE FRESH READING ── */
$distance_since_refuel = $current_odometer - $last_refuel_odometer;
$fuel_burned_since      = $distance_since_refuel / $avg_mileage;

$actual_remaining_fuel = max(0, $virtual_fuel_at_refuel - $fuel_burned_since);

if ($tank_capacity > 0 && $actual_remaining_fuel > $tank_capacity) {
    $actual_remaining_fuel = $tank_capacity;
}

$remaining_range = round($actual_remaining_fuel * $avg_mileage);

$fuel_percentage = 0;
if ($tank_capacity > 0) {
    $fuel_percentage = min(round(($actual_remaining_fuel / $tank_capacity) * 100, 1), 100);
}
} else {
    /* ── EV: charge left from the last charge's end % minus energy used since ── */
    require_once __DIR__ . '/shift-fuel-helpers.php';

    if ($tank_capacity <= 0) {
        respond(false, "Add your battery size (kWh) to see charge left.");
    }

    $evStmt = $conn->prepare("
        SELECT id, odometer_km, battery_start_pct, battery_end_pct
        FROM refuels
        WHERE vehicle_id = ? AND user_id = ?
        ORDER BY id DESC
        LIMIT 15
    ");
    $evStmt->bind_param("ii", $vehicle_id, $user_id);
    $evStmt->execute();
    $evRows = array_reverse($evStmt->get_result()->fetch_all(MYSQLI_ASSOC)); // oldest → newest

    $charges = array_map(fn($r) => [
        'odometerKm'      => $r['odometer_km']       !== null ? (float)$r['odometer_km']     : null,
        'batteryStartPct' => $r['battery_start_pct'] !== null ? (int)$r['battery_start_pct'] : null,
        'batteryEndPct'   => $r['battery_end_pct']   !== null ? (int)$r['battery_end_pct']   : null,
    ], $evRows);

    $ev = buildEvSegments($charges, $tank_capacity);
    if ($ev['count'] < 1 || $ev['avgKmPerKwh'] === null) {
        respond(false, "Not enough charge history yet. Log two charges with battery % and odometer.");
    }
    $avg_mileage = $ev['avgKmPerKwh'];

    // Anchor = newest charge that has BOTH an odometer reading and an end %.
    $latest_refuel = null;
    foreach (array_reverse($evRows) as $r) {
        if ($r['odometer_km'] !== null && $r['battery_end_pct'] !== null) { $latest_refuel = $r; break; }
    }
    if ($latest_refuel === null) {
        respond(false, "Log a charge with battery % and odometer first.");
    }

    $last_refuel_odometer = (float)$latest_refuel['odometer_km'];
    if ($current_odometer < $last_refuel_odometer) {
        respond(false, "Current odometer can't be less than your last charge's odometer ($last_refuel_odometer km).");
    }

    $distance_since_refuel = $current_odometer - $last_refuel_odometer;
    $kwh_at_charge         = $tank_capacity * ((int)$latest_refuel['battery_end_pct'] / 100);
    $actual_remaining_fuel = max(0, $kwh_at_charge - ($distance_since_refuel / $avg_mileage));
    $remaining_range       = round($actual_remaining_fuel * $avg_mileage);
    $fuel_percentage       = min(round(($actual_remaining_fuel / $tank_capacity) * 100, 1), 100);
}
/* ── LOG THE CHECK-IN — distance since the most recent logged
   point (last refuel OR last manual entry, whichever is later),
   so summing this table later never double-counts. ── */
$stmt = $conn->prepare("
    SELECT date FROM distance_logs
    WHERE vehicle_id = ?
    ORDER BY date DESC, id DESC
    LIMIT 1
");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$lastLogRow = $stmt->get_result()->fetch_assoc();

/* We only have the last refuel's ODOMETER, not a distance-log
   entry for it — so "since last logged point" in practice means:
   if a manual check-in already happened after this refuel, log
   only the NEW distance beyond what that check-in already
   covered. We approximate this by tracking how much of
   distance_since_refuel has already been logged for this
   vehicle since the refuel, via SUM of manual logs newer than
   the refuel's own creation. */
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(distance_km), 0) AS already_logged
    FROM distance_logs
    WHERE vehicle_id = ?
      AND source = 'manual'
      AND created_at > (SELECT created_at FROM refuels WHERE id = ? LIMIT 1)
");
$stmt->bind_param("ii", $vehicle_id, $latest_refuel['id']);
$stmt->execute();
$alreadyLoggedRow = $stmt->get_result()->fetch_assoc();
$already_logged = (float)$alreadyLoggedRow['already_logged'];

$distance_to_log = max(0, $distance_since_refuel - $already_logged);

if ($distance_to_log > 0) {
    $logStmt = $conn->prepare("
        INSERT INTO distance_logs (vehicle_id, date, distance_km, source)
        VALUES (?, CURDATE(), ?, 'manual')
    ");
    $logStmt->bind_param("id", $vehicle_id, $distance_to_log);
    $logStmt->execute();
}

/* ── RESPONSE — same shape as get-tank-status.php so fuel-tank.js
   can render either without branching logic. ── */
echo json_encode([
    "success"               => true,
    "energy_unit"     => $energy_unit,
    "efficiency_unit" => $unit_label,
    "average_mileage_kmpl"  => round($avg_mileage, 2),
    "remaining_fuel_liters" => round($actual_remaining_fuel, 2),
    "remaining_range_km"    => $remaining_range,
    "fuel_percentage"       => $fuel_percentage,
    "tank_capacity"         => $tank_capacity,
    "checked_in_at_odometer" => $current_odometer,
]);