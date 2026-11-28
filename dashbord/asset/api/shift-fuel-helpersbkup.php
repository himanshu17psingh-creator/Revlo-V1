<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — shift-fuel-helpers.php  (v4.0 — checkpoint-based mileage)

   CHANGES FROM v3.7:
   • buildMileagePoints() replaced by TWO functions:
       - buildCheckpoints(): mileage only. A segment only closes
         on a row where fillReference === 1.0 (confirmed full
         tank) AND an odometer reading is present. Half-tank and
         custom fills accumulate litres/cost into the open window
         but never close it — matches the agreed design: only a
         verified full-to-full stretch is trustworthy enough to
         produce a km/L number.
       - buildCostPoints(): cost only. Unchanged in spirit from
         the old function — every odometer-bearing row still
         closes a segment, regardless of fill type, because ₹
         spent ÷ km driven is exact and doesn't need a full-tank
         anchor to be trustworthy.
   • Litres-burned convention corrected: a segment's litres now
     include the CLOSING row's own fuel_liters (litres it took to
     top back up), not the OPENING row's. Physically, "litres
     burned" = however much fuel it took to refill at the end of
     the stretch, not how much was already in the tank at the
     start. (Cost points use the same convention for internal
     consistency, though for cost it doesn't change the total.)
   • calculateMetrics() now keeps two independent windows —
     $window (checkpoints, drives avgMileage) and $costWindow
     (drives fuelCostKm / trueCostKm) — instead of one shared
     window. Their counts can legitimately differ now.
   ═══════════════════════════════════════════════════════════ */

function energyUnitForFuelCode(?string $code): string {
    switch ($code) {
        case 'cng':      return 'kg';
        case 'electric': return 'kwh';
        case 'petrol':
        case 'diesel':
        case 'hybrid':
        default:         return 'liter';
    }
}

function unitLabels(string $energyUnit): array {
    switch ($energyUnit) {
        case 'kg':
            return [
                "efficiencyLabel"     => "Avg Mileage",
                "efficiencyUnitLabel" => "km/kg",
                "energyCostLabel"     => "CNG Cost",
                "quantityUnitLabel"   => "kg",
            ];
        case 'kwh':
            return [
                "efficiencyLabel"     => "Avg Efficiency",
                "efficiencyUnitLabel" => "km/kWh",
                "energyCostLabel"     => "Charging Cost",
                "quantityUnitLabel"   => "kWh",
            ];
        default:
            return [
                "efficiencyLabel"     => "Avg Mileage",
                "efficiencyUnitLabel" => "km/l",
                "energyCostLabel"     => "Fuel Cost",
                "quantityUnitLabel"   => "L",
            ];
    }
}

function literBandFor(string $vehicleType, string $category): array {
    $t = strtolower($vehicleType);
    if (str_contains($t, 'bike') || str_contains($t, 'scooter') || str_contains($t, 'motorcycle')) return [20, 90];
    if (str_contains($t, 'truck') || str_contains($t, 'lorry') || str_contains($t, 'eicher') || str_contains($t, 'tipper')) return [2, 12];
    if (str_contains($t, 'pickup') || str_contains($t, 'van') || str_contains($t, 'bolero')) return [6, 24];
    if (str_contains($t, 'bus')) return [3, 10];
    if (str_contains($t, 'suv')) return [6, 24];
    if (str_contains($t, 'car')) return [8, 35];
    if ($category === 'commercial') return [2, 20];
    return [5, 40];
}

function kgBandFor(string $vehicleType, string $category): array {
    $t = strtolower($vehicleType);
    if (str_contains($t, 'truck') || str_contains($t, 'bus') || str_contains($t, 'pickup') || str_contains($t, 'van')) return [8, 22];
    if (str_contains($t, 'car') || str_contains($t, 'suv')) return [15, 35];
    if ($category === 'commercial') return [8, 22];
    return [10, 35];
}

function kwhBandFor(string $vehicleType, string $category): array {
    $t = strtolower($vehicleType);
    if (str_contains($t, 'bike') || str_contains($t, 'scooter') || str_contains($t, 'motorcycle')) return [30, 90];
    if (str_contains($t, 'truck') || str_contains($t, 'bus')) return [1, 4];
    if (str_contains($t, 'pickup') || str_contains($t, 'van')) return [2, 6];
    if (str_contains($t, 'suv')) return [3, 7];
    if (str_contains($t, 'car')) return [4, 9];
    if ($category === 'commercial') return [1, 6];
    return [3, 10];
}

function isEfficiencyAnomalous(?float $value, string $energyUnit, string $vehicleType, string $category): bool {
    if ($value === null) return false;
    switch ($energyUnit) {
        case 'kg':  [$lo, $hi] = kgBandFor($vehicleType, $category);  break;
        case 'kwh': [$lo, $hi] = kwhBandFor($vehicleType, $category); break;
        default:    [$lo, $hi] = literBandFor($vehicleType, $category);
    }
    return $value <= 0 || $value < $lo || $value > $hi;
}

if (!defined('MAX_SINGLE_FILL_KM')) {
    define('MAX_SINGLE_FILL_KM', 1500);
}

/* ═══════════════════════════════════════════════════════════
   buildCheckpoints()
   MILEAGE ONLY. A segment closes ONLY on a row where
   fillReference === 1.0 (confirmed full tank) AND an odometer
   reading is present. Everything else (half-tank, custom,
   full-tank-but-no-odometer) accumulates into the open window
   without closing it.

   Expects each row in $refuelsAsc to have a 'fillReference' key
   (float 1.0 / 0.5 / null) — see companion note about
   get-dashboard-data.php needing to pass this through.
   ═══════════════════════════════════════════════════════════ */
function buildCheckpoints(array $refuelsAsc, array &$warnings): array {
    $points   = [];
    $warnings = [];

    $anchor       = null;
    $unitsSince   = 0.0;
    $costSince    = 0.0;
    $refuelsSince = 0;

    foreach ($refuelsAsc as $r) {
        $fillRef = $r['fillReference'] ?? null;
        $isFullCheckpoint = ($fillRef !== null && abs($fillRef - 1.0) < 0.001);

        /* ── No open window yet ── */
        if ($anchor === null) {
            if ($isFullCheckpoint && $r['odometerKm'] !== null) {
                $anchor       = $r;
                $unitsSince   = 0.0;
                $costSince    = 0.0;
                $refuelsSince = 0;
            }
            // Anything before the first full-tank checkpoint can't be
            // used for mileage — there's nothing verified to measure
            // against yet. Its fuel is simply not counted.
            continue;
        }

        /* ── Not a checkpoint-closing row: accumulate, keep window open ── */
        if (!$isFullCheckpoint || $r['odometerKm'] === null) {
            $unitsSince   += $r['fuelLiters'];
            $costSince    += $r['fuelCost'];
            $refuelsSince += 1;

            if ($isFullCheckpoint && $r['odometerKm'] === null) {
                $warnings[] = [
                    "refuelId" => $r['id'],
                    "date"     => $r['createdAt'],
                    "odo"      => null,
                    "reason"   => "Full tank marked but no odometer reading was logged — this fill can't close a mileage checkpoint.",
                    "type"     => "full_fill_missing_odo"
                ];
            }
            continue;
        }

        /* ── This row IS a full checkpoint with an odometer reading ── */
        $dist = $r['odometerKm'] - $anchor['odometerKm'];

        if ($dist < 0) {
            $warnings[] = [
                "refuelId" => $r['id'],
                "date"     => $r['createdAt'],
                "odo"      => $r['odometerKm'],
                "reason"   => "Odometer went backwards from " . $anchor['odometerKm'] . " km to " . $r['odometerKm'] . " km — check for a typo.",
                "type"     => "backwards_odo"
            ];
            // Treat this row as a fresh anchor; discard the broken segment.
            $anchor       = $r;
            $unitsSince   = 0.0;
            $costSince    = 0.0;
            $refuelsSince = 0;
            continue;
        }

        if ($dist === 0.0) {
            $warnings[] = [
                "refuelId" => $r['id'],
                "date"     => $r['createdAt'],
                "odo"      => $r['odometerKm'],
                "reason"   => "Odometer " . $r['odometerKm'] . " km is the same as the previous entry — possible duplicate entry.",
                "type"     => "duplicate_odo"
            ];
            // Fold into the still-open window rather than closing on it.
            $unitsSince   += $r['fuelLiters'];
            $costSince    += $r['fuelCost'];
            $refuelsSince += 1;
            continue;
        }

        // Litres burned = everything accumulated since the anchor PLUS
        // this closing fill's own litres (what it took to top back up
        // to full is exactly what was burned over this stretch).
        $litersBurned = $unitsSince + $r['fuelLiters'];
        $totalCost    = $costSince  + $r['fuelCost'];
        $totalRefuels = $refuelsSince + 1;

        if ($litersBurned > 0) {
            $kmPerUnit = round($dist / $litersBurned, 2);
            $isFlagged = $dist > MAX_SINGLE_FILL_KM;

            if ($isFlagged) {
                $warnings[] = [
                    "refuelId" => $r['id'],
                    "date"     => $r['createdAt'],
                    "odo"      => $r['odometerKm'],
                    "reason"   => number_format($dist, 0) . " km in one checkpoint segment is unusually high — are there missing odometer entries?",
                    "type"     => "large_distance"
                ];
            }

            $points[] = [
                "kmpl"        => $kmPerUnit,
                "date"        => $r['createdAt'],
                "anchorDate"  => $anchor['createdAt'],
                "odometerKm"  => $r['odometerKm'],
                "dist"        => $dist,
                "liters"      => round($litersBurned, 2),
                "fuelCost"    => round($totalCost, 2),
                "refuelCount" => $totalRefuels,
                "flagged"     => $isFlagged
            ];
        }

        $anchor       = $r;
        $unitsSince   = 0.0;
        $costSince    = 0.0;
        $refuelsSince = 0;
    }

    return $points;
}

/* ═══════════════════════════════════════════════════════════
   buildCostPoints()
   COST ONLY. Every odometer-bearing row closes a segment,
   regardless of fill type — ₹ spent ÷ km driven is exact and
   doesn't need a full-tank anchor to be trustworthy. No warnings
   emitted here; buildCheckpoints() already surfaces odometer
   data-quality issues.
   ═══════════════════════════════════════════════════════════ */
function buildCostPoints(array $refuelsAsc): array {
    $points = [];

    $anchor       = null;
    $unitsSince   = 0.0;
    $costSince    = 0.0;
    $refuelsSince = 0;

    foreach ($refuelsAsc as $r) {
        if ($anchor === null) {
            if ($r['odometerKm'] !== null) {
                $anchor       = $r;
                $unitsSince   = 0.0;
                $costSince    = 0.0;
                $refuelsSince = 0;
            }
            continue;
        }

        if ($r['odometerKm'] === null) {
            $unitsSince   += $r['fuelLiters'];
            $costSince    += $r['fuelCost'];
            $refuelsSince += 1;
            continue;
        }

        $dist = $r['odometerKm'] - $anchor['odometerKm'];

        if ($dist <= 0) {
            // Backwards or duplicate odometer — fold into the still-open
            // window rather than closing on it or dropping the spend.
            $unitsSince   += $r['fuelLiters'];
            $costSince    += $r['fuelCost'];
            $refuelsSince += 1;
            continue;
        }

        $litersInSegment  = $unitsSince + $r['fuelLiters'];
        $costInSegment    = $costSince  + $r['fuelCost'];
        $refuelsInSegment = $refuelsSince + 1;

        $points[] = [
            "date"        => $r['createdAt'],
            "anchorDate"  => $anchor['createdAt'],
            "odometerKm"  => $r['odometerKm'],
            "dist"        => $dist,
            "liters"      => round($litersInSegment, 2),
            "fuelCost"    => round($costInSegment, 2),
            "refuelCount" => $refuelsInSegment
        ];

        $anchor       = $r;
        $unitsSince   = 0.0;
        $costSince    = 0.0;
        $refuelsSince = 0;
    }

    return $points;
}

function sumByKey(array $rows, string $key): float {
    $total = 0.0;
    foreach ($rows as $r) {
        $total += (float)($r[$key] ?? 0);
    }
    return $total;
}

/* ═══════════════════════════════════════════════════════════
   estimateFuelLeft()
   Estimates how much fuel is currently in the tank, using the
   last confirmed FULL-TANK checkpoint as a known starting point,
   then working forward from there.

   Logic in plain steps:
     1. Find the most recent refuel where fillReference === 1.0
        (confirmed full tank) AND it has an odometer reading.
        This is our "we KNOW the tank was 100% full here" anchor.
     2. If no such checkpoint exists yet — we have nothing to
        anchor on, so return null (honest "can't estimate yet").
     3. Add up any fuel added AFTER that checkpoint (half-tank or
        custom top-ups don't reset the tank to full, they just
        add fuel on top of whatever was already there).
     4. Figure out how far the vehicle has travelled since that
        checkpoint (using the latest known odometer reading).
     5. Estimate fuel burned = distance ÷ avgMileage.
     6. fuelLeft = tankCapacity - fuelBurned + fuelAddedSince,
        clamped between 0 and tankCapacity (can't go negative or
        over a full tank).
     7. rangeKm = fuelLeft × avgMileage.

   Returns null if we don't have enough trustworthy data yet
   (no checkpoint, or no reliable avgMileage) — the frontend
   should show a "log a full-tank fill to see this" message in
   that case, same pattern as mileageExplain elsewhere.
   ═══════════════════════════════════════════════════════════ */
function estimateFuelLeft(
    array   $refuelsAsc,
    ?float  $tankCapacity,
    ?float  $avgMileage,
    ?float  $lastValidOdo
): ?array {

    // Can't estimate without knowing the tank size or a trustworthy mileage figure.
    if ($tankCapacity === null || $tankCapacity <= 0) return null;
    if ($avgMileage === null || $avgMileage <= 0) return null;

    /* ── STEP 1: find the most recent full-tank checkpoint ── */
    $checkpoint = null;

    for ($i = count($refuelsAsc) - 1; $i >= 0; $i--) {
        $r = $refuelsAsc[$i];
        $fillRef = $r['fillReference'] ?? null;
        $isFullCheckpoint = ($fillRef !== null && abs($fillRef - 1.0) < 0.001);

        if ($isFullCheckpoint && $r['odometerKm'] !== null) {
            $checkpoint = $r;
            $checkpointIndex = $i;
            break;
        }
    }

    /* ── STEP 2: no checkpoint yet — nothing to anchor on ── */
    if ($checkpoint === null) {
        return null;
    }

    /* ── STEP 3: sum fuel added AFTER the checkpoint ── */
    $litersAddedSinceCheckpoint = 0.0;

    for ($i = $checkpointIndex + 1; $i < count($refuelsAsc); $i++) {
        $litersAddedSinceCheckpoint += (float)($refuelsAsc[$i]['fuelLiters'] ?? 0);
    }

    /* ── STEP 4: how far has the vehicle travelled since then ── */
    $checkpointOdo = (float)$checkpoint['odometerKm'];
    $currentOdo    = ($lastValidOdo !== null && $lastValidOdo > $checkpointOdo)
        ? $lastValidOdo
        : $checkpointOdo;

    $distanceSinceCheckpoint = $currentOdo - $checkpointOdo;

    if ($distanceSinceCheckpoint < 0) {
        $distanceSinceCheckpoint = 0;
    }

    /* ── STEP 5: estimate fuel burned ── */
    $litersBurned = $distanceSinceCheckpoint / $avgMileage;

    /* ── STEP 6: combine into fuel left, clamped ── */
    $fuelLeft = $tankCapacity - $litersBurned + $litersAddedSinceCheckpoint;
    $fuelLeft = max(0, min($tankCapacity, $fuelLeft));
    $fuelLeft = round($fuelLeft, 1);

    /* ── STEP 7: range left ── */
    $rangeKm = round($fuelLeft * $avgMileage, 0);

    return [
        "fuelLeft"                    => $fuelLeft,
        "tankCapacity"                => $tankCapacity,
        "fuelLeftPercent"             => round(($fuelLeft / $tankCapacity) * 100, 0),
        "rangeKm"                     => $rangeKm,
        "checkpointDate"              => $checkpoint['createdAt'],
        "checkpointOdo"               => $checkpointOdo,
        "distanceSinceCheckpoint"     => round($distanceSinceCheckpoint, 0),
        "litersAddedSinceCheckpoint"  => round($litersAddedSinceCheckpoint, 2),
    ];
}


function calculateMetrics(
    array   $refuels,
    array   $services,
    float   $insuranceCostYearly,
    ?string $insuranceValidTill,
    string  $insuranceType,
    ?string $insurancePolicyStartDate,
    ?int    $paydKmSlab,
    ?float  $paydRatePerKm,
    bool    $isFinanced,
    float   $emiAmount,
    int     $emiMonthsRemaining,
    float   $roadTax,
    ?string $roadTaxType,
    ?float  $pucCost,
    ?string $pucIssueDate,
    ?string $pollutionExpiry,
    string  $energyUnit,
    string  $vehicleType,
    string  $category,
    ?float  $batteryKwh = null
): array {



    $hasInsuranceOnFile = $insuranceCostYearly > 0 && !empty($insuranceValidTill);
    $labels   = unitLabels($energyUnit);
    $unitWord = $labels["quantityUnitLabel"];

    /* ── TWO independent builds: checkpoints (mileage) vs cost (every refuel) ── */
    $odometerWarnings = [];
    // $checkpoints = buildCheckpoints($refuels, $odometerWarnings);
        $isEv = ($energyUnit === 'kwh');
    $checkpoints = $isEv
        ? buildEvCheckpoints($refuels, $batteryKwh, $odometerWarnings)
        : buildCheckpoints($refuels, $odometerWarnings);
    $costPoints  = buildCostPoints($refuels);

    $lastValidOdo = null;
    for ($i = count($refuels) - 1; $i >= 0; $i--) {
        if ($refuels[$i]['odometerKm'] !== null) {
            $lastValidOdo = $refuels[$i]['odometerKm'];
            break;
        }
    }

    /* ── MILEAGE WINDOW (checkpoints only) ── */
    $window              = array_slice($checkpoints, -5);
    $checkpointCount     = count($window);
    $refuelCountInWindow = array_sum(array_column($window, 'refuelCount'));

    $avgMileage    = null;
    $latestMileage = null;

    if ($checkpointCount > 0) {
        $cleanWindow = array_values(array_filter($window, fn($cp) => empty($cp['flagged'])));
        $avgSource   = !empty($cleanWindow) ? $cleanWindow : $window;

        $sumKmpl = 0.0;
        foreach ($avgSource as $cp) { $sumKmpl += $cp['kmpl']; }
        $avgMileage    = round($sumKmpl / count($avgSource), 1);
        $latestMileage = $window[$checkpointCount - 1]['kmpl'];
    }

    $mileageConfidence = 'low';
    if ($checkpointCount >= 5)     $mileageConfidence = 'high';
    elseif ($checkpointCount >= 2) $mileageConfidence = 'medium';

    $mileageAnomaly = isEfficiencyAnomalous($avgMileage, $energyUnit, $vehicleType, $category);

    $mileageTrendPct = null;
    if (count($checkpoints) >= 10) {
        $prev5   = array_slice($checkpoints, -10, 5);
        $cur5    = array_slice($checkpoints, -5);
        $prevAvg = array_sum(array_column($prev5, 'kmpl')) / 5;
        $curAvg  = array_sum(array_column($cur5,  'kmpl')) / 5;
        if ($prevAvg > 0) {
            $mileageTrendPct = round((($curAvg - $prevAvg) / $prevAvg) * 100);
        }
    }

    // Checkpoint window's own distance/litres — used ONLY in mileageExplain
    // text, kept separate from the cost window's numbers below.
    $checkpointWindowDistance = array_sum(array_column($window, 'dist'));
    $checkpointWindowLiters   = array_sum(array_column($window, 'liters'));

    $checkpointWindowCost     = array_sum(array_column($window, 'fuelCost'));

    // for the milage reality check 

    /* =========================================================
   EFFICIENCY LOSS / MONEY IMPACT
   ---------------------------------------------------------
   Uses ONLY the verified mileage checkpoint window.

   claimedMileage = manufacturer's claimed efficiency
   avgMileage     = Revlo's measured real-world efficiency

   Fuel price is NOT hardcoded.
   Effective price = actual fuel cost / actual litres
   for the same mileage window.

   This keeps the efficiency and financial insight tied
   to the same real-world data.
   ========================================================= */

// $claimedMileage = null;

/*
 * calculateMetrics() currently does not receive claimed
 * mileage as an argument, so we will add that separately
 * in the next step.
 *
 * For now this block intentionally stays inactive until
 * claimed mileage is passed into calculateMetrics().
 */

$mileageLossPct          = null;
$effectiveFuelPrice      = null;
$claimedCostPerKm        = null;
$actualCostPerKm         = null;
$extraCostPerKm          = null;
$extraCostPer100Km       = null;

    /* ── COST WINDOW (every refuel, independent of mileage) ── */
    $costWindow      = array_slice($costPoints, -5);
    $costWindowCount = count($costWindow);

    $windowDistance = array_sum(array_column($costWindow, 'dist'));
    $windowFuelCost = array_sum(array_column($costWindow, 'fuelCost'));
    $windowLiters   = array_sum(array_column($costWindow, 'liters'));

    $fuelCostKm = ($windowDistance > 0)
        ? round($windowFuelCost / $windowDistance, 2)
        : null;

        // for the milage reality check

        /* ── EFFECTIVE FUEL PRICE ──
   Uses actual fuel spend divided by actual litres.
   This is a weighted effective price, so larger refuels
   naturally have more influence than smaller refuels.
*/
$effectiveFuelPrice = ($windowLiters > 0)
    ? round($windowFuelCost / $windowLiters, 2)
    : null;





    $windowStart    = null;
    $windowEnd      = null;
    $windowOdoStart = null;
    $windowOdoEnd   = null;

    if ($costWindowCount > 0) {
        $windowStart    = new DateTime($costWindow[0]['anchorDate']);
        $windowEnd      = new DateTime($costWindow[$costWindowCount - 1]['date']);
        $windowOdoEnd   = $costWindow[$costWindowCount - 1]['odometerKm'] ?? null;
        $windowOdoStart = ($windowOdoEnd !== null) ? $windowOdoEnd - $windowDistance : null;
    }

    $windowServiceCost = 0.0;
    if ($windowStart && $windowEnd) {
        foreach ($services as $s) {
            $matched = false;
            if ($s['odometerKm'] !== null && $windowOdoStart !== null && $windowOdoEnd !== null) {
                if ($s['odometerKm'] >= $windowOdoStart && $s['odometerKm'] <= $windowOdoEnd) {
                    $matched = true;
                }
            } else {
                $d = new DateTime($s['serviceDate']);
                if ($d >= $windowStart && $d <= $windowEnd) {
                    $matched = true;
                }
            }
            if ($matched) {
                $windowServiceCost += (float)$s['serviceCost'];
            }
        }
    }
    $hasServiceInWindow = $windowServiceCost > 0;



    

    


    


// Insurance cost allocated only for days covered by the policy
$calculateInsuranceForPeriod = function (
    ?DateTime $periodStart,
    ?DateTime $periodEnd
) use (
    $insuranceCostYearly,
    $insuranceValidTill,
    $insurancePolicyStartDate,
    $insuranceType
): float {

    if ($insuranceCostYearly <= 0) {
        return 0.0;
    }

    // PAYD currently uses the actual policy premium.
    // Its kilometre/slab logic will be handled separately.
    if ($insuranceType === 'payd') {
        // Continue using the actual premium allocation for now.
    }

    $policyStart = $insurancePolicyStartDate
        ? new DateTime($insurancePolicyStartDate)
        : null;

    $policyEnd = $insuranceValidTill
        ? new DateTime($insuranceValidTill)
        : null;

    if (!$periodStart || !$periodEnd) {
        return 0.0;
    }

    if (!$policyStart || !$policyEnd) {
        $days = max(1, $periodEnd->diff($periodStart)->days);

        return round(
            ($insuranceCostYearly / 365) * $days,
            2
        );
    }

    $coveredStart = $periodStart > $policyStart
        ? clone $periodStart
        : clone $policyStart;

    $coveredEnd = $periodEnd < $policyEnd
        ? clone $periodEnd
        : clone $policyEnd;

    if ($coveredStart >= $coveredEnd) {
        return 0.0;
    }

    $coveredDays = max(
        1,
        $coveredEnd->diff($coveredStart)->days
    );

    $policyDays = max(
        1,
        $policyEnd->diff($policyStart)->days
    );

    return round(
        ($insuranceCostYearly / $policyDays) * $coveredDays,
        2
    );
};

$windowInsuranceCost = 0.0;
$windowDaysSpan      = 0;

if ($windowStart && $windowEnd && $hasInsuranceOnFile) {
    $windowDaysSpan = max(
        1,
        $windowEnd->diff($windowStart)->days
    );

    $windowInsuranceCost = $calculateInsuranceForPeriod(
        $windowStart,
        $windowEnd
    );
}


// ... everything below remains unchanged for now

    $trueCostTotal = $windowFuelCost + $windowServiceCost + $windowInsuranceCost;
    $trueCostKm    = ($windowDistance > 0)
        ? round($trueCostTotal / $windowDistance, 2)
        : null;

    $trueCostIncludes = ['fuel'];
    if ($hasServiceInWindow) $trueCostIncludes[] = 'service';
    if ($hasInsuranceOnFile) $trueCostIncludes[] = 'insurance';

    $trueCostMissing = [];
    if (!$hasServiceInWindow) $trueCostMissing[] = 'service';
    if (!$hasInsuranceOnFile) $trueCostMissing[] = 'insurance';

    /* ── MILEAGE explain text — driven by the CHECKPOINT window ── */
    if ($checkpointCount > 0) {
        $cpDistFmt   = number_format($checkpointWindowDistance, $checkpointWindowDistance == round($checkpointWindowDistance) ? 0 : 1);
        $cpUnitsFmt  = number_format($checkpointWindowLiters, 2);
        // $readingWord = $checkpointCount === 1 ? 'full-tank fill' : 'full-tank fills';

                $readingWord = $isEv
            ? ($checkpointCount === 1 ? 'charge interval' : 'charge intervals')
            : ($checkpointCount === 1 ? 'full-tank fill' : 'full-tank fills');

        $mileageExplain = "{$cpDistFmt} km ÷ {$cpUnitsFmt} {$unitWord}, across your last {$checkpointCount} {$readingWord}.";
    } else {
        // $mileageExplain = "Log a full-tank fill with an odometer reading to see this.";
                $mileageExplain = $isEv
            ? "Log charges with battery % before and after, plus the odometer, to see this."
            : "Log a full-tank fill with an odometer reading to see this.";
    }

    /* ── COST explain text — driven by the COST window ── */
    if ($costWindowCount > 0) {
        $distFmt = number_format($windowDistance, $windowDistance == round($windowDistance) ? 0 : 1);
        $costFmt = number_format($windowFuelCost, 0);

        $fuelCostExplain = "₹{$costFmt} ÷ {$distFmt} km, across your last {$costWindowCount} odometer " . ($costWindowCount === 1 ? 'reading' : 'readings') . ".";

        $parts = ["₹{$costFmt} " . strtolower($labels['energyCostLabel'])];
        if ($hasServiceInWindow) {
            $parts[] = "₹" . number_format($windowServiceCost, 0) . " service";
        }
        if ($hasInsuranceOnFile) {
            $parts[] = "₹" . number_format($windowInsuranceCost, 0) . " insurance (₹" . number_format($insuranceCostYearly, 0) . "/yr ÷ 365 × {$windowDaysSpan} days)";
        }
        $totalFmt        = number_format($trueCostTotal, 0);
        $trueCostExplain = implode(' + ', $parts) . " = ₹{$totalFmt} ÷ {$distFmt} km.";

        $trueCostNudge = !empty($trueCostMissing)
            ? "Add your " . implode(' and ', array_map(fn($m) => $m === 'service' ? 'service cost' : 'insurance cost', $trueCostMissing)) . " to get a more accurate number."
            : null;
    } else {
        $fuelCostExplain = "Log a refuel with an odometer reading to see this.";
        $trueCostExplain = "Log a refuel with an odometer reading to see this.";
        $trueCostNudge   = null;
    }

    $now          = new DateTime('now');
    $startOfMonth = new DateTime($now->format('Y-m-01'));
    $startOfLast  = (clone $startOfMonth)->modify('-1 month');
    $endOfLast    = (clone $startOfMonth)->modify('-1 day')->setTime(23, 59, 59);

    $thisMonthRefuels = array_values(array_filter($refuels, fn($r) => new DateTime($r['createdAt']) >= $startOfMonth));
    $lastMonthRefuels = array_values(array_filter($refuels, function ($r) use ($startOfLast, $endOfLast) {
        $d = new DateTime($r['createdAt']);
        return $d >= $startOfLast && $d <= $endOfLast;
    }));

    $thisMonthServices = array_values(array_filter($services, fn($s) => new DateTime($s['serviceDate']) >= $startOfMonth));
    $lastMonthServices = array_values(array_filter($services, function ($s) use ($startOfLast, $endOfLast) {
        $d = new DateTime($s['serviceDate']);
        return $d >= $startOfLast && $d <= $endOfLast;
    }));

    $thisMonthFuel    = sumByKey($thisMonthRefuels,  'fuelCost');
    $lastMonthFuel    = sumByKey($lastMonthRefuels,  'fuelCost');
    $thisMonthService = sumByKey($thisMonthServices, 'serviceCost');
    $lastMonthService = sumByKey($lastMonthServices, 'serviceCost');
    $thisMonthLiters  = sumByKey($thisMonthRefuels,  'fuelLiters');

    $daysElapsedThisMonth = (int)$now->format('j');
    $daysInLastMonth      = (int)$startOfLast->format('t');



    $calculatePucForPeriod = function (
    ?DateTime $periodStart,
    ?DateTime $periodEnd
) use (
    $pucCost,
    $pucIssueDate,
    $pollutionExpiry
): float {

    if ($pucCost === null || $pucCost <= 0) {
        return 0.0;
    }

    if (empty($pucIssueDate) || empty($pollutionExpiry)) {
        return 0.0;
    }

    if (!$periodStart || !$periodEnd) {
        return 0.0;
    }

    $pucStart = new DateTime($pucIssueDate);
    $pucEnd   = new DateTime($pollutionExpiry);

    if ($pucEnd <= $pucStart) {
        return 0.0;
    }

    $coveredStart = $periodStart > $pucStart
        ? clone $periodStart
        : clone $pucStart;

    $coveredEnd = $periodEnd < $pucEnd
        ? clone $periodEnd
        : clone $pucEnd;

    if ($coveredStart >= $coveredEnd) {
        return 0.0;
    }

    $validityDays = max(
        1,
        $pucEnd->diff($pucStart)->days
    );

    $coveredDays = max(
        1,
        $coveredEnd->diff($coveredStart)->days
    );

    return round(
        ($pucCost / $validityDays) * $coveredDays,
        2
    );
};

$thisMonthPuc = $calculatePucForPeriod(
    $startOfMonth,
    $now
);

$lastMonthPuc = $calculatePucForPeriod(
    $startOfLast,
    $startOfMonth
);

    
    $thisMonthInsurance = $hasInsuranceOnFile
    ? $calculateInsuranceForPeriod(
        $startOfMonth,
        $now
    )
    : 0.0;


    $thisMonthEmi = ($isFinanced && $emiAmount > 0 && $emiMonthsRemaining > 0)
    ? $emiAmount
    : 0.0;

$lastMonthEmi = ($isFinanced && $emiAmount > 0 && $emiMonthsRemaining > 0)
    ? $emiAmount
    : 0.0;


    $roadTaxMonthly = 0.0;

if ($roadTax > 0 && !empty($roadTaxType)) {
    switch (strtolower(trim($roadTaxType))) {
        case 'monthly':
            $roadTaxMonthly = $roadTax;
            break;

        case 'quarterly':
            $roadTaxMonthly = $roadTax / 3;
            break;

        case 'half_yearly':
        case 'half-yearly':
            $roadTaxMonthly = $roadTax / 6;
            break;

        case 'yearly':
        case 'annual':
            $roadTaxMonthly = $roadTax / 12;
            break;

        case 'lifetime':
        case 'one_time':
        case 'one-time':
        default:
            $roadTaxMonthly = 0.0;
            break;
    }
}

$roadTaxMonthly = round($roadTaxMonthly, 2);

$thisMonthRoadTax = $roadTaxMonthly;
$lastMonthRoadTax = $roadTaxMonthly;



$lastMonthInsurance = $hasInsuranceOnFile
    ? $calculateInsuranceForPeriod(
        $startOfLast,
        $startOfMonth
    )
    : 0.0;


    $thisMonthTotal =
    $thisMonthFuel
    + $thisMonthService
    + $thisMonthInsurance
    + $thisMonthEmi
    + $thisMonthRoadTax
    + $thisMonthPuc;

$lastMonthTotal =
    $lastMonthFuel
    + $lastMonthService
    + $lastMonthInsurance
    + $lastMonthEmi
    + $lastMonthRoadTax
    + $lastMonthPuc;

    // $thisMonthTotal = $thisMonthFuel + $thisMonthService;
    // $lastMonthTotal = $lastMonthFuel + $lastMonthService;

    $allOdoAsc = array_values(array_filter($refuels, fn($r) => $r['odometerKm'] !== null));

    $priorAnchor = null;
    foreach ($allOdoAsc as $r) {
        if (new DateTime($r['createdAt']) < $startOfMonth) {
            $priorAnchor = $r;
        }
    }

    $thisMonthOdo      = array_values(array_filter($thisMonthRefuels, fn($r) => $r['odometerKm'] !== null));
    $latestThisMonth   = count($thisMonthOdo) > 0 ? $thisMonthOdo[count($thisMonthOdo) - 1] : null;

    $distanceThisMonth = null;
    if ($priorAnchor !== null && $latestThisMonth !== null) {
        $distanceThisMonth = $latestThisMonth['odometerKm'] - $priorAnchor['odometerKm'];
    } elseif ($priorAnchor === null && count($thisMonthOdo) >= 2) {
        $first             = $thisMonthOdo[0];
        $distanceThisMonth = $latestThisMonth['odometerKm'] - $first['odometerKm'];
    }

    if ($distanceThisMonth !== null && $distanceThisMonth < 0) {
        $distanceThisMonth = null;
    }

    $effectiveFuelCostPerKm = null;
    $effectiveFuelCostBasis = null;

    if ($fuelCostKm !== null) {
        $effectiveFuelCostPerKm = $fuelCostKm;
        $effectiveFuelCostBasis = 'window';
    } elseif ($distanceThisMonth !== null && $distanceThisMonth > 0 && $thisMonthFuel > 0) {
        $effectiveFuelCostPerKm = round($thisMonthFuel / $distanceThisMonth, 2);
        $effectiveFuelCostBasis = 'monthly';
    }

    $effectiveUnitPrice = null;
    if ($effectiveFuelCostPerKm !== null && $avgMileage !== null && $avgMileage > 0) {
        $effectiveUnitPrice = round($effectiveFuelCostPerKm * $avgMileage, 2);
    } elseif ($thisMonthLiters > 0 && $thisMonthFuel > 0) {
        $effectiveUnitPrice = round($thisMonthFuel / $thisMonthLiters, 2);
        if ($effectiveFuelCostBasis === null) {
            $effectiveFuelCostBasis = 'monthly';
        }
    }

    if ($effectiveFuelCostBasis === 'window') {
        $effectiveFuelCostExplain = $fuelCostExplain;
    } elseif ($effectiveFuelCostBasis === 'monthly' && $distanceThisMonth > 0) {
        $effectiveFuelCostExplain = "₹" . number_format($thisMonthFuel, 0) . " spent this month ÷ " . number_format($distanceThisMonth, 0) . " km driven this month — a rough rate until you log a few more fill-ups with odometer readings.";
    } else {
        $effectiveFuelCostExplain = "Log a refuel with an odometer reading to see this.";
    }

    $profitMathBreakdown = null;
    if ($effectiveFuelCostPerKm !== null && $distanceThisMonth !== null) {
        $profitMathBreakdown = sprintf(
            "Net = Earnings (Rate × %s km) - Fuel (₹%s/km × %s km) - Service (₹%s) - Insurance (₹%s)",
            number_format($distanceThisMonth, 0),
            $effectiveFuelCostPerKm,
            number_format($distanceThisMonth, 0),
            number_format($thisMonthService, 0),
            number_format($thisMonthInsurance, 0)
        );
    }

    return [
        "energyUnit"          => $energyUnit,
        "efficiencyLabel"     => $labels["efficiencyLabel"],
        "efficiencyUnitLabel" => $labels["efficiencyUnitLabel"],
        "energyCostLabel"     => $labels["energyCostLabel"],
        "quantityUnitLabel"   => $labels["quantityUnitLabel"],

        "avgMileage"          => $avgMileage,
        "latestMileage"       => $latestMileage,
        "mileagePoints"       => $checkpoints,
        "mileageTrendPct"     => $mileageTrendPct,
        "mileageConfidence"   => $mileageConfidence,
        "mileageAnomaly"      => $mileageAnomaly,
        "checkpointCount"     => $checkpointCount,
        "refuelCountInWindow" => $refuelCountInWindow,

   // for the tr1 
         "checkpointWindowDistance" => $checkpointWindowDistance > 0 ? round($checkpointWindowDistance, 1) : null,
        "checkpointWindowLiters"   => $checkpointWindowLiters   > 0 ? round($checkpointWindowLiters, 2)   : null,
        "checkpointWindowCost"     => $checkpointWindowCost     > 0 ? round($checkpointWindowCost, 2)     : null,

        "fuelCostKm"          => $fuelCostKm,
        // for the mrc effective fuel price
        // "effectiveFuelPrice"  => $effectiveFuelPrice,
        "trueCostKm"          => $trueCostKm,
        "costWindowCount"     => $costWindowCount,

        "hasServiceInWindow"  => $hasServiceInWindow,
        "hasInsuranceOnFile"  => $hasInsuranceOnFile,
        "trueCostIncludes"    => $trueCostIncludes,
        "trueCostMissing"     => $trueCostMissing,
        "trueCostNudge"       => $trueCostNudge,

        "windowDistance"      => $windowDistance > 0 ? round($windowDistance, 1) : null,
        "windowLiters"        => $windowLiters   > 0 ? round($windowLiters, 2)   : null,
        "windowServiceCost"   => round($windowServiceCost, 2),
        "windowInsuranceCost" => round($windowInsuranceCost, 2),

        "mileageExplain"      => $mileageExplain,
        "fuelCostExplain"     => $fuelCostExplain,
        "trueCostExplain"     => $trueCostExplain,

        "distanceThisMonth"   => $distanceThisMonth,
        "thisMonthFuel"       => round($thisMonthFuel, 2),
        "lastMonthFuel"       => round($lastMonthFuel, 2),
        "thisMonthService"    => round($thisMonthService, 2),
        "lastMonthService"    => round($lastMonthService, 2),
        "thisMonthInsurance"  => round($thisMonthInsurance, 2),

        "thisMonthEmi"        => round($thisMonthEmi, 2),
"lastMonthEmi"        => round($lastMonthEmi, 2),

"thisMonthRoadTax"    => round($thisMonthRoadTax, 2),
"lastMonthRoadTax"    => round($lastMonthRoadTax, 2),

"thisMonthPuc"        => round($thisMonthPuc, 2),
"lastMonthPuc"        => round($lastMonthPuc, 2),





        "lastMonthInsurance"  => round($lastMonthInsurance, 2),
        "thisMonthTotal"      => round($thisMonthTotal, 2),
        "lastMonthTotal"      => round($lastMonthTotal, 2),
        "thisMonthLiters"     => round($thisMonthLiters, 2),
        "daysElapsedThisMonth" => $daysElapsedThisMonth,

        "effectiveFuelCostPerKm"   => $effectiveFuelCostPerKm,
        "effectiveFuelCostBasis"   => $effectiveFuelCostBasis,
        "effectiveUnitPrice"       => $effectiveUnitPrice,
        "effectiveFuelCostExplain" => $effectiveFuelCostExplain,
        "profitMathBreakdown"      => $profitMathBreakdown,

        "odometerWarnings"    => $odometerWarnings,
        "lastValidOdo"        => $lastValidOdo,
    ];
}




// for the tr2 
function calculateEfficiencyInsight(
    ?float $avgMileage,
    ?float $companyMileage,
    ?float $checkpointWindowDistance,
    ?float $checkpointWindowLiters,
    ?float $checkpointWindowCost,
    string $mileageConfidence
): ?array {
    if ($avgMileage === null || $companyMileage === null || $companyMileage <= 0) return null;
    if ($mileageConfidence === 'low') return null;

    $score = min(round(($avgMileage / $companyMileage) * 100), 100);
    $isBeating = $avgMileage >= $companyMileage;

    $lossUnits = null; $lossCost = null; $lossPct = null;
    $beatingPct = null;

    if (!$isBeating && $checkpointWindowDistance !== null && $checkpointWindowDistance > 0
        && $checkpointWindowLiters !== null && $checkpointWindowLiters > 0
        && $checkpointWindowCost !== null) {

        $avgUnitPrice = $checkpointWindowCost / $checkpointWindowLiters;
        $claimedUnits = $checkpointWindowDistance / $companyMileage;
        $lossUnits = round($checkpointWindowLiters - $claimedUnits, 2);
        $lossCost  = round($lossUnits * $avgUnitPrice);
        $lossPct   = round((($companyMileage - $avgMileage) / $companyMileage) * 100, 1);
    }

    if ($isBeating && $companyMileage > 0) {
        $beatingPct = round((($avgMileage - $companyMileage) / $companyMileage) * 100, 1);
    }

    return [
        "score"             => $score,
        "isBeating"         => $isBeating,
        "companyMileage"    => $companyMileage,
        "mileageConfidence" => $mileageConfidence,
        "rupeeLoss"         => $lossCost,
        "beatingPercent"    => $beatingPct,
        "lossUnits"         => $lossUnits,
        "lossCost"          => $lossCost,
        "lossPct"           => $lossPct,
    ];
}
// for the monthly trend 
/* ═══════════════════════════════════════════════════════════
   MONTHLY TREND — added for the Pulse™ "Monthly Spend" chart.

   Everything here is NEW and self-contained. Nothing inside
   calculateMetrics() calls it, so it cannot affect existing
   numbers.

   RULES
   • This month and last month take their values straight from
     $metrics (the same numbers the This Month / Last Month cards
     show), so those two bars always match the cards exactly.
   • Older months are calculated here: fuel + service from real
     records grouped by month; insurance / PUC / road tax use the
     same proration rules as calculateMetrics(); EMI uses
     loan_start_date + loan_tenure_months.
   • Month periods run from the 1st (00:00) to the 1st of the NEXT
     month (00:00), so a 30-day month counts 30 days.
   ═══════════════════════════════════════════════════════════ */

function trendInsuranceForPeriod(
    float $yearly,
    ?string $validTill,
    ?string $policyStartDate,
    DateTime $periodStart,
    DateTime $periodEnd
): float {
    if ($yearly <= 0) return 0.0;

    $policyStart = $policyStartDate ? new DateTime($policyStartDate) : null;
    $policyEnd   = $validTill       ? new DateTime($validTill)       : null;

    if (!$policyStart || !$policyEnd) {
        $days = max(1, $periodEnd->diff($periodStart)->days);
        return round(($yearly / 365) * $days, 2);
    }

    $coveredStart = $periodStart > $policyStart ? clone $periodStart : clone $policyStart;
    $coveredEnd   = $periodEnd   < $policyEnd   ? clone $periodEnd   : clone $policyEnd;

    if ($coveredStart >= $coveredEnd) return 0.0;

    $coveredDays = max(1, $coveredEnd->diff($coveredStart)->days);
    $policyDays  = max(1, $policyEnd->diff($policyStart)->days);

    return round(($yearly / $policyDays) * $coveredDays, 2);
}

function trendPucForPeriod(
    ?float $pucCost,
    ?string $issueDate,
    ?string $expiryDate,
    DateTime $periodStart,
    DateTime $periodEnd
): float {
    if ($pucCost === null || $pucCost <= 0) return 0.0;
    if (empty($issueDate) || empty($expiryDate)) return 0.0;

    $pucStart = new DateTime($issueDate);
    $pucEnd   = new DateTime($expiryDate);
    if ($pucEnd <= $pucStart) return 0.0;

    $coveredStart = $periodStart > $pucStart ? clone $periodStart : clone $pucStart;
    $coveredEnd   = $periodEnd   < $pucEnd   ? clone $periodEnd   : clone $pucEnd;

    if ($coveredStart >= $coveredEnd) return 0.0;

    $validityDays = max(1, $pucEnd->diff($pucStart)->days);
    $coveredDays  = max(1, $coveredEnd->diff($coveredStart)->days);

    return round(($pucCost / $validityDays) * $coveredDays, 2);
}

function trendRoadTaxMonthly(float $roadTax, ?string $roadTaxType): float {
    if ($roadTax <= 0 || empty($roadTaxType)) return 0.0;

    switch (strtolower(trim($roadTaxType))) {
        case 'monthly':
            $m = $roadTax; break;
        case 'quarterly':
            $m = $roadTax / 3; break;
        case 'half_yearly':
        case 'half-yearly':
            $m = $roadTax / 6; break;
        case 'yearly':
        case 'annual':
            $m = $roadTax / 12; break;
        default:
            $m = 0.0; // one_time / lifetime
    }
    return round($m, 2);
}

/* EMI for an OLDER month: counts only if the month falls inside
   [loan start month, loan start month + tenure months). */
function trendEmiForMonth(
    bool $isFinanced,
    float $emiAmount,
    ?string $loanStartDate,
    ?int $tenureMonths,
    DateTime $monthStart
): float {
    if (!$isFinanced || $emiAmount <= 0) return 0.0;
    if (empty($loanStartDate) || $tenureMonths === null || $tenureMonths <= 0) return 0.0;

    $loanFirst = new DateTime((new DateTime($loanStartDate))->format('Y-m-01'));
    $loanEnd   = (clone $loanFirst)->modify('+' . (int)$tenureMonths . ' months');

    return ($monthStart >= $loanFirst && $monthStart < $loanEnd) ? $emiAmount : 0.0;
}

function buildMonthlyTrend($conn, int $userId, int $vehicleId, array $vehicle, array $metrics): array {
    $maxMonths = 60;

    /* ── fuel per month (all refuels, no LIMIT) ── */
    $fuelByMonth = [];
    $fStmt = $conn->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
               COALESCE(SUM(fuel_cost), 0)   AS fuel_cost,
               COALESCE(SUM(fuel_liters), 0) AS liters,
               COUNT(*)                      AS refuel_count
        FROM refuels
        WHERE vehicle_id = ? AND user_id = ?
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY ym ASC
    ");
    $fStmt->bind_param("ii", $vehicleId, $userId);
    $fStmt->execute();
    $fRes = $fStmt->get_result();
    while ($row = $fRes->fetch_assoc()) {
        $fuelByMonth[$row['ym']] = [
            "fuel_cost"    => (float)$row['fuel_cost'],
            "liters"       => (float)$row['liters'],
            "refuel_count" => (int)$row['refuel_count']
        ];
    }

    /* ── service per month (all services, no LIMIT) ── */
    $serviceByMonth = [];
    $sStmt = $conn->prepare("
        SELECT DATE_FORMAT(service_date, '%Y-%m') AS ym,
               COALESCE(SUM(service_cost), 0) AS service_cost
        FROM services
        WHERE vehicle_id = ? AND user_id = ?
        GROUP BY DATE_FORMAT(service_date, '%Y-%m')
        ORDER BY ym ASC
    ");
    $sStmt->bind_param("ii", $vehicleId, $userId);
    $sStmt->execute();
    $sRes = $sStmt->get_result();
    while ($row = $sRes->fetch_assoc()) {
        $serviceByMonth[$row['ym']] = (float)$row['service_cost'];
    }

    $now        = new DateTime('now');
    $currentKey = $now->format('Y-m');
    $lastKey    = (new DateTime($now->format('Y-m-01')))->modify('-1 month')->format('Y-m');

    $keys = array_merge(array_keys($fuelByMonth), array_keys($serviceByMonth));
    if (empty($keys)) {
        return ["months" => [], "currentMonth" => $currentKey];
    }
    sort($keys);
    $firstKey = (string)$keys[0];

    $endCursor     = new DateTime($now->format('Y-m-01'));
    $startCursor   = new DateTime(($firstKey <= $currentKey ? $firstKey : $currentKey) . '-01');
    $earliestAllow = (clone $endCursor)->modify('-' . ($maxMonths - 1) . ' months');
    if ($startCursor < $earliestAllow) $startCursor = $earliestAllow;

    /* ── inputs for older-month math ── */
    $insuranceYearly = (float)($vehicle['insurance_cost'] ?? 0);
    $insuranceTill   = $vehicle['insurance_valid_till'] ?? null;
    $insuranceStart  = $vehicle['insurance_policy_start_date'] ?? null;
    $hasInsurance    = $insuranceYearly > 0 && !empty($insuranceTill);

    $pucCost   = isset($vehicle['puc_cost']) ? (float)$vehicle['puc_cost'] : null;
    $pucIssue  = $vehicle['puc_issue_date'] ?? null;
    $pucExpiry = $vehicle['pollution_expiry'] ?? null;

    $roadTaxMonthly = trendRoadTaxMonthly(
        (float)($vehicle['road_tax'] ?? 0),
        $vehicle['road_tax_type'] ?? null
    );

    $isFinanced   = !empty($vehicle['is_financed']);
    $emiAmount    = (float)($vehicle['emi_amount'] ?? 0);
    $loanStart    = $vehicle['loan_start_date'] ?? null;
    $loanTenure   = isset($vehicle['loan_tenure_months']) ? (int)$vehicle['loan_tenure_months'] : null;

    /* ── build one row per month, first logged month → current month ── */
    $months = [];
    $cursor = clone $startCursor;

    while ($cursor <= $endCursor) {
        $key       = $cursor->format('Y-m');
        $monthStart = clone $cursor;
        $monthEnd   = (clone $cursor)->modify('+1 month');
        $isCurrent  = ($key === $currentKey);
        $isLast     = ($key === $lastKey);

        $groupedFuel = $fuelByMonth[$key]['fuel_cost']    ?? 0.0;
        $liters      = $fuelByMonth[$key]['liters']       ?? 0.0;
        $refuelCount = $fuelByMonth[$key]['refuel_count'] ?? 0;

        if ($isCurrent || $isLast) {
            // Same numbers the This Month / Last Month cards show.
            $p         = $isCurrent ? 'thisMonth' : 'lastMonth';
            $fuel      = (float)($metrics[$p . 'Fuel']      ?? 0);
            $service   = (float)($metrics[$p . 'Service']   ?? 0);
            $insurance = (float)($metrics[$p . 'Insurance'] ?? 0);
            $emi       = (float)($metrics[$p . 'Emi']       ?? 0);
            $roadTax   = (float)($metrics[$p . 'RoadTax']   ?? 0);
            $puc       = (float)($metrics[$p . 'Puc']       ?? 0);
            $total     = (float)($metrics[$p . 'Total']     ?? 0);
        } else {
            $fuel      = $groupedFuel;
            $service   = $serviceByMonth[$key] ?? 0.0;
            $insurance = $hasInsurance
                ? trendInsuranceForPeriod($insuranceYearly, $insuranceTill, $insuranceStart, $monthStart, $monthEnd)
                : 0.0;
            $emi       = trendEmiForMonth($isFinanced, $emiAmount, $loanStart, $loanTenure, $monthStart);
            $roadTax   = $roadTaxMonthly;
            $puc       = trendPucForPeriod($pucCost, $pucIssue, $pucExpiry, $monthStart, $monthEnd);
            $total     = $fuel + $service + $insurance + $emi + $roadTax + $puc;
        }

        $months[] = [
            "month"     => $key,
            "fuel"      => round($fuel, 2),
            "service"   => round($service, 2),
            "insurance" => round($insurance, 2),
            "emi"       => round($emi, 2),
            "roadTax"   => round($roadTax, 2),
            "puc"       => round($puc, 2),
            "total"     => round($total, 2),
            "liters"    => round($liters, 2),
            "refuels"   => (int)$refuelCount,
            "avgPrice"  => $liters > 0 ? round($groupedFuel / $liters, 2) : null,
            "isCurrent" => $isCurrent
        ];

        $cursor->modify('+1 month');
    }

    return [
        "months"       => $months,
        "currentMonth" => $currentKey
    ];
}

// /* ═══════════════════════════════════════════════════════════
//    buildEvSegments()
//    EV efficiency from battery %, between CONSECUTIVE charges.
//    $chargesAsc: oldest → newest, each with keys:
//      odometerKm, batteryStartPct, batteryEndPct (any may be null)
//    A gap only counts when the previous charge has odometer + end %
//    and the next has odometer + start %. A charge missing data breaks
//    the chain, because the energy it added is then unknown.
//    ═══════════════════════════════════════════════════════════ */
// function buildEvSegments(array $chargesAsc, float $batteryKwh, int $window = 5): array
// {
//     $minUsedPct = 5;   // ignore tiny gaps: whole-number % makes them noisy
//     $segments   = [];
//     $prev       = null;

//     foreach ($chargesAsc as $c) {
//         $odo   = $c['odometerKm']      ?? null;
//         $start = $c['batteryStartPct'] ?? null;
//         $end   = $c['batteryEndPct']   ?? null;

//         if ($prev !== null && $odo !== null && $start !== null) {
//             $dist    = $odo - $prev['odo'];
//             $usedPct = $prev['end'] - $start;

//             if ($dist > 0 && $usedPct >= $minUsedPct) {
//                 $kwhUsed = ($usedPct / 100) * $batteryKwh;
//                 $segments[] = [
//                     'dist'     => $dist,
//                     'kwhUsed'  => $kwhUsed,
//                     'kmPerKwh' => round($dist / $kwhUsed, 2),
//                 ];
//             }
//         }

//         $prev = ($odo !== null && $end !== null) ? ['odo' => $odo, 'end' => $end] : null;
//     }

//     $recent = array_slice($segments, -$window);
//     $dist   = array_sum(array_column($recent, 'dist'));
//     $kwh    = array_sum(array_column($recent, 'kwhUsed'));

//     return [
//         'count'          => count($recent),
//         'distance'       => $dist,
//         'kwhUsed'        => round($kwh, 2),
//         'avgKmPerKwh'    => $kwh > 0 ? round($dist / $kwh, 2) : null,
//         'latestKmPerKwh' => $recent ? $recent[count($recent) - 1]['kmPerKwh'] : null,
//     ];
// }

/* ═══════════════════════════════════════════════════════════
   EV EFFICIENCY — from battery % between consecutive charges.

   Energy used between charge A and the next charge B =
   (A's end % − B's start %) × battery kWh. Distance = B's odometer
   − A's odometer. Gaps smaller than EV_MIN_USED_PCT are carried
   forward and merged into the next gap instead of being dropped.
   A charge missing odometer or battery %, or a battery % that is
   HIGHER than where the last charge ended (an unlogged charge in
   between), breaks the chain.

   Returns points in the SAME shape as buildCheckpoints(), so the
   rest of calculateMetrics() and the Pulse screens work unchanged:
   "liters" = kWh used, "fuelCost" = kWh used × that charge's price.
   ═══════════════════════════════════════════════════════════ */
if (!defined('EV_MIN_USED_PCT')) {
    define('EV_MIN_USED_PCT', 5);
}

function buildEvCheckpoints(array $chargesAsc, ?float $batteryKwh, array &$warnings): array
{
    $points   = [];
    $warnings = [];

    if ($batteryKwh === null || $batteryKwh <= 0) {
        return $points;
    }

    $prev         = null;
    $accDist      = 0.0;
    $accPct       = 0.0;
    $accCost      = 0.0;
    $accCount     = 0;
    $accStartDate = null;

    foreach ($chargesAsc as $c) {
        $odo   = $c['odometerKm']      ?? null;
        $start = $c['batteryStartPct'] ?? null;
        $end   = $c['batteryEndPct']   ?? null;
        $price = (float)($c['fuelPrice'] ?? 0);
        $date  = $c['createdAt'] ?? null;

        $clear = false;

        if ($prev !== null && $odo !== null && $start !== null) {
            $dist = $odo - $prev['odo'];
            $used = $prev['end'] - $start;

            if ($dist < 0) {
                $warnings[] = [
                    "refuelId" => $c['id'] ?? null,
                    "date"     => $date,
                    "odo"      => $odo,
                    "reason"   => "Odometer went backwards from " . $prev['odo'] . " km to " . $odo . " km — check for a typo.",
                    "type"     => "backwards_odo"
                ];
                $clear = true;
            } elseif ($dist == 0) {
                // Charged again at the same odometer: nothing to measure here.
            } elseif ($used < 0) {
                $clear = true;
            } else {
                if ($accCount === 0) {
                    $accStartDate = $prev['date'];
                }
                $accDist  += $dist;
                $accPct   += $used;
                $accCost  += ($used / 100) * $batteryKwh * $price;
                $accCount += 1;

                if ($accPct >= EV_MIN_USED_PCT) {
                    $kwhUsed = ($accPct / 100) * $batteryKwh;
                    $flagged = $accDist > MAX_SINGLE_FILL_KM;

                    if ($flagged) {
                        $warnings[] = [
                            "refuelId" => $c['id'] ?? null,
                            "date"     => $date,
                            "odo"      => $odo,
                            "reason"   => number_format($accDist, 0) . " km in one charge interval is unusually high — are there missing charge entries?",
                            "type"     => "large_distance"
                        ];
                    }

                    $points[] = [
                        "kmpl"        => round($accDist / $kwhUsed, 2),
                        "date"        => $date,
                        "anchorDate"  => $accStartDate,
                        "odometerKm"  => $odo,
                        "dist"        => $accDist,
                        "liters"      => round($kwhUsed, 2),
                        "fuelCost"    => round($accCost, 2),
                        "refuelCount" => $accCount,
                        "flagged"     => $flagged
                    ];
                    $clear = true;
                }
            }
        } else {
            $clear = true;
        }

        if ($clear) {
            $accDist = 0.0; $accPct = 0.0; $accCost = 0.0; $accCount = 0; $accStartDate = null;
        }

        $prev = ($odo !== null && $end !== null)
            ? ['odo' => $odo, 'end' => $end, 'date' => $date]
            : null;
    }

    return $points;
}

/* Wrapper used by get-tank-status.php and update-current-odometer.php.
   Same rule and same averaging as calculateMetrics(), so the dashboard
   card and Pulse always show the same number. */
function buildEvSegments(array $chargesAsc, float $batteryKwh, int $window = 5): array
{
    $ignored = [];
    $points  = buildEvCheckpoints($chargesAsc, $batteryKwh, $ignored);
    $recent  = array_slice($points, -$window);

    if (!$recent) {
        return ['count' => 0, 'distance' => 0.0, 'kwhUsed' => 0.0, 'avgKmPerKwh' => null, 'latestKmPerKwh' => null];
    }

    $clean  = array_values(array_filter($recent, fn($p) => empty($p['flagged'])));
    $source = !empty($clean) ? $clean : $recent;

    $sum = 0.0;
    foreach ($source as $p) { $sum += $p['kmpl']; }

    return [
        'count'          => count($recent),
        'distance'       => array_sum(array_column($recent, 'dist')),
        'kwhUsed'        => round(array_sum(array_column($recent, 'liters')), 2),
        'avgKmPerKwh'    => round($sum / count($source), 1),
        'latestKmPerKwh' => $recent[count($recent) - 1]['kmpl'],
    ];
}