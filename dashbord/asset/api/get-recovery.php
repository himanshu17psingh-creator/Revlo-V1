<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/get-recovery.php  (v3 — reads the usage setup)

   Inputs for the Garage "How fast can I get my vehicle's money
   back?" section. Own endpoint on purpose (same reasoning as
   get-tco.php / get-garage-insights.php): if this fails, the TCO
   card and the rest of Garage still render.

   WHAT THIS RETURNS — inputs only, not the tables. The tables are
   computed in garage.js as the owner types, so there is no round
   trip per keystroke.

   WHERE THE OWNER'S INCOME COMES FROM (nothing is asked twice)
   It is read from the usage setup the owner already filled in on
   Add / Edit Vehicle (vehicles.usage_mode + the OPEN row of
   vehicle_assignments, i.e. ended_at IS NULL — the same rule
   edit-vehicle.php uses; an assignment whose mode doesn't match the
   vehicle's usage_mode is ignored):

     usage            income                                     owner types?
     self             —                                          earning per km
     driver           —  (driver pay is a COST, see below)       earning per km
     rented_out       rent: monthly | weekly×52÷12 | daily×365÷12   no
     contract         monthly_fixed → monthly amount             no
                      per_km        → rate per km                no

   DRIVER PAY (usage = driver) is a cost to the owner:
     salary_monthly → added to the fixed monthly cost
     commission     → returned as a % (driver.commission_pct)
     per_day / per_trip → can't be turned into a monthly figure without
                      guessing days/trips, so it is NOT guessed: it is
                      left out and a note says so.
   The refundable DEPOSIT is never counted as money earned.

   FUEL: when the assignment says someone else pays fuel, fuel cost per
   km is not the owner's cost and refuels are NOT required; only service
   cost per km (if measurable) counts. When "Not sure yet" is saved, fuel
   is counted as the owner's cost, and a note says so.

   MONEY TO RECOVER
     financed  → down payment + all EMIs (includes interest)
     otherwise → ex-showroom price
     (never EMI AND price — that would count the vehicle twice)

   FIXED MONTHLY COST = insurance (premium ÷ policy months)
                      + recurring road tax
                      + driver's monthly salary (if any)
   (EMI is already inside money_to_recover.)

   PACE (km/month) = window distance ÷ window days × 30.44, only trusted
   when the window spans 14+ days and lands in 200–15,000 km.

   VISIBILITY: usage_mode other than self always qualifies; for self the
   dashboard rule applies (earning_mode_enabled, NULL → commercial type).

   CLIENT VERSION SWITCH
   garage.js asks with  ?model=2  once it knows how to draw rent/contract
   income. Without it (the current garage.js), vehicles on rent or contract
   get a short "being finished" message instead of misleading per-km
   tables. Self and Driver vehicles behave as before, plus extra fields.

   NOTE: does NOT include get-dashboard-data.php (it turns error display
   on and rewrites cached_avg_mileage on every call). It loads the same
   rows itself and calls calculateMetrics() directly.

   Does NOT use the five recovery_* columns from the earlier second-round
   migration, except recovery_earning_per_km (the owner's typed per-km).
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Kolkata');

session_start();
require_once __DIR__ . "/../../../db_connect.php";
require_once __DIR__ . "/shift-fuel-helpers.php";

/* ---------- HELPERS ---------- */

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

/* A "not available, and here's why" answer — success:true so the
   frontend can show the reason instead of a generic error. */
function statusResponse($status, $message) {
    respond(true, $message, ["status" => $status]);
}

function validDate($d) {
    return !empty($d) && $d !== '0000-00-00' && strtotime($d) !== false;
}

/* Turns "₹X per <period>" into a monthly amount, without inventing numbers.
   Returns [monthly | null, assumption | null]. */
function monthlyFromBasis($basis, $amount) {
    switch ($basis) {
        case 'monthly':
        case 'monthly_fixed':
        case 'salary_monthly':
            return [$amount, null];
        case 'weekly':
            return [$amount * 52 / 12, null];
        case 'daily':
            return [$amount * 365 / 12, "daily"];
        default:
            return [null, null];
    }
}

/* ---------- DB / AUTH ---------- */

if (!$conn) {
    respond(false, "Database connection failed");
}

if (!isset($_SESSION['user_id'])) {
    respond(false, "Unauthorized — please log in again");
}
$userId = (int) $_SESSION['user_id'];

$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
if (!$vehicleId) {
    $vehicleId = isset($_SESSION['active_vehicle_id']) ? (int) $_SESSION['active_vehicle_id'] : 0;
}
if (!$vehicleId) {
    respond(false, "No vehicle specified");
}

/* The updated garage.js sends model=2; the current one doesn't. */
$newClient = (isset($_GET['model']) && $_GET['model'] === '2');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    /* ═════════════ 1. VEHICLE (also the ownership check) ═════════════ */

    $vStmt = $conn->prepare("
        SELECT v.id, v.usage_mode, v.ex_showroom_price, v.company_mileage,
               v.earning_mode_enabled, v.recovery_earning_per_km,
               v.insurance_cost, v.insurance_valid_till, v.insurance_type, v.insurance_policy_start_date,
               v.payd_km_slab, v.payd_rate_per_km,
               v.road_tax, v.road_tax_type,
               v.puc_cost, v.puc_issue_date, v.pollution_expiry,
               v.is_financed, v.emi_amount, v.emi_months_remaining,
               v.down_payment, v.loan_tenure_months,
               ft.code         AS fuel_type_code,
               vt.display_name AS vehicle_type,
               vt.category
        FROM vehicles v
        LEFT JOIN fuel_types    ft ON ft.id = v.fuel_type_id
        LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
        WHERE v.id = ? AND v.user_id = ?
        LIMIT 1
    ");
    $vStmt->bind_param("ii", $vehicleId, $userId);
    $vStmt->execute();
    $v = $vStmt->get_result()->fetch_assoc();

    if (!$v) {
        respond(false, "Vehicle not found");
    }

    /* ═════════════ 2. WHO SEES IT ═════════════ */

    $usage = in_array($v['usage_mode'] ?? 'self', ['self', 'driver', 'rented_out', 'contract'], true)
        ? $v['usage_mode']
        : 'self';

    $vehicleCategory = $v['category'] ?? 'personal';
    $earningRule = ($v['earning_mode_enabled'] === null)
        ? ($vehicleCategory === 'commercial')
        : (bool) ((int) $v['earning_mode_enabled']);

    if ($usage === 'self' && !$earningRule) {
        statusResponse('not_eligible', "This section is for vehicles used to earn.");
    }

    $isRentOrContract = ($usage === 'rented_out' || $usage === 'contract');

    /* Old garage.js can't draw rent/contract income — don't show it wrong tables. */
    if ($isRentOrContract && !$newClient) {
        statusResponse('update_pending', "Recovery for vehicles on rent or contract is being finished and will appear here shortly.");
    }

    /* ═════════════ 3. THE OPEN ASSIGNMENT (same rule as edit-vehicle.php) ═════════════ */

    $assign = null;
    if ($usage !== 'self') {
        $aStmt = $conn->prepare("
            SELECT mode, party_name, pay_basis, pay_amount, deposit_amount,
                   fuel_paid_by, start_date, end_date
            FROM vehicle_assignments
            WHERE vehicle_id = ? AND user_id = ? AND ended_at IS NULL
            ORDER BY id DESC
            LIMIT 1
        ");
        $aStmt->bind_param("ii", $vehicleId, $userId);
        $aStmt->execute();
        $row = $aStmt->get_result()->fetch_assoc();
        if ($row && $row['mode'] === $usage) {
            $assign = $row;
        }
    }

    $notes = [];
    $partyWord = ($usage === 'rented_out') ? 'renter' : (($usage === 'contract') ? 'company' : 'driver');

    /* ═════════════ 4. INCOME + DRIVER COST ═════════════ */

    $income = [
        "model"          => "per_km_typed",    // per_km_typed | fixed_monthly | per_km_saved
        "source"         => "owner_entered",   // owner_entered | rent | contract
        "party_name"     => null,
        "pay_basis"      => null,
        "pay_amount"     => null,              // exactly as saved
        "monthly_amount" => null,              // converted, for fixed_monthly
        "per_km_rate"    => null,              // for per_km_saved
        "assumption"     => null,
        "ends_on"        => null,
        "months_left"    => null,
        "ended"          => false,
    ];

    $driver = [
        "pay_basis"      => null,
        "pay_amount"     => null,
        "monthly_cost"   => null,   // salary_monthly only
        "commission_pct" => null,
        "unresolved"     => false,  // per_day / per_trip: not guessed
    ];

    $driverSalaryMonthly = 0.0;

    if ($isRentOrContract) {

        $label  = ($usage === 'rented_out') ? 'rent' : 'contract';
        $amount = $assign ? (float) $assign['pay_amount'] : 0.0;
        $basis  = $assign ? (string) $assign['pay_basis'] : '';

        if (!$assign || $amount <= 0) {
            statusResponse('no_income_details', "Add the $label amount in Edit Vehicle to see this.");
        }

        $income["source"]     = $label;
        $income["party_name"] = $assign['party_name'] !== null && $assign['party_name'] !== '' ? $assign['party_name'] : null;
        $income["pay_basis"]  = $basis;
        $income["pay_amount"] = round($amount, 2);

        if ($usage === 'contract' && $basis === 'per_km') {
            $income["model"]       = "per_km_saved";
            $income["per_km_rate"] = round($amount, 2);
        } else {
            list($monthly, $assumption) = monthlyFromBasis($basis, $amount);
            if ($monthly === null) {
                statusResponse('no_income_details',
                    "Choose how the $label is paid (for example monthly) in Edit Vehicle to see this.");
            }
            $income["model"]          = "fixed_monthly";
            $income["monthly_amount"] = round($monthly, 2);
            $income["assumption"]     = $assumption;
            if ($assumption === 'daily') {
                $notes[] = "The $label is saved per day, so this assumes the vehicle is on $label every day of the month.";
            }
        }

        /* End date → months left, or "has passed" */
        if (validDate($assign['end_date'])) {
            $income["ends_on"] = $assign['end_date'];
            $daysLeft = (int) floor((strtotime($assign['end_date']) - strtotime(date('Y-m-d'))) / 86400);
            if ($daysLeft < 0) {
                $income["ended"] = true;
                $notes[] = "The end date saved for this $label has passed. Update it in Edit Vehicle if it was extended.";
            } else {
                $income["months_left"] = (int) ceil($daysLeft / 30.44);
            }
        }

        if ($usage === 'rented_out' && $assign['deposit_amount'] !== null && (float) $assign['deposit_amount'] > 0) {
            $notes[] = "The deposit is refundable, so it isn't counted as money earned.";
        }

    } elseif ($usage === 'driver') {

        $dAmount = $assign ? (float) $assign['pay_amount'] : 0.0;
        $dBasis  = $assign ? (string) $assign['pay_basis'] : '';

        $driver["pay_basis"]  = $dBasis !== '' ? $dBasis : null;
        $driver["pay_amount"] = $dAmount > 0 ? round($dAmount, 2) : null;

        if ($dAmount <= 0) {
            $notes[] = "The driver's pay isn't added, so it isn't counted. Add it in Edit Vehicle for a fuller picture.";
        } elseif ($dBasis === 'salary_monthly') {
            $driver["monthly_cost"] = round($dAmount, 2);
            $driverSalaryMonthly    = $dAmount;
            $notes[] = "Includes the driver's monthly salary of ₹" . number_format($dAmount) . ".";
        } elseif ($dBasis === 'commission') {
            $driver["commission_pct"] = round($dAmount, 2);
            if (!$newClient) {
                $notes[] = "The driver's " . round($dAmount, 2) . "% commission isn't counted in these numbers yet.";
            }
        } elseif ($dBasis === 'per_day' || $dBasis === 'per_trip') {
            $driver["unresolved"] = true;
            $notes[] = "The driver is paid per " . ($dBasis === 'per_day' ? 'day' : 'trip') .
                       ", and we can't know how many " . ($dBasis === 'per_day' ? 'days' : 'trips') .
                       " a month, so this pay isn't counted. Your real profit will be lower.";
        } else {
            $notes[] = "How the driver is paid isn't set, so it isn't counted. Choose it in Edit Vehicle.";
        }
    }

    /* ═════════════ 5. WHO PAYS FOR FUEL ═════════════ */

    $fuelPaidByOther = ($assign && $assign['fuel_paid_by'] === 'other');
    $needRunning     = !$fuelPaidByOther;     // fuel cost per km is the owner's cost only when they pay fuel

    if ($assign && ($assign['fuel_paid_by'] === null || $assign['fuel_paid_by'] === '')) {
        $notes[] = "We don't know who pays for fuel, so fuel is counted as your cost. Set it in Edit Vehicle if the $partyWord pays.";
    }

    /* ═════════════ 6. MONEY TO RECOVER ═════════════ */

    $exShowroom = (float) $v['ex_showroom_price'];
    $isFinanced = !empty($v['is_financed']);
    $emi        = (float) ($v['emi_amount'] ?? 0);
    $tenure     = (int)   ($v['loan_tenure_months'] ?? 0);
    $downPay    = (float) ($v['down_payment'] ?? 0);

    if ($isFinanced && $emi > 0 && $tenure > 0) {
        $moneyToRecover = $downPay + ($emi * $tenure);
        $moneyBasis     = 'total_payable';
    } else {
        $moneyToRecover = $exShowroom;
        $moneyBasis     = 'price';
        if ($isFinanced) {
            $notes[] = "Loan details are incomplete, so we used the vehicle's price. Add the EMI and loan length in Edit Vehicle to include loan interest.";
        }
    }

    if ($moneyToRecover <= 0) {
        statusResponse('no_price', "Add the vehicle's price in Edit Vehicle to see this.");
    }

    /* ═════════════ 7. REFUELS + SERVICES (same rows the dashboard loads) ═════════════ */

    $rStmt = $conn->prepare("
        SELECT id, fuel_cost, fuel_price, fuel_liters, fuel_unit, odometer_km,
               fill_reference,
               DATE_FORMAT(created_at, '%Y-%m-%d') AS created_at
        FROM refuels
        WHERE vehicle_id = ? AND user_id = ?
        ORDER BY created_at DESC, id DESC
        LIMIT 60
    ");
    $rStmt->bind_param("ii", $vehicleId, $userId);
    $rStmt->execute();
    $rRes = $rStmt->get_result();
    $refuels = [];
    while ($row = $rRes->fetch_assoc()) {
        $refuels[] = [
            "id"            => (int) $row['id'],
            "fuelCost"      => (float) $row['fuel_cost'],
            "fuelPrice"     => (float) $row['fuel_price'],
            "fuelLiters"    => (float) $row['fuel_liters'],
            "fuelUnit"      => $row['fuel_unit'] ?? 'liter',
            "odometerKm"    => $row['odometer_km']    !== null ? (float) $row['odometer_km']    : null,
            "fillReference" => $row['fill_reference'] !== null ? (float) $row['fill_reference'] : null,
            "createdAt"     => $row['created_at'],
        ];
    }
    $refuels = array_reverse($refuels);

    $sStmt = $conn->prepare("
        SELECT id, service_type,
               DATE_FORMAT(service_date, '%Y-%m-%d') AS service_date,
               odometer_km, service_cost, status
        FROM services
        WHERE vehicle_id = ? AND user_id = ?
        ORDER BY service_date DESC
        LIMIT 10
    ");
    $sStmt->bind_param("ii", $vehicleId, $userId);
    $sStmt->execute();
    $sRes = $sStmt->get_result();
    $services = [];
    while ($row = $sRes->fetch_assoc()) {
        $services[] = [
            "id"          => (int) $row['id'],
            "serviceType" => $row['service_type'],
            "serviceDate" => $row['service_date'],
            "odometerKm"  => $row['odometer_km'] !== null ? (float) $row['odometer_km'] : null,
            "serviceCost" => (float) $row['service_cost'],
            "status"      => $row['status'],
        ];
    }

    /* ═════════════ 8. RUNNING COST — reuse the existing calculation ═════════════ */

    $energyUnit = energyUnitForFuelCode($v['fuel_type_code'] ?? null);

    $metrics = calculateMetrics(
        $refuels,
        $services,
        isset($v['insurance_cost']) ? (float) $v['insurance_cost'] : 0.0,
        $v['insurance_valid_till'] ?? null,
        $v['insurance_type'] ?? 'comprehensive',
        $v['insurance_policy_start_date'] ?? null,
        isset($v['payd_km_slab']) ? (int) $v['payd_km_slab'] : null,
        isset($v['payd_rate_per_km']) ? (float) $v['payd_rate_per_km'] : null,
        !empty($v['is_financed']),
        isset($v['emi_amount']) ? (float) $v['emi_amount'] : 0.0,
        isset($v['emi_months_remaining']) ? (int) $v['emi_months_remaining'] : 0,
        isset($v['road_tax']) ? (float) $v['road_tax'] : 0.0,
        $v['road_tax_type'] ?? 'one_time',
        isset($v['puc_cost']) ? (float) $v['puc_cost'] : null,
        $v['puc_issue_date'] ?? null,
        $v['pollution_expiry'] ?? null,
        $energyUnit,
        !empty($v['vehicle_type']) ? $v['vehicle_type'] : '—',
        $vehicleCategory,
        $v['company_mileage'] !== null ? (float) $v['company_mileage'] : null
    );

    $fuelCostKm     = $metrics['fuelCostKm'];
    $windowDistance = $metrics['windowDistance'];

    if ($needRunning && ($fuelCostKm === null || !$windowDistance)) {
        $msg = $isRentOrContract
            ? "We can't measure your fuel cost per km yet. Log at least two refuels with odometer readings, or set \"Who pays for fuel?\" to the $partyWord in Edit Vehicle if they pay it."
            : "We can't measure your running cost per km yet. Log at least two refuels with odometer readings and it will appear here.";
        statusResponse('no_running_cost', $msg);
    }

    /* Service cost per km is measurable whenever there is a measured window;
       otherwise 0 (and a note says so). */
    $serviceCostKm  = $windowDistance ? (((float) $metrics['windowServiceCost']) / $windowDistance) : 0.0;
    $variableCostKm = ($fuelCostKm !== null) ? ($fuelCostKm + $serviceCostKm) : null;

    /* ═════════════ 9. FIXED MONTHLY COST ═════════════ */

    $insuranceMonthly = 0.0;
    if (!empty($metrics['hasInsuranceOnFile'])) {
        $months = 12;
        $ps = $v['insurance_policy_start_date'];
        $pt = $v['insurance_valid_till'];
        if ($ps && $pt && $ps !== '0000-00-00' && $pt !== '0000-00-00' && strtotime($pt) > strtotime($ps)) {
            $months = max(1, (int) round((strtotime($pt) - strtotime($ps)) / (30.44 * 86400)));
        }
        $insuranceMonthly = ((float) $v['insurance_cost']) / $months;
    }

    $roadTaxMonthly = (float) $metrics['thisMonthRoadTax'];   // already monthly; 0 for one-time/lifetime
    $fixedMonthly   = $insuranceMonthly + $roadTaxMonthly + $driverSalaryMonthly;

    /* ═════════════ 10. DRIVING PACE (km per month) ═════════════ */

    $pace = null;
    $costPoints = buildCostPoints($refuels);
    $costWindow = array_slice($costPoints, -5);

    if (!empty($costWindow) && $windowDistance) {
        $start = new DateTime($costWindow[0]['anchorDate']);
        $end   = new DateTime($costWindow[count($costWindow) - 1]['date']);
        $spanDays = (int) $start->diff($end)->days;

        if ($spanDays >= 14) {
            $candidate = ($windowDistance / $spanDays) * 30.44;
            if ($candidate >= 200 && $candidate <= 15000) {
                $pace = $candidate;
            }
        }
    }

    /* ═════════════ 11. HONESTY NOTES ═════════════ */

    $readings = (int) $metrics['costWindowCount'];

    if ($needRunning) {
        if ($readings < 3) {
            $notes[] = "Your running cost is based on only $readings odometer reading" . ($readings === 1 ? '' : 's') . ", so treat these numbers as rough.";
        }
        if (empty($metrics['hasServiceInWindow'])) {
            $notes[] = "No service was recorded in the period we measured, so your real running cost may be higher.";
        }
    } else {
        $notes[] = "Fuel is paid by the $partyWord, so only your service, insurance and recurring tax are counted as running costs.";
        if (!$windowDistance || empty($metrics['hasServiceInWindow'])) {
            $notes[] = "No service cost could be measured yet, so it isn't counted. Log your services to include it.";
        }
    }
    if (empty($metrics['hasInsuranceOnFile'])) {
        $notes[] = "Insurance isn't on file yet, so it isn't counted. Add it in Edit Vehicle for a fuller picture.";
    }
    if ($pace === null && ($needRunning || $income["model"] !== "fixed_monthly")) {
        $notes[] = "We can't measure your monthly km yet (we need readings across at least two weeks), so the tables use typical levels.";
    }

    /* ═════════════ RESPONSE ═════════════ */

    respond(true, "Recovery inputs ready", [
        "status"                       => "ok",
        "vehicle_id"                   => $vehicleId,
        "usage_mode"                   => $usage,

        "income"                       => $income,
        "driver"                       => $driver,
        "fuel_paid_by_other"           => $fuelPaidByOther,
        "party_word"                   => $partyWord,

        "money_to_recover"             => round($moneyToRecover, 0),
        "money_basis"                  => $moneyBasis,
        "fuel_cost_per_km"             => $fuelCostKm !== null ? round($fuelCostKm, 2) : null,
        "service_cost_per_km"          => round($serviceCostKm, 2),
        "variable_cost_per_km"         => $variableCostKm !== null ? round($variableCostKm, 2) : null,
        "variable_cost_no_fuel_per_km" => round($serviceCostKm, 2),
        "insurance_monthly"            => round($insuranceMonthly, 2),
        "road_tax_monthly"             => round($roadTaxMonthly, 2),
        "driver_monthly_cost"          => round($driverSalaryMonthly, 2),
        "fixed_monthly_cost"           => round($fixedMonthly, 2),
        "pace_km_per_month"            => $pace !== null ? (int) (round($pace / 10) * 10) : null,
        "readings_count"               => $readings,
        "saved_earning_per_km"         => $v['recovery_earning_per_km'] !== null ? (float) $v['recovery_earning_per_km'] : null,
        "notes"                        => $notes,
    ]);

} catch (Throwable $e) {
    error_log("get-recovery error: " . $e->getMessage());
    respond(false, "Could not work this out right now");
}