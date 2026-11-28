<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Revlo Pulse™ | Vehicle Performance & Fuel Intelligence";
$pageDescription = "Understand your vehicle with Revlo Pulse™. Track fuel spend, mileage, running cost, refuels and performance in one clear view.";
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/revlo-pulse.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!-- =========================================================
                    PULSE HERO
========================================================== -->

<section class="pulse-public-hero" data-aos="fade-up">

    <div class="container">

        <div class="pulse-hero-grid">

            <div class="pulse-hero-content">

                <span class="pulse-public-badge">
                    <i class="fa-solid fa-wave-square"></i>
                    REVLO PULSE™
                </span>

                <h1>
                    Know Where
                    <span>Every Rupee Goes.</span>
                </h1>

                <p>
                    Pulse turns your vehicle's fuel records, mileage,
                    running costs and performance data into one clear,
                    easy-to-understand picture.
                </p>

                <div class="pulse-public-actions">

                    <a href="<?= BASE_URL ?>/register.php" class="pulse-btn pulse-btn-primary">
                        Start Tracking Free
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <a href="#pulse-preview" class="pulse-btn pulse-btn-secondary">
                        See Pulse
                    </a>

                </div>

                <div class="pulse-hero-note">
                    <i class="fa-solid fa-circle-check"></i>
                    Built around your real vehicle records
                </div>

            </div>


            <!-- PRODUCT PREVIEW -->

            <div class="pulse-dashboard-preview" id="pulse-preview">

                <div class="pulse-window-bar">

                    <div class="pulse-window-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>

                    <span class="pulse-window-title">
                        Pulse™
                    </span>

                    <span class="pulse-live-pill">
                        <i class="fa-solid fa-circle"></i>
                        Live view
                    </span>

                </div>


                <div class="pulse-preview-body">

                    <div class="pulse-preview-heading">

                        <div>
                            <span>ACTIVE VEHICLE</span>
                            <strong>My Vehicle</strong>
                        </div>

                        <div class="pulse-preview-score">
                            <small>Efficiency Score</small>
                            <strong>94%</strong>
                        </div>

                    </div>


                    <div class="pulse-preview-stats">

                        <div class="pulse-preview-stat pulse-stat-orange">
                            <i class="fa-solid fa-droplet"></i>
                            <span>Fuel Spend</span>
                            <strong>₹8,420</strong>
                            <small>Recorded fuel logs</small>
                        </div>

                        <div class="pulse-preview-stat pulse-stat-red">
                            <i class="fa-solid fa-gas-pump"></i>
                            <span>Refuels</span>
                            <strong>14</strong>
                            <small>Fill-ups recorded</small>
                        </div>

                        <div class="pulse-preview-stat pulse-stat-amber">
                            <i class="fa-solid fa-gauge-high"></i>
                            <span>Avg. Mileage</span>
                            <strong>18.6 km/l</strong>
                            <small>Real-world result</small>
                        </div>

                    </div>


                    <div class="pulse-preview-chart">

                        <div class="pulse-preview-chart-head">
                            <div>
                                <strong>Mileage Trend</strong>
                                <span>Last 10 entries</span>
                            </div>

                            <span class="pulse-chart-label">
                                <i></i> km/l
                            </span>
                        </div>

                        <div class="pulse-chart-visual" aria-hidden="true">

                            <svg viewBox="0 0 520 150" preserveAspectRatio="none">

                                <defs>
                                    <linearGradient id="pulseChartFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#fb694c" stop-opacity=".22"/>
                                        <stop offset="100%" stop-color="#fb694c" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>

                                <path
                                    class="pulse-chart-area"
                                    d="M0,112 C45,104 62,84 102,94 C142,104 157,62 201,72 C240,82 255,50 294,59 C330,68 350,42 382,52 C422,64 441,28 475,42 C492,48 506,34 520,24 L520,150 L0,150 Z"
                                />

                                <path
                                    class="pulse-chart-line"
                                    d="M0,112 C45,104 62,84 102,94 C142,104 157,62 201,72 C240,82 255,50 294,59 C330,68 350,42 382,52 C422,64 441,28 475,42 C492,48 506,34 520,24"
                                />

                            </svg>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHAT PULSE DOES
========================================================== -->

<section class="pulse-public-overview" data-aos="fade-up">

    <div class="container">

        <div class="pulse-section-header">

            <span class="pulse-section-tag">
                VEHICLE INTELLIGENCE
            </span>

            <h2>
                Your vehicle creates data.
                <span>Pulse makes sense of it.</span>
            </h2>

            <p>
                Instead of scattered fuel entries and odometer readings,
                Pulse brings the numbers together so you can understand
                what your vehicle is actually costing you and how it is
                performing.
            </p>

        </div>


        <div class="pulse-overview-grid">

            <article class="pulse-overview-card">

                <div class="pulse-overview-icon">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>

                <span>01</span>

                <h3>See Your Fuel Spend</h3>

                <p>
                    Know how much you have spent on fuel and how that
                    spending builds over time.
                </p>

            </article>


            <article class="pulse-overview-card">

                <div class="pulse-overview-icon">
                    <i class="fa-solid fa-gauge-high"></i>
                </div>

                <span>02</span>

                <h3>Measure Real Mileage</h3>

                <p>
                    Use fuel and odometer records to understand your
                    vehicle's real-world efficiency.
                </p>

            </article>


            <article class="pulse-overview-card">

                <div class="pulse-overview-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <span>03</span>

                <h3>Follow Performance</h3>

                <p>
                    See how your mileage changes across refuels instead
                    of relying only on a claimed number.
                </p>

            </article>


            <article class="pulse-overview-card">

                <div class="pulse-overview-icon">
                    <i class="fa-solid fa-receipt"></i>
                </div>

                <span>04</span>

                <h3>Keep Every Refuel</h3>

                <p>
                    Maintain a searchable record of fuel cost, price,
                    litres, odometer and refuel details.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    EFFICIENCY SECTION
========================================================== -->

<section class="pulse-efficiency" data-aos="fade-up">

    <div class="container">

        <div class="pulse-efficiency-grid">

            <div class="pulse-efficiency-copy">

                <span class="pulse-section-tag">
                    REAL-WORLD EFFICIENCY
                </span>

                <h2>
                    Claimed mileage is a number.
                    <span>Your mileage is evidence.</span>
                </h2>

                <p>
                    Pulse uses the fuel and odometer records you create
                    to build a more meaningful picture of how your
                    vehicle performs in the real world.
                </p>

                <div class="pulse-proof-list">

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Compare actual performance with your vehicle's claimed mileage.</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Follow mileage across full-tank checkpoints.</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>See how fuel consumption changes over time.</span>
                    </div>

                </div>

            </div>


            <div class="pulse-efficiency-card">

                <div class="pulse-efficiency-card-top">

                    <div>
                        <span>EFFICIENCY SCORE</span>
                        <strong>94%</strong>
                    </div>

                    <div class="pulse-score-icon">
                        <i class="fa-solid fa-gauge-high"></i>
                    </div>

                </div>


                <div class="pulse-score-track">
                    <span style="width:94%;"></span>
                </div>


                <div class="pulse-score-comparison">

                    <div>
                        <small>Actual mileage</small>
                        <strong>18.6 km/l</strong>
                    </div>

                    <div>
                        <small>Claimed mileage</small>
                        <strong>19.8 km/l</strong>
                    </div>

                </div>


                <div class="pulse-score-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>
                        The score becomes more useful as you build a
                        consistent history of full-tank checkpoints.
                    </span>
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FUEL INTELLIGENCE
========================================================== -->

<section class="pulse-fuel-section" data-aos="fade-up">

    <div class="container">

        <div class="pulse-section-header">

            <span class="pulse-section-tag">
                FUEL INTELLIGENCE
            </span>

            <h2>
                Every fill-up becomes
                <span>useful information.</span>
            </h2>

            <p>
                Pulse turns individual refuels into a continuous record
                of your vehicle's fuel behaviour.
            </p>

        </div>


        <div class="pulse-fuel-layout">

            <div class="pulse-last-refuel">

                <div class="pulse-card-heading">

                    <div>
                        <span>RECENT ACTIVITY</span>
                        <h3>Last Refuel</h3>
                    </div>

                    <i class="fa-solid fa-gas-pump"></i>

                </div>


                <div class="pulse-refuel-date">
                    22 Aug 2026
                </div>


                <div class="pulse-refuel-main">
                    <strong>₹2,450</strong>
                    <span>Fuel Cost</span>
                </div>


                <div class="pulse-refuel-grid">

                    <div>
                        <span>Fuel Price</span>
                        <strong>₹100.00/L</strong>
                    </div>

                    <div>
                        <span>Litres</span>
                        <strong>24.50 L</strong>
                    </div>

                    <div>
                        <span>Odometer</span>
                        <strong>42,860 km</strong>
                    </div>

                    <div>
                        <span>Mileage</span>
                        <strong>18.6 km/l</strong>
                    </div>

                </div>


                <div class="pulse-refuel-location">

                    <div>
                        <i class="fa-solid fa-building"></i>
                        <span>
                            <small>Station</small>
                            City Fuel Station
                        </span>
                    </div>

                    <div>
                        <i class="fa-solid fa-droplet"></i>
                        <span>
                            <small>Fuel Grade</small>
                            Petrol
                        </span>
                    </div>

                </div>

            </div>


            <div class="pulse-fuel-history">

                <div class="pulse-card-heading">

                    <div>
                        <span>YOUR RECORD</span>
                        <h3>Fuel History</h3>
                    </div>

                    <span class="pulse-history-count">
                        Recent entries
                    </span>

                </div>


                <div class="pulse-history-table">

                    <div class="pulse-history-row pulse-history-head">
                        <span>Date</span>
                        <span>Cost</span>
                        <span>Litres</span>
                        <span>Mileage</span>
                    </div>

                    <div class="pulse-history-row">
                        <span>22 Aug</span>
                        <strong>₹2,450</strong>
                        <span>24.50 L</span>
                        <span>18.6 km/l</span>
                    </div>

                    <div class="pulse-history-row">
                        <span>10 Aug</span>
                        <strong>₹2,280</strong>
                        <span>22.80 L</span>
                        <span>19.1 km/l</span>
                    </div>

                    <div class="pulse-history-row">
                        <span>29 Jul</span>
                        <strong>₹2,390</strong>
                        <span>23.90 L</span>
                        <span>18.3 km/l</span>
                    </div>

                    <div class="pulse-history-row">
                        <span>16 Jul</span>
                        <strong>₹2,410</strong>
                        <span>24.10 L</span>
                        <span>18.8 km/l</span>
                    </div>

                </div>


                <div class="pulse-history-note">
                    <i class="fa-solid fa-circle-info"></i>
                    Mileage is calculated from full-tank checkpoints and
                    odometer readings.
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    RANGE / COST
========================================================== -->

<section class="pulse-insight-section" data-aos="fade-up">

    <div class="container">

        <div class="pulse-insight-grid">

            <div class="pulse-range-card">

                <div class="pulse-card-heading">

                    <div>
                        <span>FUEL ESTIMATE</span>
                        <h3>Full Tank Range</h3>
                    </div>

                    <i class="fa-solid fa-route"></i>

                </div>

                <strong class="pulse-range-value">
                    465 km
                </strong>

                <p>
                    Estimated distance on a full 25 L tank at
                    your recorded average mileage.
                </p>

                <div class="pulse-range-bar">
                    <span></span>
                </div>

                <div class="pulse-range-meta">
                    <span>25 L full tank</span>
                    <span>18.6 km/l average</span>
                </div>

            </div>


            <div class="pulse-cost-card">

                <span class="pulse-section-tag">
                    WHY IT MATTERS
                </span>

                <h2>
                    Small changes in efficiency
                    can become real money.
                </h2>

                <p>
                    Pulse gives you the visibility to spot changes in
                    mileage and fuel consumption before they become
                    invisible ownership costs.
                </p>

                <div class="pulse-cost-points">

                    <div>
                        <i class="fa-solid fa-arrow-trend-up"></i>
                        <span>Track efficiency trends</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                        <span>Understand fuel spending</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-chart-simple"></i>
                        <span>Build a stronger ownership record</span>
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    HOW PULSE WORKS
========================================================== -->

<section class="pulse-how" id="how-pulse-works" data-aos="fade-up">

    <div class="container">

        <div class="pulse-section-header">

            <span class="pulse-section-tag">
                HOW PULSE WORKS
            </span>

            <h2>
                Simple records.
                <span>Clearer answers.</span>
            </h2>

            <p>
                Pulse becomes more useful as your vehicle history grows.
                You log the information; Pulse turns it into insight.
            </p>

        </div>


        <div class="pulse-steps">

            <article class="pulse-step">

                <div class="pulse-step-number">01</div>

                <div class="pulse-step-icon">
                    <i class="fa-solid fa-gas-pump"></i>
                </div>

                <h3>Log Your Refuel</h3>

                <p>
                    Record the fuel cost, price, litres and odometer
                    whenever you fill up.
                </p>

            </article>


            <div class="pulse-step-line"></div>


            <article class="pulse-step">

                <div class="pulse-step-number">02</div>

                <div class="pulse-step-icon">
                    <i class="fa-solid fa-database"></i>
                </div>

                <h3>Build Your History</h3>

                <p>
                    Every entry becomes part of your vehicle's growing
                    ownership record.
                </p>

            </article>


            <div class="pulse-step-line"></div>


            <article class="pulse-step">

                <div class="pulse-step-number">03</div>

                <div class="pulse-step-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <h3>Read Your Pulse</h3>

                <p>
                    See fuel spend, mileage, trends and performance
                    from one simple view.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHY PULSE
========================================================== -->

<section class="pulse-why" data-aos="fade-up">

    <div class="container">

        <div class="pulse-why-grid">

            <div class="pulse-why-copy">

                <span class="pulse-section-tag">
                    BUILT FOR OWNERS
                </span>

                <h2>
                    Stop guessing what your
                    vehicle is costing you.
                </h2>

                <p>
                    Fuel bills tell you what you paid. Pulse helps you
                    understand the pattern behind those payments.
                </p>

            </div>


            <div class="pulse-why-list">

                <div class="pulse-why-item">

                    <div>
                        <i class="fa-solid fa-eye"></i>
                    </div>

                    <span>
                        <strong>One clear view</strong>
                        Fuel, mileage and vehicle performance in one place.
                    </span>

                </div>


                <div class="pulse-why-item">

                    <div>
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>

                    <span>
                        <strong>A growing ownership record</strong>
                        Your vehicle history becomes more useful over time.
                    </span>

                </div>


                <div class="pulse-why-item">

                    <div>
                        <i class="fa-solid fa-arrow-trend-up"></i>
                    </div>

                    <span>
                        <strong>Real-world visibility</strong>
                        Understand performance using the data you actually record.
                    </span>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FAQ
========================================================== -->

<section class="pulse-faq" id="pulse-faq" data-aos="fade-up">

    <div class="container">

        <div class="pulse-section-header">

            <span class="pulse-section-tag">
                FAQ
            </span>

            <h2>
                Questions about
                <span>Pulse™?</span>
            </h2>

            <p>
                A quick look at how Revlo Pulse fits into your vehicle ownership journey.
            </p>

        </div>


        <div class="pulse-faq-wrapper">

            <div class="pulse-faq-item active">

                <button type="button" class="pulse-faq-question" aria-expanded="true">

                    What is Revlo Pulse™?

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="pulse-faq-answer">
                    Revlo Pulse™ is the vehicle performance and fuel intelligence
                    layer of Revlo. It brings your fuel records, mileage, running
                    cost and vehicle performance into one clear view.
                </div>

            </div>


            <div class="pulse-faq-item">

                <button type="button" class="pulse-faq-question" aria-expanded="false">

                    How is mileage calculated?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="pulse-faq-answer">
                    Pulse uses fuel entries and odometer readings. Reliable
                    mileage checkpoints are based on full-tank fills, so the
                    result reflects fuel consumed over the measured distance.
                </div>

            </div>


            <div class="pulse-faq-item">

                <button type="button" class="pulse-faq-question" aria-expanded="false">

                    Does Pulse need a lot of data?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="pulse-faq-answer">
                    Pulse becomes more useful as you add more refuel records.
                    Some insights require enough full-tank checkpoints to make
                    the calculation meaningful.
                </div>

            </div>


            <div class="pulse-faq-item">

                <button type="button" class="pulse-faq-question" aria-expanded="false">

                    Can I use Pulse for more than one vehicle?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="pulse-faq-answer">
                    Revlo is designed to let you manage multiple vehicles,
                    with vehicle records and insights kept associated with
                    the selected vehicle.
                </div>

            </div>


            <div class="pulse-faq-item">

                <button type="button" class="pulse-faq-question" aria-expanded="false">

                    Is Pulse the same as Revlo Drive™?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="pulse-faq-answer">
                    No. Drive focuses on understanding journeys and driving
                    activity, while Pulse focuses on the vehicle's fuel,
                    mileage, running-cost and performance picture.
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FINAL CTA
========================================================== -->

<section class="pulse-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="pulse-cta-box">

            <span class="pulse-section-tag">
                START WITH YOUR NEXT REFUEL
            </span>

            <h2>
                Your vehicle already
                has a story.
                <span>Start reading it.</span>
            </h2>

            <p>
                Log your fuel. Build your history. Understand your vehicle
                with Revlo Pulse™.
            </p>

            <div class="pulse-public-actions">

                <a href="<?= BASE_URL ?>/register.php" class="pulse-btn pulse-btn-white">
                    Start Tracking Free
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="<?= BASE_URL ?>/dashboard.php" class="pulse-btn pulse-btn-ghost">
                    Explore Revlo
                </a>

            </div>

        </div>

    </div>

</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<script src="<?= BASE_URL ?>/assets/js/revlo-pulse.js"></script>

</body>
</html>
