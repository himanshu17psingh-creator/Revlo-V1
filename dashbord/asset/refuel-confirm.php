
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

require_once __DIR__ . "/../../db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$client_ref = trim($_GET['ref'] ?? '');

$refuel = null;
$pageError = '';

if ($client_ref === '' || !preg_match('/^[A-Za-z0-9\-]{8,64}$/', $client_ref)) {

    $pageError = "Refuel reference is missing or invalid.";

} else {

    $workspaceType = $_SESSION['active_workspace_type'] ?? 'individual';
    $workspaceId = (int) ($_SESSION['active_workspace_id'] ?? $user_id);

    if ($workspaceType === 'individual' && $workspaceId === $user_id) {

        $sql = "
            SELECT
                r.id,
                r.vehicle_id,
                r.fuel_cost,
                r.fuel_price,
                r.fuel_liters,
                r.odometer_km,
                r.fuel_company,
                r.fuel_grade,
                r.fuel_type,
                r.payment_method,
                r.fuel_unit,
                r.battery_start_pct,
                r.battery_end_pct,
                v.name AS vehicle_name,
                v.reg_no
            FROM refuels r
            INNER JOIN vehicles v ON v.id = r.vehicle_id
            WHERE r.client_ref = ?
              AND r.user_id = ?
              AND v.user_id = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sii", $client_ref, $user_id, $user_id);
        }

    } elseif ($workspaceType === 'organisation' && $workspaceId > 0) {

        $sql = "
            SELECT
                r.id,
                r.vehicle_id,
                r.fuel_cost,
                r.fuel_price,
                r.fuel_liters,
                r.odometer_km,
                r.fuel_company,
                r.fuel_grade,
                r.fuel_type,
                r.payment_method,
                r.fuel_unit,
                r.battery_start_pct,
                r.battery_end_pct,
                v.name AS vehicle_name,
                v.reg_no
            FROM refuels r
            INNER JOIN vehicles v ON v.id = r.vehicle_id
            INNER JOIN fleet_organization_vehicles fov
                ON fov.vehicle_id = v.id
            INNER JOIN fleet_organizations fo
                ON fo.id = fov.organization_id
            WHERE r.client_ref = ?
              AND r.user_id = ?
              AND fov.organization_id = ?
              AND fov.status = 'active'
              AND fo.created_by_user_id = ?
              AND fo.status = 'active'
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "siii",
                $client_ref,
                $user_id,
                $workspaceId,
                $user_id
            );
        }

    } else {
        $stmt = false;
    }

    if (!$stmt) {

        $pageError = "Unable to retrieve refuel details. Please try again.";

    } else {

        $stmt->execute();
        $refuel = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$refuel) {
            $pageError = "Refuel record not found in your active workspace.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Confirm Refuel | Revlo</title>
  <link rel="stylesheet" href="css/refuel-confirm.css?v=<?= filemtime(__DIR__ . '/css/refuel-confirm.css') ?>">
</head>

<body>

<div class="dashboard">
  <main class="content">

    <section class="refuel-confirm">

    <h2>Review Your Refuel</h2>
<p class="subtitle">
  Check your saved refuel details before continuing
</p>

      <!-- <h2>Fuel Payment Detected</h2>
      <p class="subtitle">
        Confirm fuel details to track running cost and mileage
      </p> -->



<?php if ($pageError !== ''): ?>

  <div class="payment-summary">
    <p><?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?></p>
  </div>

<?php else: ?>

  <div class="payment-summary">
    <p>
      <strong>Vehicle:</strong>
      <?= htmlspecialchars($refuel['vehicle_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
    </p>

    <p>
      <strong>Registration:</strong>
      <?= htmlspecialchars($refuel['reg_no'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
    </p>

    <p>
      <strong>Refuel Amount:</strong>
      ₹<?= number_format((float)$refuel['fuel_cost'], 2) ?>
    </p>

    <p>
      <strong>Fuel Quantity:</strong>
      <?= number_format((float)$refuel['fuel_liters'], 2) ?>
      <?= htmlspecialchars($refuel['fuel_unit'] ?? 'litre', ENT_QUOTES, 'UTF-8') ?>
    </p>
  </div>

<?php endif; ?>


      

      <div class="confirm-form">

        <label>
          Fuel (litres)
          <span class="optional">(optional)</span>
        </label>
        <!-- <input type="number" step="0.01" placeholder="e.g. 3.2"> -->

        <input
  type="number"
  id="correctedFuelQuantity"
  step="0.01"
  min="0.01"
  value="<?= htmlspecialchars((string)($refuel['fuel_liters'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
  placeholder="e.g. 3.2"
>

<div class="confirm-actions">
  <button type="button" class="btn primary" id="confirmRefuelBtn">
    Confirm & Continue
  </button>

  <button type="button" class="btn ghost" onclick="skipConfirm()">
    Skip
  </button>
</div>
        

      </div>

      <p class="note">
        You can skip this. We’ll still track fuel cost.
      </p>

    </section>

  </main>
</div>



<script src="js/refuel-confirm.js?v=<?= filemtime(__DIR__ . '/js/refuel-confirm.js') ?>"></script>

</body>
</html>
