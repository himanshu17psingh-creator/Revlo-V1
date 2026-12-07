<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: ../../login.php");
  exit();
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

      <h2>Fuel Payment Detected</h2>
      <p class="subtitle">
        Confirm fuel details to track running cost and mileage
      </p>

      <div class="payment-summary">
        <p><strong>Vehicle:</strong> Honda Activa 6G</p>
        <p><strong>Amount Paid:</strong> ₹200</p>
      </div>

      <div class="confirm-form">

        <label>
          Fuel (litres)
          <span class="optional">(optional)</span>
        </label>
        <input type="number" step="0.01" placeholder="e.g. 3.2">

        <div class="confirm-actions">
          <button class="btn primary">Save</button>
          <button class="btn ghost" onclick="skipConfirm()">Skip</button>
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
