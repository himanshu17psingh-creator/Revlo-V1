<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-trip-distance.php
   Server-side Distance Matrix lookup. Takes the user's current
   lat/lng plus a Google Place ID (selected via Autocomplete on
   the frontend) and returns real driving distance.

   Uses GOOGLE_PLACES_API_KEY (server-only key) — never exposes
   any key to the browser. The browser-side Autocomplete widget
   uses a separate, HTTP-referrer-restricted key.
   ═══════════════════════════════════════════════════════════ */

session_start();
header("Content-Type: application/json");

require_once "../../../db_connect.php";


if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not authenticated"]);
    exit;
}

$originLat = $_GET['origin_lat'] ?? null;
$originLng = $_GET['origin_lng'] ?? null;
$destinationPlaceId = $_GET['destination_place_id'] ?? null;

if (!$originLat || !$originLng || !$destinationPlaceId
    || !is_numeric($originLat) || !is_numeric($originLng)) {
    echo json_encode(["success" => false, "message" => "Missing or invalid parameters"]);
    exit;
}

// Just check the constant is actually defined and non-empty —
// never compare it against a specific literal key value.
if (!defined('GOOGLE_PLACES_API_KEY') || empty(GOOGLE_PLACES_API_KEY)) {
    echo json_encode(["success" => false, "message" => "Distance service unavailable"]);
    exit;
}

$origin      = urlencode($originLat . "," . $originLng);
$destination = urlencode("place_id:" . $destinationPlaceId);

$url = "https://maps.googleapis.com/maps/api/distancematrix/json"
     . "?origins={$origin}"
     . "&destinations={$destination}"
     . "&units=metric"
     . "&key=" . urlencode(GOOGLE_PLACES_API_KEY);

$response = @file_get_contents($url);

if ($response === false) {
    echo json_encode(["success" => false, "message" => "Distance lookup failed"]);
    exit;
}

$data = json_decode($response, true);
$element = $data['rows'][0]['elements'][0] ?? null;

if (!$element || $element['status'] !== 'OK') {
    echo json_encode(["success" => false, "message" => "No route found for that destination"]);
    exit;
}

echo json_encode([
    "success"       => true,
    "distance_km"   => round($element['distance']['value'] / 1000, 1),
    "duration_text" => $element['duration']['text'] ?? null,
]);