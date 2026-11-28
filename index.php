
<?php
session_start();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/dashbord/asset/api/helpers/auth.php';
/*
|--------------------------------------------------------------------------
| Logged-in user redirect
|--------------------------------------------------------------------------
| If the visitor already has a valid PHP session OR a valid
| persistent Revlo login cookie, navigate to  the dashboard.
|
| New visitors continue normally to the public homepage.
|--------------------------------------------------------------------------
*/
if (revloRequireLogin($conn)) {
    header('Location: ' . BASE_URL . '/dashbord/asset/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="revlo-page">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hero.css?v=<?= filemtime(__DIR__ . '/assets/css/hero.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/audience.css?v=<?= filemtime(__DIR__ . '/assets/css/audience.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/platform.css?v=<?= filemtime(__DIR__ . '/assets/css/platform.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/how.css?v=<?= filemtime(__DIR__ . '/assets/css/how.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/why.css?v=<?= filemtime(__DIR__ . '/assets/css/why.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/pricing.css?v=<?= filemtime(__DIR__ . '/assets/css/pricing.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/about.css?v=<?= filemtime(__DIR__ . '/assets/css/about.css') ?>">
<!-- for the head  -->
<?php include __DIR__ . '/includes/head.php'; ?>
<body>
<!-- ANNOUNCEMENT BAR -->
<div class="announcement-bar">
    <div class="container announcement-wrapper">
        <div class="announcement-content">
            <span class="announcement-badge">
                NEW
            </span>
            <p>
                Install Revlo — Your vehicle intelligence, always within reach.
            </p>
            <button
                type="button"
                class="announcement-install"
                id="install-app-btn"
                hidden
            >
                Install App
                <i class="fa-solid fa-download"></i>
            </button>

        </div>

    </div>
</div>
<!-- ==========================================================
                        HEADER
========================================================== -->
<?php include __DIR__ . '/includes/header.php'; ?>
<main>

 
<!-- ==========================================================
     HERO CAROUSEL
     Needs: assets/css/hero.css and assets/js/hero.js
     Images (same folder as the audience images, new names):
       assets/images/hero/hero-brand.webp   (slide 1, 1920x1080)
       assets/images/hero/hero-owners.webp  (slide 2, 1920x1080)
       assets/images/hero/hero-fleets.webp  (slide 3, 1920x1080)
     Without JavaScript only slide 1 shows and the controls stay hidden.
========================================================== -->
<section class="hero" id="home" data-hero
         aria-roledescription="carousel" aria-label="Revlo highlights">

  <!-- Shows while images load, and if one is missing -->
  <div class="hero-bg" aria-hidden="true"></div>

  <!-- SLIDES -->
  <div class="hero-slides" data-hero-slides>

    <!-- 1. BRAND -->
    <div class="hero-slide is-active" role="group" aria-roledescription="slide" aria-label="1 of 3" data-hero-slide>
      <div class="hero-media" aria-hidden="true">
        <img class="hero-img"
             src="<?= BASE_URL ?>/assets/images/hero/hero-brand.webp"
             width="1920" height="1080" alt=""
             fetchpriority="high" decoding="async">
      </div>
      <!-- ne wadd on  -->
      <span class="hero-ghost" aria-hidden="true">01</span>
      <!-- end bar  -->
      <div class="wrap hero-inner">
        <h1 class="hero-title">
          
          <span class="hero-title-line">See how much your vehicle can earn.</span>
        </h1>
        <p class="hero-sub">Bringing your vehicle's data, ownership and intelligence together in one mobility platform.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php">Get started</a>
          <a class="btn btn-secondary" href="#how-it-works">See how it works</a>
        </div>
      </div>
    </div>

    <!-- 2. OWNERS -->
    <div class="hero-slide" role="group" aria-roledescription="slide" aria-label="2 of 3" data-hero-slide inert>
      <div class="hero-media" aria-hidden="true">
        <img class="hero-img"
             src="<?= BASE_URL ?>/assets/images/hero/hero-owners.webp"
             width="1920" height="1080" alt=""
             loading="lazy" decoding="async">
      </div>
      <!-- new add on  -->
       <span class="hero-ghost" aria-hidden="true">02</span>
       <!-- end bar  -->
      <div class="wrap hero-inner">
        <h2 class="hero-title">
          Know what it
          <span class="hero-title-line">really costs & Earns.</span>
        </h2>
        <p class="hero-sub">Every rupee. Every kilometre.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php?plan=owner&amp;billing=monthly">Start free trial</a>
          <a class="btn btn-secondary" href="#how-it-works">See how it works</a>
        </div>
      </div>
    </div>

    <!-- 3. FLEETS -->
    <div class="hero-slide" role="group" aria-roledescription="slide" aria-label="3 of 3" data-hero-slide inert>
      <div class="hero-media" aria-hidden="true">
        <img class="hero-img"
             src="<?= BASE_URL ?>/assets/images/hero/hero-fleets.webp"
             width="1920" height="1080" alt=""
             loading="lazy" decoding="async">
      </div>
      <!-- new add on  -->
       <span class="hero-ghost" aria-hidden="true">03</span>
       <!-- end bar  -->
      <div class="wrap hero-inner">
        <h2 class="hero-title">
          Every vehicle.
          <span class="hero-title-line">One platform.</span>
        </h2>
        <p class="hero-sub">Costs, drivers and profit in one place.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="#pricing" data-fleet-open>Talk to us</a>
          <a class="btn btn-secondary" href="#how-it-works">See how it works</a>
        </div>
      </div>
    </div>

  </div>

  <!-- Dark wash over every photo so the text stays readable -->
  <div class="hero-wash" aria-hidden="true"></div>

  <!-- Film grain  new add on -->
  <div class="hero-grain" aria-hidden="true"></div>

  <!-- CONTROLS (shown by hero.js only) -->
  <div class="hero-controls" data-hero-controls hidden>
    <div class="wrap hero-controls-inner">

      <div class="hero-dots" role="group" aria-label="Choose a slide">
        <button type="button" class="hero-dot is-active" data-hero-dot aria-label="Go to slide 1" aria-current="true">
          <span class="hero-dot-fill" aria-hidden="true"></span>
        </button>
        <button type="button" class="hero-dot" data-hero-dot aria-label="Go to slide 2">
          <span class="hero-dot-fill" aria-hidden="true"></span>
        </button>
        <button type="button" class="hero-dot" data-hero-dot aria-label="Go to slide 3">
          <span class="hero-dot-fill" aria-hidden="true"></span>
        </button>
      </div>

      <p class="hero-count" aria-hidden="true">
        <span data-hero-current>01</span><span class="hero-count-sep"> / </span><span>03</span>
      </p>

      <div class="hero-arrows">
        <button type="button" class="hero-ctrl" data-hero-prev aria-label="Previous slide">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg>
        </button>
        <button type="button" class="hero-ctrl" data-hero-next aria-label="Next slide">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg>
        </button>
        <button type="button" class="hero-ctrl hero-pause" data-hero-pause aria-label="Pause slideshow" aria-pressed="false">
          <svg class="hero-ico-pause" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
          <svg class="hero-ico-play" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
        </button>
      </div>

    </div>
  </div>

</section>
<!-- ==========================================================
     AUDIENCE - SELF-SELECT (visitor picks, no autoplay)
     Needs: assets/css/audience.css and assets/js/audience.js
     Font Awesome 6 (already used elsewhere on the site).
     Without JavaScript both paths are shown one after another.
========================================================== -->
<section class="aud" id="who" aria-labelledby="aud-title">
  <div class="aud-wrap">

    <header class="aud-head">
      <h2 class="aud-title" id="aud-title">One platform. Every way you move.</h2>
      <p class="aud-lede">Every vehicle owner's situation is different. Find yours.</p>
    </header>

    <!-- Shown by audience.js only -->
    <div class="aud-tabs" role="tablist" aria-label="Choose your path" data-aud-tabs hidden>
      <button type="button" class="aud-tab" role="tab" id="aud-tab-owners"
              aria-controls="aud-panel-owners" aria-selected="true" tabindex="0">Owners</button>
      <button type="button" class="aud-tab" role="tab" id="aud-tab-fleets"
              aria-controls="aud-panel-fleets" aria-selected="false" tabindex="-1">Fleets</button>
    </div>

    <div class="aud-panels">

      <!-- OWNERS -->
      <div class="aud-panel is-active" id="aud-panel-owners" role="tabpanel"
           aria-labelledby="aud-tab-owners" tabindex="0">
        <div class="aud-main">
          <div class="aud-copy">
            <h3 class="aud-panel-title">Your vehicle. Your business.</h3>
            <p class="aud-panel-lede">See what your vehicle really costs, then decide what's next. Start a business with your vehicle and grow it into your own fleet.</p>
            <a class="aud-btn" href="<?= BASE_URL ?>/register.php?plan=owner&amp;billing=monthly">
              Start 30-day free trial <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
          
          <div class="aud-media" aria-hidden="true">
          <img src="<?= BASE_URL ?>/assets/images/hero/intelligence.jpg" alt="" loading="lazy">
        </div>
      </div>
        <ul class="aud-pillars">
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-gauge-high"></i></span>
              <div>
                <h4 class="aud-pillar-title">Drive</h4>
                <p class="aud-pillar-sub">Costs &amp; earnings</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Real running cost per km</li>
              <li>Fuel and mileage tracking</li>
            </ul>
          </li>
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-screwdriver-wrench"></i></span>
              <div>
                <h4 class="aud-pillar-title">Care</h4>
                <p class="aud-pillar-sub">Health &amp; service</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Service, insurance and PUC reminders</li>
              <li>Vehicle health tracking</li>
            </ul>
          </li>
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-warehouse"></i></span>
              <div>
                <h4 class="aud-pillar-title">Garage</h4>
                <p class="aud-pillar-sub">Records &amp; vehicles</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Document vault with renewal alerts</li>
              <li>Full service history</li>
            </ul>
          </li>
        </ul>
      </div>

      <!-- FLEETS -->
      <div class="aud-panel" id="aud-panel-fleets" role="tabpanel"
           aria-labelledby="aud-tab-fleets" tabindex="0">
        <div class="aud-main">
          <div class="aud-copy">
            <h3 class="aud-panel-title">One platform. A dashboard shaped like your operation.</h3>
            <p class="aud-panel-lede">Whether you move employees, freight or passengers, your fleet runs on different numbers. Tell us how you operate, and we’ll set up your Revlo dashboard around what you need to see: fuel use, cost per kilometre, service and document dates, across every vehicle.</p>
            <a class="aud-btn" href="#pricing" data-fleet-open>
              Talk to us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
          <div class="aud-media" aria-hidden="true">
  <img src="<?= BASE_URL ?>/assets/images/hero/drivers.png" alt="" loading="lazy">
</div>
          
        </div>
        <ul class="aud-pillars">
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-gauge-high"></i></span>
              <div>
                <h4 class="aud-pillar-title">Drive</h4>
                <p class="aud-pillar-sub">Costs &amp; earnings</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Profit and cost per vehicle</li>
              <li>Fuel costs with fuel card suggestions</li>
            </ul>
          </li>
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-screwdriver-wrench"></i></span>
              <div>
                <h4 class="aud-pillar-title">Care</h4>
                <p class="aud-pillar-sub">Health &amp; service</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Service reminders for every vehicle</li>
              <li>Health tracking across the fleet</li>
            </ul>
          </li>
          <li class="aud-pillar">
            <div class="aud-pillar-head">
              <span class="aud-pillar-icon" aria-hidden="true"><i class="fa-solid fa-warehouse"></i></span>
              <div>
                <h4 class="aud-pillar-title">Garage</h4>
                <p class="aud-pillar-sub">Records &amp; vehicles</p>
              </div>
            </div>
            <ul class="aud-list">
              <li>Vehicles and drivers on one dashboard</li>
              <li>Find vehicles on rent or contract</li>
            </ul>
          </li>
        </ul>
      </div>

    </div>
  </div>
</section>
<!-- ==========================================================
                    REVLO PLATFORM — PRODUCTS AND FEATURES
     Replaces the old <section class="platform-section" id="platform"> block.
     Needs: assets/css/platform.css (replacement) and assets/js/platform.js (replacement).
     The drawings are inline SVG, so no extra image files are needed.
=========================================================== -->
<section class="pf" id="platform" aria-labelledby="pf-title">
  <div class="pf-wrap">
    <header class="pf-head">
      <h2 class="pf-title" id="pf-title">
        Everything you need.<br>
        One connected platform.
      </h2>
      <p class="pf-lede">
        Five modules cover driving, maintenance, records, costs and fuel.
        Revlo Intelligence connects them, so you can decide with clear numbers.
      </p>
    </header>
    <div class="pf-grid">
      <!-- DRIVE -->
      <article class="pf-tile pf-tile--drive">
        <div class="pf-art" aria-hidden="true">
          <svg viewBox="0 0 320 132" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M0 40H320M0 92H320" stroke-width="1" opacity=".18"/>
            <path d="M24 102C74 102 84 40 134 50S214 112 254 72S292 34 300 34" opacity=".9"/>
            <circle cx="24" cy="102" r="7" fill="#fff"/>
            <circle cx="134" cy="50" r="5" fill="currentColor" stroke="none" opacity=".55"/>
            <circle cx="254" cy="72" r="5" fill="currentColor" stroke="none" opacity=".55"/>
            <circle cx="300" cy="34" r="8" fill="currentColor" stroke="none"/>
          </svg>
        </div>
        <div class="pf-body">
          <p class="pf-pillar">Understand</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/drive.php">Revlo Drive™</a></h3>
          <p class="pf-mission">Understand every journey your vehicle takes.</p>
          <ul class="pf-list">
            <li>Reduce fuel waste with intelligent insights</li>
            <li>Monitor your vehicle's performance</li>
            <li>Build your complete driving history</li>
          </ul>
        </div>
        <span class="pf-more" aria-hidden="true">Learn more
          <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
        </span>
      </article>
      <!-- CARE -->
      <article class="pf-tile pf-tile--care">
        <div class="pf-art" aria-hidden="true">
          <svg viewBox="0 0 320 132" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M30 78H290" opacity=".35"/>
            <circle cx="60" cy="78" r="8" fill="currentColor" stroke="none" opacity=".55"/>
            <circle cx="130" cy="78" r="8" fill="currentColor" stroke="none" opacity=".55"/>
            <circle cx="200" cy="78" r="11" fill="currentColor" stroke="none"/>
            <circle cx="200" cy="78" r="21" opacity=".5"/>
            <circle cx="270" cy="78" r="8" fill="#fff"/>
            <rect x="166" y="22" width="68" height="26" rx="13" fill="#fff"/>
            <path d="M186 35H214" opacity=".6"/>
          </svg>
        </div>
        <div class="pf-body">
          <p class="pf-pillar">Maintain</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/care.php">Revlo Care™</a></h3>
          <p class="pf-mission">Keep your vehicle reliable and road-ready.</p>
          <ul class="pf-list">
            <li>Never miss important maintenance</li>
            <li>Protect service records and documents</li>
            <li>Connect with trusted service partners</li>
          </ul>
        </div>
        <span class="pf-more" aria-hidden="true">Learn more
          <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
        </span>
      </article>
      <!-- GARAGE -->
      <article class="pf-tile pf-tile--garage">
        <div class="pf-art" aria-hidden="true">
          <svg viewBox="0 0 320 132" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <rect x="86" y="14" width="150" height="34" rx="10" opacity=".3"/>
            <rect x="68" y="40" width="186" height="38" rx="11" opacity=".55"/>
            <rect x="50" y="68" width="222" height="44" rx="12" fill="#fff"/>
            <circle cx="92" cy="112" r="9" fill="currentColor" stroke="none"/>
            <circle cx="230" cy="112" r="9" fill="currentColor" stroke="none"/>
            <path d="M84 90H170" opacity=".55"/>
          </svg>
        </div>
        <div class="pf-body">
          <p class="pf-pillar">Manage</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/garage-pub.php">Revlo Garage™</a></h3>
          <p class="pf-mission">Manage everything your vehicle needs in one place.</p>
          <ul class="pf-list">
            <li>Manage all your vehicles in one place</li>
            <li>Keep vehicle records and documents organised</li>
            <li>Understand your vehicle's total ownership cost</li>
          </ul>
        </div>
        <span class="pf-more" aria-hidden="true">Learn more
          <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
        </span>
      </article>
      <!-- Pulse -->
       <article class="pf-tile pf-tile--pulse">
        <div class="pf-art" aria-hidden="true">
          <svg viewBox="0 0 320 132" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M80 114A80 80 0 0 1 240 114" stroke-width="10" opacity=".22"/>
            <path d="M80 114A80 80 0 0 1 200 44.7" stroke-width="10"/>
            <path d="M160 114L192 64" stroke-width="4"/>
            <circle cx="160" cy="114" r="9" fill="#fff"/>
            <path d="M60 114H260" stroke-width="1" opacity=".25"/>
          </svg>
        </div>
        <div class="pf-body">
          <p class="pf-pillar">Analyse</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/revlo-pulse.php">Revlo Pulse™</a></h3>
          <p class="pf-mission">Understand every drop of fuel your vehicle takes.</p>
          <ul class="pf-list">
            <li>Spot fuel waste with analysis and insights</li>
            <li>Get a real-world mileage check report</li>
            <li>Build a complete fuel history for your engine</li>
          </ul>
        </div>
        <span class="pf-more" aria-hidden="true">Learn more
          <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
        </span>
      </article>
      <!-- fleet -->
      <article class="pf-tile pf-tile--fleet">
        <div class="pf-art" aria-hidden="true">
          <svg viewBox="0 0 320 132" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M24 114H296" opacity=".35"/>
            <rect x="52" y="82" width="28" height="32" rx="5" fill="currentColor" stroke="none" opacity=".3"/>
            <rect x="98" y="64" width="28" height="50" rx="5" fill="currentColor" stroke="none" opacity=".45"/>
            <rect x="144" y="72" width="28" height="42" rx="5" fill="currentColor" stroke="none" opacity=".6"/>
            <rect x="190" y="44" width="28" height="70" rx="5" fill="currentColor" stroke="none" opacity=".8"/>
            <rect x="236" y="22" width="28" height="92" rx="5" fill="currentColor" stroke="none"/>
          </svg>
        </div>
        <div class="pf-body">
          <p class="pf-pillar">Optimise</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/finance.php">Revlo Fleet™</a></h3>
          <p class="pf-mission">Know exactly where every rupee goes.</p>
          <ul class="pf-list">
            <li>Reduce ownership costs</li>
            <li>Track every vehicle expense</li>
            <li>Improve profitability and savings</li>
          </ul>
        </div>
        <span class="pf-more" aria-hidden="true">Learn more
          <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
        </span>
      </article>
      
      <!-- INTELLIGENCE -->
      <article class="pf-engine">
        <svg class="pf-engine-art" viewBox="0 0 420 260" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
          <path d="M70 70L190 120L120 200M190 120L320 70M190 120L330 190M320 70L330 190" opacity=".4"/>
          <circle cx="70" cy="70" r="7" fill="currentColor" stroke="none" opacity=".7"/>
          <circle cx="120" cy="200" r="7" fill="currentColor" stroke="none" opacity=".7"/>
          <circle cx="320" cy="70" r="9" fill="currentColor" stroke="none" opacity=".85"/>
          <circle cx="330" cy="190" r="7" fill="currentColor" stroke="none" opacity=".7"/>
          <circle cx="190" cy="120" r="30" opacity=".5"/>
          <circle cx="190" cy="120" r="14" fill="#fff" stroke="none"/>
        </svg>
        <div class="pf-engine-main">
          <p class="pf-pillar">Decide</p>
          <h3 class="pf-name"><a class="pf-link" href="<?= BASE_URL ?>/intelligence.php">Revlo Intelligence™</a></h3>
          <p class="pf-mission">Smarter recommendations for every journey.</p>
          <span class="pf-more" aria-hidden="true">Learn more
            <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
          </span>
        </div>
        <div class="pf-engine-list">
          <p class="pf-engine-label">Intelligence engines</p>
          <ul>
            <li>Vehicle Intelligence</li>
            <li>Travel Intelligence</li>
            <li>Business &amp; Savings Intelligence</li>
          </ul>
        </div>
      </article>
    </div>
    <div class="pf-foot">
      <p class="pf-foot-text">Not sure where to start?</p>
      <a class="pf-btn" href="#how-it-works">See how it works</a>
      <a class="pf-foot-link" href="#pricing">View pricing</a>
    </div>
  </div>
</section>

<!-- ==========================================
            WHY REVLO
     Replaces the old <section class="why-revlo"> block.
     Needs: assets/css/why.css  and  assets/js/why.js
     Font Awesome 6 (already used elsewhere on the site).
========================================== -->

<section class="why-revlo" id="why-revlo" aria-labelledby="wr-title">
  <div class="wr-wrap">

    <header class="wr-head">
      <div class="wr-head-text">
        <h2 class="wr-title" id="wr-title">
          Stop guessing.<br>
          Start knowing.
        </h2>
        <p class="wr-lede">
          Whether you own one vehicle, are growing into a fleet or already run one,
          Revlo replaces guesswork with clear numbers.
        </p>
      </div>

      <!-- Shown by why.js only. Without JavaScript the full comparison is visible. -->
      <div class="wr-filters" role="group" aria-label="Show comparisons for" data-wr-filters hidden>
        <button type="button" class="wr-chip" data-filter="all" aria-pressed="true">All</button>
        <button type="button" class="wr-chip" data-filter="owners" aria-pressed="false">Owners</button>
        <button type="button" class="wr-chip" data-filter="fleets" aria-pressed="false">Fleets</button>
      </div>
    </header>

    <p class="wr-sr" role="status" aria-live="polite" data-wr-status></p>

    <div class="wr-table" data-wr-table>

      <div class="wr-colheads" aria-hidden="true">
        <span></span>
        <span class="wr-colhead">Without Revlo</span>
        <span class="wr-colhead wr-colhead--with">With Revlo</span>
      </div>

      <!-- OWNERS -->
      <div class="wr-group" data-audience="owners">
        <div class="wr-group-head">
          <span class="wr-group-icon" aria-hidden="true"><i class="fa-solid fa-car-side"></i></span>
          <h3 class="wr-group-title">Owners</h3>
          <p class="wr-group-note">One vehicle or many</p>
        </div>
        <ul class="wr-rows">
          <li class="wr-row" style="--i:0">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Mileage and running cost are a guess</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Mileage and true running cost per km, calculated from your logs</p>
            </div>
          </li>
          <li class="wr-row" style="--i:1">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Service dates slip and papers go missing</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Service, insurance and PUC reminders, and every document in one vault</p>
            </div>
          </li>
          <li class="wr-row" style="--i:2">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Fuel costs add up without you noticing</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Fuel recommendations matched to your vehicle&rsquo;s efficiency and the right grade</p>
            </div>
          </li>
          <li class="wr-row" style="--i:3">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>You never see what the vehicle really costs to own</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Ownership cost, depreciation and TCO with ROI, plus insights to help you save</p>
            </div>
          </li>
          <li class="wr-row" style="--i:4">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Growing from one vehicle to many is guesswork</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>A personal growth roadmap and a clear sell-or-rent recommendation (Gold)</p>
            </div>
          </li>
        </ul>
      </div>

      <!-- FLEETS -->
      <div class="wr-group" data-audience="fleets">
        <div class="wr-group-head">
          <span class="wr-group-icon" aria-hidden="true"><i class="fa-solid fa-truck-fast"></i></span>
          <h3 class="wr-group-title">Fleets</h3>
          <p class="wr-group-note">Vehicles, drivers and profit</p>
        </div>
        <ul class="wr-rows">
          <li class="wr-row" style="--i:5">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Costs scattered across notebooks and spreadsheets</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Every vehicle&rsquo;s costs and profit on one dashboard</p>
            </div>
          </li>
          <li class="wr-row" style="--i:6">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Vehicles and drivers managed in separate places</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Vehicles and drivers together on a single platform</p>
            </div>
          </li>
          <li class="wr-row" style="--i:7">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Hard to see where the money is going</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>Fleet-wide cost and profit reports</p>
            </div>
          </li>
          <li class="wr-row" style="--i:8">
            <div class="wr-cell wr-cell--without">
              <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">Without Revlo: </span>Decisions made on gut feel</p>
            </div>
            <div class="wr-cell wr-cell--with">
              <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
              <p class="wr-text"><span class="wr-cell-label">With Revlo: </span>An AI-assisted business report with clear actions</p>
            </div>
          </li>
        </ul>
      </div>

    </div>

    <div class="wr-foot">
      <p class="wr-foot-text">Ready to see your own numbers?</p>
      <a class="wr-btn" href="<?= BASE_URL ?>/register.php">Get started</a>
      <a class="wr-link" href="#how-it-works">See how it works</a>
    </div>

  </div>
</section>
<!-- ==========================================
            HOW REVLO WORKS
     Replaces the old <section class="hw-section"> block.
     Needs: assets/css/how.css (replacement) and assets/js/how.js (replacement).
     Without JavaScript both paths are shown one after another.
========================================== -->
<section class="hiw" id="how-it-works" aria-labelledby="hiw-title">
  <div class="hiw-wrap">

    <header class="hiw-head">
      <div class="hiw-head-text">
        <h2 class="hiw-title" id="hiw-title">How Revlo works.</h2>
        <p class="hiw-lede">
          Choose what describes you. Every path is three steps.
        </p>
      </div>

      <!-- Shown by how.js only -->
      <div class="hiw-tabs" role="tablist" aria-label="Choose your path" data-hiw-tabs hidden>
        <button type="button" class="hiw-tab" role="tab" id="hiw-tab-owners"
                aria-controls="hiw-panel-owners" aria-selected="true" tabindex="0">I own vehicles</button>
        <button type="button" class="hiw-tab" role="tab" id="hiw-tab-fleets"
                aria-controls="hiw-panel-fleets" aria-selected="false" tabindex="-1">I run a fleet</button>
      </div>
    </header>

    <div class="hiw-stage">

      <!-- OWNERS -->
      <div class="hiw-panel" id="hiw-panel-owners" role="tabpanel"
           aria-labelledby="hiw-tab-owners" tabindex="0">
        <h3 class="hiw-panel-title">For owners</h3>
        <ol class="hiw-steps">
          <li class="hiw-step" style="--i:0">
            <span class="hiw-marker" aria-hidden="true">1</span>
            <h4 class="hiw-step-title">Add your vehicle</h4>
            <p class="hiw-step-text">Register your bike, car, taxi or commercial vehicle. Add more as you grow, up to your plan&rsquo;s limit.</p>
          </li>
          <li class="hiw-step" style="--i:1">
            <span class="hiw-marker" aria-hidden="true">2</span>
            <h4 class="hiw-step-title">Log fuel and services</h4>
            <p class="hiw-step-text">Record fuel, maintenance, repairs and daily expenses as they happen, and keep your documents in one vault.</p>
          </li>
          <li class="hiw-step" style="--i:2">
            <span class="hiw-marker" aria-hidden="true">3</span>
            <h4 class="hiw-step-title">See the real numbers</h4>
            <p class="hiw-step-text">Revlo works out your mileage, running cost per kilometre and ownership cost, and reminds you before service dates and documents lapse.</p>
          </li>
        </ol>
        <p class="hiw-result">
          <span class="hiw-result-label">The result</span>
          <span class="hiw-result-text">A clear running cost for every vehicle you own.</span>
        </p>
      </div>

      <!-- FLEETS -->
      <div class="hiw-panel" id="hiw-panel-fleets" role="tabpanel"
           aria-labelledby="hiw-tab-fleets" tabindex="0">
        <h3 class="hiw-panel-title">For fleets</h3>
        <ol class="hiw-steps">
          <li class="hiw-step" style="--i:0">
            <span class="hiw-marker" aria-hidden="true">1</span>
            <h4 class="hiw-step-title">Tell us about your fleet</h4>
            <p class="hiw-step-text">Fill in the short form. Our team will get in touch and set Revlo up around your operation.</p>
          </li>
          <li class="hiw-step" style="--i:1">
            <span class="hiw-marker" aria-hidden="true">2</span>
            <h4 class="hiw-step-title">Add your vehicles and drivers</h4>
            <p class="hiw-step-text">Bring every vehicle and every driver onto a single platform.</p>
          </li>
          <li class="hiw-step" style="--i:2">
            <span class="hiw-marker" aria-hidden="true">3</span>
            <h4 class="hiw-step-title">Track costs and profit</h4>
            <p class="hiw-step-text">Log expenses, see the cost and profit of each vehicle, and get an AI-assisted business report with clear actions.</p>
          </li>
        </ol>
        <p class="hiw-result">
          <span class="hiw-result-label">The result</span>
          <span class="hiw-result-text">One dashboard for your vehicles, drivers and profit.</span>
        </p>
      </div>

    </div>
  </div>
</section>

<?php
/*
 * Gold seat counter.
 * Read live from the database (1,000 founding seats).
 */
require_once __DIR__ . '/dashbord/asset/api/helpers/subscription_service.php';
$goldSeatsTotal = REVLO_GOLD_SEATS;
$goldSeatsLeft  = max(0, min($goldSeatsTotal, revloGoldSeatsLeft($conn)));
$goldFull       = ($goldSeatsLeft === 0);
$goldTakenPct   = round((($goldSeatsTotal - $goldSeatsLeft) / $goldSeatsTotal) * 100);
?>
<!--==================================================
                    PRICING SECTION
===================================================-->
<section class="pricing-section" id="pricing" data-billing="monthly">
    <div class="container">

        <!-- Header -->
        <div class="section-header">
            <span class="section-tag">LAUNCH PRICING</span>
            <h2>Simple plans.<br>Launch prices.</h2>
            <p>Lock in your price today. Founding members keep it.</p>

            <div class="billing-toggle" role="group" aria-label="Billing period">
                <button type="button" class="billing-btn is-active" data-billing-btn="monthly" aria-pressed="true">Monthly</button>
                <button type="button" class="billing-btn" data-billing-btn="yearly" aria-pressed="false">Yearly</button>
            </div>
        </div>

        <!-- Plans -->
        <div class="pricing-grid">

            <!-- OWNER -->
            <div class="pricing-card">
                <div class="plan-head">
                    <span class="plan-name">Owner</span>
                </div>

                <div class="price-area">
                    <div class="price-block" data-billing="monthly">
                        <div class="price">
                            <span class="price-value">&#8377;49</span>
                            <span class="price-duration">/month</span>
                        </div>
                    </div>
                    <div class="price-block" data-billing="yearly">
                        <div class="price">
                            <span class="price-value">&#8377;499</span>
                            <span class="price-duration">/year</span>
                        </div>
                    </div>
                </div>

                <p class="plan-description">Know what your vehicle really costs &mdash; and spend less.</p>

                <ul class="feature-list">
                    <li>Fuel logs with automatic mileage tracking</li>
                    <li>Fuel recommendations based on your vehicle&rsquo;s efficiency, including the right fuel grade</li>
                    <li>True running cost per km</li>
                    <li>Ownership cost and depreciation value</li>
                    <li>Total cost of ownership (TCO) with ROI</li>
                    <li>Service, insurance &amp; PUC reminders</li>
                    <li>Document vault with renewal alerts</li>
                    <li>Expense insights to help you save</li>
                    <li>Personal actionable report</li>
                    <li>Revlo AI assistant for your vehicle</li>
                    <li>Manage up to 3 vehicles</li>
                </ul>

                <div class="pricing-footer">
                    <a href="<?= BASE_URL ?>/register.php?plan=owner&amp;billing=monthly"
                       class="btn btn-outline"
                       data-plan-cta
                       data-href-monthly="<?= BASE_URL ?>/register.php?plan=owner&amp;billing=monthly"
                       data-href-yearly="<?= BASE_URL ?>/register.php?plan=owner&amp;billing=yearly">
                        Start 30-day free trial
                    </a>
                </div>
            </div>

            <!-- GOLD -->
            <div class="pricing-card featured-price">
                <div class="plan-head">
                    <span class="plan-name">Gold</span>
                    <span class="plan-tag">Founding 1,000</span>
                </div>

                <div class="price-area">
                    <div class="price-block" data-billing="monthly">
                        <div class="price">
                            <span class="price-value">&#8377;99</span>
                            <span class="price-duration">/month</span>
                        </div>
                    </div>
                    <div class="price-block" data-billing="yearly">
                        <div class="price">
                            <span class="price-value">&#8377;999</span>
                            <span class="price-duration">/year</span>
                        </div>
                    </div>
                </div>

                <p class="plan-description">Grow from one vehicle to a fleet, with a team guiding you.</p>

                <ul class="feature-list">
                    <li>Everything in Owner</li>
                    <li>Private WhatsApp / Telegram support</li>
                    <li>Monthly business report</li>
                    <li>Personal vehicle-to-fleet growth roadmap with our expert team</li>
                    <li>Clear sell-or-rent recommendation for your vehicle</li>
                    <li>Manage up to 10 vehicles</li>
                </ul>

                <div class="pricing-footer">
                    <?php if ($goldSeatsLeft !== null): ?>
                        <div class="seats-meter" aria-live="polite">
                            <div class="seats-bar"><span style="width:<?= (int)$goldTakenPct ?>%"></span></div>
                            <p class="seats-text">
                                <?php if ($goldFull): ?>
                                    All <?= (int)$goldSeatsTotal ?> seats taken
                                <?php else: ?>
                                    <strong><?= (int)$goldSeatsLeft ?></strong> of <?= (int)$goldSeatsTotal ?> seats left
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <p class="seats-text">Limited to 1,000 founding members</p>
                    <?php endif; ?>

                    <?php if ($goldFull): ?>
                        <a href="<?= BASE_URL ?>/register.php?plan=gold&amp;waitlist=1" class="btn btn-primary">
                            Join the waitlist
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/register.php?plan=gold&amp;billing=monthly"
                           class="btn btn-primary"
                           data-plan-cta
                           data-href-monthly="<?= BASE_URL ?>/register.php?plan=gold&amp;billing=monthly"
                           data-href-yearly="<?= BASE_URL ?>/register.php?plan=gold&amp;billing=yearly">
                            Claim my Gold seat
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- FLEET -->
            <div class="pricing-card">
                <div class="plan-head">
                    <span class="plan-name">Fleet</span>
                </div>

                <div class="price-area">
                    <div class="price">
                        <span class="price-value price-value--text">Let&rsquo;s talk</span>
                    </div>
                </div>

                <p class="plan-description">Custom setup for companies and logistics operators.</p>

                <ul class="feature-list">
                    <li>Tailored to your operation</li>
                    <li>Multi-vehicle &amp; driver management</li>
                    <li>Fleet-wide cost &amp; profit reports</li>
                    <li>AI-assisted business report with clear actions</li>
                    <li>Everything on a single platform</li>
                    <li>Dedicated point of contact</li>
                </ul>

                <div class="pricing-footer">
                    <button type="button" class="btn btn-outline" data-fleet-open>Contact us</button>
                </div>
            </div>
        </div>

        <!-- Assurance -->
        <ul class="pricing-assurance">
            <li>30-day free trial on Owner</li>
            <li>Cancel anytime</li>
            <li>UPI, cards &amp; net banking</li>
        </ul>
        <p class="pricing-fineprint">
            Prices in INR, taxes as applicable. Gold offers guidance and support, not guaranteed income.
        </p>
    </div>

    <!-- Fleet enquiry -->
    <dialog class="fleet-dialog" id="fleetDialog" aria-labelledby="fleetTitle">
        <form class="fleet-form" id="fleetForm" method="post"
              action="<?= BASE_URL ?>/dashbord/asset/api/fleet-enquires.php" novalidate>
            <button type="button" class="fleet-close" data-fleet-close aria-label="Close">&times;</button>

            <h3 id="fleetTitle">Tell us about your fleet</h3>
            <p class="fleet-sub">Share a few details and our team will contact you.</p>

            <div class="fleet-grid">
                <label class="fleet-field">
                    <span>Company name</span>
                    <input type="text" name="company" required maxlength="120" autocomplete="organization">
                </label>
                <label class="fleet-field">
                    <span>Contact person</span>
                    <input type="text" name="name" required maxlength="100" autocomplete="name">
                </label>
                <label class="fleet-field">
                    <span>Phone</span>
                    <input type="tel" name="phone" required maxlength="20" autocomplete="tel" inputmode="tel">
                </label>
                <label class="fleet-field">
                    <span>Email</span>
                    <input type="email" name="email" required maxlength="150" autocomplete="email">
                </label>
                <label class="fleet-field">
                    <span>City</span>
                    <input type="text" name="city" required maxlength="80" autocomplete="address-level2">
                </label>
                <label class="fleet-field">
                    <span>Fleet size</span>
                    <select name="fleet_size" required>
                        <option value="">Select</option>
                        <option>Under 10 vehicles</option>
                        <option>10&ndash;25 vehicles</option>
                        <option>26&ndash;50 vehicles</option>
                        <option>51&ndash;100 vehicles</option>
                        <option>100+ vehicles</option>
                    </select>
                </label>
            </div>

            <div class="fleet-hp" aria-hidden="true">
                <label>Leave blank <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <label class="fleet-consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>I agree to be contacted about my enquiry, as described in the
                    <a href="<?= BASE_URL ?>/privacy.php" target="_blank" rel="noopener">Privacy Policy</a>.</span>
            </label>

            <p class="fleet-status" id="fleetStatus" role="status" aria-live="polite"></p>

            <button type="submit" class="btn btn-primary fleet-submit">Send enquiry</button>
        </form>
    </dialog>
</section>
<!-- ==========================================================
                        ABOUT US
=========================================================== -->
<section class="abt" id="about" aria-labelledby="abt-title">
  <div class="abt-wrap">

    <!-- WHAT WE DO -->
    <div class="abt-row abt-intro">
      <div>
        <h2 class="abt-title" id="abt-title">What Revlo does, in plain words.</h2>
        <p class="abt-lede">
          Revlo is a platform for people who own or run vehicles.
          It turns everyday vehicle records into clear numbers, so owners
          and fleets can make better decisions and spend less.
        </p>
      </div>

      <dl class="abt-roles">
        <div class="abt-role-row">
          <dt><i class="fa-solid fa-car-side" aria-hidden="true"></i>Owners</dt>
          <dd>
            Log your fuel and services. Revlo works out your real running
            cost per kilometre and your cost of ownership, and reminds you
            before service dates and documents lapse. Gold members also get
            a growth roadmap as they add more vehicles.
          </dd>
        </div>
        <div class="abt-role-row">
          <dt><i class="fa-solid fa-truck-fast" aria-hidden="true"></i>Fleets &amp; companies</dt>
          <dd>
            See every vehicle and driver on a single platform, with
            fleet-wide cost and profit reports and an AI-assisted business
            report with clear actions. Our team sets Revlo up around your
            operation.
          </dd>
        </div>
      </dl>
    </div>

    <!-- OUR ROLE -->
    <div class="abt-row abt-note">
      <h3 class="abt-label">Our role</h3>
      <p class="abt-note-text">
        Revlo is a platform. We provide the tools to track and understand
        your vehicles and their costs. We don't employ drivers, and we don't
        own or operate vehicles.
      </p>
    </div>

    <!-- THINGS YOU CAN CHECK -->
    <div class="abt-trust">
      <div class="abt-trust-head">
        <h3 class="abt-trust-title">Check us out before you sign up.</h3>
        <p class="abt-trust-sub">Everything below is on this site, so you can read it first.</p>
      </div>

      <div class="abt-checks">
        <div class="abt-check">
          <span class="abt-check-icon" aria-hidden="true"><i class="fa-solid fa-tag"></i></span>
          <h4>Prices are public</h4>
          <p>Plans start at ₹99 a month, and the Owner plan begins with a 30-day free trial.</p>
          <a class="abt-check-link" href="#pricing">See pricing</a>
        </div>

        <div class="abt-check">
          <span class="abt-check-icon" aria-hidden="true"><i class="fa-solid fa-lock"></i></span>
          <h4>Your data is protected</h4>
          <p>Your vehicle data is encrypted and securely stored. Read how we handle it.</p>
          <a class="abt-check-link" href="<?= BASE_URL ?>/privacy.php">Privacy policy</a>
        </div>

        <div class="abt-check">
          <span class="abt-check-icon" aria-hidden="true"><i class="fa-solid fa-rotate-left"></i></span>
          <h4>Refund terms in writing</h4>
          <p>Read our refund policy before you pay for anything.</p>
          <a class="abt-check-link" href="<?= BASE_URL ?>/refund.php">Refund policy</a>
        </div>

        <div class="abt-check">
          <span class="abt-check-icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
          <h4>Ask us anything</h4>
          <p>Questions before you start? Write to us and a person will reply.</p>
          <a class="abt-check-link" href="mailto:support@revlo.cc">support@revlo.cc</a>
        </div>
      </div>
    </div>

    <!-- BELIEF -->
    <div class="abt-row abt-closing">
      <h3 class="abt-closing-title">We believe every vehicle should be understood.</h3>
      <p class="abt-closing-text">
        When people understand the real cost of ownership, they make better
        decisions, save more money and enjoy every journey.
      </p>
    </div>

  </div>
</section>
<!--=========================================
                FAQ
==========================================-->
<section class="fq" id="faq" aria-labelledby="fq-title">
  <div class="fq-wrap">

    <div class="fq-intro">
      <h2 class="fq-title" id="fq-title">Questions, answered.</h2>
      <p class="fq-lede">
        Short answers about who Revlo is for, what it costs and how your
        data is handled.
      </p>
      <p class="fq-help">
        Can't find yours? Write to
        <a href="mailto:support@revlo.cc">support@revlo.cc</a>
      </p>
    </div>

    <div class="fq-list">

      <details class="fq-item" name="faq" id="faq-who" open>
        <summary class="fq-q">
          <span>Who is Revlo for?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Two groups: owners who want to understand what their vehicles
            really cost, and fleets and companies that manage many vehicles
            and drivers.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-price">
        <summary class="fq-q">
          <span>How much does Revlo cost?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Our launch prices are ₹49 a month or ₹499 a year for the Owner
            plan, and ₹99 a month or ₹999 a year for Gold. Owner starts
            with a 30-day free trial. Fleet pricing is tailored to your
            operation, so we ask you to get in touch. Prices are in INR,
            taxes as applicable.
            <a href="#pricing">See pricing</a>
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-gold">
        <summary class="fq-q">
          <span>What is the Gold plan?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Gold is for owners who want to grow from one vehicle to many. It
            includes everything in Owner, plus up to 10 vehicles, private
            WhatsApp or Telegram support, a monthly business report, a clear
            sell-or-rent recommendation for your vehicle and a personal
            vehicle-to-fleet growth roadmap. It is limited to 1,000 founding
            members, who keep their founding price. Gold offers guidance and
            support, not guaranteed income.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-seats">
        <summary class="fq-q">
          <span>What happens when Gold seats are full?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            A seat is confirmed once your payment is made. When all 1,000 seats
            are taken, you can join the waitlist for when a seat opens.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-vehicles">
        <summary class="fq-q">
          <span>Can I manage more than one vehicle?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Yes. Owner lets you manage up to 3 vehicles and Gold up to 10, so
            you can start with one vehicle and add more as you grow. For
            larger fleets, see the Fleet plan.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-mileage">
        <summary class="fq-q">
          <span>How does Revlo work out my mileage and running cost?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            You log your fuel, services, repairs and daily expenses as they
            happen. Revlo calculates your mileage from your fuel logs and
            works out your running cost per kilometre from what you record.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-fleet">
        <summary class="fq-q">
          <span>How do I get Revlo for my fleet?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Choose Contact us on the Fleet plan and fill in the short form.
            Our team will get in touch to understand your operation and set
            Revlo up around it.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-employ">
        <summary class="fq-q">
          <span>Does Revlo employ drivers or own vehicles?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            No. Revlo is a platform. We don't employ drivers, and we don't own
            or operate vehicles.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-taxi">
        <summary class="fq-q">
          <span>Can I use Revlo for a taxi or commercial vehicle?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Yes. You can register a bike, car, taxi or commercial vehicle,
            log its fuel, maintenance, repairs and daily expenses, and see
            its running cost per kilometre.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-data">
        <summary class="fq-q">
          <span>Is my data secure?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            Your vehicle data is encrypted and securely stored. You can read how
            we handle it in our
            <a href="<?= BASE_URL ?>/privacy.php">privacy policy</a>.
          </p>
        </div>
      </details>

      <details class="fq-item" name="faq" id="faq-cancel">
        <summary class="fq-q">
          <span>Do I need to cancel, and who do I contact?</span>
          <span class="fq-icon" aria-hidden="true"></span>
        </summary>
        <div class="fq-a">
          <p>
            No. Revlo plans do not renew automatically, so there is nothing
            to cancel. You keep access until the end of the period you paid
            for, and you are charged again only if you choose to renew. Our
            <a href="<?= BASE_URL ?>/refund.php">refund policy</a> explains what
            happens to payments. For any other question, write to
            <a href="mailto:support@revlo.cc">support@revlo.cc</a>.
          </p>
        </div>
      </details>

    </div>
  </div>
</section>

<!--=========================================
        CLOSING CALL TO ACTION
     The background photo is optional: if hero-back.jpg
     is missing, the blue gradient shows instead.
==========================================-->
<section class="rcta" id="start" aria-labelledby="rcta-title">
  <div class="rcta-wrap">
    <div class="rcta-panel"
         style="--rcta-image:url('<?= BASE_URL ?>/assets/images/hero/hero-back.jpg')">
      <h2 class="rcta-title" id="rcta-title">Start with what fits you.</h2>
      <p class="rcta-text">
        Owners, fleets and drivers all begin in the same place. Create your
        account and see Revlo for yourself.
      </p>
      <div class="rcta-actions">
        <a class="rcta-btn" href="<?= BASE_URL ?>/register.php">Get started</a>
        <a class="rcta-btn rcta-btn--ghost"
           href="mailto:support@revlo.cc?subject=Revlo%20demo%20request">Book a demo</a>
      </div>
      <p class="rcta-note">Every plan starts with a 30-day free trial. Cancel anytime.</p>
    </div>
  </div>
</section>
</main>
<!-- for the footer -->
<?php include __DIR__ . '/includes/footer.php'; ?>
<!-- few files has removed like audienc.js in bothwhere css too -->
<script src="<?= BASE_URL ?>/assets/js/script.js?v=<?= filemtime(__DIR__ . '/assets/js/script.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/hero.js?v=<?= filemtime(__DIR__ . '/assets/js/hero.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/audience.js?v=<?= filemtime(__DIR__ . '/assets/js/audience.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/platform.js?v=<?= filemtime(__DIR__ . '/assets/js/platform.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/why.js?v=<?= filemtime(__DIR__ . '/assets/js/why.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/how.js?v=<?= filemtime(__DIR__ . '/assets/js/how.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/pricing.js?v=<?= filemtime(__DIR__ . '/assets/js/pricing.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/faq.js?v=<?= filemtime(__DIR__ . '/assets/js/faq.js') ?>"></script>
<script>
    document.getElementById('footer-year').textContent = new Date().getFullYear();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('service-worker.js')
            .then(() => console.log('SW registered'));
    }
</script>
<?php include __DIR__ . '/cookie-consent.php'; ?>
</body>
</html>