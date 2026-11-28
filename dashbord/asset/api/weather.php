<?php

header("Content-Type: application/json");

$apiKey = "16b07bfd8a1f47349a473705260107";

if (!isset($_GET['lat']) || !isset($_GET['lon'])) {
    echo json_encode([
        "success" => false,
        "message" => "Latitude and Longitude required"
    ]);
    exit;
}

$lat = $_GET['lat'];
$lon = $_GET['lon'];

$url = "https://api.weatherapi.com/v1/current.json?key=$apiKey&q=$lat,$lon&aqi=yes";

$response = file_get_contents($url);

if ($response === FALSE) {
    echo json_encode([
        "success" => false,
        "message" => "Unable to fetch weather"
    ]);
    exit;
}

echo $response;