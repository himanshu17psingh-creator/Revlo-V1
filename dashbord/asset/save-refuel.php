<?php
declare(strict_types=1);

session_start();
header("Content-Type: application/json; charset=utf-8");
ob_start();

require_once __DIR__ . "/../../db_connect.php";

mysqli_report(MYSQLI_REPORT_OFF);

/* =========================
   READ INPUT
========================= */

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    $data = [];
}

/* =========================
   AUTH
   Session only. A client-supplied user_id must NEVER be trusted
   here — that would let anyone insert (and read back computed
   litres/virtual_fuel for) a refuel as any user_id they choose.
========================= */

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id = (int)$user_id;


// for the csrf 


/* =========================
   CSRF VALIDATION
========================= */

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $csrfToken)
) {
    ob_end_clean();

    echo json_encode([
        "success" => false,
        "message" => "Security validation failed. Please refresh the page and try again."
    ]);

    exit;
}

/* =========================
   VEHICLE
   Prefer the value sent explicitly by the client (window.activeVehicleId),
   fall back to session. Either way, ownership is verified below —
   a vehicle_id that doesn't belong to this user is rejected.
========================= */


/* =========================
   VEHICLE — WORKSPACE AWARE
========================= */

$workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
$workspaceId = (int) ($_SESSION['active_workspace_id'] ?? $user_id);

$activeVehicleSessionKey =
    'active_vehicle_id_' . $workspaceType . '_' . $workspaceId;

/* Get the requested vehicle ID. */

$vehicle_id = null;

if (isset($data['vehicle_id']) && is_numeric($data['vehicle_id'])) {
    $vehicle_id = (int) $data['vehicle_id'];
} else {
    $vehicle_id = (int) ($_SESSION[$activeVehicleSessionKey] ?? 0);

    if (!$vehicle_id && $workspaceType === 'individual') {
        $vehicle_id = (int) ($_SESSION['active_vehicle_id'] ?? 0);
    }
}

if (!$vehicle_id) {
    ob_end_clean();
    echo json_encode([
        "success" => false,
        "message" => "No active vehicle"
    ]);
    exit;
}

/* Validate vehicle against the selected workspace. */

if ($workspaceType === 'individual' && $workspaceId === $user_id) {

    $stmt = $conn->prepare("
        SELECT
            v.fuel_type,
            v.tank_capacity,
            v.cached_avg_mileage,
            ft.code AS fuel_code
        FROM vehicles v
        LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
        WHERE v.id = ?
          AND v.user_id = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("ii", $vehicle_id, $user_id);
    }

} elseif ($workspaceType === 'organisation' && $workspaceId > 0) {

    $stmt = $conn->prepare("
        SELECT
            v.fuel_type,
            v.tank_capacity,
            v.cached_avg_mileage,
            ft.code AS fuel_code
        FROM fleet_organization_vehicles fov
        INNER JOIN vehicles v
            ON v.id = fov.vehicle_id
        LEFT JOIN fuel_types ft
            ON ft.id = v.fuel_type_id
        INNER JOIN fleet_organizations fo
            ON fo.id = fov.organization_id
        WHERE v.id = ?
          AND fov.organization_id = ?
          AND fov.status = 'active'
          AND fo.created_by_user_id = ?
          AND fo.status = 'active'
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("iii", $vehicle_id, $workspaceId, $user_id);
    }

} else {
    $stmt = false;
}

/* Handle validation errors. */

if (!$stmt) {
    ob_end_clean();
    echo json_encode([
        "success" => false,
        "message" => "Unable to validate vehicle."
    ]);
    exit;
}

$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$vehicle) {

    unset($_SESSION[$activeVehicleSessionKey]);

    if (
        $workspaceType === 'individual' &&
        (int) ($_SESSION['active_vehicle_id'] ?? 0) === $vehicle_id
    ) {
        unset($_SESSION['active_vehicle_id']);
    }

    ob_end_clean();
    echo json_encode([
        "success" => false,
        "message" => "Vehicle not found in the active workspace."
    ]);
    exit;
}

/* Save the selected vehicle for this workspace. */

$_SESSION[$activeVehicleSessionKey] = $vehicle_id;

if ($workspaceType === 'individual') {
    $_SESSION['active_vehicle_id'] = $vehicle_id;
}


// $vehicle_id = null;

// if (isset($data['vehicle_id']) && is_numeric($data['vehicle_id'])) {
//     $vehicle_id = (int)$data['vehicle_id'];
// } elseif (!empty($_SESSION['active_vehicle_id'])) {
//     $vehicle_id = (int)$_SESSION['active_vehicle_id'];
// }

// if (!$vehicle_id) {
//     ob_end_clean();
//     echo json_encode(["success" => false, "message" => "No active vehicle"]);
//     exit;
// }

/* =========================
   VEHICLE INFO (+ OWNERSHIP CHECK)
   v4.0: also fetches cached_avg_mileage — needed to estimate fuel
   burned since the previous fill before adding new litres. This
   value is written by get-dashboard-data.php whenever it computes
   a fresh checkpoint-based avgMileage; it is NOT recomputed here,
   to avoid duplicating checkpoint logic in a second file.
========================= */


// $stmt = $conn->prepare("
//     SELECT v.fuel_type, v.tank_capacity, v.cached_avg_mileage, ft.code AS fuel_code
//     FROM vehicles v
//     LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
//     WHERE v.id = ? AND v.user_id = ?
//     LIMIT 1
// ");



// if (!$stmt) {
//     ob_end_clean();
//     echo json_encode(["success" => false, "message" => "DB prepare error: " . $conn->error]);
//     exit;
// }

// $stmt->bind_param("ii", $vehicle_id, $user_id);
// $stmt->execute();
// $vehicle = $stmt->get_result()->fetch_assoc();
// $stmt->close();

// if (!$vehicle) {
//     /*
//        Either the vehicle doesn't exist, or it doesn't belong to this
//        user. Also clear any stale session pointer so the next page
//        load re-picks a valid vehicle instead of repeating this error.
//     */
//     if (isset($_SESSION['active_vehicle_id']) && (int)$_SESSION['active_vehicle_id'] === $vehicle_id) {
//         $_SESSION['active_vehicle_id'] = null;
//     }

//     ob_end_clean();
//     echo json_encode(["success" => false, "message" => "Vehicle not found"]);
//     exit;
// }

$fuel_type          = $vehicle['fuel_type'] ?? null;
$tank_capacity      = (float)($vehicle['tank_capacity'] ?? 0);
$cached_avg_mileage = $vehicle['cached_avg_mileage'] !== null ? (float)$vehicle['cached_avg_mileage'] : null;

$fuel_code = $vehicle['fuel_code'] ?? $vehicle['fuel_type'] ?? null;
$is_ev     = ($fuel_code === 'electric');
$fuel_unit = match ($fuel_code) { 'electric' => 'kwh', 'cng' => 'kg', default => 'liter' };


/* ---- client_ref: dedupe key sent by refuel.js ---- */
$client_ref = null;
if (isset($data['client_ref']) && is_string($data['client_ref'])
    && preg_match('/^[A-Za-z0-9\-]{8,64}$/', $data['client_ref'])) {
    $client_ref = $data['client_ref'];
}

function respondWithExisting(mysqli $conn, int $user_id, string $client_ref): bool {
    $q = $conn->prepare("SELECT fuel_liters, virtual_fuel_liters FROM refuels WHERE user_id = ? AND client_ref = ? LIMIT 1");
    if (!$q) return false;
    $q->bind_param("is", $user_id, $client_ref);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    $q->close();
    if (!$row) return false;

    ob_end_clean();
    echo json_encode([
        "success"      => true,
        "message"      => "Refuel already logged",
        "fuel_liters"  => (float)$row['fuel_liters'],
        "virtual_fuel" => $row['virtual_fuel_liters'] !== null ? (float)$row['virtual_fuel_liters'] : null,
        "duplicate"    => true
    ]);
    return true;
}

if ($client_ref !== null && respondWithExisting($conn, $user_id, $client_ref)) {
    exit;
}

/*
   INPUT VALIDATION
*/

$amount   = (float)($data['amount'] ?? 0);
$price    = (float)($data['price']  ?? 0);

$odometer = isset($data['odometer']) && is_numeric($data['odometer'])
              ? (int)$data['odometer']
              : null;

$latitude = isset($data['latitude']) && is_numeric($data['latitude'])
              ? (float)$data['latitude']
              : null;

$longitude = isset($data['longitude']) && is_numeric($data['longitude'])
               ? (float)$data['longitude']
               : null;

$station_id = isset($data['station_id']) && is_numeric($data['station_id'])
                ? (int)$data['station_id']
                : null;

$fuel_company = isset($data['fuel_company']) && is_string($data['fuel_company']) && trim($data['fuel_company']) !== ''
                  ? trim($data['fuel_company'])
                  : null;

$fuel_grade = isset($data['fuel_grade']) && is_string($data['fuel_grade']) && trim($data['fuel_grade']) !== ''
                ? trim($data['fuel_grade'])
                : null;

$allowedPay = ['cash', 'upi', 'card', 'netbanking', 'other'];
$payment_method = (isset($data['payment_method']) && is_string($data['payment_method'])
    && in_array($data['payment_method'], $allowedPay, true))
    ? $data['payment_method'] : null;

/*
   fill_reference — the confirmed tank fraction at this fill, from
   the Half/Full slider. Only two real values are ever accepted as
   genuine calibration points; anything else (including null, or a
   skipped answer) is treated as "no reference point" and falls
   back to the additive virtual-tank math further down.

   1.0  = confirmed full tank
   0.5  = confirmed half tank
   null = skipped / not a calibration point
*/
$fill_reference = null;
if (isset($data['fill_reference'])) {
    $rawFillRef = $data['fill_reference'];
    if (is_numeric($rawFillRef)) {
        $rawFillRef = (float)$rawFillRef;
        if (abs($rawFillRef - 1.0) < 0.001) {
            $fill_reference = 1.0;
        } elseif (abs($rawFillRef - 0.5) < 0.001) {
            $fill_reference = 0.5;
        }
        // any other numeric value is ignored — not a recognized
        // calibration point, stays null
    }
}


// for the ev 
function pct_or_null($v): ?int {
    if ($v === null || !is_numeric($v)) return null;
    $n = (int)round((float)$v);
    return ($n >= 0 && $n <= 100) ? $n : null;
}

$battery_start_pct = $is_ev ? pct_or_null($data['battery_start_pct'] ?? null) : null;
$battery_end_pct   = $is_ev ? pct_or_null($data['battery_end_pct']   ?? null) : null;

if ($is_ev) {
    if ($battery_start_pct !== null && $battery_end_pct !== null && $battery_end_pct <= $battery_start_pct) {
        ob_end_clean();
        echo json_encode(["success" => false, "message" => "Battery % after charging must be higher than before"]);
        exit;
    }
    // EVs have no Half/Full slider. Only a charge to 100% counts as a full reference.
    $fill_reference = ($battery_end_pct === 100) ? 1.0 : null;
}
/* =========================
   AMOUNT / PRICE SANITY BOUNDS
   Loose guardrails against an obvious fat-finger extra zero
   corrupting cost history — not meant to be a tight business rule,
   just catches clearly-wrong entries.
========================= */

// const MAX_REFUEL_AMOUNT = 50000;   // ₹ — a single fill this large is almost certainly a typo
// const MIN_FUEL_PRICE     = 10;     // ₹/litre — well below any real-world fuel price
// const MAX_FUEL_PRICE     = 300;    // ₹/litre — well above any real-world fuel price

const MAX_REFUEL_AMOUNT = 50000;
$min_price = ($fuel_unit === 'kwh') ? 1 : 10;
$max_price = ($fuel_unit === 'kwh') ? 100 : 300;

if ($amount <= 0 || $price <= 0) {
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "Invalid amount or price"]);
    exit;
}

if ($amount > MAX_REFUEL_AMOUNT) {
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "Amount looks too high — please double check it"]);
    exit;
}


if ($price < $min_price || $price > $max_price) {
    ob_end_clean();
    echo json_encode(["success" => false, "message" => ($fuel_unit === 'kwh' ? "Price per kWh" : "Fuel price") . " looks off — please double check it"]);
    exit;
}
// if ($price < MIN_FUEL_PRICE || $price > MAX_FUEL_PRICE) {
//     ob_end_clean();
//     echo json_encode(["success" => false, "message" => "Fuel price looks off — please double check it"]);
//     exit;
// }

/* =========================
   CALCULATE LITRES
========================= */

$fuel_liters = round($amount / $price, 2);

/* =========================
   PREVIOUS FILL STATE (virtual tank + last odometer)
========================= */

$previous_fuel     = 0.0;
$previous_odometer = null;

$stmt_prev = $conn->prepare("
    SELECT virtual_fuel_liters, odometer_km
    FROM refuels
    WHERE vehicle_id = ?
    ORDER BY id DESC
    LIMIT 1
");

if ($stmt_prev) {
    $stmt_prev->bind_param("i", $vehicle_id);
    $stmt_prev->execute();
    $res_prev = $stmt_prev->get_result();
    if ($row = $res_prev->fetch_assoc()) {
        $previous_fuel      = (float)$row['virtual_fuel_liters'];
        $previous_odometer  = $row['odometer_km'] !== null ? (int)$row['odometer_km'] : null;
    }
    $stmt_prev->close();
}

/* =========================
   ODOMETER REGRESSION CHECK
   Mileage/cost-per-km depend entirely on this being monotonic.
   Client-side validation is trivially bypassable, so the real
   check has to live here. A reading equal to the last one is
   allowed (e.g. re-logging same-day), only a *lower* reading is
   rejected.
========================= */

if ($odometer !== null && $previous_odometer !== null && $odometer < $previous_odometer) {
    ob_end_clean();
    echo json_encode([
        "success" => false,
        "message" => "Odometer reading (" . $odometer . " km) is lower than your last recorded reading (" . $previous_odometer . " km)"
    ]);
    exit;
}

/* =========================
   ESTIMATE FUEL BURNED SINCE LAST FILL
   v4.0: virtual_fuel_liters previously only ever ADDED new litres,
   never subtracted what was burned driving since the last fill —
   meaning it would climb to tank_capacity and get stuck there.
   This estimates burn using the vehicle's cached checkpoint-based
   avg mileage (written by get-dashboard-data.php) and the distance
   since the last fill's odometer reading.

   Falls back to 0 burned (today's old behavior) whenever we don't
   have enough information to estimate honestly — no odometer this
   time, no previous odometer on file, or no cached mileage yet.
   This is deliberate: guessing with no basis is worse than not
   guessing at all.
========================= */

$km_since_last = ($odometer !== null && $previous_odometer !== null)
    ? $odometer - $previous_odometer
    : null;

$estimated_burned = 0.0;
if ($km_since_last !== null && $km_since_last > 0 && $cached_avg_mileage !== null && $cached_avg_mileage > 0) {
    $estimated_burned = $km_since_last / $cached_avg_mileage;
}

$fuel_before_this_fill = max(0.0, $previous_fuel - $estimated_burned);

/* =========================
   UPDATE VIRTUAL TANK
   A confirmed fill_reference (full or half) is ground truth and
   overrides the additive math — it resets any drift accumulated
   from prior estimates, INCLUDING drift from the burn estimate
   above. No reference point (null) falls back to the corrected
   additive logic: fuel remaining (after burn) + newly added litres.
   If fill_reference is set but tank_capacity is unknown (0), we
   can't compute an absolute value — falls through to additive.
========================= */

/* =========================
   UPDATE VIRTUAL TANK
   Only a CONFIRMED FULL tank is trustworthy ground truth — pump
   auto-shutoff is physically unambiguous, not a guess, so it's
   the sole point allowed to hard-reset the running estimate.

   A half-tank declaration is a driver's read of a gauge that may
   itself be imprecise, and we have no data yet on how accurate
   it tends to be — so it's no longer treated as a reset point.
   It's folded into the same burn-adjusted additive math as any
   other partial/custom/skipped fill: whatever was left after
   estimated burn, plus what was just poured in. One rule, one
   exception (full tank), not three tiers of trust.
========================= */

// if ($fill_reference !== null && abs($fill_reference - 1.0) < 0.001 && $tank_capacity > 0) {
if ($is_ev && $battery_end_pct !== null && $tank_capacity > 0) {
    $virtual_fuel = round($tank_capacity * $battery_end_pct / 100, 2);
} elseif ($fill_reference !== null && abs($fill_reference - 1.0) < 0.001 && $tank_capacity > 0) {
    $virtual_fuel = round($tank_capacity, 2);
} else {
    $virtual_fuel = round($fuel_before_this_fill + $fuel_liters, 2);
    if ($tank_capacity > 0 && $virtual_fuel > $tank_capacity) {
        $virtual_fuel = $tank_capacity;
    }
}

/* =========================
   INSERT REFUEL
========================= */

$sql = "
    INSERT INTO refuels
        (user_id, vehicle_id, station_id, fuel_type, fuel_company, fuel_grade,
         fuel_cost, fuel_price, fuel_liters,
         odometer_km, latitude, longitude,
         virtual_fuel_liters, fill_reference,payment_method, client_ref,
         fuel_unit, battery_start_pct, battery_end_pct)
    VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "DB prepare error: " . $conn->error]);
    exit;
}



$stmt->bind_param(
    // "iiisssdddidddd",
     "iiisssdddidddd" . "ss" . "sii",
    $user_id,
    $vehicle_id,
    $station_id,
    $fuel_type,
    $fuel_company,
    $fuel_grade,
    $amount,
    $price,
    $fuel_liters,
    $odometer,
    $latitude,
    $longitude,
    $virtual_fuel,
    $fill_reference,
    $payment_method,
    $client_ref,
    $fuel_unit, $battery_start_pct, $battery_end_pct
);

if (!$stmt->execute()) {
    // Two identical requests at the same moment: the unique key blocks the second.
    if ($stmt->errno === 1062 && $client_ref !== null
        && respondWithExisting($conn, $user_id, $client_ref)) {
        exit;
    }
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "Insert failed: " . $stmt->error]);
    exit;
}

$stmt->close();

// for the station report 


/* =========================
   MIRROR TO station_fuel_reports (crowdsourced price pool)
   Only fires when this fill could be tied to a specific station —
   station_id is NOT NULL on station_fuel_reports, so a fill with
   no station match (user didn't tap "Use my location", or the
   match was outside the 150m auto-match radius) has nothing to
   attach a price report to and is correctly skipped.

   fuel_category maps 1:1 from the vehicle's own fuel_type, since
   that's the same value already used unmodified elsewhere in this
   file (see the refuels insert above) and matches the enum on
   station_fuel_reports.
========================= */

// if ($station_id !== null) {
if ($station_id !== null && !$is_ev) {
    $allowedFuelCategories = ['petrol', 'diesel', 'cng', 'electric', 'hybrid'];
    $fuel_category = in_array($fuel_type, $allowedFuelCategories, true) ? $fuel_type : null;

    // fuel_grade falls back to a generic label rather than NULL —
    // station_fuel_reports.fuel_grade is NOT NULL, and near-byfs.php
    // groups/displays by grade, so an empty grade would either fail
    // the insert or create an awkward blank-label bucket on the card.


    $report_fuel_grade = $fuel_grade ?? 'regular_unspecified';

    if ($fuel_category !== null) {
        $reportStmt = $conn->prepare("
            INSERT INTO station_fuel_reports
                (station_id, user_id, vehicle_id, source, fuel_category, fuel_grade, price_per_litre)
            VALUES
                (?, ?, ?, 'registered', ?, ?, ?)
        ");

        if ($reportStmt) {
            $reportStmt->bind_param(
                "iiissd",
                $station_id,
                $user_id,
                $vehicle_id,
                $fuel_category,
                $report_fuel_grade,
                $price
            );
            // Best-effort: a failure here should never block the
            // user's own refuel save, which already succeeded above.
            
            $reportStmt->execute();
            $reportStmt->close();
        }
    }
}




$conn->close();

/* =========================
   RESPONSE
========================= */

ob_end_clean();
echo json_encode([
    "success"      => true,
    "message"      => "Refuel logged successfully",
    "fuel_liters"  => $fuel_liters,
    // for the ev changes 
    "fuel_unit"    => $fuel_unit,
    "virtual_fuel" => $virtual_fuel
]);