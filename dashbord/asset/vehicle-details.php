<?php
/* =========================================================
   REVLO — vehicle-details.php

   Vehicle Details / Profile page

   Current scope:
   - Loads one vehicle profile
   - Loads TCO breakdown from get-tco.php
   - Uses session-authenticated internal APIs
========================================================= */

session_start();

require_once __DIR__ . '/../../db_connect.php';

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);


/* =========================================================
   AUTH
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


/* =========================================================
   VEHICLE ID
========================================================= */

$vehicleId = isset($_GET['id'])


    ? (int) $_GET['id']
    : 0;

if ($vehicleId <= 0) {
    http_response_code(400);
    die("Invalid vehicle.");
}

/*
 * Release the PHP session lock before making cURL requests to our
 * session-authenticated APIs. Those APIs call session_start()
 * themselves, so keeping this session locked would cause the
 * request to wait until cURL times out.
 */
$phpSessionId = session_id();
session_write_close();



/* =========================================================
   LOAD PROFILE API
========================================================= */

// $apiUrl = "http://localhost/rev/dashbord/asset/api/get-vehicle-profile.php?vehicle_id=" . $vehicleId;


$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'];

$apiUrl = "$protocol://$host" . BASE_URL . "/dashbord/asset/api/get-vehicle-profile.php?vehicle_id=" . $vehicleId;

$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 10,

    // Forward the same PHP session to the API.
    CURLOPT_HTTPHEADER => [
        'Cookie: PHPSESSID=' . $phpSessionId
    ],
]);

$response  = curl_exec($ch);
$curlError = curl_error($ch);

curl_close($ch);


/* =========================================================
   API RESPONSE CHECK
========================================================= */

if ($response === false || $curlError) {
    http_response_code(500);
    die("Unable to load vehicle profile.");
}

$data = json_decode($response, true);

if (
    !is_array($data) ||
    !isset($data['success']) ||
    $data['success'] !== true ||
    !isset($data['vehicle'])
) {
    http_response_code(404);
    die("Vehicle profile could not be loaded.");
}

$vehicle = $data['vehicle'];


/* =========================================================
   LOAD TCO API
========================================================= */



// $tcoApiUrl = "http://localhost/rev/dashbord/asset/api/get-tco.php?vehicle_id=" . $vehicleId;


$tcoApiUrl = "$protocol://$host" . BASE_URL . "/dashbord/asset/api/get-tco.php?vehicle_id=" . $vehicleId;

$tcoCh = curl_init($tcoApiUrl);

curl_setopt_array($tcoCh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 10,

    // Forward the same PHP session to the session-authenticated TCO API.

    CURLOPT_HTTPHEADER => [
        'Cookie: PHPSESSID=' . $phpSessionId
    ],
]);

$tcoResponse = curl_exec($tcoCh);

$tcoCurlError = curl_error($tcoCh);

curl_close($tcoCh);


/* =========================================================
   TCO RESPONSE CHECK
========================================================= */

$tcoData = null;
$tco = [];

if ($tcoResponse !== false && !$tcoCurlError) {

    $decodedTco = json_decode($tcoResponse, true);

    if (
        is_array($decodedTco) &&
        isset($decodedTco['success']) &&
        $decodedTco['success'] === true
    ) {
        $tcoData = $decodedTco;
        $tco = $decodedTco['breakdown'] ?? [];
    }
}


/* =========================================================
   SAFE DISPLAY HELPERS
========================================================= */

function displayValue($value, $fallback = "Not added")
{
    if ($value === null || $value === '') {
        return $fallback;
    }

    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function moneyValue($value)
{
    if ($value === null || $value === '') {
        return "Not added";
    }

    return "₹" . number_format((float) $value, 2);
}

function dateValue($value)
{
    if (!$value) {
        return "Not added";
    }

    $timestamp = strtotime($value);

    if (!$timestamp) {
        return displayValue($value);
    }

    return date("d M Y", $timestamp);
}


/* =========================================================
   EXTRACT NESTED DATA
========================================================= */

$running = $vehicle['running'] ?? [];
$insurance = $vehicle['insurance'] ?? [];
$puc = $vehicle['puc'] ?? [];
$ownership = $vehicle['ownership_costs'] ?? [];
$finance = $vehicle['finance'] ?? [];


/* =========================================================
   VEHICLE IMAGE
========================================================= */

$imagePath = $vehicle['image_path'] ?? null;

if ($imagePath) {

    /*
       image_path may already contain uploads/... or another
       relative path. We simply prepend the project root.
    */

    $vehicleImage = "../" . ltrim($imagePath, "/");

} else {

    $vehicleImage = null;
}

?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= displayValue($vehicle['name'], 'Vehicle') ?> — Revlo
    </title>


    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family:
                Inter,
                system-ui,
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                sans-serif;

            background: #f4f7fb;
            color: #0b1f3a;
        }

        .page {
            width: min(1200px, calc(100% - 40px));
            margin: 40px auto 80px;
        }


        /* =====================================================
           TOP BAR
        ===================================================== */

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .back-link {
            text-decoration: none;
            color: #174ea6;
            font-weight: 700;
        }

        .edit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            padding: 11px 18px;

            border-radius: 10px;

            background: #174ea6;
            color: #fff;

            text-decoration: none;

            font-size: 14px;
            font-weight: 700;
        }


        /* =====================================================
           VEHICLE HEADER
        ===================================================== */

        .vehicle-header {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 28px;

            padding: 28px;

            background: #fff;

            border: 1px solid #e3eaf3;
            border-radius: 20px;

            box-shadow:
                0 10px 30px rgba(16, 42, 67, 0.06);

            margin-bottom: 24px;
        }

        .vehicle-photo {
            width: 220px;
            height: 160px;

            border-radius: 16px;

            background: #eef3f9;

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;

            color: #8291a7;
            font-size: 14px;
        }

        .vehicle-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .vehicle-title {
            margin: 0 0 8px;

            font-size: 32px;
            font-weight: 800;
        }

        .vehicle-meta {
            color: #66758a;
            font-size: 15px;
        }

        .vehicle-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 18px;
        }

        .tag {
            padding: 7px 11px;

            border-radius: 999px;

            background: #eef4ff;
            color: #174ea6;

            font-size: 12px;
            font-weight: 700;
        }


        /* =====================================================
           SECTIONS
        ===================================================== */

        .section {
            background: #fff;

            border: 1px solid #e3eaf3;
            border-radius: 18px;

            padding: 24px;

            margin-bottom: 20px;

            box-shadow:
                0 8px 25px rgba(16, 42, 67, 0.04);
        }

        .section-title {
            margin: 0 0 18px;

            font-size: 18px;
            font-weight: 800;
        }

        .section-subtitle {
            margin: -10px 0 20px;

            color: #718096;
            font-size: 13px;
        }


        /* =====================================================
           INFORMATION GRID
        ===================================================== */

        .info-grid {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 14px;
        }

        .info-item {
            padding: 15px;

            background: #f8fafc;

            border: 1px solid #e8eef5;
            border-radius: 12px;
        }

        .info-label {
            margin-bottom: 7px;

            color: #7b8798;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .info-value {
            font-size: 15px;
            font-weight: 700;
        }


        /* =====================================================
           COST GRID
        ===================================================== */

        .cost-grid {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 14px;
        }

        .cost-item {
            padding: 16px;

            border-radius: 12px;

            background: #f8fafc;

            border: 1px solid #e8eef5;
        }

        .cost-label {
            color: #718096;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .cost-value {
            font-size: 18px;
            font-weight: 800;
        }

        /* =====================================================
   TCO SUMMARY
===================================================== */

.tco-total-box {
    margin-top: 20px;

    padding: 20px;

    border-radius: 14px;

    background: #eef4ff;

    border: 1px solid #d7e4ff;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 20px;
}

.tco-total-label {
    color: #5f6f85;
    font-size: 13px;
    margin-bottom: 6px;
}

.tco-total-value {
    color: #174ea6;
    font-size: 28px;
    font-weight: 900;
}

.tco-notices {
    margin-top: 16px;

    padding: 14px 16px;

    border-radius: 12px;

    background: #fff8e6;

    border: 1px solid #f5df9a;

    color: #725b16;

    font-size: 13px;
}

.tco-notices ul {
    margin: 8px 0 0;
    padding-left: 18px;
}

.tco-caveats {
    margin-top: 12px;

    color: #718096;

    font-size: 12px;

    line-height: 1.6;
}


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 800px) {

            .vehicle-header {
                grid-template-columns: 1fr;
            }

            .vehicle-photo {
                width: 100%;
                height: 220px;
            }

            .info-grid,
            .cost-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 520px) {

            .page {
                width: min(100% - 24px, 1200px);
                margin-top: 20px;
            }

            .topbar {
                align-items: flex-start;
            }

            .vehicle-title {
                font-size: 26px;
            }

            .info-grid,
            .cost-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>


<body>

<div class="page">


    <!-- =====================================================
         TOP BAR
    ====================================================== -->

    <div class="topbar">

        <a
            href="garage.php"
            class="back-link"
        >
            ← Back to Garage
        </a>

        <a
            href="edit-vehicle.php?id=<?= (int) $vehicle['id'] ?>"
            class="edit-btn"
        >
            Edit Vehicle
        </a>

    </div>


    <!-- =====================================================
         VEHICLE HEADER
    ====================================================== -->

    <section class="vehicle-header">


        <div class="vehicle-photo">

            <?php if ($vehicleImage): ?>

                <img
                    src="<?= htmlspecialchars(
                        $vehicleImage,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    alt="<?= displayValue($vehicle['name'], 'Vehicle') ?>"
                >

            <?php else: ?>

                No vehicle photo

            <?php endif; ?>

        </div>


        <div>

            <h1 class="vehicle-title">
                <?= displayValue($vehicle['name'], 'Vehicle') ?>
            </h1>

            <div class="vehicle-meta">

                <?= displayValue(
                    $vehicle['registration_number'],
                    'Registration not added'
                ) ?>

            </div>


            <div class="vehicle-tags">

                <span class="tag">
                    <?= displayValue(
                        $vehicle['fuel_type']['name'] ?? null
                    ) ?>
                </span>

                <span class="tag">
                    <?= displayValue(
                        $vehicle['vehicle_type']['name'] ?? null
                    ) ?>
                </span>

                <span class="tag">
                    Purchased
                    <?= dateValue($vehicle['purchase_date'] ?? null) ?>
                </span>

            </div>

        </div>

    </section>



    <!-- =====================================================
         VEHICLE INFORMATION
    ====================================================== -->

    <section class="section">

        <h2 class="section-title">
            Vehicle Information
        </h2>

        <div class="info-grid">


            <div class="info-item">

                <div class="info-label">
                    Registration
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $vehicle['registration_number'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Vehicle Type
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $vehicle['vehicle_type']['name'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Fuel Type
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $vehicle['fuel_type']['name'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Purchase Date
                </div>

                <div class="info-value">
                    <?= dateValue(
                        $vehicle['purchase_date'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Engine Number
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $vehicle['engine_number'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Tank Capacity
                </div>

                <div class="info-value">

                    <?php if (
                        isset($running['tank_capacity']) &&
                        $running['tank_capacity'] !== null
                    ): ?>

                        <?= number_format(
                            (float) $running['tank_capacity'],
                            1
                        ) ?> L

                    <?php else: ?>

                        Not added

                    <?php endif; ?>

                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Company Mileage
                </div>

                <div class="info-value">

                    <?php if (
                        isset($running['company_mileage']) &&
                        $running['company_mileage'] !== null
                    ): ?>

                        <?= number_format(
                            (float) $running['company_mileage'],
                            1
                        ) ?> km/L

                    <?php else: ?>

                        Not added

                    <?php endif; ?>

                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Mileage Mode
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $running['mileage_mode'] ?? null
                    ) ?>
                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         INSURANCE
    ====================================================== -->

    <section class="section">

        <h2 class="section-title">
            Insurance
        </h2>

        <div class="info-grid">


            <div class="info-item">

                <div class="info-label">
                    Provider
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $insurance['provider'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Policy Number
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $insurance['policy_number'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Insurance Type
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $insurance['type'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Policy Start
                </div>

                <div class="info-value">
                    <?= dateValue(
                        $insurance['policy_start_date'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Valid Till
                </div>

                <div class="info-value">
                    <?= dateValue(
                        $insurance['valid_till'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Insurance Cost
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $insurance['cost'] ?? null
                    ) ?>
                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         COMPLIANCE
    ====================================================== -->

    <section class="section">

        <h2 class="section-title">
            Compliance & Ownership
        </h2>

        <div class="info-grid">


            <div class="info-item">

                <div class="info-label">
                    PUC Issue Date
                </div>

                <div class="info-value">
                    <?= dateValue(
                        $puc['issue_date'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    PUC Expiry
                </div>

                <div class="info-value">
                    <?= dateValue(
                        $puc['expiry_date'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    PUC Cost
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $puc['cost'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Ex-showroom Price
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $ownership['ex_showroom_price'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Road Tax
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $ownership['road_tax'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Road Tax Type
                </div>

                <div class="info-value">
                    <?= displayValue(
                        $ownership['road_tax_type'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    Warranty Cost
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $ownership['warranty_cost'] ?? null
                    ) ?>
                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         FINANCE
    ====================================================== -->

    <section class="section">

        <h2 class="section-title">
            Finance
        </h2>

        <div class="info-grid">


            <div class="info-item">

                <div class="info-label">
                    Financing
                </div>

                <div class="info-value">

                    <?= !empty($finance['is_financed'])
                        ? 'Financed'
                        : 'Not financed'
                    ?>

                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    EMI
                </div>

                <div class="info-value">
                    <?= moneyValue(
                        $finance['emi_amount'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="info-item">

                <div class="info-label">
                    EMI Months Remaining
                </div>

                <div class="info-value">

                    <?php if (
                        isset($finance['emi_months_remaining']) &&
                        $finance['emi_months_remaining'] !== null
                    ): ?>

                        <?= (int) $finance['emi_months_remaining'] ?>

                    <?php else: ?>

                        Not added

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         OWNERSHIP COST SNAPSHOT
         This is NOT the TCO calculation yet.
         TCO will be connected separately.
    ====================================================== -->

    <section class="section">

        <h2 class="section-title">
            Ownership Cost Information
        </h2>

        <p class="section-subtitle">
            Vehicle cost information currently recorded for this vehicle.
        </p>

        <div class="cost-grid">


            <div class="cost-item">

                <div class="cost-label">
                    Ex-showroom
                </div>

                <div class="cost-value">
                    <?= moneyValue(
                        $ownership['ex_showroom_price'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="cost-item">

                <div class="cost-label">
                    Insurance
                </div>

                <div class="cost-value">
                    <?= moneyValue(
                        $insurance['cost'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="cost-item">

                <div class="cost-label">
                    Road Tax
                </div>

                <div class="cost-value">
                    <?= moneyValue(
                        $ownership['road_tax'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="cost-item">

                <div class="cost-label">
                    Warranty
                </div>

                <div class="cost-value">
                    <?= moneyValue(
                        $ownership['warranty_cost'] ?? null
                    ) ?>
                </div>

            </div>


            <div class="cost-item">

                <div class="cost-label">
                    PUC
                </div>

                <div class="cost-value">
                    <?= moneyValue(
                        $puc['cost'] ?? null
                    ) ?>
                </div>

            </div>

        </div>

    </section>

    <!-- for the ownership tco -->

    <!-- =====================================================
     TOTAL COST OF OWNERSHIP
====================================================== -->

<section class="section">

    <h2 class="section-title">
        Total Cost of Ownership
    </h2>

    <p class="section-subtitle">
        Total recorded cost of owning this vehicle so far.
    </p>


    <div class="cost-grid">


        <div class="cost-item">

            <div class="cost-label">
                Fuel Spend
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['fuel_spend'] ?? null
                ) ?>
            </div>

        </div>


        <div class="cost-item">

            <div class="cost-label">
                Service Spend
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['service_spend'] ?? null
                ) ?>
            </div>

        </div>


        <div class="cost-item">

            <div class="cost-label">
                Ex-showroom
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['ex_showroom_price'] ?? null
                ) ?>
            </div>

        </div>


        <div class="cost-item">

            <div class="cost-label">
                Insurance
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['insurance_cost'] ?? null
                ) ?>
            </div>

        </div>


        <div class="cost-item">

            <div class="cost-label">
                Road Tax
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['road_tax'] ?? null
                ) ?>
            </div>

        </div>


        <div class="cost-item">

            <div class="cost-label">
                Warranty
            </div>

            <div class="cost-value">
                <?= moneyValue(
                    $tco['warranty_cost'] ?? null
                ) ?>
            </div>

        </div>


    </div>


    <!-- TCO TOTAL -->

    <?php if ($tcoData && isset($tcoData['tco_total'])): ?>

        <div class="tco-total-box">

            <div>

                <div class="tco-total-label">
                    Total Cost of Ownership
                </div>

                <div class="tco-total-value">
                    <?= moneyValue($tcoData['tco_total']) ?>
                </div>

            </div>

        </div>

    <?php endif; ?>


    <!-- COMPLETENESS NOTICES -->

    <?php if (!empty($tcoData['notices'])): ?>

        <div class="tco-notices">

            <strong>
                Some ownership costs are incomplete
            </strong>

            <ul>

                <?php foreach ($tcoData['notices'] as $notice): ?>

                    <li>
                        <?= htmlspecialchars(
                            $notice['message'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>


    <!-- TCO CAVEATS -->

    <?php if (!empty($tcoData['caveats'])): ?>

        <div class="tco-caveats">

            <?php foreach ($tcoData['caveats'] as $caveat): ?>

                <div>
                    • <?= htmlspecialchars(
                        $caveat,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


</section>


</div>


</body>

</html>