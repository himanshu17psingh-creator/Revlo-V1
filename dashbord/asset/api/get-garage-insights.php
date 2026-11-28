<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/get-garage-insights.php  (v1)

   Rule-based insights for the Garage™ page. Own endpoint on
   purpose (same reasoning as get-tco.php): if a rule throws, the
   rest of Garage must still render.

   HOW IT WORKS
     1. Load one "context" for the vehicle: the vehicle row,
        uploaded document types, odometer readings, service stats.
     2. Run small independent rules. Each rule calls $add(...) or
        stays silent — adding a new insight later = adding one block.
     3. Sort by severity (critical > warning > info > success) and
        return the list. The client decides how many to show.

   SEVERITY
     critical — legally / financially urgent (expired cover)
     warning  — needs action soon (expiring, overdue, data that
                doesn't add up)
     info     — useful to know / completes your records
     success  — reassurance when nothing needs attention

   WHAT IS DELIBERATELY NOT HERE (yet)
     - PAYD insurance slab tracking (needs odometer at policy start)
     - Gig/commercial profit insights (shifts earnings)
     - Model benchmarks (vehicles has no master_vehicle link yet)
     - Dismiss / snooze per insight
   ═══════════════════════════════════════════════════════════ */

header("Content-Type: application/json; charset=utf-8");

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Kolkata');

session_start();
require_once __DIR__ . "/../../../db_connect.php";

/* ---------- HELPERS ---------- */

function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

function validDate($d) {
    return !empty($d) && $d !== '0000-00-00' && strtotime($d) !== false;
}

function daysUntil($d) {
    return (int) floor((strtotime($d) - strtotime(date('Y-m-d'))) / 86400);
}

function plural($n, $word) {
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}

/* Indian-style short money: ₹35,000 / ₹10.5 lakh / ₹1.6 crore */
function inr($n) {
    $n = (float) $n;
    if ($n >= 10000000) return '₹' . round($n / 10000000, 2) . ' crore';
    if ($n >= 100000)   return '₹' . round($n / 100000, 1) . ' lakh';
    return '₹' . number_format(round($n));
}

/* ---------- DB / AUTH ---------- */

if (!$conn) {
    jsonResponse(false, "Database connection failed");
}

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, "Unauthorized — please log in again");
}
$userId = (int) $_SESSION['user_id'];

$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
if (!$vehicleId) {
    $vehicleId = isset($_SESSION['active_vehicle_id']) ? (int) $_SESSION['active_vehicle_id'] : 0;
}
if (!$vehicleId) {
    jsonResponse(false, "No vehicle specified");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    /* ═════════════ 1. CONTEXT ═════════════ */

    /* Vehicle row — doubles as the ownership check */
    $vStmt = $conn->prepare("
        SELECT id, name, fuel_type, purchase_date, created_at,
               insurance_valid_till, insurance_cost, insurance_type, insurance_policy_start_date,
               pollution_expiry, ex_showroom_price, road_tax, road_tax_type, warranty_cost,
               last_service_date, next_service_date, image_path,
               tank_capacity, capacity_unit, company_mileage,
               is_financed, emi_amount, emi_months_remaining, down_payment,
               loan_principal, interest_rate, loan_start_date, loan_tenure_months
        FROM vehicles
        WHERE id = ? AND user_id = ?
    ");
    $vStmt->bind_param("ii", $vehicleId, $userId);
    $vStmt->execute();
    $v = $vStmt->get_result()->fetch_assoc();

    if (!$v) {
        jsonResponse(false, "Vehicle not found");
    }

    $isEV       = strtolower((string) $v['fuel_type']) === 'electric';
    $isFinanced = (int) $v['is_financed'] === 1;
    $today      = date('Y-m-d');

    $purchaseBase = validDate($v['purchase_date']) ? $v['purchase_date'] : $v['created_at'];
    $ownedDays    = (int) floor((strtotime($today) - strtotime($purchaseBase)) / 86400);

    /* Uploaded document types */
    $docTypes = [];
    $dStmt = $conn->prepare("SELECT DISTINCT doc_type FROM vehicle_documents WHERE vehicle_id = ? AND user_id = ?");
    $dStmt->bind_param("ii", $vehicleId, $userId);
    $dStmt->execute();
    $dRes = $dStmt->get_result();
    while ($row = $dRes->fetch_assoc()) {
        $docTypes[] = $row['doc_type'];
    }
    $hasDoc = function ($t) use ($docTypes) { return in_array($t, $docTypes, true); };

    /* Odometer readings (refuels + services), oldest first */
    $readings = [];
    $rStmt = $conn->prepare("
        SELECT odo, ts FROM (
            SELECT odometer_km AS odo, created_at AS ts
            FROM refuels
            WHERE vehicle_id = ? AND odometer_km IS NOT NULL AND odometer_km > 0
            UNION ALL
            SELECT odometer_km AS odo, TIMESTAMP(service_date) AS ts
            FROM services
            WHERE vehicle_id = ? AND odometer_km IS NOT NULL AND odometer_km > 0
        ) t
        ORDER BY ts ASC, odo ASC
    ");
    $rStmt->bind_param("ii", $vehicleId, $vehicleId);
    $rStmt->execute();
    $rRes = $rStmt->get_result();
    while ($row = $rRes->fetch_assoc()) {
        $readings[] = ['odo' => (int) $row['odo'], 'ts' => $row['ts']];
    }

    /* Highest odometer seen on gig shifts */
    $sStmt = $conn->prepare("
        SELECT GREATEST(COALESCE(MAX(start_odo), 0), COALESCE(MAX(end_odo), 0)) AS m
        FROM shifts WHERE vehicle_id = ?
    ");
    $sStmt->bind_param("i", $vehicleId);
    $sStmt->execute();
    $shiftMaxOdo = (int) $sStmt->get_result()->fetch_assoc()['m'];

    $latestOdo = $shiftMaxOdo;
    foreach ($readings as $r) {
        if ($r['odo'] > $latestOdo) $latestOdo = $r['odo'];
    }

    /* Driving pace (km/day) — only trusted with 2+ readings spanning
       14+ days; anything shorter gives wild projections. */
    $pace = null;
    if (count($readings) >= 2) {
        $first = $readings[0];
        $last  = $readings[count($readings) - 1];
        $spanDays = (strtotime($last['ts']) - strtotime($first['ts'])) / 86400;
        $km = $last['odo'] - $first['odo'];
        if ($spanDays >= 14 && $km > 0) {
            $pace = $km / $spanDays;
        }
    }

    /* Service stats + latest service */
    $svcStmt = $conn->prepare("
        SELECT COUNT(*) AS total,
               SUM(CASE WHEN (invoice_number IS NULL OR invoice_number = '')
                         AND (proof_path IS NULL OR proof_path = '') THEN 1 ELSE 0 END) AS no_proof,
               MAX(service_date) AS last_date
        FROM services WHERE vehicle_id = ?
    ");
    $svcStmt->bind_param("i", $vehicleId);
    $svcStmt->execute();
    $svcStats = $svcStmt->get_result()->fetch_assoc();
    $svcTotal   = (int) $svcStats['total'];
    $svcNoProof = (int) $svcStats['no_proof'];

    $lastSvc = null;
    $lsStmt = $conn->prepare("
        SELECT service_date, odometer_km, next_service_km
        FROM services WHERE vehicle_id = ?
        ORDER BY service_date DESC, id DESC LIMIT 1
    ");
    $lsStmt->bind_param("i", $vehicleId);
    $lsStmt->execute();
    $lastSvc = $lsStmt->get_result()->fetch_assoc();

    $lastServiceDate = $svcStats['last_date'] ?: null;
    if (validDate($v['last_service_date']) && ($lastServiceDate === null || $v['last_service_date'] > $lastServiceDate)) {
        $lastServiceDate = $v['last_service_date'];
    }

    /* ═════════════ 2. RULES ═════════════ */

    $insights = [];
    $seq = 0;
    $add = function ($id, $severity, $title, $message, $action = null) use (&$insights, &$seq) {
        $insights[] = [
            'id'       => $id,
            'severity' => $severity,
            'title'    => $title,
            'message'  => $message,
            'action'   => $action,
            '_seq'     => $seq++,
        ];
    };

    $editAction = ['label' => 'Update', 'href' => 'edit-vehicle.php?vehicle_id=' . $vehicleId];
    $docsAction = ['label' => 'Upload', 'modal' => 'documents'];

    /* ── Insurance ── */
    $insExpiry = validDate($v['insurance_valid_till']) ? $v['insurance_valid_till'] : null;

    if ($insExpiry === null) {
        $add('insurance_missing', 'info', 'Insurance expiry not added',
            'Add your policy expiry date so Revlo can remind you before it lapses.',
            ['label' => 'Add', 'href' => $editAction['href']]);
    } else {
        $d = daysUntil($insExpiry);
        $pretty = date('d M Y', strtotime($insExpiry));

        if ($d < 0) {
            $add('insurance_expired', 'critical', 'Insurance has expired',
                "Your policy expired on $pretty (" . plural(abs($d), 'day') . " ago). Valid third-party insurance is mandatory in India, so renew it as soon as you can.",
                $editAction);
        } elseif ($d <= 7) {
            $add('insurance_expiring', 'critical',
                $d === 0 ? 'Insurance expires today' : 'Insurance expires in ' . plural($d, 'day'),
                "Renew before $pretty to avoid a gap in cover.", $editAction);
        } elseif ($d <= 30) {
            $add('insurance_expiring', 'warning', 'Insurance expires in ' . plural($d, 'day'),
                "Renew before $pretty to avoid a gap in cover.", $editAction);
        }

        if ($v['insurance_type'] === 'third_party') {
            $add('insurance_third_party', 'info', 'You have a third-party policy',
                'It covers damage you cause to others, but not repairs to your own vehicle.');
        }
    }

    /* ── PUC (electric vehicles don't need one) ── */
    $pucExpiry = null;
    if (!$isEV) {
        $pucExpiry = validDate($v['pollution_expiry']) ? $v['pollution_expiry'] : null;

        if ($pucExpiry !== null) {
            $d = daysUntil($pucExpiry);
            $pretty = date('d M Y', strtotime($pucExpiry));

            if ($d < 0) {
                $add('puc_expired', 'critical', 'PUC certificate has expired',
                    "It expired on $pretty (" . plural(abs($d), 'day') . " ago). Driving without a valid PUC can attract a fine.",
                    $editAction);
            } elseif ($d <= 30) {
                $add('puc_expiring', 'warning',
                    $d === 0 ? 'PUC expires today' : 'PUC expires in ' . plural($d, 'day'),
                    "Renew before $pretty. It usually takes a few minutes at a PUC centre.",
                    $editAction);
            }
        } elseif ($ownedDays > 365) {
            /* New vehicles are generally exempt in the first year,
               so only nag once the vehicle is older than that. */
            $add('puc_missing', 'warning', 'PUC certificate not added',
                'Add your PUC expiry date so you get a reminder before it runs out.',
                ['label' => 'Add', 'href' => $editAction['href']]);
        }
    }

    /* ── Documents not uploaded ── */
    $missingDocs = [];
    if (!$hasDoc('rc'))      $missingDocs[] = 'RC';
    if (!$hasDoc('invoice')) $missingDocs[] = 'Purchase invoice';
    if ($insExpiry !== null && !$hasDoc('insurance')) $missingDocs[] = 'Insurance policy';
    if (!$isEV && $pucExpiry !== null && !$hasDoc('puc')) $missingDocs[] = 'PUC certificate';
    if ((float) $v['warranty_cost'] > 0 && !$hasDoc('warranty')) $missingDocs[] = 'Warranty';

    if ($missingDocs) {
        $add('documents_missing', 'info',
            plural(count($missingDocs), 'document') . ' not uploaded',
            'Missing: ' . implode(', ', $missingDocs) . '. Digital copies save time at renewals, inspections and resale.',
            $docsAction);
    }

    /* ── Service due ── */
    $dateCand = null;
    if (validDate($v['next_service_date'])) {
        $d = daysUntil($v['next_service_date']);
        $pretty = date('d M Y', strtotime($v['next_service_date']));
        if ($d < 0) {
            $dateCand = ['warning', 'Service is overdue',
                "Your next service was due on $pretty (" . plural(abs($d), 'day') . " ago)."];
        } elseif ($d <= 14) {
            $dateCand = ['info',
                $d === 0 ? 'Service is due today' : 'Service due in ' . plural($d, 'day'),
                "Your next service is scheduled for $pretty."];
        }
    }

    $kmCand = null;
    $nextKm = $lastSvc ? (int) $lastSvc['next_service_km'] : 0;
    if ($nextKm > 0 && $latestOdo > 0) {
        $rem = $nextKm - $latestOdo;
        $nextKmFmt = number_format($nextKm);
        $odoFmt    = number_format($latestOdo);

        if ($rem <= 0) {
            $kmCand = ['warning', 'Service is overdue',
                "Your last service set the next one at $nextKmFmt km, and your latest logged reading is $odoFmt km."];
        } elseif ($rem <= 500) {
            $kmCand = ['warning', 'Service due within ' . number_format($rem) . ' km',
                "Your next service is due at $nextKmFmt km; your latest logged reading is $odoFmt km."];
        } elseif ($pace !== null && ($rem / $pace) <= 45) {
            $etaDays = (int) ceil($rem / $pace);
            $kmCand = ['info', 'Service due in about ' . plural($etaDays, 'day'),
                number_format($rem) . " km to go until $nextKmFmt km. At your recent pace of about " . round($pace) . " km a day, that is roughly " . plural($etaDays, 'day') . " away."];
        }
    }

    $svcChosen = ($dateCand && $dateCand[0] === 'warning') ? $dateCand : ($kmCand ?: $dateCand);

    if ($svcChosen) {
        $add('service_due', $svcChosen[0], $svcChosen[1], $svcChosen[2]);
    } elseif ($svcTotal === 0 && $lastServiceDate === null && $ownedDays > 90) {
        $add('service_none', 'info', 'No service history yet',
            'Log your services in Care™ to track upkeep costs and get due-date reminders.');
    } elseif ($lastServiceDate !== null && !validDate($v['next_service_date']) && $nextKm <= 0) {
        $since = (int) floor((strtotime($today) - strtotime($lastServiceDate)) / 86400);
        if ($since > 180) {
            $add('service_stale', 'info', 'Last service was ' . plural($since, 'day') . ' ago',
                "Most vehicles need a service about every 6 months. Check your owner's manual for your interval.");
        }
    }

    /* ── Service records without proof ── */
    if ($svcTotal > 0 && $svcNoProof > 0) {
        $add('service_proof_missing', 'info',
            "$svcNoProof of " . plural($svcTotal, 'service record') . " " . ($svcNoProof === 1 ? 'has' : 'have') . " no invoice",
            'Attach an invoice number or proof so your service history holds up at resale and in warranty claims.');
    }

    /* ── Loan details that don't add up ── */
    $monthsRemaining = null;
    if ($isFinanced) {
        $emi  = (float) $v['emi_amount'];
        $n    = (int) $v['loan_tenure_months'];
        $rate = (float) $v['interest_rate'];
        $principal = $v['loan_principal'] !== null ? (float) $v['loan_principal'] : null;

        if (validDate($v['loan_start_date']) && $n > 0) {
            $elapsed = max(0, (int) floor((strtotime($today) - strtotime($v['loan_start_date'])) / (30.44 * 86400)));
            $monthsRemaining = max(0, $n - min($elapsed, $n));
        } elseif ($v['emi_months_remaining'] !== null) {
            $monthsRemaining = (int) $v['emi_months_remaining'];
        }

        if ($emi > 0 && $n > 0 && $rate > 0) {
            $r = $rate / 1200;
            $implied = $emi * (1 - pow(1 + $r, -$n)) / $r;

            if ($principal === null || $principal <= 0) {
                $add('loan_principal_missing', 'info', 'Loan amount not added',
                    'Add the loan amount so Revlo can work out how much interest you are paying.',
                    ['label' => 'Add', 'href' => $editAction['href']]);
            } elseif ($implied > 0 && abs($principal - $implied) / $implied > 0.15) {
                $rateTxt = rtrim(rtrim(number_format($rate, 2), '0'), '.');
                $add('loan_mismatch', 'warning', "Loan details don't add up",
                    "An EMI of " . inr($emi) . " over $n months at {$rateTxt}% interest suggests a loan of about " . inr($implied) .
                    ", but the loan amount saved is " . inr($principal) . ". Please check the loan details so interest and total-cost figures are right.",
                    $editAction);
            }
        }
    }

    /* ── Capacity unit that doesn't match the fuel type ── */
    $unit = $v['capacity_unit'] ?: 'liter';
    if ($v['tank_capacity'] !== null && (float) $v['tank_capacity'] > 0) {
        $unitWord = ['liter' => 'litres', 'kg' => 'kg', 'kwh' => 'kWh'][$unit] ?? $unit;
        $capFmt = rtrim(rtrim(number_format((float) $v['tank_capacity'], 1), '0'), '.');

        if ($isEV && $unit !== 'kwh') {
            $add('capacity_unit_ev', 'warning', 'Battery capacity looks off',
                "Battery capacity is saved as $capFmt $unitWord. For an electric vehicle it should be in kWh. Range and charging figures depend on it.",
                $editAction);
        } elseif (!$isEV && $unit === 'kwh') {
            $add('capacity_unit_fuel', 'warning', 'Tank capacity looks off',
                "Tank capacity is saved as $capFmt kWh, which is a battery unit. Fuel tank figures need litres or kg.",
                $editAction);
        }
    }

    /* ── Odometer readings that go backwards ── */
    $prevDayMax = 0; $curDayMax = 0; $curDay = null; $regression = null;
    foreach ($readings as $r) {
        $day = substr($r['ts'], 0, 10);
        if ($day !== $curDay) {
            $prevDayMax = max($prevDayMax, $curDayMax);
            $curDayMax = 0;
            $curDay = $day;
        }
        if ($regression === null && $r['odo'] < $prevDayMax) {
            $regression = ['day' => $day, 'odo' => $r['odo'], 'max' => $prevDayMax];
        }
        $curDayMax = max($curDayMax, $r['odo']);
    }
    if ($regression !== null) {
        $add('odometer_regression', 'warning', "Odometer readings don't add up",
            'A reading on ' . date('d M Y', strtotime($regression['day'])) . ' (' . number_format($regression['odo']) .
            ' km) is lower than an earlier one (' . number_format($regression['max']) .
            ' km). Mileage and service reminders use these readings, so please check the entry.');
    }

    /* ── Fixed cost per day (estimate from entered details) ── */
    $monthly = 0.0;
    $parts = [];

    if ($isFinanced && (float) $v['emi_amount'] > 0 && ($monthsRemaining === null || $monthsRemaining > 0)) {
        $monthly += (float) $v['emi_amount'];
        $parts[] = 'EMI ' . inr($v['emi_amount']);
    }

    if ((float) $v['insurance_cost'] > 0) {
        $months = 12;
        if (validDate($v['insurance_policy_start_date']) && $insExpiry !== null && $insExpiry > $v['insurance_policy_start_date']) {
            $months = max(1, (int) round((strtotime($insExpiry) - strtotime($v['insurance_policy_start_date'])) / (30.44 * 86400)));
        }
        $insMonthly = (float) $v['insurance_cost'] / $months;
        $monthly += $insMonthly;
        $parts[] = 'insurance ' . inr($insMonthly);
    }

    if ((float) $v['road_tax'] > 0 && $v['road_tax_type'] !== 'one_time') {
        $taxMonthly = $v['road_tax_type'] === 'quarterly' ? (float) $v['road_tax'] / 3 : (float) $v['road_tax'] / 12;
        $monthly += $taxMonthly;
        $parts[] = 'road tax ' . inr($taxMonthly);
    }

    if ($monthly >= 1 && $parts) {
        $perDay = (int) round($monthly / 30.44);
        $add('fixed_cost_per_day', 'info', 'About ' . inr($perDay) . ' a day in fixed costs',
            'Roughly ' . inr($monthly) . ' a month (' . implode(' + ', $parts) . ') before any fuel or service. This is an estimate from the details you have entered.');
    }

    /* ── Profile completeness ── */
    $checks = [
        'Purchase date'      => validDate($v['purchase_date']),
        'Ex-showroom price'  => (float) $v['ex_showroom_price'] > 0,
        'Insurance cost'     => (float) $v['insurance_cost'] > 0,
        'Insurance expiry'   => $insExpiry !== null,
        'Road tax'           => (float) $v['road_tax'] > 0,
        ($isEV ? 'Battery capacity' : 'Tank capacity') => $v['tank_capacity'] !== null && (float) $v['tank_capacity'] > 0,
        'Company mileage'    => $v['company_mileage'] !== null && (float) $v['company_mileage'] > 0,
        'Vehicle photo'      => !empty($v['image_path']) || $hasDoc('photo'),
    ];
    if (!$isEV) {
        $checks['PUC expiry'] = $pucExpiry !== null;
    }

    $doneCount = count(array_filter($checks));
    $totalCount = count($checks);
    $score = (int) round($doneCount / $totalCount * 100);
    $missingFields = array_keys(array_filter($checks, function ($ok) { return !$ok; }));

    if ($score < 100) {
        $shown = array_slice($missingFields, 0, 4);
        $more  = count($missingFields) - count($shown);
        $add('profile_completeness', 'info', "Garage profile $score% complete",
            'Missing: ' . implode(', ', $shown) . ($more > 0 ? " and $more more" : '') .
            '. The more you add, the more accurate your cost totals and reminders become.',
            $editAction);
    }

    /* ── Reassurance when nothing is urgent ── */
    $hasUrgent = false;
    foreach ($insights as $i) {
        if ($i['severity'] === 'critical' || $i['severity'] === 'warning') { $hasUrgent = true; break; }
    }
    if (!$hasUrgent && $insExpiry !== null && daysUntil($insExpiry) > 30 && ($isEV || ($pucExpiry !== null && daysUntil($pucExpiry) > 30))) {
        $add('docs_up_to_date', 'success',
            $isEV ? 'Insurance is up to date' : 'Insurance and PUC are up to date',
            'Nothing needs your attention right now.');
    }

    /* ═════════════ 3. SORT + RESPOND ═════════════ */

    $order = ['critical' => 0, 'warning' => 1, 'info' => 2, 'success' => 3];
    usort($insights, function ($a, $b) use ($order) {
        $cmp = $order[$a['severity']] <=> $order[$b['severity']];
        return $cmp !== 0 ? $cmp : $a['_seq'] <=> $b['_seq'];
    });
    foreach ($insights as &$i) { unset($i['_seq']); }
    unset($i);

    jsonResponse(true, "Insights ready", [
        "vehicle_id"   => $vehicleId,
        "insights"     => $insights,
        "completeness" => [
            "score"   => $score,
            "missing" => $missingFields,
        ],
    ]);

} catch (Throwable $e) {
    error_log("get-garage-insights error: " . $e->getMessage());
    jsonResponse(false, "Could not compute insights");
}