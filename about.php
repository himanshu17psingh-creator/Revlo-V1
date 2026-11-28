<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/*
 * Revlo About Page
 * ----------------
 * The shared site header/footer remain reusable across the project.
 * The page-specific stylesheet is loaded here so this page only owns
 * its own visual styles.
 */
$page_title = 'About Revlo — Vehicle Intelligence Platform';
$page_description = 'Revlo is a vehicle intelligence platform built to help vehicle owners, mobility operators and fleets understand, manage and improve the economics of every vehicle.';

require_once __DIR__ . '/includes/header.php';
?>

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/about-main.css">

<main class="about-page">

    <!-- =========================================================
         ABOUT HERO
    ========================================================== -->

    <section class="about-hero">

        <div class="about-container">

            <div class="about-hero-content">

                <span class="about-eyebrow">
                    ABOUT REVLO
                </span>

                <h1>
                    Your vehicle is more than a machine.
                    <span>It is an operating asset.</span>
                </h1>

                <p class="about-hero-lead">
                    Revlo is building the intelligence layer for vehicle ownership
                    and mobility — bringing running costs, maintenance, ownership,
                    analytics and business performance into one connected platform.
                </p>

                <div class="about-hero-actions">

                    <a href="<?= BASE_URL ?>/register.php" class="about-btn about-btn-primary">
                        Start Tracking
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>

                    <a href="<?= BASE_URL ?>/index.php#about" class="about-btn about-btn-secondary">
                        Explore Revlo
                    </a>

                </div>

            </div>

            <div class="about-hero-visual" aria-hidden="true">

                <div class="about-orbit about-orbit-one"></div>
                <div class="about-orbit about-orbit-two"></div>

                <div class="about-core">

                    <div class="about-core-mark">
                        R
                    </div>

                    <span>
                        VEHICLE
                    </span>

                    <strong>
                        INTELLIGENCE
                    </strong>

                </div>

                <div class="about-signal about-signal-one">
                    <span class="about-signal-dot"></span>
                    RUNNING COST
                </div>

                <div class="about-signal about-signal-two">
                    <span class="about-signal-dot"></span>
                    MAINTENANCE
                </div>

                <div class="about-signal about-signal-three">
                    <span class="about-signal-dot"></span>
                    PERFORMANCE
                </div>

                <div class="about-signal about-signal-four">
                    <span class="about-signal-dot"></span>
                    OWNERSHIP
                </div>

            </div>

        </div>

    </section>


    <!-- =========================================================
         INTRO
    ========================================================== -->

    <section class="about-intro">

        <div class="about-container about-container-narrow">

            <span class="about-eyebrow">
                WHY REVLO EXISTS
            </span>

            <h2>
                Vehicles generate data every day.
                <span>Most owners never get to use it.</span>
            </h2>

            <p>
                Fuel bills, service records, repairs, insurance, kilometres,
                depreciation, financing and operating expenses all affect the
                real economics of a vehicle. Yet these pieces usually live in
                different places — or are never measured at all.
            </p>

            <p>
                Revlo brings those signals together and turns them into a
                clearer picture of how a vehicle is performing, what it is
                costing and where better decisions can be made.
            </p>

        </div>

    </section>


    <!-- =========================================================
         WHAT WE BUILD
    ========================================================== -->

    <section class="about-platform">

        <div class="about-container">

            <div class="about-section-heading">

                <div>

                    <span class="about-eyebrow">
                        ONE PLATFORM
                    </span>

                    <h2>
                        Everything your vehicle
                        <span>needs to make sense.</span>
                    </h2>

                </div>

                <p>
                    Revlo connects the everyday economics and operational
                    signals of a vehicle into one intelligent experience.
                </p>

            </div>


            <div class="about-product-grid">

                <a href="<?= BASE_URL ?>/drive.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-gas-pump" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">01</span>

                        <h3>
                            Revlo Drive™
                        </h3>

                        <p>
                            Understand fuel, mileage and the everyday running
                            economics of your vehicle.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>


                <a href="<?= BASE_URL ?>/care.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">02</span>

                        <h3>
                            Revlo Care™
                        </h3>

                        <p>
                            Bring maintenance, service history and trusted
                            service relationships into one place.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>


                <a href="<?= BASE_URL ?>/garage-pub.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">03</span>

                        <h3>
                            Revlo Garage™
                        </h3>

                        <p>
                            Create a digital vehicle vault for ownership,
                            records and the important details behind every vehicle.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>


                <a href="<?= BASE_URL ?>/revlo-pulse.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">04</span>

                        <h3>
                            Revlo Pulse™
                        </h3>

                        <p>
                            Turn vehicle data into analytics, trends and
                            practical performance insights.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>


                <a href="<?= BASE_URL ?>/finance.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">05</span>

                        <h3>
                            Revlo Fleet™
                        </h3>

                        <p>
                            Track running costs, expenses and profitability
                            across vehicles and mobility operations.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>


                <a href="<?= BASE_URL ?>/intelligence.php" class="about-product-card">

                    <div class="about-product-icon">
                        <i class="fa-solid fa-brain" aria-hidden="true"></i>
                    </div>

                    <div class="about-product-copy">

                        <span class="about-product-number">06</span>

                        <h3>
                            Revlo Intelligence™
                        </h3>

                        <p>
                            Turn the numbers into recommendations and smarter
                            decisions for the road ahead.
                        </p>

                    </div>

                    <i class="fa-solid fa-arrow-up-right-from-square about-card-arrow" aria-hidden="true"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- =========================================================
         MISSION
    ========================================================== -->

    <section class="about-mission">

        <div class="about-container">

            <div class="about-mission-card">

                <div class="about-mission-label">
                    OUR MISSION
                </div>

                <div class="about-mission-content">

                    <h2>
                        Make every vehicle
                        <span>measurable, understandable and smarter.</span>
                    </h2>

                    <p>
                        We believe better vehicle decisions should not require
                        spreadsheets, scattered records or guesswork. Revlo is
                        designed to make the economics and operational health of
                        a vehicle easier to see — and easier to act on.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================================
         WHO WE SERVE
    ========================================================== -->

    <section class="about-audience">

        <div class="about-container">

            <div class="about-section-heading about-section-heading-centered">

                <span class="about-eyebrow">
                    BUILT FOR THE VEHICLES THAT MOVE BUSINESS
                </span>

                <h2>
                    From one vehicle
                    <span>to an entire operation.</span>
                </h2>

                <p>
                    Revlo is designed around the different ways people and
                    businesses depend on vehicles.
                </p>

            </div>


            <div class="about-audience-grid">

                <article class="about-audience-card">

                    <div class="about-audience-icon">
                        <i class="fa-solid fa-car" aria-hidden="true"></i>
                    </div>

                    <span>
                        INDIVIDUAL OWNERS
                    </span>

                    <h3>
                        Own smarter.
                    </h3>

                    <p>
                        Know what your vehicle costs, how it is performing and
                        what ownership decisions make financial sense.
                    </p>

                </article>


                <article class="about-audience-card">

                    <div class="about-audience-icon">
                        <i class="fa-solid fa-route" aria-hidden="true"></i>
                    </div>

                    <span>
                        MOBILITY OPERATORS
                    </span>

                    <h3>
                        Run with clarity.
                    </h3>

                    <p>
                        Understand vehicle economics, running costs and the
                        signals that influence operational performance.
                    </p>

                </article>


                <article class="about-audience-card">

                    <div class="about-audience-icon">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    </div>

                    <span>
                        FLEETS
                    </span>

                    <h3>
                        Scale intelligently.
                    </h3>

                    <p>
                        Bring vehicle-level data together to make better
                        decisions across a growing fleet.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- =========================================================
         PRINCIPLES
    ========================================================== -->

    <section class="about-principles">

        <div class="about-container">

            <div class="about-principles-layout">

                <div class="about-principles-heading">

                    <span class="about-eyebrow">
                        THE REVLO APPROACH
                    </span>

                    <h2>
                        Intelligence should
                        <span>lead to action.</span>
                    </h2>

                    <p>
                        Data is only useful when it helps someone make a
                        better decision. That principle shapes how we build Revlo.
                    </p>

                </div>


                <div class="about-principles-list">

                    <div class="about-principle">

                        <span class="about-principle-index">
                            01
                        </span>

                        <div>

                            <h3>
                                Clarity over complexity
                            </h3>

                            <p>
                                Turn scattered vehicle information into a
                                picture people can understand quickly.
                            </p>

                        </div>

                    </div>


                    <div class="about-principle">

                        <span class="about-principle-index">
                            02
                        </span>

                        <div>

                            <h3>
                                Economics at the centre
                            </h3>

                            <p>
                                Look beyond the purchase price and understand
                                what a vehicle really costs to run and own.
                            </p>

                        </div>

                    </div>


                    <div class="about-principle">

                        <span class="about-principle-index">
                            03
                        </span>

                        <div>

                            <h3>
                                Intelligence that earns its place
                            </h3>

                            <p>
                                Recommendations should be useful, explainable
                                and connected to real vehicle decisions.
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================================
         CTA
    ========================================================== -->

    <section class="about-cta">

        <div class="about-container">

            <div class="about-cta-card">

                <div class="about-cta-glow about-cta-glow-one"></div>
                <div class="about-cta-glow about-cta-glow-two"></div>

                <div class="about-cta-content">

                    <span class="about-eyebrow">
                        THE ROAD AHEAD
                    </span>

                    <h2>
                        Start seeing your vehicle
                        <span>differently.</span>
                    </h2>

                    <p>
                        Bring your vehicle data together and make every
                        kilometre, every rupee and every decision count.
                    </p>

                    <a href="<?= BASE_URL ?>/register.php" class="about-btn about-btn-light">

                        Start Tracking

                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>

                    </a>

                </div>

            </div>

        </div>

    </section>

</main>

<?php
require_once __DIR__ . '/includes/footer.php';

?>
