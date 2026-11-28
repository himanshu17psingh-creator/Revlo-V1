<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-tank-status.php
   Returns tank state, range, efficiency vs company mileage.
   Used by dashboard fuel intelligence card.
   ═══════════════════════════════════════════════════════════ */

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* ── AUTH ── */
// $user_id = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) { echo json_encode(["success" => false, "reason" => "auth"]); exit; }
$user_id = (int)$user_id;

/* ── VEHICLE ── */
$vehicle_id = $_GET['vehicle_id'] ?? ($_SESSION['active_vehicle_id'] ?? null);
if (!$vehicle_id) { echo json_encode(["success" => false, "reason" => "no_vehicle"]); exit; }
$vehicle_id = (int)$vehicle_id;

/* ── VEHICLE INFO ── */
$stmt = $conn->prepare("
    SELECT v.tank_capacity, v.company_mileage, v.fuel_type, ft.code AS fuel_code
    FROM vehicles v
    LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
    WHERE v.id = ? AND v.user_id = ?
");
// $stmt = $conn->prepare("
//     SELECT tank_capacity, company_mileage, fuel_type
//     FROM vehicles
//     WHERE id = ? AND user_id = ?
// ");
$stmt->bind_param("ii", $vehicle_id, $user_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();

if (!$vehicle) { echo json_encode(["success" => false, "reason" => "vehicle_not_found"]); exit; }

$tank_capacity   = (float)$vehicle['tank_capacity'];
$company_mileage = (float)$vehicle['company_mileage'];

// for the ev and its unit 
$fuel_code   = $vehicle['fuel_code'] ?? $vehicle['fuel_type'] ?? null;
$is_ev       = ($fuel_code === 'electric');
$energy_unit = match ($fuel_code) { 'electric' => 'kwh', 'cng' => 'kg', default => 'liter' };
$unit_label  = ['kwh' => 'km/kWh', 'kg' => 'km/kg', 'liter' => 'km/L'][$energy_unit];

// Every failure now also tells the front end which unit it was dealing with.
$fail = function (string $reason) use ($energy_unit) {
    echo json_encode(["success" => false, "reason" => $reason, "energy_unit" => $energy_unit]);
    exit;
};
// for the ev 
if (!$is_ev) {
/* ── LAST TWO FULL-TANK CHECKPOINTS ──
   Mileage is only meaningful between two FULL-tank fills — same
   rule as the Fuel History table tooltip and the mileageSub text
   in dashboard.js ("last N full-tank fills"). A half/partial
   top-up is not a valid checkpoint: it doesn't tell us the tank
   started at a known, comparable fill level, so it must never be
   picked as $latest or $previous here. (It's still folded into
   the fuel-burned total below if it falls between two full
   fills — only its role as an *endpoint* is disallowed.) */
$stmt = $conn->prepare("
    SELECT id, odometer_km, fuel_liters, fuel_cost, fuel_price
    FROM refuels
    WHERE vehicle_id = ? AND odometer_km IS NOT NULL AND fill_reference = 1.00
    ORDER BY id DESC
    LIMIT 2
");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows < 2) {

     $fail('insufficient_refuels');
    // echo json_encode(["success" => false, "reason" => "insufficient_refuels"]);
    // exit;
}

$latest   = $res->fetch_assoc();
$previous = $res->fetch_assoc();
$distance = $latest['odometer_km'] - $previous['odometer_km'];

if ($distance <= 0) {
    echo json_encode(["success" => false, "reason" => "bad_odometer"]);
    exit;
}

/* ── FUEL BETWEEN THOSE TWO REFUELS ──
   Unchanged: this intentionally sums ALL refuels in the id range,
   including any half/partial top-ups that happened in between the
   two full-tank checkpoints — every litre added in that window
   has to be counted toward the mileage math, even though only
   full fills can anchor the window itself. */
$stmt = $conn->prepare("
    SELECT SUM(fuel_liters) AS total_fuel,
           SUM(fuel_cost)   AS total_cost,
           AVG(fuel_price)  AS avg_price
    FROM refuels
    WHERE vehicle_id = ? AND id > ? AND id <= ?
");
$stmt->bind_param("iii", $vehicle_id, $previous['id'], $latest['id']);
$stmt->execute();
$agg = $stmt->get_result()->fetch_assoc();

$total_fuel  = (float)$agg['total_fuel'];
$total_cost  = (float)$agg['total_cost'];
$avg_price   = (float)$agg['avg_price'];

if ($total_fuel <= 0) {
    echo json_encode(["success" => false, "reason" => "no_fuel_data"]);
    exit;
}

$avg_mileage  = $distance / $total_fuel;
$running_cost = $total_cost / $distance;
// for the ev changes 

} else {
    /* ── EV: efficiency from battery % between consecutive charges ── */
    require_once __DIR__ . '/shift-fuel-helpers.php';

    if ($tank_capacity <= 0) { $fail('no_battery_capacity'); }

    $evStmt = $conn->prepare("
        SELECT id, odometer_km, battery_start_pct, battery_end_pct, fuel_price
        FROM refuels
        WHERE vehicle_id = ? AND user_id = ?
        ORDER BY id DESC
        LIMIT 15
    ");
    $evStmt->bind_param("ii", $vehicle_id, $user_id);
    $evStmt->execute();
    $evRows = array_reverse($evStmt->get_result()->fetch_all(MYSQLI_ASSOC));

    $charges = array_map(fn($r) => [
        'odometerKm'      => $r['odometer_km']       !== null ? (float)$r['odometer_km']       : null,
        'batteryStartPct' => $r['battery_start_pct'] !== null ? (int)$r['battery_start_pct']   : null,
        'batteryEndPct'   => $r['battery_end_pct']   !== null ? (int)$r['battery_end_pct']     : null,
    ], $evRows);

    $ev = buildEvSegments($charges, $tank_capacity);

    if ($ev['count'] < 1 || $ev['avgKmPerKwh'] === null) {
        $fail('insufficient_charges');
    }

    $distance    = $ev['distance'];
    $avg_mileage = $ev['avgKmPerKwh'];

    $prices       = array_filter(array_column($evRows, 'fuel_price'), fn($p) => (float)$p > 0);
    $avg_price    = $prices ? array_sum($prices) / count($prices) : 0.0;
    $running_cost = $avg_price > 0 ? $avg_price / $avg_mileage : 0.0;
}

/* ── CURRENT TANK STATE ──
   Unchanged: this still reads virtual_fuel_liters from the most
   recent refuel of ANY kind (full or partial) — that's correct,
   since the current fuel level should reflect the latest top-up
   regardless of whether it was a full fill or not. Only the
   mileage-checkpoint query above needed the full-tank filter. */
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

$remaining_fuel = (float)$row['virtual_fuel_liters'];

/* Cap at tank capacity to prevent >100% gauge */
if ($tank_capacity > 0 && $remaining_fuel > $tank_capacity) {
    $remaining_fuel = $tank_capacity;
}

/* ── RANGE ── */
$remaining_range = round($remaining_fuel * $avg_mileage);

$fuel_percentage = 0;
if ($tank_capacity > 0) {
    $fuel_percentage = min(round(($remaining_fuel / $tank_capacity) * 100, 1), 100);
}

/* ── EFFICIENCY vs COMPANY MILEAGE ── */
$efficiency_score  = null;
$mileage_loss_cost = null;
$loss_liters       = null;
$loss_pct          = null;

if ($company_mileage > 0) {
    $efficiency_score = min(round(($avg_mileage / $company_mileage) * 100), 100);

    if ($avg_mileage < $company_mileage && $distance > 0 && $avg_price > 0) {
        /* Extra litres burned vs claimed mileage over this period */
        $actual_liters  = $distance / $avg_mileage;
        $claimed_liters = $distance / $company_mileage;
        $loss_liters    = round($actual_liters - $claimed_liters, 2);
        $mileage_loss_cost = round($loss_liters * $avg_price);
        $loss_pct       = round((($company_mileage - $avg_mileage) / $company_mileage) * 100, 1);
    }
}

/* ── RESPONSE ── */
echo json_encode([
    "success"              => true,
    "energy_unit"     => $energy_unit,
    "efficiency_unit" => $unit_label,
    "average_mileage_kmpl" => round($avg_mileage, 2),
    "company_mileage"      => $company_mileage,
    "running_cost_per_km"  => round($running_cost, 2),
    "remaining_fuel_liters"=> round($remaining_fuel, 2),
    "remaining_range_km"   => $remaining_range,
    "fuel_percentage"      => $fuel_percentage,
    "tank_capacity"        => $tank_capacity,
    "efficiency_score"     => $efficiency_score,
    "mileage_loss_cost"    => $mileage_loss_cost,
    "loss_liters"          => $loss_liters,
    "loss_pct"             => $loss_pct,
    "distance_computed_km" => $distance,
]);