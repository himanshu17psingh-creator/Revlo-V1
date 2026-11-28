<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — near-byfs.php
   Public read endpoint. Powers BOTH:
     - Fuel Intelligence page (public + registered)
     - Dashboard "Nearby Fuel" card (registered)

   Returns nearby stations from `stations`, each joined with the
   MOST RECENT `station_fuel_reports` row per fuel_grade at that
   station. If NO crowdsourced data exists nearby, falls back to
   a live Google Places lookup (stations only, no fake prices),
   caching any new stations found into `stations` for next time.

   NO LOGIN REQUIRED. If a session exists, the default fuel
   category is taken from the user's active vehicle. If not,
   defaults to 'petrol' (Regular).
   ═══════════════════════════════════════════════════════════ */

date_default_timezone_set('Asia/Kolkata');
session_start();
header("Content-Type: application/json");

// require_once — NOT require. db_connect.php already pulls in
// config.php internally, so a plain require here re-defines
// BASE_URL / GOOGLE_PLACES_API_KEY a second time and PHP prints
// "Constant already defined" warnings BEFORE the JSON body,
// which breaks JSON.parse() on the frontend even though the
// actual data underneath is valid.
require_once "../../../db_connect.php";
require_once "../../../config.php";

/* ---------- INPUT ---------- */

if (!isset($_GET['lat'], $_GET['lng']) || !is_numeric($_GET['lat']) || !is_numeric($_GET['lng'])) {
    echo json_encode([
        "success" => false,
        "message" => "lat and lng are required"
    ]);
    exit;
}

$lat = (float) $_GET['lat'];
$lng = (float) $_GET['lng'];

$radiusKm = isset($_GET['radius_km']) ? (float) $_GET['radius_km'] : 12;
$radiusKm = max(1, min(15, $radiusKm));

$freshnessHours = 48;

/* ---------- DEFAULT FUEL CATEGORY ---------- */

$fuelCategory = $_GET['fuel_category'] ?? null;

if (!$fuelCategory) {
    $fuelCategory = 'petrol';

    if (isset($_SESSION['user_id'])) {
        $userId = (int) $_SESSION['user_id'];
        $vehicleId = $_SESSION['active_vehicle_id'] ?? null;

        if ($vehicleId) {
            $vStmt = $conn->prepare("SELECT fuel_type FROM vehicles WHERE id = ? AND user_id = ?");
            $vStmt->bind_param("ii", $vehicleId, $userId);
            $vStmt->execute();
            $vRow = $vStmt->get_result()->fetch_assoc();
            if ($vRow && $vRow['fuel_type']) {
                $fuelCategory = $vRow['fuel_type'];
            }
            $vStmt->close();
        }
    }
}

$allowedCategories = ['petrol', 'diesel', 'cng', 'electric', 'hybrid'];
if (!in_array($fuelCategory, $allowedCategories, true)) {
    $fuelCategory = 'petrol';
}

/* ---------- BOUNDING BOX PRE-FILTER ---------- */

$latDelta = $radiusKm / 111.0;
$lngDelta = $radiusKm / (111.0 * cos(deg2rad($lat)) ?: 1);

$minLat = $lat - $latDelta;
$maxLat = $lat + $latDelta;
$minLng = $lng - $lngDelta;
$maxLng = $lng + $lngDelta;

/* ---------- MAIN QUERY ---------- */

$sql = "
    SELECT
        s.id            AS station_id,
        s.name          AS station_name,
        s.brand         AS brand,
        s.lat           AS lat,
        s.lng           AS lng,
        r.fuel_grade    AS fuel_grade,
        r.price_per_litre AS price_per_litre,
        r.queue_rating  AS queue_rating,
        r.reported_at   AS reported_at,
        (
            SELECT COUNT(*)
            FROM station_fuel_reports r2
            WHERE r2.station_id = s.id
              AND r2.fuel_grade = r.fuel_grade
              AND r2.reported_at >= (NOW() - INTERVAL ? HOUR)
        ) AS confidence_count
    FROM stations s
    INNER JOIN station_fuel_reports r
        ON r.station_id = s.id
        AND r.fuel_category = ?
        AND r.reported_at = (
            SELECT MAX(r3.reported_at)
            FROM station_fuel_reports r3
            WHERE r3.station_id = r.station_id
              AND r3.fuel_grade = r.fuel_grade
        )
        AND r.reported_at >= (NOW() - INTERVAL ? HOUR)
    WHERE s.lat BETWEEN ? AND ?
      AND s.lng BETWEEN ? AND ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "isidddd",
    $freshnessHours,
    $fuelCategory,
    $freshnessHours,
    $minLat,
    $maxLat,
    $minLng,
    $maxLng
);
$stmt->execute();
$result = $stmt->get_result();

/* ---------- ASSEMBLE + EXACT DISTANCE FILTER ---------- */

$stationsById = [];

while ($row = $result->fetch_assoc()) {
    $sid = (int) $row['station_id'];

    $distanceKm = haversineKm($lat, $lng, (float) $row['lat'], (float) $row['lng']);
    if ($distanceKm > $radiusKm) {
        continue;
    }

    if (!isset($stationsById[$sid])) {
        $stationsById[$sid] = [
            "station_id"     => $sid,
            "name"           => $row['station_name'],
            "brand"          => $row['brand'],
            "lat"            => (float) $row['lat'],
            "lng"            => (float) $row['lng'],
            "distance_km"    => round($distanceKm, 2),
            "has_price_data" => true,
            "grades"         => [],
        ];
    }

    $stationsById[$sid]['grades'][] = [
        "fuel_grade"       => $row['fuel_grade'],
        "price_per_litre"  => (float) $row['price_per_litre'],
        "queue_rating"     => $row['queue_rating'],
        "reported_at"      => $row['reported_at'],
        "reported_ago"     => timeAgo($row['reported_at']),
        "confidence_count" => (int) $row['confidence_count'],
    ];
}

$stations = array_values($stationsById);
usort($stations, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);

$stmt->close();

/* ---------- FALLBACK: GOOGLE PLACES ----------
   Only runs when the crowdsourced query found nothing nearby.
   Never invents a price — returned stations carry
   has_price_data: false and an empty grades array.
*/

$usedFallback = false;

if (empty($stations)) {
    $stations = fetchFromGooglePlacesFallback($conn, $lat, $lng, $radiusKm);
    $usedFallback = true;
}

/* ---------- RESPONSE ---------- */

echo json_encode([
    "success"         => true,
    "fuel_category"   => $fuelCategory,
    "radius_km"       => $radiusKm,
    "freshness_hours" => $freshnessHours,
    "used_fallback"   => $usedFallback,
    "stations"        => $stations
]);

$conn->close();

/* ---------- HELPERS ---------- */

function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadiusKm = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadiusKm * $c;
}

function timeAgo(string $timestamp): string
{
    $diff = time() - strtotime($timestamp);
    if ($diff < 60) return "just now";
    if ($diff < 3600) return floor($diff / 60) . "m ago";
    if ($diff < 86400) return floor($diff / 3600) . "h ago";
    return floor($diff / 86400) . "d ago";
}

function fetchFromGooglePlacesFallback($conn, float $lat, float $lng, float $radiusKm): array
{
    if (!defined('GOOGLE_PLACES_API_KEY') || GOOGLE_PLACES_API_KEY === '') {
        return [];
    }

    $radiusMeters = (int) ($radiusKm * 1000);

    $url = "https://maps.googleapis.com/maps/api/place/nearbysearch/json"
         . "?location={$lat},{$lng}"
         . "&radius={$radiusMeters}"
         . "&type=gas_station"
         . "&key=" . GOOGLE_PLACES_API_KEY;

    $response = @file_get_contents($url);
    if ($response === false) {
        return [];
    }

    $data = json_decode($response, true);
    if (!isset($data['results']) || !is_array($data['results'])) {
        return [];
    }

    $stations = [];

    foreach ($data['results'] as $place) {
        $placeId = $place['place_id'] ?? null;
        $name    = $place['name'] ?? 'Unknown Station';
        $pLat    = $place['geometry']['location']['lat'] ?? null;
        $pLng    = $place['geometry']['location']['lng'] ?? null;

        if (!$placeId || $pLat === null || $pLng === null) {
            continue;
        }

        $brand = guessBrandFromName($name);

        $checkStmt = $conn->prepare("SELECT id FROM stations WHERE place_id = ?");
        $checkStmt->bind_param("s", $placeId);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existing) {
            $stationId = (int) $existing['id'];

            // Backfill brand if it was previously mis-guessed as
            // 'Other' (e.g. before the IndianOil/Jio-bp fix below)
            // and we can now identify it correctly.
            if ($brand !== 'Other') {
                $updateStmt = $conn->prepare("UPDATE stations SET brand = ? WHERE id = ? AND (brand IS NULL OR brand = 'Other')");
                $updateStmt->bind_param("si", $brand, $stationId);
                $updateStmt->execute();
                $updateStmt->close();
            }
        } else {
            $insertStmt = $conn->prepare(
                "INSERT INTO stations (place_id, name, brand, lat, lng) VALUES (?, ?, ?, ?, ?)"
            );
            $insertStmt->bind_param("sssdd", $placeId, $name, $brand, $pLat, $pLng);
            $insertStmt->execute();
            $stationId = $insertStmt->insert_id;
            $insertStmt->close();
        }

        $distanceKm = haversineKm($lat, $lng, (float) $pLat, (float) $pLng);

        $stations[] = [
            "station_id"     => $stationId,
            "name"           => $name,
            "brand"          => $brand,
            "lat"            => (float) $pLat,
            "lng"            => (float) $pLng,
            "distance_km"    => round($distanceKm, 2),
            "has_price_data" => false,
            "grades"         => [],
        ];
    }

    usort($stations, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);

    return $stations;
}

function guessBrandFromName(string $name): string
{
    $name = strtolower($name);

    $brands = [
        'indianoil'            => 'IOCL',
        'indian oil'           => 'IOCL',
        'iocl'                 => 'IOCL',
        'bharat petroleum'     => 'BPCL',
        'bpcl'                 => 'BPCL',
        'hindustan petroleum'  => 'HPCL',
        'hpcl'                 => 'HPCL',
        'jio-bp'               => 'Jio-BP',
        'jio bp'               => 'Jio-BP',
        'shell'                => 'Shell',
        'reliance'             => 'Reliance',
        'nayara'               => 'Nayara',
        'essar'                => 'Nayara',
    ];

    foreach ($brands as $needle => $brandName) {
        if (str_contains($name, $needle)) {
            return $brandName;
        }
    }

    return 'Other';
}