<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Fleet Solutions — Coming Soon | Revlo";
$pageDescription = "Revlo Fleet Solutions is coming soon — smarter fleet visibility, vehicle costs, maintenance, utilisation and performance in one place.";
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/fleet.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!-- =========================================================
                    HERO
========================================================= -->

<section class="fleet-hero" id="top">

    <div class="container">

        <div class="fleet-hero-grid">

            <div class="fleet-hero-copy">

                <span class="fleet-kicker">
                    <i class="fa-solid fa-layer-group"></i>
                    REVLO FLEET SOLUTIONS
                </span>

                <h1>
                    One fleet.
                    <span>One clear view.</span>
                </h1>

                <p>
                    Managing multiple vehicles should not mean managing
                    multiple spreadsheets, fuel records and maintenance
                    histories. Revlo Fleet Solutions is being built to
                    bring your fleet's operational picture together.
                </p>

                <div class="fleet-coming-badge">
                    <i class="fa-solid fa-clock"></i>
                    Coming Soon
                </div>

                <div class="fleet-actions">

                    <a href="#fleet-notify"
                       class="fleet-btn fleet-btn-primary">
                        Get Early Access
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <a href="#fleet-capabilities"
                       class="fleet-btn fleet-btn-secondary">
                        See What's Coming
                    </a>

                </div>

                <div class="fleet-proof">

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Fleet visibility
                    </span>

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Cost intelligence
                    </span>

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Performance insights
                    </span>

                </div>

            </div>


            <!-- FLEET PREVIEW -->

            <div class="fleet-dashboard">

                <div class="fleet-window">

                    <div class="fleet-window-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>

                    <strong>Revlo Fleet</strong>

                    <span class="fleet-status">
                        <i class="fa-solid fa-circle"></i>
                        Coming soon
                    </span>

                </div>


                <div class="fleet-dashboard-body">

                    <div class="fleet-dashboard-head">

                        <div>
                            <small>FLEET OVERVIEW</small>
                            <strong>12 Vehicles</strong>
                        </div>

                        <span class="fleet-health">
                            <i class="fa-solid fa-circle-check"></i>
                            Fleet health
                        </span>

                    </div>


                    <div class="fleet-metrics">

                        <div class="fleet-metric">

                            <span>Monthly Running Cost</span>

                            <strong>₹1.84L</strong>

                            <small>Fleet total</small>

                        </div>

                        <div class="fleet-metric">

                            <span>Utilisation</span>

                            <strong>78%</strong>

                            <small>Current period</small>

                        </div>

                        <div class="fleet-metric fleet-metric-good">

                            <span>Vehicles On Road</span>

                            <strong>10 / 12</strong>

                            <small>Operational today</small>

                        </div>

                    </div>


                    <div class="fleet-performance">

                        <div class="fleet-performance-head">

                            <div>
                                <strong>Fleet Performance</strong>
                                <span>Illustrative dashboard view</span>
                            </div>

                            <span>
                                <i></i>
                                Trend
                            </span>

                        </div>

                        <div class="fleet-bars" aria-hidden="true">
                            <span style="height:48%"></span>
                            <span style="height:61%"></span>
                            <span style="height:54%"></span>
                            <span style="height:72%"></span>
                            <span style="height:68%"></span>
                            <span style="height:84%"></span>
                        </div>

                    </div>


                    <div class="fleet-dashboard-foot">

                        <span>
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            Revlo Intelligence
                        </span>

                        <strong>
                            Identify fleet cost opportunities
                            <i class="fa-solid fa-arrow-right"></i>
                        </strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHY FLEET
========================================================= -->

<section class="fleet-problem" data-aos="fade-up">

    <div class="container">

        <div class="fleet-section-heading">

            <span class="fleet-section-tag">
                THE FLEET CHALLENGE
            </span>

            <h2>
                More vehicles create
                <span>more complexity.</span>
            </h2>

            <p>
                As a fleet grows, vehicle-level information becomes
                harder to compare. The challenge is not just collecting
                data — it is turning it into a useful operating picture.
            </p>

        </div>


        <div class="fleet-problem-grid">

            <article class="fleet-problem-card">

                <div class="fleet-problem-icon">
                    <i class="fa-solid fa-table-cells-large"></i>
                </div>

                <span>01</span>

                <h3>Too many records</h3>

                <p>
                    Fuel, service, mileage and vehicle records can
                    quickly become fragmented across different places.
                </p>

            </article>


            <article class="fleet-problem-card">

                <div class="fleet-problem-icon">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </div>

                <span>02</span>

                <h3>Costs are hard to compare</h3>

                <p>
                    A fleet needs vehicle-by-vehicle visibility to
                    understand where operating costs are increasing.
                </p>

            </article>


            <article class="fleet-problem-card">

                <div class="fleet-problem-icon">
                    <i class="fa-solid fa-chart-column"></i>
                </div>

                <span>03</span>

                <h3>Performance needs context</h3>

                <p>
                    Fleet decisions become stronger when utilisation,
                    running cost and vehicle performance can be viewed
                    together.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    CAPABILITIES
========================================================= -->

<section class="fleet-capabilities" id="fleet-capabilities" data-aos="fade-up">

    <div class="container">

        <div class="fleet-section-heading">

            <span class="fleet-section-tag">
                WHAT'S COMING
            </span>

            <h2>
                Built to give fleet owners
                <span>one operating picture.</span>
            </h2>

            <p>
                Revlo Fleet Solutions is being designed around the
                information fleet operators need most.
            </p>

        </div>


        <div class="fleet-feature-grid">

            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-car-side"></i>
                </div>

                <span>01</span>

                <h3>Fleet Overview</h3>

                <p>
                    See your vehicles, their current status and key
                    fleet-level metrics from one place.
                </p>

            </article>


            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-gas-pump"></i>
                </div>

                <span>02</span>

                <h3>Fuel & Running Costs</h3>

                <p>
                    Understand fuel consumption and running costs
                    across individual vehicles and the fleet.
                </p>

            </article>


            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>

                <span>03</span>

                <h3>Maintenance Visibility</h3>

                <p>
                    Keep service activity and upcoming vehicle needs
                    visible before they become operational surprises.
                </p>

            </article>


            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-gauge-high"></i>
                </div>

                <span>04</span>

                <h3>Vehicle Performance</h3>

                <p>
                    Compare mileage, usage and operating performance
                    across vehicles.
                </p>

            </article>


            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <span>05</span>

                <h3>Fleet Analytics</h3>

                <p>
                    Move from individual records to trends that help
                    you understand the fleet as a whole.
                </p>

            </article>


            <article class="fleet-feature-card">

                <div class="fleet-feature-icon">
                    <i class="fa-solid fa-brain"></i>
                </div>

                <span>06</span>

                <h3>Revlo Intelligence</h3>

                <p>
                    Use fleet data to surface patterns, opportunities
                    and decisions that deserve attention.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    VEHICLE → FLEET
========================================================= -->

<section class="fleet-scale" data-aos="fade-up">

    <div class="container">

        <div class="fleet-scale-grid">

            <div class="fleet-scale-copy">

                <span class="fleet-section-tag">
                    FROM ONE TO MANY
                </span>

                <h2>
                    The same ownership
                    intelligence.
                    <span>At fleet scale.</span>
                </h2>

                <p>
                    Revlo starts with understanding the individual
                    vehicle. Fleet Solutions takes that same philosophy
                    and brings it to a larger operation.
                </p>

                <div class="fleet-scale-list">

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Vehicle-level visibility</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Fleet-level comparison</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Cost and performance intelligence</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Actionable operational insights</span>
                    </div>

                </div>

            </div>


            <div class="fleet-scale-visual">

                <div class="fleet-scale-center">

                    <i class="fa-solid fa-layer-group"></i>

                    <strong>YOUR FLEET</strong>

                    <span>One operating picture</span>

                </div>


                <div class="fleet-orbit fleet-orbit-one">
                    <i class="fa-solid fa-gas-pump"></i>
                </div>

                <div class="fleet-orbit fleet-orbit-two">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>

                <div class="fleet-orbit fleet-orbit-three">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <div class="fleet-orbit fleet-orbit-four">
                    <i class="fa-solid fa-car"></i>
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHO IT IS FOR
========================================================= -->

<section class="fleet-audience" data-aos="fade-up">

    <div class="container">

        <div class="fleet-section-heading">

            <span class="fleet-section-tag">
                BUILT FOR FLEET OPERATORS
            </span>

            <h2>
                Designed for businesses
                <span>with vehicles to manage.</span>
            </h2>

            <p>
                Fleet Solutions is being shaped for operators who need
                better visibility as the number of vehicles grows.
            </p>

        </div>


        <div class="fleet-audience-grid">

            <article class="fleet-audience-card">

                <div class="fleet-audience-icon">
                    <i class="fa-solid fa-truck"></i>
                </div>

                <h3>Transport Operators</h3>

                <p>
                    Keep vehicle running costs and operational
                    performance visible across the fleet.
                </p>

            </article>


            <article class="fleet-audience-card">

                <div class="fleet-audience-icon">
                    <i class="fa-solid fa-car"></i>
                </div>

                <h3>Mobility Businesses</h3>

                <p>
                    Understand how multiple earning vehicles are
                    performing as an operating unit.
                </p>

            </article>


            <article class="fleet-audience-card">

                <div class="fleet-audience-icon">
                    <i class="fa-solid fa-building"></i>
                </div>

                <h3>Business Fleets</h3>

                <p>
                    Bring vehicle costs, maintenance and performance
                    into a more structured view.
                </p>

            </article>


            <article class="fleet-audience-card fleet-audience-featured">

                <div class="fleet-audience-icon">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </div>

                <h3>Growing Fleet Owners</h3>

                <p>
                    Build the operating foundation needed to manage
                    a fleet with greater confidence.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    COMING SOON / EARLY ACCESS
========================================================= -->

<section class="fleet-notify" id="fleet-notify" data-aos="fade-up">

    <div class="container">

        <div class="fleet-notify-box">

            <div class="fleet-notify-copy">

                <span class="fleet-section-tag">
                    COMING SOON
                </span>

                <h2>
                    Be among the first
                    <span>to use Revlo Fleet.</span>
                </h2>

                <p>
                    Fleet Solutions is currently in development.
                    Join the early-access list and be notified when
                    the fleet experience is ready.
                </p>

            </div>


            <form class="fleet-notify-form"
                  action="#"
                  method="post"
                  onsubmit="return false;">

                <label for="fleet-email">
                    Email address
                </label>

                <div class="fleet-input-row">

                    <input
                        type="email"
                        id="fleet-email"
                        name="email"
                        placeholder="you@company.com"
                        autocomplete="email"
                        required
                    >

                    <button type="submit"
                            class="fleet-btn fleet-btn-primary">
                        Notify Me
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </div>

                <small>
                    We will only use this to contact you about Fleet Solutions.
                </small>

                <div class="fleet-form-message"
                     role="status"
                     aria-live="polite">
                </div>

            </form>

        </div>

    </div>

</section>


<!-- =========================================================
                    FAQ
========================================================= -->

<section class="fleet-faq" id="fleet-faq" data-aos="fade-up">

    <div class="container">

        <div class="fleet-section-heading">

            <span class="fleet-section-tag">
                FAQ
            </span>

            <h2>
                Fleet Solutions
                <span>is coming.</span>
            </h2>

            <p>
                A few things to know before launch.
            </p>

        </div>


        <div class="fleet-faq-wrapper">

            <div class="fleet-faq-item active">

                <button type="button"
                        class="fleet-faq-question"
                        aria-expanded="true">

                    Is Revlo Fleet available now?

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="fleet-faq-answer">
                    Not yet. Revlo Fleet Solutions is currently marked
                    as Coming Soon while the experience is being developed.
                </div>

            </div>


            <div class="fleet-faq-item">

                <button type="button"
                        class="fleet-faq-question"
                        aria-expanded="false">

                    What will Fleet Solutions help me manage?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="fleet-faq-answer">
                    The planned experience is focused on fleet visibility,
                    vehicle costs, fuel, maintenance, performance and
                    fleet-level intelligence.
                </div>

            </div>


            <div class="fleet-faq-item">

                <button type="button"
                        class="fleet-faq-question"
                        aria-expanded="false">

                    Will I be able to compare vehicles?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="fleet-faq-answer">
                    Vehicle-level comparison is part of the direction for
                    Fleet Solutions, allowing operators to understand
                    differences in usage, cost and performance.
                </div>

            </div>


            <div class="fleet-faq-item">

                <button type="button"
                        class="fleet-faq-question"
                        aria-expanded="false">

                    Can I use Revlo before Fleet launches?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="fleet-faq-answer">
                    Yes. Revlo's existing vehicle ownership products are
                    designed to help you understand individual vehicles.
                    Fleet Solutions extends that philosophy to multiple
                    vehicles.
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FINAL CTA
========================================================= -->

<section class="fleet-final-cta">

    <div class="container">

        <div class="fleet-cta-box">

            <span class="fleet-section-tag">
                REVLO FLEET SOLUTIONS
            </span>

            <h2>
                Your fleet is growing.
                <span>Your visibility should too.</span>
            </h2>

            <p>
                Get early access to a smarter way to understand,
                operate and grow your vehicle fleet.
            </p>

            <div class="fleet-actions">

                <a href="#fleet-notify"
                   class="fleet-btn fleet-btn-white">
                    Get Early Access
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="#fleet-capabilities"
                   class="fleet-btn fleet-btn-ghost">
                    Explore What's Coming
                </a>

            </div>

        </div>

    </div>

</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<script src="<?= BASE_URL ?>/assets/js/fleet.js"></script>

</body>
</html>
