<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/get-vehicle-profile.php

   Returns the complete PROFILE information for one vehicle.

   This endpoint intentionally does NOT return:
   - TCO
   - refuel history
   - service history
   - documents

   Those already have their own dedicated APIs.

   Security:
   - user_id comes only from the PHP session
   - vehicle_id may come from the query string
   - ownership is always checked with user_id + vehicle_id
   ═══════════════════════════════════════════════════════════ */

session_start();

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../../../db_connect.php";


/* =========================================================
   HELPER
========================================================= */

function respond(bool $success, string $message, array $extra = []): void
{
    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message
            ],
            $extra
        )
    );

    exit;
}


/* =========================================================
   DATABASE CHECK
========================================================= */

if (!$conn) {
    respond(false, "Database connection failed");
}


/* =========================================================
   AUTHENTICATION
   user_id MUST come from the session.
========================================================= */

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);

    respond(false, "Unauthorized — please log in again");
}

$userId = (int) $_SESSION['user_id'];


/* =========================================================
   VEHICLE ID
   Expected:
       get-vehicle-profile.php?vehicle_id=24

   We intentionally do not trust this for ownership.
   Ownership is checked below.
========================================================= */

$vehicleId = isset($_GET['vehicle_id'])
    ? (int) $_GET['vehicle_id']
    : 0;

if ($vehicleId <= 0) {
    respond(false, "Missing or invalid vehicle_id");
}


/* =========================================================
   FETCH VEHICLE PROFILE
   AND VERIFY OWNERSHIP IN THE SAME QUERY
========================================================= */

$stmt = $conn->prepare("
    SELECT

        /* -------------------------
           BASIC VEHICLE INFORMATION
        ------------------------- */

        v.id,
        v.name,
        v.reg_no,
        v.purchase_date,

        v.vehicle_type,
        v.fuel_type,

        v.vehicle_type_id,
        v.fuel_type_id,

        vt.code AS vehicle_type_code,
        vt.display_name AS vehicle_type_name,

        ft.code AS fuel_type_code,
        ft.display_name AS fuel_type_name,

        v.image_path,
        v.engine_number,


        /* -------------------------
           RUNNING / VEHICLE SETUP
        ------------------------- */

        v.tank_capacity,
        v.company_mileage,
        v.mileage_mode,

        v.charge_rate,
        v.charge_mode,


        /* -------------------------
           INSURANCE
        ------------------------- */

        v.insurance_provider,
        v.policy_number,
        v.insurance_type,
        v.insurance_policy_start_date,
        v.insurance_valid_till,
        v.insurance_cost,

        v.payd_km_slab,
        v.payd_rate_per_km,


        /* -------------------------
           PUC
        ------------------------- */

        v.puc_issue_date,
        v.pollution_expiry,
        v.puc_cost,


        /* -------------------------
           OWNERSHIP COSTS
        ------------------------- */

        v.ex_showroom_price,
        v.road_tax,
        v.road_tax_type,
        v.warranty_cost,


        /* -------------------------
           FINANCING
        ------------------------- */

        v.is_financed,
        v.emi_amount,
        v.emi_months_remaining

    FROM vehicles v

    LEFT JOIN vehicle_types vt
        ON vt.id = v.vehicle_type_id

    LEFT JOIN fuel_types ft
        ON ft.id = v.fuel_type_id

    WHERE v.id = ?
      AND v.user_id = ?

    LIMIT 1
");


if (!$stmt) {
    respond(
        false,
        "Database query preparation failed",
        [
            "error" => $conn->error
        ]
    );
}


$stmt->bind_param(
    "ii",
    $vehicleId,
    $userId
);

$stmt->execute();

$result = $stmt->get_result();

$vehicle = $result->fetch_assoc();


/* =========================================================
   VEHICLE NOT FOUND / NOT OWNED
========================================================= */

if (!$vehicle) {

    http_response_code(404);

    $stmt->close();
    $conn->close();

    respond(false, "Vehicle not found");
}


/* =========================================================
   BUILD RESPONSE
========================================================= */

$data = [

    /* -------------------------
       BASIC
    ------------------------- */

    "id" => (int) $vehicle["id"],

    "name" => $vehicle["name"],

    "registration_number" => $vehicle["reg_no"],

    "purchase_date" => $vehicle["purchase_date"],


    /* -------------------------
       VEHICLE TYPE
    ------------------------- */

    "vehicle_type" => [
        "id" => $vehicle["vehicle_type_id"] !== null
            ? (int) $vehicle["vehicle_type_id"]
            : null,

        "code" => $vehicle["vehicle_type_code"]
            ?? $vehicle["vehicle_type"]
            ?? null,

        "name" => $vehicle["vehicle_type_name"]
            ?? $vehicle["vehicle_type"]
            ?? null
    ],


    /* -------------------------
       FUEL TYPE
    ------------------------- */

    "fuel_type" => [
        "id" => $vehicle["fuel_type_id"] !== null
            ? (int) $vehicle["fuel_type_id"]
            : null,

        "code" => $vehicle["fuel_type_code"]
            ?? $vehicle["fuel_type"]
            ?? null,

        "name" => $vehicle["fuel_type_name"]
            ?? $vehicle["fuel_type"]
            ?? null
    ],


    /* -------------------------
       IMAGE
    ------------------------- */

    "image_path" => $vehicle["image_path"],

    "engine_number" => $vehicle["engine_number"],


    /* -------------------------
       RUNNING / VEHICLE SETUP
    ------------------------- */

    "running" => [

        "tank_capacity" =>
            $vehicle["tank_capacity"] !== null
                ? (float) $vehicle["tank_capacity"]
                : null,

        "company_mileage" =>
            $vehicle["company_mileage"] !== null
                ? (float) $vehicle["company_mileage"]
                : null,

        "mileage_mode" =>
            $vehicle["mileage_mode"] ?? null,

        "charge_rate" =>
            $vehicle["charge_rate"] !== null
                ? (float) $vehicle["charge_rate"]
                : null,

        "charge_mode" =>
            $vehicle["charge_mode"] ?? null
    ],


    /* -------------------------
       INSURANCE
    ------------------------- */

    "insurance" => [

        "provider" =>
            $vehicle["insurance_provider"],

        "policy_number" =>
            $vehicle["policy_number"],

        "type" =>
            $vehicle["insurance_type"],

        "policy_start_date" =>
            $vehicle["insurance_policy_start_date"],

        "valid_till" =>
            $vehicle["insurance_valid_till"],

        "cost" =>
            $vehicle["insurance_cost"] !== null
                ? (float) $vehicle["insurance_cost"]
                : 0.00,

        "payd_km_slab" =>
            $vehicle["payd_km_slab"] !== null
                ? (int) $vehicle["payd_km_slab"]
                : null,

        "payd_rate_per_km" =>
            $vehicle["payd_rate_per_km"] !== null
                ? (float) $vehicle["payd_rate_per_km"]
                : null
    ],


    /* -------------------------
       PUC
    ------------------------- */

    "puc" => [

        "issue_date" =>
            $vehicle["puc_issue_date"],

        "expiry_date" =>
            $vehicle["pollution_expiry"],

        "cost" =>
            $vehicle["puc_cost"] !== null
                ? (float) $vehicle["puc_cost"]
                : 0.00
    ],


    /* -------------------------
       OWNERSHIP COSTS
    ------------------------- */

    "ownership_costs" => [

        "ex_showroom_price" =>
            $vehicle["ex_showroom_price"] !== null
                ? (float) $vehicle["ex_showroom_price"]
                : 0.00,

        "road_tax" =>
            $vehicle["road_tax"] !== null
                ? (float) $vehicle["road_tax"]
                : 0.00,

        "road_tax_type" =>
            $vehicle["road_tax_type"] ?? null,

        "warranty_cost" =>
            $vehicle["warranty_cost"] !== null
                ? (float) $vehicle["warranty_cost"]
                : 0.00
    ],


    /* -------------------------
       FINANCE
    ------------------------- */

    "finance" => [

        "is_financed" =>
            (bool) $vehicle["is_financed"],

        "emi_amount" =>
            $vehicle["emi_amount"] !== null
                ? (float) $vehicle["emi_amount"]
                : null,

        "emi_months_remaining" =>
            $vehicle["emi_months_remaining"] !== null
                ? (int) $vehicle["emi_months_remaining"]
                : null
    ]

];


/* =========================================================
   RESPONSE
========================================================= */

$stmt->close();
$conn->close();

respond(
    true,
    "Vehicle profile loaded",
    [
        "vehicle" => $data
    ]
);