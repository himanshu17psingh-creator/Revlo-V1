<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — profile.php
   FIX (2026-06-22): this page previously had no session_start()
   and no login check at all — anyone could load it directly
   while logged out, and it silently relied on sidebar.php to
   have already started a session (which sidebar.php didn't do
   either, before its own fix). Brought in line with every other
   page in the app (dashboard.php, vehicle-log.php, add-vehicle.php).

   FIX (production pass): removed display_errors / error_reporting
   debug output. This was printing raw PHP errors (stack traces,
   file paths) straight onto a logged-in user's page — fine for
   local XAMPP, not something to ship to Hostinger. If you need
   verbose errors again while debugging locally, set them in
   php.ini for your local environment instead of in this file.

   THEME: light rebuild, matching the Care module — see profile.css
   for the token/color notes.

   FIX (avatar): the default avatar was hardcoded to an imgur URL
   (i.imgur.com/4Z7ZK7k.png) that no longer resolves — imgur deletes
   unclaimed images, and what was rendering was imgur's "this image
   no longer exists" placeholder *text*, stretched into the avatar
   circle. Replaced with a self-contained neutral SVG data URI (no
   external dependency at all) as the pre-JS fallback. profile.js now
   swaps this for either the user's real photo or a generated
   initials avatar once /get-profile.php responds.
   ═══════════════════════════════════════════════════════════ */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit;
}
// for the validation csrf

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];



require_once __DIR__ . '/../../db_connect.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />
  <title>Profile | Revlo</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <!-- Google Fonts -->
   <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  
   <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
   <link rel="stylesheet" href="css/profile.css?v=<?= filemtime(__DIR__ . '/css/profile.css') ?>">

 
</head>
<body>

<div class="app-shell">

  <!-- ─── SIDEBAR ─── -->
  <?php include __DIR__ . '/sidebar.php'; ?>

  <!-- ─── MAIN AREA ─── -->
  <div class="main-area">
    <div class="content-scroll">

  

      <div class="profile-page">

        <!-- ── Profile Hero Card ── -->
        <section class="profile-card">

          <div class="avatar-section">
            <div class="avatar-wrap">
              <img id="avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 88 88'><rect width='88' height='88' rx='44' fill='%23F1F5F9'/><circle cx='44' cy='35' r='16' fill='%23CDD7E4'/><path d='M14 79c4-19 20-29 30-29s26 10 30 29' fill='%23CDD7E4'/></svg>" alt="User" />
            </div>
            <label class="avatar-btn">
              <i class="fa-solid fa-camera"></i>
              Change Photo
              <input type="file" hidden id="avatarInput" />
            </label>
          </div>

          <div class="profile-info">
            <h1 id="profileName">—</h1>
            <p class="subtitle">Revlo Member</p>
            <div class="profile-meta-chips">
              <span class="meta-chip">
                <i class="fa-solid fa-envelope"></i>
                <span id="profileEmail">—</span>
              </span>
              <span class="meta-chip">
                <i class="fa-solid fa-location-dot"></i>
                <span id="profileCity">—</span>
              </span>
            </div>
          </div>

          <!-- for the subscription discription  -->

        </section>

        <section class="card" id="planCard">
  <h3><i class="fa-solid fa-crown"></i> Your Plan</h3>

  <div class="plan-rows">
    <div class="plan-row"><span>Plan</span><strong id="planName">—</strong></div>
    <div class="plan-row"><span>Valid till</span><strong id="planValid">—</strong></div>
    <div class="plan-row"><span>Vehicles</span><strong id="planVehicles">—</strong></div>
  </div>

  <p id="planNotice" class="plan-notice" hidden></p>

  <div class="card-actions">
    <a id="planAction" class="save-btn" href="pricing.php" hidden>
      <i class="fa-solid fa-arrow-right"></i> View plans
    </a>
  </div>
</section>

        <!-- FORM START -->
        <form id="profileForm">

          <!-- ── Account Information ── -->
          <section class="card">
            <h3>
              <i class="fa-solid fa-user"></i>
              Account Information
            </h3>

            <div class="grid">
              <div class="field">
                <label><i class="fa-solid fa-user"></i> Full Name</label>
                <input id="nameInput" name="name" type="text" placeholder="Your full name" />
              </div>

              <div class="field">
                <label><i class="fa-solid fa-envelope"></i> Email</label>
                <input id="emailInput" name="email" type="email" placeholder="your@email.com" />
              </div>

              <div class="field">
                <label><i class="fa-solid fa-phone"></i> Phone</label>
                <input id="mobileInput" name="mobile" type="text" placeholder="+91 98765 43210" />
              </div>

              <div class="field">
                <label><i class="fa-solid fa-location-dot"></i> City</label>
                <input id="cityInput" name="city" type="text" placeholder="e.g. Mumbai" />
              </div>
            </div>

            <div class="card-actions">
              <button type="button" id="save-btn" class="save-btn">
                <i class="fa-solid fa-check"></i>
                Save Changes
              </button>
            </div>
          </section>

          <!-- ── Driving License ── -->
          <section class="card">
            <h3>
              <i class="fa-solid fa-id-card"></i>
              Driving License
            </h3>

            <div class="field">
              <label><i class="fa-solid fa-id-card"></i> License Number</label>
              <input
                id="dlInput"
                name="driving_license_no"
                type="text"
                placeholder="DL-0420200123456"
              />
              <small><i class="fa-solid fa-circle-info"></i> Used for driver identification. Verification may be required later.</small>
            </div>

            <div class="card-actions">
              <button type="button" class="save-btn">
                <i class="fa-solid fa-check"></i>
                Save License
              </button>
            </div>
          </section>

        </form>
        <!-- FORM END -->

      </div>

    </div>
  </div>

</div>

<script>
const BASE_URL = "<?php echo BASE_URL; ?>";
</script>

<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/profile.js?v=<?= filemtime(__DIR__ . '/js/profile.js') ?>"></script>
<script src="js/logout-script.js?v=<?= filemtime(__DIR__ . '/js/logout-script.js') ?>"></script>


</body>
</html>