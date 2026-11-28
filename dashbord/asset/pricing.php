<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — pricing.php
   Location: /rev/dashbord/asset/pricing.php

   Plans are Owner / Gold (monthly or yearly) + Fleet (contact).
   Prices ALWAYS come from the `plans` table; nothing is hardcoded.

   Access rules:
   - Logged-out users  → see plans, CTA goes to register
   - Logged-in trial   → see plans, CTA opens Razorpay checkout
   - Logged-in expired → same as trial
   - Logged-in active  → redirect to dashboard
   ═══════════════════════════════════════════════════════════ */

date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

// Always load: BASE_URL and the plans are needed for logged-out visitors too
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/api/helpers/subscription-check.php';
require_once __DIR__ . '/api/helpers/subscription_service.php';


$isLoggedIn  = isset($_SESSION['user_id']);
$currentTier = null;   // 'owner' or 'gold' when the user has an active paid plan
$currentEnd  = null;   // when that plan ends

if ($isLoggedIn) {
    $access = getUserAccessStatus($conn, (int)$_SESSION['user_id']);

    if ($access['access_allowed'] && $access['access_type'] === 'subscribed') {
        $currentTier = $access['tier'];
        $currentEnd  = $access['expires'];
    }

// $isLoggedIn = isset($_SESSION['user_id']);

// if ($isLoggedIn) {
//     $access = getUserAccessStatus($conn, (int)$_SESSION['user_id']);

//     // Active subscriber has no business on this page
//     if ($access['access_allowed'] && $access['access_type'] === 'subscribed') {
//         header('Location: dashboard.php');
//         exit;
//     }



    // Re-stamp session so dashboard picks up fresh state
    $_SESSION['access_allowed']  = $access['access_allowed'];
    $_SESSION['access_type']     = $access['access_type'];
    $_SESSION['plan_name']       = $access['plan_name'];
    $_SESSION['access_expires']  = $access['expires'];
    $_SESSION['trial_days_left'] = $access['trial_days_left'];

    // for the subsription query
    $_SESSION['plan_tier']     = $access['tier'];
    $_SESSION['plan_billing']  = $access['billing_period'];
    $_SESSION['vehicle_limit'] = $access['vehicle_limit'];
}

// ── Plans from the database, grouped: $tiers['owner']['monthly'] = row ──
$tiers = ['owner' => [], 'gold' => []];
$res = $conn->query(
    "SELECT id, name, tier, billing_period, price, list_price
     FROM plans
     WHERE is_active = 1 AND tier IN ('owner','gold') AND billing_period IN ('monthly','yearly')"
);
while ($row = $res->fetch_assoc()) {
    $tiers[$row['tier']][$row['billing_period']] = $row;
}
$hasPlans = !empty($tiers['owner']) || !empty($tiers['gold']);

// ── Gold founding seats ──
$goldSeatsLeft = revloGoldSeatsLeft($conn);
$goldFull      = ($goldSeatsLeft <= 0);

// CSRF for logged-in checkout
if ($isLoggedIn && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'] ?? '';

$tierInfo = [
    'owner' => [
        'name'     => 'Owner',
        'icon'     => 'fa-car-side',
        'badge'    => '',
        'desc'     => 'Know what your vehicle really costs — and spend less.',
        'features' => [
            'Fuel logs with automatic mileage tracking',
            'Fuel recommendations based on your vehicle’s efficiency, including the right fuel grade',
            'True running cost per km',
            'Ownership cost and depreciation value',
            'Total cost of ownership (TCO) with ROI',
            'Service, insurance & PUC reminders',
            'Document vault with renewal alerts',
            'Expense insights to help you save',
            'Personal actionable report',
            'Revlo AI assistant for your vehicle',
            'Manage up to 3 vehicles',
        ],
    ],
    'gold' => [
        'name'     => 'Gold',
        'icon'     => 'fa-crown',
        'badge'    => 'Founding 1,000',
        'desc'     => 'Grow from one vehicle to a fleet, with a team guiding you.',
        'features' => [
            'Everything in Owner',
            'Private WhatsApp / Telegram support',
            'Monthly business report',
            'Personal vehicle-to-fleet growth roadmap with our expert team',
            'Clear sell-or-rent recommendation for your vehicle',
            'Manage up to 10 vehicles',
        ],
    ],
];

$fleetFeatures = [
    'Tailored to your operation',
    'Multi-vehicle & driver management',
    'Fleet-wide cost & profit reports',
    'AI-assisted business report with clear actions',
    'Everything on a single platform',
    'Dedicated point of contact',
];



$periodLabel = ['monthly' => '/month', 'yearly' => '/year'];

/** "33% off" for Owner (rounded down, same as index.php). Gold shows "Founding price". */
function revloOfferText(array $plan, string $tier): string
{
    // if ($tier === 'gold') return 'Founding price';
        if ($tier === 'gold') return '';
    $list = (float)($plan['list_price'] ?? 0);
    $price = (float)$plan['price'];
    if ($list > $price && $list > 0) {
        return floor((1 - $price / $list) * 100) . '% off';
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <?php if ($isLoggedIn): ?>
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"/>
  <?php endif; ?>
  <title>Revlo — Plans & Pricing</title>

  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&family=DM+Serif+Display&family=Space+Grotesk:wght@800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

  <style>
    /* ── TOKENS (mirrors dashboard.css) ── */
    :root {
      --bg:          #0D0F1A;
      --bg-card:     #13162A;
      --bg-raised:   #181C32;
      --bg-hover:    #1E2240;
      --border:      rgba(255,255,255,0.06);
      --border-med:  rgba(255,255,255,0.10);
      --border-strong: rgba(255,255,255,0.18);

      --red:         #E63946;
      --blue:        #4361EE;
      --green:       #2DC653;
      --orange:      #F4A261;
      --purple:      #7B5EA7;
      --teal:        #00B4D8;

      --text-1:      #F0F0FF;
      --text-2:      #8888AA;
      --text-3:      #555570;

      --font-ui:     'Outfit', sans-serif;
      --font-mono:   'JetBrains Mono', monospace;
      --transition:  0.18s ease;
      --radius-sm:   8px;
      --radius-md:   12px;
      --radius-lg:   16px;
      --shadow-card: 0 2px 12px rgba(0,0,0,0.3);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: var(--bg);
      color: var(--text-1);
      font-family: var(--font-ui);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ── NAV ── */
    .pricing-nav {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 32px;
      border-bottom: 1px solid var(--border);
      position: sticky;
      top: 0;
      background: rgba(13,15,26,0.92);
      backdrop-filter: blur(12px);
      z-index: 100;
    }



        .brand { display:flex; align-items:center; gap:.75rem; text-decoration:none; flex-shrink:0; }
    .brand-logo {
      width:42px; height:42px; border-radius:12px;
      background:linear-gradient(160deg,#60A5FA 0%,#2563EB 50%,#1D4ED8 100%);
      display:flex; align-items:center; justify-content:center;
      position:relative; overflow:hidden; flex-shrink:0; transform:rotate(-6deg);
      box-shadow:inset 0 1.5px 1px rgba(255,255,255,.6), inset 0 -4px 6px rgba(0,0,0,.25),
                 0 8px 16px rgba(37,99,235,.35), 0 3px 6px rgba(0,0,0,.15);
      transition:transform .3s ease, box-shadow .3s ease;
    }
    .brand:hover .brand-logo { transform:rotate(0deg) scale(1.04); }
    .brand-logo::after {
      content:""; position:absolute; inset:0;
      background:linear-gradient(135deg,rgba(255,255,255,.4) 0%,rgba(255,255,255,0) 48%);
    }
    .brand-logo span {
      position:relative; z-index:1;
      font-family:'Space Grotesk','DM Sans',sans-serif; font-weight:800; font-size:1.35rem;
      color:#fff; line-height:1;
      text-shadow:0 1px 0 rgba(255,255,255,.35), 0 2px 4px rgba(0,0,0,.35);
    }
    .brand-content h2 {
      margin:0; font-family:'DM Serif Display',Georgia,serif;
      font-size:1.4rem; font-weight:400; letter-spacing:.01em; color:var(--text-1);
    }
    
    
    .nav-actions { display: flex; gap: 12px; align-items: center; }
    .nav-link {
      color: var(--text-2);
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 500;
      transition: color var(--transition);
    }
    .nav-link:hover { color: var(--text-1); }
    .nav-btn {
      background: var(--blue);
      color: #fff;
      border: none;
      border-radius: var(--radius-sm);
      padding: 8px 20px;
      font-size: 0.88rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: background var(--transition);
    }
    .nav-btn:hover { background: #3451d1; }
    .nav-btn.outline {
      background: transparent;
      border: 1px solid var(--border-strong);
      color: var(--text-1);
    }
    .nav-btn.outline:hover { background: var(--bg-hover); }

    /* ── HERO ── */
    .pricing-hero {
      text-align: center;
      padding: 72px 24px 40px;
    }
    .hero-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(67,97,238,0.12);
      border: 1px solid rgba(67,97,238,0.3);
      color: #4361EE;
      border-radius: 100px;
      padding: 4px 16px;
      font-size: 0.78rem;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      margin-bottom: 24px;
    }
    .pricing-hero h1 {
      font-size: clamp(2rem, 5vw, 3rem);
      font-weight: 800;
      line-height: 1.15;
      letter-spacing: -1px;
      margin-bottom: 16px;
    }
    .pricing-hero h1 span { color: var(--red); }
    .pricing-hero p {
      color: var(--text-2);
      font-size: 1.05rem;
      max-width: 480px;
      margin: 0 auto 12px;
      line-height: 1.6;
    }

    <?php if ($isLoggedIn && ($_SESSION['access_type'] ?? '') === 'trial'): ?>
    .trial-notice {
      display: inline-block;
      background: rgba(230,57,70,0.1);
      border: 1px solid rgba(230,57,70,0.3);
      color: #E63946;
      border-radius: var(--radius-sm);
      padding: 6px 18px;
      font-size: 0.82rem;
      font-weight: 600;
      margin-top: 8px;
    }
    <?php endif; ?>

    /* ── BILLING TOGGLE ── */
    .billing-toggle {
      display: inline-flex;
      gap: 4px;
      padding: 4px;
      margin: 24px auto 0;
      background: var(--bg-card);
      border: 1px solid var(--border-med);
      border-radius: 100px;
    }
    .billing-btn {
      border: none;
      background: transparent;
      color: var(--text-2);
      font-family: var(--font-ui);
      font-size: 0.88rem;
      font-weight: 600;
      padding: 8px 22px;
      border-radius: 100px;
      cursor: pointer;
      transition: all var(--transition);
    }
    .billing-btn:hover { color: var(--text-1); }
    .billing-btn.is-active { background: var(--blue); color: #fff; }

    /* ── PLANS GRID ── */
    .plans-section {
      flex: 1;
      max-width: 1080px;
      margin: 0 auto;
      padding: 0 24px 80px;
      width: 100%;
    }

    .plans-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      align-items: start;
    }

    .plan-card {
      background: var(--bg-card);
      border: 1px solid var(--border-med);
      border-radius: var(--radius-lg);
      padding: 28px 24px 24px;
      position: relative;
      transition: transform var(--transition), border-color var(--transition), box-shadow var(--transition);
      display: flex;
      flex-direction: column;
      gap: 0;
    }
    .plan-card:hover {
      transform: translateY(-3px);
      border-color: rgba(255,255,255,0.18);
      box-shadow: 0 8px 32px rgba(0,0,0,0.4);
    }
    .plan-card.highlighted {
      border-color: var(--blue);
      box-shadow: 0 0 0 1px var(--blue), 0 8px 32px rgba(67,97,238,0.2);
      background: #111428;
    }

    .plan-badge {
      position: absolute;
      top: -12px;
      left: 50%;
      transform: translateX(-50%);
      background: var(--blue);
      color: #fff;
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      padding: 3px 14px;
      border-radius: 100px;
      white-space: nowrap;
    }

    .plan-icon {
      width: 40px;
      height: 40px;
      border-radius: var(--radius-sm);
      background: rgba(67,97,238,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      color: var(--blue);
      margin-bottom: 16px;
    }
    .plan-card.highlighted .plan-icon { background: rgba(67,97,238,0.2); }

    .plan-name {
      font-size: 1rem;
      font-weight: 700;
      color: var(--text-1);
      margin-bottom: 8px;
    }

    /* Only the selected billing period is visible */
    .pr-billing { display: none; }
    body[data-billing="monthly"] .pr-billing[data-billing="monthly"],
    body[data-billing="yearly"]  .pr-billing[data-billing="yearly"] { display: block; }

    .plan-was-row {
      display: flex;
      align-items: center;
      gap: 8px;
      min-height: 22px;
      margin-bottom: 2px;
    }
    .plan-was {
      font-size: 0.9rem;
      color: var(--text-3);
      text-decoration: line-through;
      font-family: var(--font-mono);
    }
    .plan-offer {
      font-size: 0.68rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: var(--green);
      background: rgba(45,198,83,0.12);
      border-radius: 100px;
      padding: 2px 10px;
    }

    .plan-price-row {
      display: flex;
      align-items: baseline;
      gap: 4px;
      margin-bottom: 4px;
    }
    .plan-currency { font-size: 1.1rem; font-weight: 700; color: var(--text-2); }
    .plan-price {
      font-size: 2.6rem;
      font-weight: 800;
      letter-spacing: -2px;
      color: var(--text-1);
      font-family: var(--font-mono);
      line-height: 1;
    }
    .plan-price.is-text { font-size: 2rem; letter-spacing: -1px; font-family: var(--font-ui); }
    .plan-period {
      font-size: 0.82rem;
      color: var(--text-2);
      font-weight: 400;
    }

    .plan-desc {
      font-size: 0.86rem;
      color: var(--text-2);
      line-height: 1.5;
      margin: 12px 0 20px;
      min-height: 40px;
    }

    .plan-divider {
      height: 1px;
      background: var(--border);
      margin-bottom: 20px;
    }

    .plan-features {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-bottom: 24px;
      flex: 1;
    }
    .plan-features li {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.88rem;
      color: var(--text-2);
    }
    .plan-features li i {
      color: var(--green);
      font-size: 0.8rem;
      flex-shrink: 0;
      width: 14px;
    }

    .plan-seats {
      font-size: 0.78rem;
      color: var(--text-2);
      text-align: center;
      margin-bottom: 10px;
    }
    .plan-seats strong { color: var(--text-1); }
    .plan-seats.is-full { color: var(--red); font-weight: 600; }

    .plan-cta {
      width: 100%;
      padding: 13px;
      border-radius: var(--radius-md);
      border: none;
      font-size: 0.95rem;
      font-weight: 700;
      cursor: pointer;
      font-family: var(--font-ui);
      transition: all var(--transition);
      letter-spacing: 0.01em;
      text-align: center;
      text-decoration: none;
      display: block;
      line-height: 1.5;
    }
    .plan-cta.primary { background: var(--blue); color: #fff; }
    .plan-cta.primary:hover { background: #3451d1; }
    .plan-cta.outline {
      background: transparent;
      border: 1px solid var(--border-strong);
      color: var(--text-1);
    }
    .plan-cta.outline:hover { background: var(--bg-hover); }
    .plan-cta:disabled { opacity: 0.5; cursor: not-allowed; }
    .plan-cta.loading { opacity: 0.7; cursor: not-allowed; }

    /* ── GUARANTEE ── */
    .guarantee-strip {
      max-width: 560px;
      margin: 0 auto 64px;
      padding: 20px 24px;
      background: var(--bg-card);
      border: 1px solid var(--border-med);
      border-radius: var(--radius-md);
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 14px;
      flex-wrap: wrap;
    }
    .guarantee-strip i { color: var(--green); font-size: 1.4rem; }
    .guarantee-strip p { font-size: 0.88rem; color: var(--text-2); line-height: 1.5; }
    .guarantee-strip strong { color: var(--text-1); }
    .guarantee-strip a { color: var(--text-1); }

    /* ── FOOTER ── */
    .pricing-footer {
      border-top: 1px solid var(--border);
      padding: 20px 32px;
      text-align: center;
      font-size: 0.8rem;
      color: var(--text-3);
    }
    .pricing-footer a { color: var(--text-2); text-decoration: none; }

    /* ── TOAST ── */
    #pricingToast {
      position: fixed;
      bottom: 24px;
      left: 50%;
      transform: translateX(-50%) translateY(80px);
      background: var(--bg-raised);
      border: 1px solid var(--border-med);
      color: var(--text-1);
      padding: 12px 24px;
      border-radius: var(--radius-md);
      font-size: 0.88rem;
      font-weight: 500;
      z-index: 9999;
      transition: transform 0.25s ease;
      max-width: 92vw;
      text-align: center;
      pointer-events: none;
    }
    #pricingToast.show { transform: translateX(-50%) translateY(0); }
    #pricingToast.error { border-color: rgba(230,57,70,0.4); color: var(--red); }
    #pricingToast.success { border-color: rgba(45,198,83,0.4); color: var(--green); }

    @media (max-width: 600px) {
      .pricing-nav { padding: 14px 16px; }
      .pricing-hero { padding: 48px 16px 28px; }
      .plans-section { padding: 0 16px 60px; }
      .plans-grid { grid-template-columns: 1fr; }
      .guarantee-strip { margin: 0 16px 48px; }
      .plan-price { font-size: 2.2rem; }
    }
  </style>
</head>
<body data-billing="monthly">

<!-- ── NAV ── -->
<nav class="pricing-nav">

<a href="<?= BASE_URL ?>/index.php" class="brand">
  <div class="brand-logo"><span>R</span></div>
  <div class="brand-content"><h2>Revlo</h2></div>
</a>
  
  <div class="nav-actions">
    <?php if ($isLoggedIn): ?>
      <a href="dashboard.php" class="nav-link">← Dashboard</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php" class="nav-link">Sign in</a>
      <a href="<?= BASE_URL ?>/register.php" class="nav-btn">Get started</a>
    <?php endif; ?>
  </div>
</nav>

<!-- ── HERO ── -->
<div class="pricing-hero">
  <div class="hero-eyebrow">
    <i class="fa-solid fa-bolt"></i> Launch pricing
  </div>
  <h1>Know exactly what your<br>vehicle <span>costs you</span></h1>
  <p>Track fuel, mileage, service, and gig earnings — all in one place. Cancel anytime.</p>

  <?php if ($isLoggedIn && ($_SESSION['access_type'] ?? '') === 'trial'): ?>
    <div class="trial-notice">
      <i class="fa-solid fa-clock"></i>
      Your trial ends in <?= (int)($_SESSION['trial_days_left'] ?? 0) ?> day<?= ($_SESSION['trial_days_left'] ?? 0) != 1 ? 's' : '' ?>
    </div>
  <?php endif; ?>

  <?php if ($hasPlans): ?>
  <div>
    <div class="billing-toggle" role="group" aria-label="Billing period">
      <button type="button" class="billing-btn is-active" data-billing-btn="monthly" aria-pressed="true">Monthly</button>
      <button type="button" class="billing-btn" data-billing-btn="yearly" aria-pressed="false">Yearly</button>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- ── PLANS ── -->
<section class="plans-section">
  <?php if (!$hasPlans): ?>
    <p style="text-align:center;color:var(--text-2);">Plans are not available right now. Please try again shortly.</p>
  <?php else: ?>
  <div class="plans-grid">

    <?php foreach (['owner', 'gold'] as $tierKey):
      $info = $tierInfo[$tierKey];
      $periods = $tiers[$tierKey];
      if (empty($periods)) continue;
      // $isGold    = ($tierKey === 'gold');
      // $seatsFull = ($isGold && $goldFull);

      $isGold      = ($tierKey === 'gold');
      $isCurrent   = ($currentTier === $tierKey);
      $isBlocked   = ($currentTier !== null && $currentTier !== $tierKey);
      $blockedDate = $currentEnd ? date('d M Y', strtotime($currentEnd)) : '';
      $seatsFull   = ($isGold && $goldFull && !$isCurrent);   // a current Gold user can always renew
      $verb        = $isCurrent ? 'Renew' : 'Subscribe';

    ?>
    <div class="plan-card <?= $isGold ? 'highlighted' : '' ?>">

      <?php if ($info['badge']): ?>
        <div class="plan-badge"><?= htmlspecialchars($info['badge']) ?></div>
      <?php endif; ?>

      <div class="plan-icon"><i class="fa-solid <?= $info['icon'] ?>"></i></div>
      <div class="plan-name"><?= htmlspecialchars($info['name']) ?></div>

      <?php foreach (['monthly', 'yearly'] as $period):
        if (empty($periods[$period])) continue;
        $p     = $periods[$period];
        $offer = revloOfferText($p, $tierKey);
        $showWas = ((float)($p['list_price'] ?? 0) > (float)$p['price']);
      ?>
      <div class="pr-billing" data-billing="<?= $period ?>">
        <div class="plan-was-row">
          <?php if ($showWas): ?>
            <span class="plan-was">₹<?= number_format((float)$p['list_price'], 0) ?></span>
          <?php endif; ?>
          <?php if ($offer): ?>
            <span class="plan-offer"><?= htmlspecialchars($offer) ?></span>
          <?php endif; ?>
        </div>
        <div class="plan-price-row">
          <span class="plan-currency">₹</span>
          <span class="plan-price"><?= number_format((float)$p['price'], 0) ?></span>
          <span class="plan-period"><?= $periodLabel[$period] ?></span>
        </div>
      </div>
      <?php endforeach; ?>

      <p class="plan-desc"><?= htmlspecialchars($info['desc']) ?></p>
      <div class="plan-divider"></div>

      <ul class="plan-features">
        <?php foreach ($info['features'] as $f): ?>
          <li><i class="fa-solid fa-check"></i> <?= htmlspecialchars($f) ?></li>
        <?php endforeach; ?>
      </ul>

      <!-- for the new subscription model -->

            <?php if ($isCurrent): ?>
        <p class="plan-seats"><strong>Current plan</strong> · valid till <?= htmlspecialchars(date('d M Y', strtotime($currentEnd))) ?></p>
      <?php elseif ($isGold && !$isBlocked): ?>
        <p class="plan-seats <?= $seatsFull ? 'is-full' : '' ?>">
          <?php if ($seatsFull): ?>
            All <?= (int)REVLO_GOLD_SEATS ?> founding seats are taken
          <?php else: ?>
            <strong><?= (int)$goldSeatsLeft ?></strong> of <?= (int)REVLO_GOLD_SEATS ?> founding seats left
          <?php endif; ?>
        </p>
      <?php endif; ?>

      <?php
        $m = $periods['monthly'] ?? null;
        $y = $periods['yearly']  ?? null;
        $btnClass = $isGold ? 'primary' : 'outline';
      ?>

      <?php if ($isBlocked): ?>
        <p class="plan-seats">Your <?= htmlspecialchars(ucfirst($currentTier)) ?> plan is active until <strong><?= htmlspecialchars($blockedDate) ?></strong></p>
        <button type="button" class="plan-cta outline" disabled>Available after <?= htmlspecialchars($blockedDate) ?></button>

      <?php elseif ($seatsFull): ?>
        <a class="plan-cta outline"
           href="mailto:support@revlo.cc?subject=Revlo%20Gold%20waitlist">Join the waitlist</a>

      <?php elseif ($isLoggedIn): ?>
        <button type="button"
                class="plan-cta <?= $btnClass ?>"
                data-plan-cta
                data-plan-name="<?= htmlspecialchars($info['name']) ?>"
                data-plan-monthly="<?= $m ? (int)$m['id'] : '' ?>"
                data-plan-yearly="<?= $y ? (int)$y['id'] : '' ?>"
                data-label-monthly="<?= $m ? $verb . ' — ₹' . number_format((float)$m['price'], 0) : '' ?>"
                data-label-yearly="<?= $y ? $verb . ' — ₹' . number_format((float)$y['price'], 0) : '' ?>"
                onclick="initCheckout(this)">
          <?= $m ? $verb . ' — ₹' . number_format((float)$m['price'], 0) : $verb ?>
        </button>

      <?php else: ?>
        <a class="plan-cta <?= $btnClass ?>"
           data-plan-cta
           href="<?= BASE_URL ?>/register.php?plan=<?= $tierKey ?>&amp;billing=monthly"
           data-href-monthly="<?= BASE_URL ?>/register.php?plan=<?= $tierKey ?>&amp;billing=monthly"
           data-href-yearly="<?= BASE_URL ?>/register.php?plan=<?= $tierKey ?>&amp;billing=yearly">
          <?= $isGold ? 'Claim my Gold seat' : 'Start 30-day free trial' ?>
        </a>
      <?php endif; ?>
          </div>
    <?php endforeach; ?>

    <!-- FLEET -->
    <div class="plan-card">
      <div class="plan-icon"><i class="fa-solid fa-truck-fast"></i></div>
      <div class="plan-name">Fleet</div>
      <div class="plan-was-row"></div>
      <div class="plan-price-row">
        <span class="plan-price is-text">Let’s talk</span>
      </div>
      <p class="plan-desc">Custom setup for companies and logistics operators.</p>
      <div class="plan-divider"></div>
      <ul class="plan-features">
        <?php foreach ($fleetFeatures as $f): ?>
          <li><i class="fa-solid fa-check"></i> <?= htmlspecialchars($f) ?></li>
        <?php endforeach; ?>
      </ul>
      <a class="plan-cta outline" href="mailto:support@revlo.cc?subject=Revlo%20Fleet%20enquiry">Contact us</a>
    </div>

  </div>
  <?php endif; ?>
</section>

<!-- ── GUARANTEE ── -->
<div class="guarantee-strip">
  <i class="fa-solid fa-shield-halved"></i>
  <p><strong>No hidden fees.</strong> Each payment covers one plan period and does not renew automatically. Read our <a href="<?= BASE_URL ?>/refund.php">refund policy</a> or write to <a href="mailto:support@revlo.cc">support@revlo.cc</a>. Prices in INR, taxes as applicable.</p>
</div>

<!-- ── FOOTER ── -->
<footer class="pricing-footer">
  <p>© <?= date('Y') ?> Revlo · <a href="<?= BASE_URL ?>/terms.php">Terms</a> · <a href="<?= BASE_URL ?>/privacy.php">Privacy</a> · <a href="<?= BASE_URL ?>/refund.php">Refunds</a> · <a href="mailto:support@revlo.cc">Support</a></p>
</footer>

<div id="pricingToast"></div>

<!-- Monthly / Yearly toggle (works for logged-in and logged-out visitors) -->
<script>
(function () {
  'use strict';
  var buttons = document.querySelectorAll('[data-billing-btn]');
  var ctas    = document.querySelectorAll('[data-plan-cta]');

  function setBilling(mode) {
    document.body.setAttribute('data-billing', mode);
    buttons.forEach(function (b) {
      var on = b.getAttribute('data-billing-btn') === mode;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    ctas.forEach(function (c) {
      var href  = c.getAttribute('data-href-' + mode);
      var label = c.getAttribute('data-label-' + mode);
      if (href)  c.setAttribute('href', href);
      if (label && !c.disabled) c.textContent = label;
    });
  }

  buttons.forEach(function (b) {
    b.addEventListener('click', function () { setBilling(b.getAttribute('data-billing-btn')); });
  });
})();
</script>

<?php if ($isLoggedIn): ?>
<!-- Razorpay SDK -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
'use strict';

/* The Razorpay KEY comes from the server (order.key_id), so switching from test to live
   keys only needs razorpay_config.php to change. Never hardcode a key in this page. */
const CSRF       = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const USER_NAME  = <?= json_encode($_SESSION['user_name'] ?? '') ?>;
const USER_EMAIL = <?= json_encode($_SESSION['user_email'] ?? '') ?>;

const API_CREATE   = 'api/web-create-order.php';
const API_ACTIVATE = 'api/web-activate-subscription.php';

function showToast(msg, type = '') {
  const el = document.getElementById('pricingToast');
  el.textContent = msg;
  el.className   = 'show ' + type;
  clearTimeout(el._t);
  el._t = setTimeout(() => el.className = '', 4500);
}

function resetButton(btn, text) {
  btn.disabled = false;
  btn.classList.remove('loading');
  btn.textContent = text;
}

/* Verify the payment. If the server is still confirming (pending), ask again a few times:
   the activate endpoint is safe to call repeatedly and can never activate twice. */
async function activateWithRetry(payload) {
  for (let i = 0; i < 10; i++) {
    const res = await fetch(API_ACTIVATE, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      credentials: 'include',
      body: JSON.stringify(payload)
    });
    const act = await res.json();
    if (act.success || !act.pending) return act;
    await new Promise(r => setTimeout(r, 3000));
  }
  return {
    success: false,
    message: 'Still confirming your payment. If money was deducted your plan will activate shortly — otherwise contact support@revlo.cc.'
  };
}

async function initCheckout(btn) {
  const billing  = document.body.getAttribute('data-billing') || 'monthly';
  const planId   = btn.getAttribute('data-plan-' + billing);
  const planName = (btn.dataset.planName || 'Plan') + ' (' + billing + ')';
  const origText = btn.textContent;

  if (!planId) {
    showToast('This plan is not available right now.', 'error');
    return;
  }

  btn.disabled = true;
  btn.classList.add('loading');
  btn.textContent = 'Creating order…';

  try {
    // Step 1 — create the order on the server (the price comes from the database)
    const orderRes = await fetch(API_CREATE, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      credentials: 'include',
      body: JSON.stringify({ plan_id: planId })
    });
    const order = await orderRes.json();

    if (!order.success) {
      showToast(order.message || 'Could not create order. Please try again.', 'error');
      resetButton(btn, origText);
      return;
    }

    btn.textContent = 'Opening payment…';

    // Step 2 — open Razorpay Checkout
    const options = {
      key:         order.key_id,
      amount:      order.amount,
      currency:    'INR',
      name:        'Revlo',
      description: planName,
      order_id:    order.razorpay_order_id,
      prefill: { name: USER_NAME, email: USER_EMAIL },
      theme:   { color: '#4361EE' },
      modal: {
        ondismiss: () => {
          resetButton(btn, origText);
          showToast('Payment cancelled.', '');
        }
      },
      handler: async (response) => {
        btn.textContent = 'Verifying…';

        // Step 3 — verify the payment and activate the plan
        try {
          const act = await activateWithRetry({
            razorpay_order_id:   response.razorpay_order_id,
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_signature:  response.razorpay_signature,
            plan_id:             planId,
            internal_order_id:   order.internal_order_id
          });

          if (act.success) {
            showToast('Payment successful! Activating your plan…', 'success');
            setTimeout(() => { window.location.href = 'dashboard.php?subscribed=1'; }, 1200);
          } else {
            showToast(act.message || 'Payment received but activation failed. Contact support.', 'error');
            resetButton(btn, origText);
          }
        } catch (err) {
          console.error('Activation error:', err);
          showToast('Network error. If money was deducted, contact support with payment ID: ' + response.razorpay_payment_id, 'error');
          resetButton(btn, origText);
        }
      }
    };

    const rzp = new Razorpay(options);
    rzp.on('payment.failed', () => {
      showToast('Payment failed. You can try again.', 'error');
    });
    rzp.open();

  } catch (err) {
    console.error('Checkout error:', err);
    showToast('Something went wrong. Please try again.', 'error');
    resetButton(btn, origText);
  }
}
</script>
<?php endif; ?>
</body>
</html>