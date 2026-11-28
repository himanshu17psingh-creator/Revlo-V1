<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Grow Your Mobility Business | Revlo";
$pageDescription = "Run your vehicle like a business. Track earnings, operating costs, real profit and vehicle performance with Revlo.";
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/mobility.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!-- =========================================================
                    HERO
========================================================= -->

<section class="mobility-hero" id="top">

    <div class="container">

        <div class="mobility-hero-grid">

            <div class="mobility-hero-copy">

                <span class="mobility-kicker">
                    <i class="fa-solid fa-bolt"></i>
                    REVLO PRO
                </span>

                <h1>
                    Your vehicle
                    <span>is a business.</span>
                    Run it like one.
                </h1>

                <p>
                    Built for people who earn from their vehicles.
                    Track earnings, fuel, operating costs and real
                    profitability — then use the data to make smarter
                    business decisions.
                </p>

                <div class="mobility-actions">

                    <a href="<?= BASE_URL ?>/register.php"
                       class="mobility-btn mobility-btn-primary">
                        Start Tracking
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <a href="#mobility-how"
                       class="mobility-btn mobility-btn-secondary">
                        See How It Works
                    </a>

                </div>

                <div class="mobility-proof">

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Know your real profit
                    </span>

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Reduce operating costs
                    </span>

                    <span>
                        <i class="fa-solid fa-check"></i>
                        Grow into fleet
                    </span>

                </div>

            </div>


            <!-- BUSINESS SNAPSHOT -->

            <div class="mobility-dashboard">

                <div class="mobility-window">

                    <div class="mobility-window-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>

                    <strong>Revlo Pro</strong>

                    <span class="mobility-live">
                        <i class="fa-solid fa-circle"></i>
                        Business view
                    </span>

                </div>


                <div class="mobility-dashboard-body">

                    <div class="mobility-dashboard-head">

                        <div>
                            <small>BUSINESS SNAPSHOT</small>
                            <strong>Vehicle #01</strong>
                        </div>

                        <span class="mobility-health">
                            <i class="fa-solid fa-circle-check"></i>
                            On track
                        </span>

                    </div>


                    <div class="mobility-metrics">

                        <div class="mobility-metric">

                            <span>Revenue</span>

                            <strong>₹58,400</strong>

                            <small>
                                <i class="fa-solid fa-arrow-up"></i>
                                This month
                            </small>

                        </div>

                        <div class="mobility-metric">

                            <span>Operating Cost</span>

                            <strong>₹31,250</strong>

                            <small>Fuel + running costs</small>

                        </div>

                        <div class="mobility-metric mobility-metric-profit">

                            <span>Estimated Profit</span>

                            <strong>₹27,150</strong>

                            <small>After operating costs</small>

                        </div>

                    </div>


                    <div class="mobility-performance">

                        <div class="mobility-performance-head">

                            <div>
                                <strong>Business Performance</strong>
                                <span>Last 6 periods</span>
                            </div>

                            <span>
                                <i></i>
                                Profit
                            </span>

                        </div>


                        <div class="mobility-bars" aria-hidden="true">

                            <span style="height:42%"></span>
                            <span style="height:56%"></span>
                            <span style="height:48%"></span>
                            <span style="height:70%"></span>
                            <span style="height:64%"></span>
                            <span style="height:86%"></span>

                        </div>

                    </div>


                    <div class="mobility-dashboard-foot">

                        <span>
                            <i class="fa-solid fa-lightbulb"></i>
                            Revlo Intelligence
                        </span>

                        <strong>
                            Review your operating cost trend
                            <i class="fa-solid fa-arrow-right"></i>
                        </strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    THE PROBLEM
========================================================= -->

<section class="mobility-problem" data-aos="fade-up">

    <div class="container">

        <div class="mobility-section-heading">

            <span class="mobility-section-tag">
                THE REAL PROBLEM
            </span>

            <h2>
                Revenue is easy to see.
                <span>Profit is not.</span>
            </h2>

            <p>
                When you earn through your vehicle, fuel, maintenance,
                repairs and other operating expenses quietly reduce what
                you actually take home.
            </p>

        </div>


        <div class="mobility-problem-grid">

            <article class="mobility-problem-card">

                <div class="mobility-problem-icon">
                    <i class="fa-solid fa-money-bill-trend-up"></i>
                </div>

                <span>01</span>

                <h3>You see earnings</h3>

                <p>
                    Platform earnings can look strong until the cost
                    of running the vehicle is accounted for.
                </p>

            </article>


            <article class="mobility-problem-card">

                <div class="mobility-problem-icon">
                    <i class="fa-solid fa-gas-pump"></i>
                </div>

                <span>02</span>

                <h3>Costs keep moving</h3>

                <p>
                    Fuel and everyday operating expenses can change
                    the economics of each working day.
                </p>

            </article>


            <article class="mobility-problem-card">

                <div class="mobility-problem-icon">
                    <i class="fa-solid fa-calculator"></i>
                </div>

                <span>03</span>

                <h3>Profit needs context</h3>

                <p>
                    You need the relationship between earnings,
                    vehicle usage and operating costs — not just
                    one number.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHAT REVLO PRO DOES
========================================================= -->

<section class="mobility-platform" data-aos="fade-up">

    <div class="container">

        <div class="mobility-section-heading">

            <span class="mobility-section-tag">
                REVLO PRO
            </span>

            <h2>
                One operating picture.
                <span>Better business decisions.</span>
            </h2>

            <p>
                Revlo Pro brings the vehicle and the business together,
                so you can understand performance beyond the top-line
                earning number.
            </p>

        </div>


        <div class="mobility-feature-grid">

            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-wallet"></i>
                </div>

                <span>01</span>

                <h3>Track Earnings</h3>

                <p>
                    Keep your earnings view alongside the vehicle
                    activity that generates them.
                </p>

            </article>


            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>

                <span>02</span>

                <h3>Know Real Profit</h3>

                <p>
                    Move beyond gross earnings and understand the
                    impact of operating costs on your business.
                </p>

            </article>


            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-gas-pump"></i>
                </div>

                <span>03</span>

                <h3>Reduce Operating Costs</h3>

                <p>
                    Use fuel and vehicle records to identify where
                    everyday running costs are affecting performance.
                </p>

            </article>


            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-brain"></i>
                </div>

                <span>04</span>

                <h3>Get Intelligent Recommendations</h3>

                <p>
                    Revlo Intelligence can turn your operating data
                    into recommendations that support better decisions.
                </p>

            </article>


            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <span>05</span>

                <h3>Follow Performance</h3>

                <p>
                    Understand how the vehicle is performing over time
                    instead of managing every period in isolation.
                </p>

            </article>


            <article class="mobility-feature-card">

                <div class="mobility-feature-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </div>

                <span>06</span>

                <h3>Business-Ready Reports</h3>

                <p>
                    Build a clearer record of vehicle activity,
                    operating costs and business performance.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    PROFITABILITY
========================================================= -->

<section class="mobility-profit" data-aos="fade-up">

    <div class="container">

        <div class="mobility-profit-grid">

            <div class="mobility-profit-copy">

                <span class="mobility-section-tag">
                    REAL PROFITABILITY
                </span>

                <h2>
                    Know what the vehicle
                    <span>actually earns.</span>
                </h2>

                <p>
                    The goal is not to make your dashboard look busy.
                    It is to make the economics of your vehicle easier
                    to understand.
                </p>

                <div class="mobility-profit-list">

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>See earnings alongside operating costs.</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Understand fuel as a business expense.</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Identify changes in vehicle performance.</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Use your history to make better decisions.</span>
                    </div>

                </div>

            </div>


            <div class="mobility-profit-card">

                <div class="mobility-profit-top">

                    <div>
                        <span>MONTHLY BUSINESS VIEW</span>
                        <strong>₹27,150</strong>
                        <small>Estimated operating profit</small>
                    </div>

                    <div class="mobility-profit-icon">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>

                </div>


                <div class="mobility-profit-breakdown">

                    <div>

                        <span>Gross Earnings</span>

                        <strong>₹58,400</strong>

                    </div>

                    <div>

                        <span>Fuel & Running Costs</span>

                        <strong>− ₹31,250</strong>

                    </div>

                    <div class="mobility-profit-result">

                        <span>Operating Profit</span>

                        <strong>₹27,150</strong>

                    </div>

                </div>


                <div class="mobility-profit-note">

                    <i class="fa-solid fa-circle-info"></i>

                    <span>
                        Example business view for illustration.
                        Your actual results depend on the records
                        you enter.
                    </span>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    WHO IT IS FOR
========================================================= -->

<section class="mobility-audience" data-aos="fade-up">

    <div class="container">

        <div class="mobility-section-heading">

            <span class="mobility-section-tag">
                BUILT FOR MOBILITY EARNERS
            </span>

            <h2>
                One vehicle.
                <span>A business built around it.</span>
            </h2>

            <p>
                Revlo Pro is designed for people who earn from vehicles
                and want clearer visibility into the business behind them.
            </p>

        </div>


        <div class="mobility-audience-grid">

            <article class="mobility-audience-card">

                <i class="fa-solid fa-taxi"></i>

                <h3>Ride-Hailing Drivers</h3>

                <p>
                    Understand earnings and operating costs across
                    your working vehicle.
                </p>

                <span>Ola • Uber • Rapido</span>

            </article>


            <article class="mobility-audience-card">

                <i class="fa-solid fa-motorcycle"></i>

                <h3>Delivery Partners</h3>

                <p>
                    Keep vehicle running costs visible while you
                    earn through daily deliveries.
                </p>

                <span>Vehicle-based delivery</span>

            </article>


            <article class="mobility-audience-card">

                <i class="fa-solid fa-car-side"></i>

                <h3>Independent Vehicle Earners</h3>

                <p>
                    Treat your vehicle like a small business and
                    understand what it contributes to your income.
                </p>

                <span>Cars • Bikes • EVs</span>

            </article>


            <article class="mobility-audience-card mobility-audience-featured">

                <div class="mobility-audience-badge">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                    NEXT STEP
                </div>

                <i class="fa-solid fa-truck"></i>

                <h3>Growing Into Fleet</h3>

                <p>
                    Build a stronger operating history today and
                    create a foundation for managing more vehicles.
                </p>

                <span>Grow into Fleet</span>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    HOW IT WORKS
========================================================= -->

<section class="mobility-how" id="mobility-how" data-aos="fade-up">

    <div class="container">

        <div class="mobility-section-heading">

            <span class="mobility-section-tag">
                HOW IT WORKS
            </span>

            <h2>
                From vehicle records
                <span>to business insight.</span>
            </h2>

            <p>
                Start with the information you already have. Build
                a clearer picture as your vehicle history grows.
            </p>

        </div>


        <div class="mobility-steps">

            <article class="mobility-step">

                <div class="mobility-step-number">01</div>

                <div class="mobility-step-icon">
                    <i class="fa-solid fa-database"></i>
                </div>

                <h3>Record</h3>

                <p>
                    Keep your vehicle, fuel, mileage and business
                    activity records together.
                </p>

            </article>


            <div class="mobility-step-connector">
                <i class="fa-solid fa-arrow-right"></i>
            </div>


            <article class="mobility-step">

                <div class="mobility-step-number">02</div>

                <div class="mobility-step-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <h3>Understand</h3>

                <p>
                    See the relationship between earnings, usage
                    and operating costs.
                </p>

            </article>


            <div class="mobility-step-connector">
                <i class="fa-solid fa-arrow-right"></i>
            </div>


            <article class="mobility-step">

                <div class="mobility-step-number">03</div>

                <div class="mobility-step-icon">
                    <i class="fa-solid fa-brain"></i>
                </div>

                <h3>Improve</h3>

                <p>
                    Use Revlo Intelligence and your history to make
                    better operating decisions.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- =========================================================
                    GROW INTO FLEET
========================================================= -->

<section class="mobility-growth" data-aos="fade-up">

    <div class="container">

        <div class="mobility-growth-box">

            <div class="mobility-growth-copy">

                <span class="mobility-section-tag">
                    THINK BEYOND ONE VEHICLE
                </span>

                <h2>
                    Start with one.
                    <span>Build toward more.</span>
                </h2>

                <p>
                    Your first vehicle can become the beginning of a
                    larger mobility business. Revlo Pro is designed
                    around that progression.
                </p>

            </div>


            <div class="mobility-growth-path">

                <div class="mobility-growth-node active">

                    <span>01</span>

                    <i class="fa-solid fa-car"></i>

                    <strong>One Vehicle</strong>

                </div>


                <div class="mobility-growth-line"></div>


                <div class="mobility-growth-node">

                    <span>02</span>

                    <i class="fa-solid fa-chart-line"></i>

                    <strong>Understand Profit</strong>

                </div>


                <div class="mobility-growth-line"></div>


                <div class="mobility-growth-node">

                    <span>03</span>

                    <i class="fa-solid fa-truck"></i>

                    <strong>Grow into Fleet</strong>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FAQ
========================================================= -->

<section class="mobility-faq" id="mobility-faq" data-aos="fade-up">

    <div class="container">

        <div class="mobility-section-heading">

            <span class="mobility-section-tag">
                FAQ
            </span>

            <h2>
                Questions about
                <span>Revlo Pro?</span>
            </h2>

            <p>
                A quick look at the mobility-business solution.
            </p>

        </div>


        <div class="mobility-faq-wrapper">

            <div class="mobility-faq-item active">

                <button type="button"
                        class="mobility-faq-question"
                        aria-expanded="true">

                    Who is Revlo Pro for?

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="mobility-faq-answer">

                    Revlo Pro is built for people who earn from their
                    vehicles, including ride-hailing drivers, delivery
                    partners and independent vehicle-based earners.

                </div>

            </div>


            <div class="mobility-faq-item">

                <button type="button"
                        class="mobility-faq-question"
                        aria-expanded="false">

                    What can I track?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="mobility-faq-answer">

                    The solution is designed around earnings, vehicle
                    activity, fuel, operating costs, performance analytics
                    and business reporting.

                </div>

            </div>


            <div class="mobility-faq-item">

                <button type="button"
                        class="mobility-faq-question"
                        aria-expanded="false">

                    Can Revlo help me understand real profit?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="mobility-faq-answer">

                    Yes. The goal is to view earnings together with
                    operating costs so that the economics of the vehicle
                    are easier to understand.

                </div>

            </div>


            <div class="mobility-faq-item">

                <button type="button"
                        class="mobility-faq-question"
                        aria-expanded="false">

                    Does this replace Revlo Drive, Care or Pulse?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="mobility-faq-answer">

                    No. Revlo Pro is the business-oriented solution.
                    The broader Revlo ecosystem can provide vehicle,
                    fuel, maintenance and intelligence capabilities
                    around the business.

                </div>

            </div>


            <div class="mobility-faq-item">

                <button type="button"
                        class="mobility-faq-question"
                        aria-expanded="false">

                    Can I grow into managing multiple vehicles?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="mobility-faq-answer">

                    Growing into fleet is part of the Revlo Pro vision.
                    Fleet-specific capabilities are intended to support
                    the next stage as your mobility operation grows.

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
                    FINAL CTA
========================================================= -->

<section class="mobility-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="mobility-cta-box">

            <span class="mobility-section-tag">
                REVLO PRO
            </span>

            <h2>
                Stop managing
                <span>earnings alone.</span>
            </h2>

            <p>
                Understand the vehicle behind your income,
                reduce operating costs and build a smarter
                mobility business.
            </p>

            <div class="mobility-actions">

                <a href="<?= BASE_URL ?>/register.php"
                   class="mobility-btn mobility-btn-white">
                    Start Tracking
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="#mobility-faq"
                   class="mobility-btn mobility-btn-ghost">
                    Have Questions?
                </a>

            </div>

        </div>

    </div>

</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>


<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<script src="<?= BASE_URL ?>/assets/js/mobility.js"></script>

</body>
</html>
