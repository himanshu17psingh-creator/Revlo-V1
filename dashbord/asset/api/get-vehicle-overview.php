<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-vehicle-overview.php
   Returns every vehicle belonging to the logged-in user, each
   annotated with its most recent service (type + date) and
   lifetime totals (service count + cost), plus which vehicle_id
   is currently active. Powers the "Your Vehicles" section on
   the Care page.

   Session-auth only — no query-string user_id fallback.
   ═══════════════════════════════════════════════════════════ */

session_start();
header("Content-Type: application/json");
require_once __DIR__ . "/../../../db_connect.php";

/* ── AUTH ── */
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "success"  => false,
        "vehicles" => [],
        "message"  => "Unauthorized"
    ]);
    exit;
}

$user_id = (int) $user_id;

/* ── FETCH VEHICLES + LATEST SERVICE + LIFETIME TOTALS ──
   ROW_NUMBER() picks the single latest service per vehicle
   (by service_date, then id as a tiebreaker for same-day
   entries). The second subquery aggregates count/cost across
   ALL services per vehicle, independent of the "latest" one. */

$sql = "
    SELECT
        v.id,
        v.name,
        v.reg_no,
        vt.display_name AS vehicle_type,
        ft.display_name AS fuel_type,
        v.image_path,
        ls.service_type   AS last_service_type,
        ls.service_date   AS last_service_date,
        COALESCE(agg.total_services, 0) AS total_services,
        COALESCE(agg.lifetime_cost, 0)  AS lifetime_cost
    FROM vehicles v
    LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
    LEFT JOIN fuel_types    ft ON ft.id = v.fuel_type_id
    LEFT JOIN (
        SELECT vehicle_id, service_type, service_date
        FROM (
            SELECT
                vehicle_id, service_type, service_date,
                ROW_NUMBER() OVER (
                    PARTITION BY vehicle_id
                    ORDER BY service_date DESC, id DESC
                ) AS rn
            FROM services
        ) ranked
        WHERE rn = 1
    ) ls ON ls.vehicle_id = v.id
    LEFT JOIN (
        SELECT
            vehicle_id,
            COUNT(*)          AS total_services,
            SUM(service_cost) AS lifetime_cost
        FROM services
        GROUP BY vehicle_id
    ) agg ON agg.vehicle_id = v.id
    WHERE v.user_id = ?
    ORDER BY v.created_at ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$vehicles = [];
while ($row = $result->fetch_assoc()) {
    $vehicles[] = [
        "id"                => (int) $row['id'],
        "name"              => $row['name'],
        "reg_no"            => $row['reg_no'],
        "vehicle_type"      => $row['vehicle_type'] ?: '—',
        "fuel_type"         => $row['fuel_type'] ?: '—',
        "image_path"        => $row['image_path'],
        "last_service_type" => $row['last_service_type'],
        "last_service_date" => $row['last_service_date'],
        "total_services"    => (int) $row['total_services'],
        "lifetime_cost"     => (float) $row['lifetime_cost'],
    ];
}
$stmt->close();

/* ── RESOLVE ACTIVE VEHICLE — same trust-then-fallback rule
   sidebar.php already uses, so this endpoint never disagrees
   with the sidebar about which vehicle is active. ── */

$active_vehicle_id = $_SESSION['active_vehicle_id'] ?? null;
$active_valid       = false;

foreach ($vehicles as $v) {
    if ($v['id'] === (int) $active_vehicle_id) {
        $active_valid = true;
        break;
    }
}

if (!$active_valid && !empty($vehicles)) {
    $active_vehicle_id = $vehicles[0]['id'];
}

echo json_encode([
    "success"            => true,
    "vehicles"           => $vehicles,
    "active_vehicle_id"  => $active_vehicle_id !== null ? (int) $active_vehicle_id : null,
]);