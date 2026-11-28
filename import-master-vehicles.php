<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| REVLO — MASTER VEHICLE IMPORTER
|--------------------------------------------------------------------------
| FULL MIGRATION
|
| SOURCE:
|   /rev/revlo-db.json
|
| DESTINATION:
|   revlo_db.master_vehicles
|   revlo_db.master_vehicle_variants
|   revlo_db.master_vehicle_fuel_options
|
| IMPORTANT:
|   - Existing Revlo application tables are NOT touched.
|   - revlo-db.json is NOT modified.
|   - Existing master records are UPDATED.
|   - New master records are INSERTED.
|   - No old master records are deleted.
|   - One vehicle is processed inside one transaction.
|--------------------------------------------------------------------------
*/

set_time_limit(0);

ini_set('memory_limit', '512M');

header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/db_connect.php';

$jsonFile = __DIR__ . '/revlo-db.json';


/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

$showProgressEvery = 10;


/*
|--------------------------------------------------------------------------
| BASIC VALIDATION
|--------------------------------------------------------------------------
*/

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("ERROR: Database connection was not available.\n");
}

if (!is_file($jsonFile)) {
    exit(
        "ERROR: revlo-db.json was not found.\n\n" .
        "Expected location:\n" .
        $jsonFile . "\n"
    );
}

if (!is_readable($jsonFile)) {
    exit("ERROR: revlo-db.json is not readable.\n");
}


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function stringOrNull(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }

    if (is_string($value)) {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    if (is_scalar($value)) {
        return (string)$value;
    }

    return null;
}


function integerOrNull(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_numeric($value)) {
        return (int)$value;
    }

    return null;
}


function decimalOrNull(mixed $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_int($value) || is_float($value)) {
        return (string)$value;
    }

    if (is_string($value)) {

        $clean = preg_replace('/[^\d.\-]/', '', $value);

        if ($clean !== null && $clean !== '' && is_numeric($clean)) {
            return $clean;
        }
    }

    return null;
}


function jsonColumn(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }

    $encoded = json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_PRESERVE_ZERO_FRACTION
    );

    if ($encoded === false) {
        throw new RuntimeException(
            'JSON encoding failed: ' . json_last_error_msg()
        );
    }

    return $encoded;
}


/*
|--------------------------------------------------------------------------
| LOAD SOURCE JSON
|--------------------------------------------------------------------------
*/

echo "============================================================\n";
echo "REVLO MASTER VEHICLE DATABASE — FULL IMPORT\n";
echo "============================================================\n\n";

echo "Source:\n";
echo "  {$jsonFile}\n\n";

echo "Loading JSON...\n";

$json = file_get_contents($jsonFile);

if ($json === false) {
    exit("ERROR: Unable to read revlo-db.json.\n");
}

echo "JSON loaded successfully.\n";

$data = json_decode($json, true);

unset($json);

if (json_last_error() !== JSON_ERROR_NONE) {
    exit(
        "ERROR: Invalid JSON.\n" .
        "JSON error: " . json_last_error_msg() . "\n"
    );
}


/*
|--------------------------------------------------------------------------
| DETERMINE TOP-LEVEL STRUCTURE
|--------------------------------------------------------------------------
|
| Supported:
|
| [
|     {...},
|     {...}
| ]
|
| or:
|
| {
|     "vehicles": [...]
| }
|
| or a single vehicle object.
|--------------------------------------------------------------------------
*/

if (
    isset($data['vehicles']) &&
    is_array($data['vehicles'])
) {

    $vehicles = $data['vehicles'];

} elseif (
    is_array($data) &&
    array_keys($data) === range(0, count($data) - 1)
) {

    $vehicles = $data;

} elseif (is_array($data)) {

    $vehicles = [$data];

} else {

    exit("ERROR: Unsupported JSON structure.\n");
}

unset($data);

$totalVehicles = count($vehicles);

if ($totalVehicles === 0) {
    exit("ERROR: No vehicle records found.\n");
}

echo "Vehicles found: {$totalVehicles}\n\n";


/*
|--------------------------------------------------------------------------
| PREPARE VEHICLE STATEMENT
|--------------------------------------------------------------------------
*/

$vehicleSql = "
    INSERT INTO master_vehicles (
        source_id,
        source_slug,
        name,
        brand,
        segment,
        body_type,
        launch_status,
        media_json,
        links_json,
        overview_json,
        decision_factors_json,
        scrape_meta_json,
        is_active
    )
    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
    )
    ON DUPLICATE KEY UPDATE
        id = LAST_INSERT_ID(id),
        name = VALUES(name),
        brand = VALUES(brand),
        segment = VALUES(segment),
        body_type = VALUES(body_type),
        launch_status = VALUES(launch_status),
        media_json = VALUES(media_json),
        links_json = VALUES(links_json),
        overview_json = VALUES(overview_json),
        decision_factors_json = VALUES(decision_factors_json),
        scrape_meta_json = VALUES(scrape_meta_json),
        is_active = 1
";

$vehicleStmt = $conn->prepare($vehicleSql);

if (!$vehicleStmt) {
    exit(
        "ERROR: Could not prepare vehicle statement.\n" .
        $conn->error . "\n"
    );
}


/*
|--------------------------------------------------------------------------
| PREPARE VARIANT STATEMENT
|--------------------------------------------------------------------------
*/

$variantSql = "
    INSERT INTO master_vehicle_variants (
        master_vehicle_id,
        source_id,
        name,
        variant_order,
        service_cost_year,
        insurance_year,
        pricing_meta_json,
        snapshot_json,
        specs_json,
        safety_json,
        features_json,
        feature_groups_json,
        is_active
    )
    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
    )
    ON DUPLICATE KEY UPDATE
        id = LAST_INSERT_ID(id),
        name = VALUES(name),
        variant_order = VALUES(variant_order),
        service_cost_year = VALUES(service_cost_year),
        insurance_year = VALUES(insurance_year),
        pricing_meta_json = VALUES(pricing_meta_json),
        snapshot_json = VALUES(snapshot_json),
        specs_json = VALUES(specs_json),
        safety_json = VALUES(safety_json),
        features_json = VALUES(features_json),
        feature_groups_json = VALUES(feature_groups_json),
        is_active = 1
";

$variantStmt = $conn->prepare($variantSql);

if (!$variantStmt) {
    $vehicleStmt->close();

    exit(
        "ERROR: Could not prepare variant statement.\n" .
        $conn->error . "\n"
    );
}


/*
|--------------------------------------------------------------------------
| PREPARE FUEL OPTION STATEMENT
|--------------------------------------------------------------------------
*/

$fuelSql = "
    INSERT INTO master_vehicle_fuel_options (
        master_variant_id,
        source_id,
        fuel_type,
        transmission,
        price,
        claimed_mileage,
        mileage_unit,
        mileage_source,
        fuel_price_type,
        gearbox,
        drivetrain,
        real_mileage_json,
        engine_json,
        performance_json,
        ownership_json,
        is_active
    )
    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
    )
    ON DUPLICATE KEY UPDATE
        id = LAST_INSERT_ID(id),
        fuel_type = VALUES(fuel_type),
        transmission = VALUES(transmission),
        price = VALUES(price),
        claimed_mileage = VALUES(claimed_mileage),
        mileage_unit = VALUES(mileage_unit),
        mileage_source = VALUES(mileage_source),
        fuel_price_type = VALUES(fuel_price_type),
        gearbox = VALUES(gearbox),
        drivetrain = VALUES(drivetrain),
        real_mileage_json = VALUES(real_mileage_json),
        engine_json = VALUES(engine_json),
        performance_json = VALUES(performance_json),
        ownership_json = VALUES(ownership_json),
        is_active = 1
";

$fuelStmt = $conn->prepare($fuelSql);

if (!$fuelStmt) {
    $vehicleStmt->close();
    $variantStmt->close();

    exit(
        "ERROR: Could not prepare fuel option statement.\n" .
        $conn->error . "\n"
    );
}


/*
|--------------------------------------------------------------------------
| IMPORT COUNTERS
|--------------------------------------------------------------------------
*/

$insertedOrUpdatedVehicles = 0;
$insertedOrUpdatedVariants = 0;
$insertedOrUpdatedFuelOptions = 0;

$skippedVehicles = 0;
$skippedVariants = 0;
$skippedFuelOptions = 0;

$failedVehicles = 0;

$errors = [];

$startedAt = microtime(true);


/*
|--------------------------------------------------------------------------
| PROCESS VEHICLES
|--------------------------------------------------------------------------
*/

foreach ($vehicles as $index => $vehicle) {

    $humanNumber = $index + 1;

    /*
     * ---------------------------------------------------------------
     * BASIC VEHICLE VALIDATION
     * ---------------------------------------------------------------
     */

    if (!is_array($vehicle)) {

        $skippedVehicles++;

        $errors[] =
            "Vehicle #{$humanNumber}: record is not an object.";

        continue;
    }

    $vehicleName = stringOrNull(
        $vehicle['name'] ?? null
    );

    $brand = stringOrNull(
        $vehicle['brand'] ?? null
    );

    if ($vehicleName === null || $brand === null) {

        $skippedVehicles++;

        $errors[] =
            "Vehicle #{$humanNumber}: missing name or brand.";

        continue;
    }


    /*
     * ---------------------------------------------------------------
     * VEHICLE DATA
     * ---------------------------------------------------------------
     */

    $sourceId = stringOrNull(
        $vehicle['id'] ?? null
    );

    $sourceSlug = stringOrNull(
        $vehicle['slug'] ?? null
    );

    $segment = stringOrNull(
        $vehicle['segment'] ?? null
    );

    $bodyType = stringOrNull(
        $vehicle['bodyType'] ?? null
    );

    $launchStatus = stringOrNull(
        $vehicle['launchStatus'] ?? null
    );

    $mediaJson = jsonColumn(
        $vehicle['media'] ?? null
    );

    $linksJson = jsonColumn(
        $vehicle['links'] ?? null
    );

    $overviewJson = jsonColumn(
        $vehicle['overview'] ?? null
    );

    $decisionFactorsJson = jsonColumn(
        $vehicle['decisionFactors'] ?? null
    );

    $scrapeMetaJson = jsonColumn(
        $vehicle['scrapeMeta'] ?? null
    );

    $variants = $vehicle['variants'] ?? [];

    if (!is_array($variants)) {
        $variants = [];
    }


    /*
     * ---------------------------------------------------------------
     * VEHICLE TRANSACTION
     * ---------------------------------------------------------------
     */

    try {

        $conn->begin_transaction();


        /*
         * -----------------------------------------------------------
         * UPSERT MASTER VEHICLE
         * -----------------------------------------------------------
         */

        $vehicleStmt->bind_param(
            'ssssssssssss',
            $sourceId,
            $sourceSlug,
            $vehicleName,
            $brand,
            $segment,
            $bodyType,
            $launchStatus,
            $mediaJson,
            $linksJson,
            $overviewJson,
            $decisionFactorsJson,
            $scrapeMetaJson
        );

        if (!$vehicleStmt->execute()) {

            throw new RuntimeException(
                "Vehicle upsert failed: " .
                $vehicleStmt->error
            );
        }

        $masterVehicleId = (int)$conn->insert_id;

        if ($masterVehicleId <= 0) {

            throw new RuntimeException(
                "Could not determine MySQL vehicle ID."
            );
        }

        $insertedOrUpdatedVehicles++;


        /*
         * -----------------------------------------------------------
         * PROCESS VARIANTS
         * -----------------------------------------------------------
         */

        foreach ($variants as $variant) {

            if (!is_array($variant)) {

                $skippedVariants++;

                continue;
            }

            $variantName = stringOrNull(
                $variant['name'] ?? null
            );

            if ($variantName === null) {

                $skippedVariants++;

                continue;
            }

            $variantSourceId = stringOrNull(
                $variant['id'] ?? null
            );

            $variantOrder = integerOrNull(
                $variant['variantOrder'] ?? null
            );

            $serviceCostYear = decimalOrNull(
                $variant['serviceCostYear'] ?? null
            );

            $insuranceYear = decimalOrNull(
                $variant['insuranceYear'] ?? null
            );

            $pricingMetaJson = jsonColumn(
                $variant['pricingMeta'] ?? null
            );

            $snapshotJson = jsonColumn(
                $variant['snapshot'] ?? null
            );

            $specsJson = jsonColumn(
                $variant['specs'] ?? null
            );

            $safetyJson = jsonColumn(
                $variant['safety'] ?? null
            );

            $featuresJson = jsonColumn(
                $variant['features'] ?? null
            );

            $featureGroupsJson = jsonColumn(
                $variant['featureGroups'] ?? null
            );


            /*
             * -------------------------------------------------------
             * UPSERT VARIANT
             * -------------------------------------------------------
             */

            $variantStmt->bind_param(
                'issiddssssss',
                $masterVehicleId,
                $variantSourceId,
                $variantName,
                $variantOrder,
                $serviceCostYear,
                $insuranceYear,
                $pricingMetaJson,
                $snapshotJson,
                $specsJson,
                $safetyJson,
                $featuresJson,
                $featureGroupsJson
            );

            if (!$variantStmt->execute()) {

                throw new RuntimeException(
                    "Variant '{$variantName}' upsert failed: " .
                    $variantStmt->error
                );
            }

            $masterVariantId = (int)$conn->insert_id;

            if ($masterVariantId <= 0) {

                throw new RuntimeException(
                    "Could not determine MySQL variant ID."
                );
            }

            $insertedOrUpdatedVariants++;


            /*
             * -------------------------------------------------------
             * PROCESS FUEL OPTIONS
             * -------------------------------------------------------
             */

            $fuelOptions = $variant['fuelOptions'] ?? [];

            if (!is_array($fuelOptions)) {
                continue;
            }


            foreach ($fuelOptions as $fuel) {

                if (!is_array($fuel)) {

                    $skippedFuelOptions++;

                    continue;
                }

                $fuelType = stringOrNull(
                    $fuel['type'] ?? null
                );

                if ($fuelType === null) {

                    $skippedFuelOptions++;

                    continue;
                }

                $fuelSourceId = stringOrNull(
                    $fuel['id'] ?? null
                );

                $transmission = stringOrNull(
                    $fuel['transmission'] ?? null
                );

                $price = decimalOrNull(
                    $fuel['price'] ?? null
                );

                $claimedMileage = decimalOrNull(
                    $fuel['mileage'] ?? null
                );

                $mileageUnit = stringOrNull(
                    $fuel['mileageUnit'] ?? null
                );

                $mileageSource = stringOrNull(
                    $fuel['mileageSource'] ?? null
                );

                $fuelPriceType = stringOrNull(
                    $fuel['fuelPriceType'] ?? null
                );

                $gearbox = stringOrNull(
                    $fuel['gearbox'] ?? null
                );

                $drivetrain = stringOrNull(
                    $fuel['drivetrain'] ?? null
                );

                $realMileageJson = jsonColumn(
                    $fuel['realMileage'] ?? null
                );

                $engineJson = jsonColumn(
                    $fuel['engine'] ?? null
                );

                $performanceJson = jsonColumn(
                    $fuel['performance'] ?? null
                );

                $ownershipJson = jsonColumn(
                    $fuel['ownership'] ?? null
                );


                /*
                 * ---------------------------------------------------
                 * UPSERT FUEL OPTION
                 * ---------------------------------------------------
                 */

                $fuelStmt->bind_param(
                    'issssssssssssss',
                    $masterVariantId,
                    $fuelSourceId,
                    $fuelType,
                    $transmission,
                    $price,
                    $claimedMileage,
                    $mileageUnit,
                    $mileageSource,
                    $fuelPriceType,
                    $gearbox,
                    $drivetrain,
                    $realMileageJson,
                    $engineJson,
                    $performanceJson,
                    $ownershipJson
                );

                if (!$fuelStmt->execute()) {

                    throw new RuntimeException(
                        "Fuel option '{$fuelType}' upsert failed: " .
                        $fuelStmt->error
                    );
                }

                $masterFuelId = (int)$conn->insert_id;

                if ($masterFuelId <= 0) {

                    throw new RuntimeException(
                        "Could not determine MySQL fuel-option ID."
                    );
                }

                $insertedOrUpdatedFuelOptions++;
            }
        }


        /*
         * -----------------------------------------------------------
         * COMMIT VEHICLE
         * -----------------------------------------------------------
         */

        $conn->commit();


        /*
         * -----------------------------------------------------------
         * PROGRESS
         * -----------------------------------------------------------
         */

        if (
            $humanNumber === 1 ||
            $humanNumber % $showProgressEvery === 0 ||
            $humanNumber === $totalVehicles
        ) {

            $percent = round(
                ($humanNumber / $totalVehicles) * 100,
                1
            );

            echo sprintf(
                "[%s/%s - %s%%] %s — %s\n",
                $humanNumber,
                $totalVehicles,
                $percent,
                $brand,
                $vehicleName
            );

            flush();
        }


    } catch (Throwable $e) {

        /*
         * -----------------------------------------------------------
         * ROLLBACK THIS VEHICLE
         * -----------------------------------------------------------
         */

        $conn->rollback();

        $failedVehicles++;

        $errors[] =
            "Vehicle #{$humanNumber} ({$brand} {$vehicleName}): " .
            $e->getMessage();

        echo
            "[FAILED {$humanNumber}/{$totalVehicles}] " .
            "{$brand} — {$vehicleName}\n";

        echo
            "  Error: {$e->getMessage()}\n";

        flush();
    }
}


/*
|--------------------------------------------------------------------------
| CLEANUP
|--------------------------------------------------------------------------
*/

$vehicleStmt->close();
$variantStmt->close();
$fuelStmt->close();

$elapsed = microtime(true) - $startedAt;


/*
|--------------------------------------------------------------------------
| FINAL REPORT
|--------------------------------------------------------------------------
*/

echo "\n";
echo "============================================================\n";
echo "IMPORT COMPLETE\n";
echo "============================================================\n\n";

echo "SOURCE\n";
echo "  File: revlo-db.json\n";
echo "  Vehicles found: {$totalVehicles}\n\n";

echo "MASTER VEHICLES\n";
echo "  Inserted / updated: {$insertedOrUpdatedVehicles}\n";
echo "  Skipped:            {$skippedVehicles}\n";
echo "  Failed:             {$failedVehicles}\n\n";

echo "MASTER VARIANTS\n";
echo "  Inserted / updated: {$insertedOrUpdatedVariants}\n";
echo "  Skipped:            {$skippedVariants}\n\n";

echo "MASTER FUEL OPTIONS\n";
echo "  Inserted / updated: {$insertedOrUpdatedFuelOptions}\n";
echo "  Skipped:            {$skippedFuelOptions}\n\n";

echo "TIME\n";
echo "  " . number_format($elapsed, 2) . " seconds\n\n";

if (count($errors) > 0) {

    echo "WARNINGS / ERRORS\n";
    echo "------------------------------------------------------------\n";

    foreach ($errors as $error) {
        echo "- {$error}\n";
    }

    echo "\n";
}

echo "SAFETY\n";
echo "  revlo-db.json modified: NO\n";
echo "  Existing Revlo tables modified: NO\n";
echo "  Existing master records updated: YES\n";
echo "  Old master records deleted: NO\n\n";

echo "============================================================\n";
echo "DONE\n";
echo "============================================================\n";


$conn->close();