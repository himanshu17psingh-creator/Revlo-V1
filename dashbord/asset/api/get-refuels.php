<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-refuels.php
   Returns this vehicle's refuel history, including odometer_km
   so the frontend can derive per-row mileage (km/l) the same
   way get-dashboard-data.php does — by pairing CONSECUTIVE
   odometer readings, not by treating each row in isolation.

   ORDER BY created_at ASC (oldest → newest).
   This is intentional and must NOT be flipped to DESC:
   mileage-since-last-fill can only be computed by walking the
   list oldest-first and comparing each odometer reading to the
   one before it. The frontend reverses the array for display
   (newest-first in the table) AFTER the mileage math is done,
   so sort order here stays consistent with
   get-dashboard-data.php's buildMileagePoints() logic.

   NOTE ON DATE FIELD:
   `created_at` is when the row was INSERTED into the DB, not
   necessarily the date the user actually refuelled (e.g. if
   they log yesterday's fill-up today). If/when a dedicated
   `refuel_date` column exists, swap it in here — until then,
   created_at is the closest available signal.
   ═══════════════════════════════════════════════════════════ */

session_start();
header("Content-Type: application/json");

require "../../../db_connect.php";

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_id']) && !isset($_GET['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

/* ---------- USER ---------- */
$user_id = $_SESSION['user_id'] ?? (int) $_GET['user_id'];
$user_id = (int) $user_id;

/* ---------- VEHICLE ---------- */
$vehicle_id =
    $_SESSION['active_vehicle_id']
    ?? ($_GET['vehicle_id'] ?? null);

if (!$vehicle_id) {
    echo json_encode([
        "success" => false,
        "message" => "No active vehicle"
    ]);
    exit;
}

$vehicle_id = (int) $vehicle_id;

/* ---------- OWNERSHIP CHECK ----------
   Without this, any logged-in user could pass ?vehicle_id=N
   for a vehicle that isn't theirs and read someone else's
   fuel log. user_id + vehicle_id is in the WHERE clause below
   too, but checking explicitly lets us return a clear message
   instead of a silently-empty "success" response.
*/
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



/* ---------- QUERY ----------
   LEFT JOINs so a refuel with no company/grade/station recorded
   still returns the row — the extra display-name columns just
   come back NULL. `stations` gives the actual pump name (e.g.
   "IndianOil, Baner Road") which is more specific than the
   fuel_company brand code alone. */
$stmt = $conn->prepare("
    SELECT
        r.id,
        DATE(r.created_at) AS date,
        r.fuel_cost,
        r.fuel_price,
        r.fuel_liters,
        r.odometer_km,
        r.fill_reference,
        r.virtual_fuel_liters,
        r.fuel_company AS fuel_company_code,
        fc.display_name AS fuel_company_name,
        r.fuel_grade AS fuel_grade_code,
        fg.display_name AS fuel_grade_name,
        s.name AS station_name
    FROM refuels r
    LEFT JOIN fuel_companies fc ON fc.code = r.fuel_company
    LEFT JOIN fuel_grades fg ON fg.code = r.fuel_grade AND fg.company_id = fc.id
    LEFT JOIN stations s ON s.id = r.station_id
    WHERE r.user_id = ?
      AND r.vehicle_id = ?
    ORDER BY r.created_at ASC
");

$stmt->bind_param("ii", $user_id, $vehicle_id);
$stmt->execute();

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = [
        "id"                  => (int) $row['id'],
        "date"                => $row['date'],
        "fuel_cost"           => (float) $row['fuel_cost'],
        "fuel_price"          => (float) $row['fuel_price'],
        "fuel_liters"         => (float) $row['fuel_liters'],
        "odometer_km"         => $row['odometer_km'] !== null ? (float) $row['odometer_km'] : null,
        "fill_reference"      => $row['fill_reference'] !== null ? (float) $row['fill_reference'] : null,
        "virtual_fuel_liters" => $row['virtual_fuel_liters'] !== null ? (float) $row['virtual_fuel_liters'] : null,
        "fuel_company_code"   => $row['fuel_company_code'],
        "fuel_company_name"   => $row['fuel_company_name'],
        "fuel_grade_code"     => $row['fuel_grade_code'],
        "fuel_grade_name"     => $row['fuel_grade_name'],
        "station_name"        => $row['station_name']
    ];
}


echo json_encode([
    "success" => true,
    "data" => $data
]);

$stmt->close();
$conn->close();