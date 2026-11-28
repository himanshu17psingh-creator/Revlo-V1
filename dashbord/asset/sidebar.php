<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — sidebar.php
   Single shared sidebar included by every dashboard page.

   Active state is detected automatically from the current file.
   Fixed by querying the database directly here, using the SAME
   session value every other page already trusts
   ($_SESSION['active_vehicle_id']), with the SAME fallback rule
   used elsewhere in the app (first vehicle by created_at ASC
   if nothing valid is set yet).

   sidebar.php is included by many pages, and not all of them
   guarantee a session or a DB connection are already set up
   before including this file (profile.php didn't, for example).
   So this file now sets up both for itself, defensively, without
   double-starting a session or double-connecting if the including
   page already did it.
   ═══════════════════════════════════════════════════════════ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conn)) {
    require_once __DIR__ . '/../../db_connect.php';
}

$_revlo_current = basename($_SERVER['PHP_SELF']);

function revlo_nav_item(string $file, string $icon, string $label, string $current): string {
    $active = ($current === $file) ? ' class="active"' : '';
    return "
        <li{$active}>
          <a href=\"{$file}\">
            <span class=\"nav-icon\"><i class=\"fa-solid {$icon}\"></i></span>
            <span>{$label}</span>
          </a>
        </li>";
}

/* ── Active vehicle + full vehicle list — read DIRECTLY from the
   database. No HTTP self-call, so no lost session, no wrong
   "first vehicle" fallback firing when it shouldn't. ── */


   $_revlo_vehicles = [];

$_revlo_user_id = (int) ($_SESSION['user_id'] ?? 0);

$_revlo_workspace_type = $_SESSION['active_workspace_type'] ?? 'individual';
$_revlo_workspace_id = (int) ($_SESSION['active_workspace_id'] ?? $_revlo_user_id);

$_revlo_active_key = 'active_vehicle_id_' .
    $_revlo_workspace_type . '_' . $_revlo_workspace_id;

$_revlo_active_id = $_SESSION[$_revlo_active_key] ?? null;

// Individual Workspace must belong to the logged-in user.
if (
    $_revlo_user_id > 0 &&
    $_revlo_workspace_type === 'individual' &&
    $_revlo_workspace_id === $_revlo_user_id
) {

    $vStmt = $conn->prepare("
        SELECT
            v.id,
            v.name,
            v.reg_no,
            ft.display_name AS fuel_type,
            vt.display_name AS type
        FROM vehicles v
        LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
        LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
        WHERE v.user_id = ?
        ORDER BY v.created_at ASC
    ");

    if ($vStmt) {
        $vStmt->bind_param("i", $_revlo_user_id);
    }

// Organisation Workspace: show only linked organisation vehicles.
} elseif (
    $_revlo_user_id > 0 &&
    $_revlo_workspace_type === 'organisation' &&
    $_revlo_workspace_id > 0
) {

    $vStmt = $conn->prepare("
        SELECT
            v.id,
            v.name,
            v.reg_no,
            ft.display_name AS fuel_type,
            vt.display_name AS type
        FROM fleet_organization_vehicles fov
        INNER JOIN vehicles v ON v.id = fov.vehicle_id
        LEFT JOIN fuel_types ft ON ft.id = v.fuel_type_id
        LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
        INNER JOIN fleet_organizations fo
            ON fo.id = fov.organization_id
        WHERE fov.organization_id = ?
          AND fov.status = 'active'
          AND fo.created_by_user_id = ?
          AND fo.status = 'active'
        ORDER BY v.created_at ASC
    ");

    if ($vStmt) {
        $vStmt->bind_param("ii", $_revlo_workspace_id, $_revlo_user_id);
    }

} else {
    $vStmt = false;
}

// Load vehicles and validate the active vehicle.
if ($vStmt) {

    if ($vStmt->execute()) {

        $vRes = $vStmt->get_result();

        while ($row = $vRes->fetch_assoc()) {
            $row['fuel_type'] = !empty($row['fuel_type'])
                ? $row['fuel_type']
                : '—';

            $row['type'] = !empty($row['type'])
                ? $row['type']
                : '—';

            $_revlo_vehicles[] = $row;
        }
    }

    $vStmt->close();
}

// Check whether the active vehicle belongs to this workspace.
$_revlo_active_valid = false;

foreach ($_revlo_vehicles as $v) {
    if ((int) $v['id'] === (int) $_revlo_active_id) {
        $_revlo_active_valid = true;
        break;
    }
}

// If no valid active vehicle exists, use the first vehicle.
if (!$_revlo_active_valid && !empty($_revlo_vehicles)) {

    $_revlo_active_id = (int) $_revlo_vehicles[0]['id'];

    $_SESSION[$_revlo_active_key] = $_revlo_active_id;

    if ($_revlo_workspace_type === 'individual') {
        $_SESSION['active_vehicle_id'] = $_revlo_active_id;
    }
}

   
// $_revlo_vehicles  = [];
// $_revlo_active_id = $_SESSION['active_vehicle_id'] ?? null;

// if (isset($_SESSION['user_id']) && isset($conn)) {
//     $_revlo_user_id = (int) $_SESSION['user_id'];

//     $vStmt = $conn->prepare("
//         SELECT
//             v.id, v.name, v.reg_no,
//             ft.display_name AS fuel_type,
//             vt.display_name AS type
//         FROM vehicles v
//         LEFT JOIN fuel_types    ft ON ft.id = v.fuel_type_id
//         LEFT JOIN vehicle_types vt ON vt.id = v.vehicle_type_id
//         WHERE v.user_id = ?
//         ORDER BY v.created_at ASC
//     ");

//     if ($vStmt) {
//         $vStmt->bind_param("i", $_revlo_user_id);
//         $vStmt->execute();
//         $vRes = $vStmt->get_result();
//         while ($row = $vRes->fetch_assoc()) {
//             $row['fuel_type'] = !empty($row['fuel_type']) ? $row['fuel_type'] : '—';
//             $row['type']      = !empty($row['type'])      ? $row['type']      : '—';
//             $_revlo_vehicles[] = $row;
//         }
//         $vStmt->close();
//     }

    /* Trust the session value ONLY if it actually points at one
       of this user's vehicles. Otherwise fall back to the first
       vehicle by created_at — same rule vehicle-log.php and
       get-dashboard-data.php already use, so every page agrees. */

//     $_revlo_active_valid = false;
//     foreach ($_revlo_vehicles as $v) {
//         if ((int)$v['id'] === (int)$_revlo_active_id) {
//             $_revlo_active_valid = true;
//             break;
//         }
//     }

//     if (!$_revlo_active_valid && !empty($_revlo_vehicles)) {
//         $_revlo_active_id = $_revlo_vehicles[0]['id'];
//     }
// }

/* Active vehicle name/type for the pill */
$_revlo_pill_name = '—';
$_revlo_pill_type = '—';
foreach ($_revlo_vehicles as $v) {
    if ((int)$v['id'] === (int)$_revlo_active_id) {
        $_revlo_pill_name = $v['name']      ?? '—';
        $_revlo_pill_type = $v['fuel_type'] ?? ($v['type'] ?? '—');
        break;
    }
}
?>
<aside class="sidebar" id="sidebar">

  <!-- ── Brand ── -->
  <div class="sidebar-brand">

    <div class="brand-mark">R</div>
    
    <span class="brand-name">Revlo</span>
    <button class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <!-- ── Active vehicle pill ── -->

  <div class="sidebar-vehicle-pill" id="sidebarVehiclePill">
    <div class="svp-dot" id="sb-vehicleDot"></div>
    <div class="svp-info">
      <span class="svp-name" id="sb-vehicleName"><?= htmlspecialchars($_revlo_pill_name) ?></span>
      <span class="svp-type" id="sb-vehicleType"><?= htmlspecialchars($_revlo_pill_type) ?></span>
    </div>
    <button class="svp-switch" id="svpSwitchBtn" title="Switch vehicle">
      <i class="fa-solid fa-shuffle"></i>
    </button>
  </div>

  <!-- ── Vehicle switcher popover ── -->

  <div class="svp-popover" id="svpPopover">
    <div class="svp-popover-header">
      <span><i class="fa-solid fa-car"></i> Your Vehicles</span>
      <button class="svp-popover-close" id="svpPopoverClose">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <ul class="svp-popover-list" id="svpPopoverList">
      <?php if (empty($_revlo_vehicles)): ?>
        <li class="svp-popover-empty">No vehicles found</li>
      <?php else: ?>
        <?php foreach ($_revlo_vehicles as $v): ?>
          <li class="svp-popover-item <?= ((int)$v['id'] === (int)$_revlo_active_id) ? 'active' : '' ?>"
              data-vehicle-id="<?= (int)$v['id'] ?>"
              data-vehicle-name="<?= htmlspecialchars($v['name'] ?? '') ?>"
              data-vehicle-type="<?= htmlspecialchars($v['fuel_type'] ?? $v['type'] ?? '') ?>">
            <div class="svp-item-icon">
              <i class="fa-solid fa-car"></i>
            </div>
            <div class="svp-item-info">
              <span class="svp-item-name"><?= htmlspecialchars($v['name'] ?? '—') ?></span>
              <span class="svp-item-meta"><?= htmlspecialchars($v['fuel_type'] ?? $v['type'] ?? '—') ?></span>
            </div>
            <?php if ((int)$v['id'] === (int)$_revlo_active_id): ?>
              <i class="fa-solid fa-check svp-item-check"></i>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      <?php endif; ?>
    </ul>
    <a href="add-vehicle.php" class="svp-popover-add">
      <i class="fa-solid fa-circle-plus"></i> Add Vehicle
    </a>
  </div>

  <!-- ── Navigation ── -->
   
  <nav class="sidebar-nav">

    <span class="nav-section-label">MAIN</span>
<ul>
  <?= revlo_nav_item('dashboard.php',   'fa-gauge-high', 'Dashboard',   $_revlo_current) ?>
  

  <?= revlo_nav_item('vehicle-log.php',   'fa-gauge-high', 'Pulse',   $_revlo_current) ?>
  <?= revlo_nav_item('driveplus.php', 'fa-scroll',     'Drive', $_revlo_current) ?>



  <?= revlo_nav_item('service.php',   'fa-gauge-high', 'Care',   $_revlo_current) ?>
  <?= revlo_nav_item('garage.php', 'fa-scroll',     'Garage', $_revlo_current) ?>
</ul>

<span class="nav-section-label">TOOLS</span>

<ul>
  <?= revlo_nav_item('add-vehicle.php', 'fa-circle-plus', 'Add Vehicle', $_revlo_current) ?>
  <?= revlo_nav_item('profile.php',     'fa-user',        'Profile',     $_revlo_current) ?>
</ul>

</nav>
  <!-- ── Footer ── -->
  <div class="sidebar-footer">



<div class="sidebar-footer-legal">
  <a href="<?= BASE_URL ?>/terms.php">Terms</a>
  <span class="sfl-dot">&bull;</span>
  <a href="<?= BASE_URL ?>/privacy.php">Privacy</a>
  <span class="sfl-dot">&bull;</span>
  <a href="<?= BASE_URL ?>/refund.php">Refunds</a>
</div>

    

    <div class="sidebar-footer-main">
     
        <a href="<?= BASE_URL ?>/logout.php" class="logout-link">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
      </a>
      <span class="sidebar-version">v2.1.0</span>
    </div>

  </div>

</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>


<!-- for the sidebar habburger  -->


<?php
$_revlo_page_titles = [
    'dashboard.php'   => 'Dashboard',
    'vehicle-log.php' => 'Pulse™',
    'driveplus.php'   => 'Drive™',
    'service.php'     => 'Care™',
    'garage.php'      => 'Garage™',
    'add-vehicle.php' => 'Add Vehicle',
    'profile.php'     => 'Profile',
];
$_revlo_page_title = $_revlo_page_titles[$_revlo_current] ?? 'Revlo';

/* Pages that render their own header + #hamburger */
$_revlo_own_topbar = ['dashboard.php'];
?>
<?php if (!in_array($_revlo_current, $_revlo_own_topbar, true)): ?>
<header class="mobile-topbar">
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn"
            aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
    </button>

    <span class="mobile-topbar-title"><?= htmlspecialchars($_revlo_page_title) ?></span>

    <a href="dashboard.php" class="mobile-back-link">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Dashboard</span>
    </a>
</header>
<?php endif; ?>