<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/get-tco.php  (v1)
   v: 2026-08-15-get-tco-v1

   TCO v1 — LOCKED SCOPE (do not silently expand without
   re-checking with product owner — this number is meant to be
   trustworthy, not just "more complete"):

     TCO Total = SUM(refuels.fuel_cost)
               + SUM(services.service_cost)
               + vehicles.ex_showroom_price
               + vehicles.warranty_cost
               + vehicles.insurance_cost
               + vehicles.road_tax

   EXPLICITLY EXCLUDED FROM v1 (deferred, not forgotten):
     - EMI / financing (no reliable loan-start date to compute
       "paid so far" — emi_amount is earmarked for a separate
       Monthly Running Rate card instead, not this total)
     - Depreciation / resale value (no data to derive it from)
     - Misc expenses — parking, fines, tolls (no table yet)
     - PUC cost (only pollution_expiry date is stored, no cost)

   COMPLETENESS NOTICES:
   ex_showroom_price / insurance_cost / road_tax / warranty_cost
   all default to 0.00 at the DB level when a user skips them on
   Add Vehicle. We still SUM them as-is (0 contributes 0 — never
   fabricate a number), but flag each one that's sitting at the
   default so the frontend can show "X not added — total may be
   understated" rather than silently presenting a low number as
   if it were complete.

   insurance_cost / road_tax also reflect only the CURRENT entry
   — there is no renewal/payment history table yet, so multi-year
   ownership will under-count these two fields over time. This is
   a known v1 limitation surfaced via `caveats` below, not a bug.
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/../../../db_connect.php";

/* ---------- HELPER ---------- */
function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

/* ---------- DB CHECK ---------- */
if (!$conn) {
    jsonResponse(false, "Database connection failed");
}

/* ---------- AUTH ----------
   user_id comes ONLY from the session — never trust a posted/
   queried value for identity.
*/
if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, "Unauthorized — please log in again");
}
$userId = (int) $_SESSION['user_id'];

/* ---------- VEHICLE ID ----------
   Accept an explicit vehicle_id query param, but fall back to
   the session's active_vehicle_id — same pattern used elsewhere
   (e.g. get-tank-status.php) so this endpoint behaves the same
   way whether the frontend passes it explicitly or not.
*/
$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : null;

if (!$vehicleId) {
    $vehicleId = isset($_SESSION['active_vehicle_id']) ? (int) $_SESSION['active_vehicle_id'] : 0;
}

if (!$vehicleId) {
    jsonResponse(false, "No vehicle specified");
}

/* ---------- OWNERSHIP CHECK ----------
   Also pulls the four fixed-cost snapshot fields in the same
   query, since we need them anyway and this doubles as the
   "does this vehicle belong to this user" check.
*/


$vStmt = $conn->prepare("
    SELECT ex_showroom_price, warranty_cost, insurance_cost, road_tax,
           puc_cost,
           is_financed, emi_amount, emi_months_remaining,
           down_payment, loan_principal, interest_rate,
           loan_start_date, loan_tenure_months
    FROM vehicles
    WHERE id = ? AND user_id = ?
");

$vStmt = $conn->prepare("
    SELECT ex_showroom_price, warranty_cost, insurance_cost, road_tax,
           puc_cost,
           is_financed, emi_amount, emi_months_remaining,
           down_payment, loan_principal, interest_rate,
           loan_start_date, loan_tenure_months
    FROM vehicles
    WHERE id = ? AND user_id = ?
");

$vStmt->bind_param("ii", $vehicleId, $userId);
$vStmt->execute();
$vResult = $vStmt->get_result();

if ($vResult->num_rows === 0) {
    jsonResponse(false, "Vehicle not found");
}
$vehicle = $vResult->fetch_assoc();

$exShowroomPrice = (float) $vehicle['ex_showroom_price'];
$warrantyCost    = (float) $vehicle['warranty_cost'];
$insuranceCost   = (float) $vehicle['insurance_cost'];
$roadTax         = (float) $vehicle['road_tax'];

// for the tco addition later more and replace the queriis with tetials 

$pucCost         = (float) $vehicle['puc_cost'];

$isFinanced         = (bool) $vehicle['is_financed'];
$emiAmount          = $vehicle['emi_amount']          !== null ? (float) $vehicle['emi_amount']          : null;
$emiMonthsRemaining = $vehicle['emi_months_remaining'] !== null ? (int)   $vehicle['emi_months_remaining'] : null;
$downPayment        = $vehicle['down_payment']        !== null ? (float) $vehicle['down_payment']        : null;
$loanPrincipal      = $vehicle['loan_principal']      !== null ? (float) $vehicle['loan_principal']      : null;
$interestRate       = $vehicle['interest_rate']       !== null ? (float) $vehicle['interest_rate']       : null;
$loanStartDate      = $vehicle['loan_start_date'];
$loanTenureMonths   = $vehicle['loan_tenure_months']  !== null ? (int)   $vehicle['loan_tenure_months']  : null;




/* ---------- FINANCING CALCULATIONS ----------
   Two different "months elapsed" sources, in priority order:
   1. loan_start_date, if present — computed fresh every request,
      never goes stale (unlike a stored "remaining" count).
   2. emi_months_remaining as a manual fallback for vehicles where
      the user knows roughly how many EMIs are left but never
      entered a start date — same "give a rough answer without
      hard-blocking" pattern used throughout this app's forms.
   If neither is available, financing math is skipped entirely and
   surfaced via a notice instead of guessing.
*/
$emisPaidSoFar    = null;
$monthsRemaining  = null;
$financingKnown   = false;

if ($isFinanced && $emiAmount !== null) {

    if ($loanStartDate && $loanTenureMonths !== null) {
        $startTs = strtotime($loanStartDate);
        $nowTs   = strtotime(date('Y-m-d'));
        $monthsElapsed = max(0, (int) floor((($nowTs - $startTs)) / (30.44 * 86400)));
        $emisPaidSoFar   = min($monthsElapsed, $loanTenureMonths);
        $monthsRemaining = max(0, $loanTenureMonths - $emisPaidSoFar);
        $financingKnown  = true;
    } elseif ($loanTenureMonths !== null && $emiMonthsRemaining !== null) {
        // No start date, but tenure + a manually-entered remaining
        // count are both present — back-calculate elapsed from that.
        $emisPaidSoFar   = max(0, $loanTenureMonths - $emiMonthsRemaining);
        $monthsRemaining = $emiMonthsRemaining;
        $financingKnown  = true;
    }
}

$financingPaidSoFar   = null;
$financingProjected   = null;
$totalInterest        = null;

if ($financingKnown) {
    $downPaymentSafe = $downPayment ?? 0.0;
    $financingPaidSoFar = $downPaymentSafe + ($emiAmount * $emisPaidSoFar);

    if ($loanTenureMonths !== null) {
        $totalPayable = $emiAmount * $loanTenureMonths;
        $financingProjected = $downPaymentSafe + $totalPayable;

        if ($loanPrincipal !== null) {
            $totalInterest = max(0, $totalPayable - $loanPrincipal);
        }
    }
}

/* ---------- FUEL SPEND ---------- */
$fStmt = $conn->prepare("
    SELECT COALESCE(SUM(fuel_cost), 0) AS total
    FROM refuels
    WHERE vehicle_id = ?
");
$fStmt->bind_param("i", $vehicleId);
$fStmt->execute();
$fuelSpend = (float) $fStmt->get_result()->fetch_assoc()['total'];

/* ---------- SERVICE SPEND ---------- */
$sStmt = $conn->prepare("
    SELECT COALESCE(SUM(service_cost), 0) AS total
    FROM services
    WHERE vehicle_id = ?
");
$sStmt->bind_param("i", $vehicleId);
$sStmt->execute();
$serviceSpend = (float) $sStmt->get_result()->fetch_assoc()['total'];

/* ---------- TOTAL ---------- */



/* ---------- TOTAL ----------
   Non-financed: ex_showroom_price is money actually spent, sum it directly.
   Financed: ex_showroom_price is NOT what was paid — down payment +
   EMIs-so-far is. Using ex_showroom_price here would double-count
   (or in most cases understate, since EMI total > principal once
   interest is added) what a financed owner has actually spent.
   Falls back to ex_showroom_price if financing details are incomplete,
   so the number never goes to zero just because a few fields are missing —
   same "never fabricate, but never blank out" principle as the notices below.
*/
if ($isFinanced && $financingKnown) {
    $acquisitionCostSoFar = $financingPaidSoFar;
} else {
    $acquisitionCostSoFar = $exShowroomPrice;
}

$tcoTotal = $fuelSpend + $serviceSpend + $acquisitionCostSoFar + $warrantyCost + $insuranceCost + $roadTax + $pucCost;

/* ---------- COMPLETENESS NOTICES ----------
   Each of these four fields defaults to 0.00 when skipped on
   Add Vehicle. Zero is still summed as-is (never fabricate a
   replacement value) — this array just tells the frontend which
   fields to flag so the total isn't presented as more complete
   than it is.
*/
$notices = [];

if ($exShowroomPrice <= 0.0) {
    $notices[] = [
        "field"   => "ex_showroom_price",
        "message" => "Ex-showroom price not added — total may be significantly understated",
    ];
}
if ($insuranceCost <= 0.0) {
    $notices[] = [
        "field"   => "insurance_cost",
        "message" => "Insurance cost not added — total may be understated",
    ];
}
if ($roadTax <= 0.0) {
    $notices[] = [
        "field"   => "road_tax",
        "message" => "Road tax not added — total may be understated",
    ];
}
if ($warrantyCost <= 0.0) {
    $notices[] = [
        "field"   => "warranty_cost",
        "message" => "Warranty cost not added — total may be slightly understated",
    ];
}

// for the updateation of the tco 

if ($pucCost <= 0.0) {
    $notices[] = [
        "field"   => "puc_cost",
        "message" => "PUC cost not added — total may be slightly understated",
    ];
}

if ($isFinanced && !$financingKnown) {
    $notices[] = [
        "field"   => "financing",
        "message" => "Loan details incomplete — showing ex-showroom price instead of actual amount paid so far. Add loan start date and tenure in Edit Vehicle for an accurate figure.",
    ];
}

if ($isFinanced && $financingKnown && $loanPrincipal === null) {
    $notices[] = [
        "field"   => "loan_principal",
        "message" => "Loan amount not added — interest cost can't be calculated yet",
    ];
}




/* ---------- CAVEATS ----------
   Static, always-shown context — not data-dependent like the
   notices above. Insurance/road tax only ever reflect the single
   current entry (no renewal-history table yet), and EMI is
   intentionally out of this total. Sent from the backend rather
   than hardcoded in the frontend so copy stays in one place.
*/
$caveats = [
    "Insurance and road tax reflect only the current entry on file — renewal history isn't tracked yet.",
    "EMI / financing costs are not included in this total. They'll appear in a separate monthly running-cost view.",
];


jsonResponse(true, "TCO calculated", [
    "vehicle_id"  => $vehicleId,
    "tco_total"   => round($tcoTotal, 2),
    "is_financed" => ($isFinanced && $financingKnown),
    "breakdown"   => [
        "fuel_spend"       => round($fuelSpend, 2),
        "service_spend"    => round($serviceSpend, 2),
        "acquisition_cost" => round($acquisitionCostSoFar, 2),
        "warranty_cost"    => round($warrantyCost, 2),
        "insurance_cost"   => round($insuranceCost, 2),
        "road_tax"         => round($roadTax, 2),
        "puc_cost"         => round($pucCost, 2),
    ],


    // for the updation 

    "financing" => $financingKnown ? [
        "paid_so_far"       => round($financingPaidSoFar, 2),
        "projected_total"   => $financingProjected !== null ? round($financingProjected, 2) : null,
        "total_interest"    => $totalInterest !== null ? round($totalInterest, 2) : null,
        "months_remaining"  => $monthsRemaining,
        "emis_paid_so_far"  => $emisPaidSoFar,
    ] : null,


    "notices" => $notices,
    "caveats" => $caveats,
]);

$vStmt->close();
$fStmt->close();
$sStmt->close();
$conn->close();