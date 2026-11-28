<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — get-garage-data.php
   JSON data source for garage.php's client-side render.
   Mirrors get-dashboard-data.php's structure/conventions:
     - same auth pattern (session user_id, 401 JSON on failure)
     - same vehicle_id resolution (query param -> session -> first
       vehicle by created_at ASC)
     - same ownership check before touching any vehicle-scoped data
     - sets $_SESSION['active_vehicle_id'] so every other page
       (sidebar, dashboard, pulse) agrees with garage.php on which
       vehicle is active after this call

   Everything below is a straight port of the inline PHP that used
   to live in garage.php — same queries, same expiryStatus() /
   timeAgo() logic — just returning JSON instead of echoing HTML.
   ═══════════════════════════════════════════════════════════ */
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 0);

date_default_timezone_set('Asia/Kolkata');

session_start();
header('Content-Type: application/json');

require __DIR__ . '/../../../db_connect.php';

/* ── AUTH ── */
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}
$userId = (int)$userId;
/* ── ACTIVE VEHICLE RESOLUTION ──
   Same rule as get-dashboard-data.php / sidebar.php: explicit
   ?vehicle_id= wins, then session, then first vehicle by
   created_at ASC. Keeps every page agreeing on "first". ── */
$vehicleId = $_GET['vehicle_id'] ?? ($_SESSION['active_vehicle_id'] ?? null);

if (!$vehicleId) {
    $s = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? ORDER BY created_at ASC LIMIT 1");
    $s->bind_param("i", $userId);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $vehicleId = $row['id'] ?? null;
}

/* No vehicles at all — not an error, just an empty garage */
if (!$vehicleId) {
    echo json_encode([
        "success"         => true,
        "totalVehicles"   => 0,
        "vehicles"        => [],
        "activeVehicleId" => null,
        "activeVehicle"   => null,
        "status"          => null,
        "recentActivity"  => []
    ]);
    exit;
}

$vehicleId = (int)$vehicleId;

/* ── OWNERSHIP CHECK ── */
$chk = $conn->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$chk->bind_param("ii", $vehicleId, $userId);
$chk->execute();

if ($chk->get_result()->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized vehicle"]);
    exit;
}

$_SESSION['active_vehicle_id'] = $vehicleId;

/* ── 1. ALL VEHICLES (grid) ── */
$sql = "
SELECT
    v.id,
    v.name,
    v.reg_no,
    v.purchase_date,
    v.created_at,
    v.insurance_valid_till,
    v.pollution_expiry,
    v.warranty_cost,
    v.image_path,
    v.earning_mode_enabled,
    v.usage_mode,
    vt.category AS vehicle_category,
    ft.display_name AS fuel_type,
    vt.display_name AS vehicle_type
FROM vehicles v
LEFT JOIN fuel_types    ft ON ft.id = v.fuel_type_id
LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
WHERE v.user_id = ?
ORDER BY
    CASE WHEN v.id = ? THEN 0 ELSE 1 END,
    v.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $userId, $vehicleId);
$stmt->execute();
$result = $stmt->get_result();

$vehicles = [];
while ($row = $result->fetch_assoc()) {
    $vehicles[] = $row;
}

$totalVehicles = count($vehicles);

/* ── 2. ACTIVE VEHICLE ── */
$activeVehicle = null;
foreach ($vehicles as $vehicle) {
    if ((int)$vehicle['id'] === $vehicleId) {
        $activeVehicle = $vehicle;
        break;
    }
}

/* ──  CURRENT ASSIGNMENT (active vehicle only) ──
   Same rule as edit-vehicle.php: open row (ended_at IS NULL), newest first,
   used only when its mode matches the vehicle's saved usage_mode. */
$assignment = null;

if ($activeVehicle && in_array($activeVehicle['usage_mode'] ?? 'self', ['driver', 'rented_out', 'contract'], true)) {
    try {
        $aStmt = $conn->prepare("
            SELECT mode, party_name, party_phone, pay_basis, pay_amount,
                   deposit_amount, fuel_paid_by, start_date, end_date
            FROM vehicle_assignments
            WHERE vehicle_id = ? AND user_id = ? AND ended_at IS NULL
            ORDER BY id DESC
            LIMIT 1
        ");
        if ($aStmt) {
            $aStmt->bind_param("ii", $vehicleId, $userId);
            $aStmt->execute();
            $aRow = $aStmt->get_result()->fetch_assoc();
            $aStmt->close();
            if ($aRow && $aRow['mode'] === $activeVehicle['usage_mode']) {
                $assignment = $aRow;
            }
        }
    } catch (Throwable $e) {
        $assignment = null;
    }
}

/* ── OWNERSHIP STATUS HELPERS — unchanged from garage.php ── */

function expiryStatus(?string $date): array {
    if (empty($date) || $date === '0000-00-00') {
        return ['neutral', 'Not Added', 'Add the expiry date to get reminders'];
    }
    $daysLeft = (int) floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    $pretty   = date('d M Y', strtotime($date));
    $plural   = fn($n) => $n . ' day' . ($n === 1 ? '' : 's');

    if ($daysLeft < 0)   return ['danger',  'Expired',       'Expired ' . $plural(abs($daysLeft)) . ' ago · ' . $pretty];
    if ($daysLeft === 0) return ['warning', 'Expires Today', $pretty];
    if ($daysLeft <= 30) return ['warning', 'Expiring Soon', $plural($daysLeft) . ' left · ' . $pretty];
    return ['success', 'Valid', 'Valid till ' . $pretty];
}


$insuranceStatus = $activeVehicle ? expiryStatus($activeVehicle['insurance_valid_till']) : ['neutral', 'Not Added'];

$fuelName = strtolower(trim((string) ($activeVehicle['fuel_type'] ?? '')));
$isEV     = ($fuelName === 'ev' || strpos($fuelName, 'electric') !== false);

if ($isEV) {
    $pucStatus = ['neutral', 'Not Required', "Electric vehicles don't need a PUC certificate"];
} else {
    $pucStatus = $activeVehicle
        ? expiryStatus($activeVehicle['pollution_expiry'])
        : ['neutral', 'Not Added', 'Add the expiry date to get reminders'];
}
/* One query for all uploaded document types — feeds Registration,
   Warranty and Photos so the cards reflect real uploads. */
$docTypes = [];
if ($activeVehicle) {
    $docStmt = $conn->prepare("SELECT DISTINCT doc_type FROM vehicle_documents WHERE vehicle_id = ? AND user_id = ?");
    $docStmt->bind_param("ii", $vehicleId, $userId);
    $docStmt->execute();
    $docRes = $docStmt->get_result();
    while ($d = $docRes->fetch_assoc()) { $docTypes[] = $d['doc_type']; }
}
$hasDoc = function (string $t) use ($docTypes): bool { return in_array($t, $docTypes, true); };

if ($activeVehicle && !empty($activeVehicle['reg_no'])) {
    $registrationStatus = $hasDoc('rc')
        ? ['success', 'RC Uploaded', $activeVehicle['reg_no']]
        : ['neutral', 'Number Saved', 'Upload your RC to complete this'];
} else {
    $registrationStatus = ['neutral', 'Not Added', 'Add your registration number'];
}

if ($activeVehicle && (float)($activeVehicle['warranty_cost'] ?? 0) > 0) {
    $warrantyStatus = ['success', 'Added', $hasDoc('warranty') ? 'Document uploaded' : 'No document uploaded yet'];
} else {
    $warrantyStatus = ['neutral', 'Not Added', 'Add warranty details in Edit Vehicle'];
}

$hasPhoto = $activeVehicle && (!empty($activeVehicle['image_path']) || $hasDoc('photo'));
$photoStatus = $hasPhoto
    ? ['success', 'Photo Added', '']
    : ['neutral', 'No Photos', 'Upload one from Gallery'];

/* ── 3. RECENT ACTIVITY (active vehicle only) ── */
$recentActivity = [];

if ($activeVehicle) {


        $activityStmt = $conn->prepare("
        (SELECT 'vehicle_added' AS type, v.created_at AS event_time, v.name AS detail,
                CAST(NULL AS SIGNED) AS odometer_km, CAST(NULL AS DECIMAL(10,2)) AS quantity,
                CAST(NULL AS CHAR(10)) AS unit, CAST(NULL AS DECIMAL(10,2)) AS cost
         FROM vehicles v WHERE v.id = ?)
        UNION ALL
        (SELECT 'refuel', r.created_at, r.fuel_cost, r.odometer_km, r.fuel_liters, r.fuel_unit, r.fuel_cost
         FROM refuels r WHERE r.vehicle_id = ? ORDER BY r.created_at DESC LIMIT 5)
        UNION ALL
        (SELECT 'service', TIMESTAMP(s.service_date), s.service_type, s.odometer_km, NULL, NULL, s.service_cost
         FROM services s WHERE s.vehicle_id = ? ORDER BY s.service_date DESC, s.id DESC LIMIT 5)
        ORDER BY event_time DESC
        LIMIT 5
    ");
    $activityStmt->bind_param("iii", $vehicleId, $vehicleId, $vehicleId);
    $activityStmt->execute();
    $activityResult = $activityStmt->get_result();

    while ($row = $activityResult->fetch_assoc()) {
        $recentActivity[] = [
            "type"       => $row['type'],
            "eventTime"  => $row['event_time'],
            "detail"     => $row['detail'],
            "odometerKm" => $row['odometer_km'],
            "quantity"   => $row['quantity'],
            "unit"       => $row['unit'],
            "cost"       => $row['cost'],
        ];
    }
    
}

/* ── FINAL RESPONSE ── */
echo json_encode([
    "success"         => true,
    "totalVehicles"   => $totalVehicles,
    "activeVehicleId" => $vehicleId,
    "vehicles"        => $vehicles,
    "activeVehicle"   => $activeVehicle,
    "assignment"      => $assignment,
    "status"          => [
        "insurance"    => $insuranceStatus,
        "registration" => $registrationStatus,
        "puc"          => $pucStatus,
        "warranty"     => $warrantyStatus,
        "photo"        => $photoStatus
    ],
    "recentActivity"  => $recentActivity
]);