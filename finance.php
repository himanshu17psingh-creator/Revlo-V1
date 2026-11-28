<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Revlo Fleet™ | Smart Fleet Management & Finance";
$pageDescription = "Manage vehicles, drivers and costs across your entire fleet. Revlo Fleet™ is built for fleet owners, rental businesses, cab operators and logistics companies who need to know exactly what every vehicle earns and costs.";
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/finance.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!--==========================================================
                    FLEET HERO
===========================================================-->

<section class="finance-hero" data-aos="fade-up">

    <div class="container">

        <div class="finance-hero-grid">

            <div class="finance-content">

                <span class="finance-badge">

                    SMART FLEET MANAGEMENT™

                </span>

                <h1>

                    Manage Every Vehicle.
                    <span>Maximize Every Rupee.</span>

                </h1>

                <p>

                    Revlo Fleet™ gives fleet owners, rental businesses, cab
                    operators and logistics companies complete visibility into
                    every vehicle's cost, revenue and profitability. Track
                    fuel, maintenance, insurance, EMI, driver payouts and
                    every other expense — across your entire fleet, from one
                    dashboard.

                </p>

                <div class="finance-buttons">

                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                        Start Free

                    </a>

                    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">

                        View Dashboard

                    </a>

                </div>

            </div>

            <div class="finance-card">

                <div class="finance-card-header">

                    <h3>

                        Fleet Summary

                    </h3>

                    <span>

                        July 2026

                    </span>

                </div>

                <div class="finance-grid">

                    <div>

                        <small>Total Vehicles</small>

                        <h2>24</h2>

                    </div>

                    <div>

                        <small>Total Revenue</small>

                        <h2>₹8.4L</h2>

                    </div>

                    <div>

                        <small>Net Profit</small>

                        <h2>₹2.1L</h2>

                    </div>

                    <div>

                        <small>Avg Cost / KM</small>

                        <h2>₹5.82</h2>

                    </div>

                </div>

                <div class="finance-score">

                    <span>

                        Fleet Health

                    </span>

                    <strong>

                        88 / 100

                    </strong>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                WHY REVLO FLEET
===========================================================-->

<section class="finance-mission" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">

                WHY REVLO FLEET™

            </span>

            <h2>

                Stop Managing Vehicles One by One.
                <span>Start Managing Your Fleet.</span>

            </h2>

            <p>

                Whether you run 3 taxis or 300 delivery vans, fuel,
                maintenance, insurance and driver costs multiply fast.
                Revlo Fleet™ organizes every vehicle into one intelligent
                dashboard so you always know which vehicles are earning —
                and which ones are quietly costing you money.

            </p>

        </div>

        <div class="finance-mission-grid">

            <div class="mission-card" data-aos="fade-up" data-aos-delay="100">

                <div class="mission-icon">

                    <i class="fa-solid fa-wallet"></i>

                </div>

                <h3>

                    Multi-Vehicle Expense Tracking

                </h3>

                <p>

                    Track every rupee spent on fuel, maintenance, parking,
                    tolls and insurance across your entire fleet.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="200">

                <div class="mission-icon">

                    <i class="fa-solid fa-chart-line"></i>

                </div>

                <h3>

                    Fleet Profitability

                </h3>

                <p>

                    See real profit after fuel, maintenance and driver
                    payouts — per vehicle, per driver, and fleet-wide.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="300">

                <div class="mission-icon">

                    <i class="fa-solid fa-coins"></i>

                </div>

                <h3>

                    Cost Per KM™, Fleet-Wide

                </h3>

                <p>

                    Compare running cost across every vehicle and driver to
                    spot inefficiencies before they add up.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="400">

                <div class="mission-icon">

                    <i class="fa-solid fa-piggy-bank"></i>

                </div>

                <h3>

                    Smart Fleet Savings

                </h3>

                <p>

                    Receive fleet-scale recommendations that reduce costs
                    across every route and vehicle you operate.

                </p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                FLEET SNAPSHOT
===========================================================-->

<section class="finance-snapshot" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">

                FLEET SNAPSHOT

            </span>

            <h2>

                Your Fleet's Financial
                <span>Overview.</span>

            </h2>

            <p>

                One dashboard tells you whether your fleet is profitable,
                expensive to maintain, or running efficiently — across
                every vehicle you operate.

            </p>

        </div>

        <div class="snapshot-grid">

            <div class="snapshot-card">

                <small>Total Revenue</small>

                <h2>₹8,42,500</h2>

                <span class="positive">▲ +12%</span>

            </div>

            <div class="snapshot-card">

                <small>Total Expenses</small>

                <h2>₹3,18,240</h2>

                <span class="negative">▼ -6%</span>

            </div>

            <div class="snapshot-card">

                <small>Net Fleet Profit</small>

                <h2>₹5,24,260</h2>

                <span class="positive">Excellent</span>

            </div>

            <div class="snapshot-card">

                <small>Fleet Health Score</small>

                <h2>88 / 100</h2>

                <span class="score">★★★★☆</span>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
            FLEET EXPENSE INTELLIGENCE
===========================================================-->

<section class="expense-intelligence" data-aos="fade-up">

    <div class="container">

        <div class="expense-grid">

            <div class="expense-table">

                <div class="expense-header">

                    <h3>Fleet Expense Breakdown</h3>

                    <span>This Month</span>

                </div>

                <div class="expense-row">

                    <span>Fuel</span>

                    <strong>₹1,42,400</strong>

                    <small>45%</small>

                </div>

                <div class="expense-row">

                    <span>Driver Payouts</span>

                    <strong>₹62,500</strong>

                    <small>20%</small>

                </div>

                <div class="expense-row">

                    <span>Maintenance</span>

                    <strong>₹38,200</strong>

                    <small>12%</small>

                </div>

                <div class="expense-row">

                    <span>Insurance</span>

                    <strong>₹31,800</strong>

                    <small>10%</small>

                </div>

                <div class="expense-row">

                    <span>FASTag &amp; Tolls</span>

                    <strong>₹14,900</strong>

                    <small>5%</small>

                </div>

                <div class="expense-row">

                    <span>Others</span>

                    <strong>₹28,440</strong>

                    <small>8%</small>

                </div>

            </div>

            <div class="expense-chart-card">

                <h3>Fleet Expense Distribution</h3>

                <div class="chart-canvas-wrap">

                    <canvas
                        id="fleetExpenseChart"
                        data-labels="Fuel,Driver Payouts,Maintenance,Insurance,FASTag &amp; Tolls,Others"
                        data-values="45,20,12,10,5,8"
                    ></canvas>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                COST PER KM — FLEET-WIDE
===========================================================-->

<section class="cost-km" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">

                COST PER KM™ · FLEET-WIDE

            </span>

            <h2>

                Understand Every Kilometre,
                <span>Every Vehicle.</span>

            </h2>

        </div>

        <div class="km-grid">

            <div class="km-card">

                <small>Fleet Average Today</small>

                <h2>₹5.68</h2>

                <p>per KM</p>

            </div>

            <div class="km-card">

                <small>Fleet Monthly Average</small>

                <h2>₹5.82</h2>

                <p>per KM</p>

            </div>

            <div class="km-card">

                <small>Best Performing Vehicle</small>

                <h2>₹4.20</h2>

                <p>per KM</p>

            </div>

            <div class="km-card">

                <small>Fleet Fuel Efficiency</small>

                <h2>16.8</h2>

                <p>KM/L</p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                FLEET PROFIT CALCULATOR
===========================================================-->

<section class="profit-calculator" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">

                FLEET PROFIT ANALYTICS

            </span>

            <h2>

                Calculate Your Fleet's
                <span>Real Profit.</span>

            </h2>

        </div>

        <div class="profit-grid">

            <div class="profit-card">

                <div class="profit-item">

                    <span>Total Revenue</span>

                    <strong>₹8,42,500</strong>

                </div>

                <div class="profit-item">

                    <span>Fuel</span>

                    <strong>₹1,42,400</strong>

                </div>

                <div class="profit-item">

                    <span>Maintenance</span>

                    <strong>₹38,200</strong>

                </div>

                <div class="profit-item">

                    <span>Driver Payouts</span>

                    <strong>₹62,500</strong>

                </div>

                <div class="profit-item">

                    <span>Other Expenses</span>

                    <strong>₹75,140</strong>

                </div>

                <hr>

                <div class="profit-total">

                    <span>Net Fleet Profit</span>

                    <h2>₹5,24,260</h2>

                    <small>62% Profit Margin</small>

                </div>

            </div>

            <div class="profit-insights">

                <h3>Fleet Insights</h3>

                <div class="insight">

                    <i class="fa-solid fa-circle-check"></i>

                    Fleet revenue increased by 12%

                </div>

                <div class="insight">

                    <i class="fa-solid fa-circle-check"></i>

                    Fuel spending reduced fleet-wide this month

                </div>

                <div class="insight">

                    <i class="fa-solid fa-circle-check"></i>

                    Cost per KM improved on 18 of 24 vehicles

                </div>

                <div class="insight">

                    <i class="fa-solid fa-circle-check"></i>

                    Excellent overall fleet profitability

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    AI FLEET ADVISOR
===========================================================-->

<section class="ai-savings" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">
                AI FLEET ADVISOR
            </span>

            <h2>
                Small Insights.
                <span>Fleet-Wide Savings.</span>
            </h2>

            <p>
                Revlo analyzes spending and driving patterns across every
                vehicle in your fleet to help you reduce operating costs
                at scale.
            </p>

        </div>

        <div class="advisor-grid">

            <div class="advisor-card">

                <i class="fa-solid fa-gas-pump"></i>

                <h3>Fuel Optimization</h3>

                <p>
                    Recommended refuelling stations along your most-used
                    routes could save the fleet approximately
                    <strong>₹18,400/month.</strong>
                </p>

            </div>

            <div class="advisor-card">

                <i class="fa-solid fa-gauge-high"></i>

                <h3>Improve Fleet Mileage</h3>

                <p>
                    Vehicles maintaining recommended tyre pressure are
                    showing up to
                    <strong>6% better fuel efficiency.</strong>
                </p>

            </div>

            <div class="advisor-card">

                <i class="fa-solid fa-oil-can"></i>

                <h3>Maintenance Due</h3>

                <p>
                    3 vehicles are due for service. Delaying may increase
                    fleet running costs by
                    <strong>₹22,000/month.</strong>
                </p>

            </div>

            <div class="advisor-card">

                <i class="fa-solid fa-piggy-bank"></i>

                <h3>Fleet-Wide Savings</h3>

                <p>
                    Based on current fleet patterns, Revlo estimates annual
                    savings of
                    <strong>₹4,86,000</strong> across your fleet.
                </p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
            FLEET REMINDERS
===========================================================-->

<section class="finance-reminders" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">
                FLEET REMINDERS
            </span>

            <h2>

                Never Miss a Fleet
                <span>Payment or Renewal.</span>

            </h2>

        </div>

        <div class="reminder-grid">

            <div class="reminder-card">

                <i class="fa-solid fa-building-columns"></i>

                <h3>Next EMI Due</h3>

                <h2>₹42,850</h2>

                <p>Across 5 vehicles, due 18 July 2026</p>

            </div>

            <div class="reminder-card">

                <i class="fa-solid fa-shield-halved"></i>

                <h3>Insurance Renewals</h3>

                <h2>4 Vehicles</h2>

                <p>Renewal due within 30 days</p>

            </div>

            <div class="reminder-card">

                <i class="fa-solid fa-file-circle-check"></i>

                <h3>Road Tax</h3>

                <h2>22 of 24 Active</h2>

                <p>2 vehicles need renewal</p>

            </div>

            <div class="reminder-card">

                <i class="fa-solid fa-car"></i>

                <h3>PUC Certificates</h3>

                <h2>6 Vehicles</h2>

                <p>Renew soon</p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                FLEET HEALTH SCORE
===========================================================-->

<section class="financial-health" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">
                FLEET HEALTH SCORE™
            </span>

            <h2>

                Your Fleet's
                <span>Operational Fitness.</span>

            </h2>

        </div>

        <div class="health-score-grid">

            <div class="score-box">

                <div class="score-circle">

                    <div class="score-inner">

                        <h1>88</h1>

                        <span>Good</span>

                    </div>

                </div>

            </div>

            <div class="score-breakdown">

                <div class="score-item">

                    <span>Fleet Utilization</span>

                    <strong>86</strong>

                </div>

                <div class="score-item">

                    <span>Maintenance Cost</span>

                    <strong>84</strong>

                </div>

                <div class="score-item">

                    <span>Profitability</span>

                    <strong>92</strong>

                </div>

                <div class="score-item">

                    <span>Driver Efficiency</span>

                    <strong>88</strong>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    FLEET REPORTS
===========================================================-->

<section class="finance-reports" data-aos="fade-up">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">
                FLEET REPORTS
            </span>

            <h2>

                Download &amp;
                <span>Share Fleet Reports.</span>

            </h2>

        </div>

        <div class="reports-grid">

            <div class="report-card">

                <i class="fa-solid fa-file-pdf"></i>

                <h3>PDF Report</h3>

                <p>Monthly fleet-wide financial summary.</p>

            </div>

            <div class="report-card">

                <i class="fa-solid fa-file-excel"></i>

                <h3>Excel Export</h3>

                <p>Vehicle-by-vehicle expense analysis.</p>

            </div>

            <div class="report-card">

                <i class="fa-solid fa-envelope"></i>

                <h3>Email Report</h3>

                <p>Send fleet reports to stakeholders instantly.</p>

            </div>

            <div class="report-card">

                <i class="fa-solid fa-print"></i>

                <h3>Print Report</h3>

                <p>Professional printable fleet report.</p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    FAQ
===========================================================-->

<section class="finance-faq">

    <div class="container">

        <div class="finance-section-header">

            <span class="finance-section-tag">
                FAQ
            </span>

            <h2>
                Frequently Asked Questions
            </h2>

        </div>

        <div class="finance-faq-wrapper">

            <!-- FAQ 1 -->
            <div class="finance-faq-item active">

                <button class="finance-faq-question">

                    <span>What is Revlo Fleet™?</span>

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Revlo Fleet™ helps fleet owners, rental businesses,
                        cab operators and logistics companies understand the
                        true cost and profitability of every vehicle they
                        run — from a single dashboard.
                    </p>

                </div>

            </div>

            <!-- FAQ 2 -->
            <div class="finance-faq-item">

                <button class="finance-faq-question">

                    <span>How many vehicles can I manage?</span>

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Whether you run 2 vehicles or 200, each vehicle gets
                        its own financial record while Revlo Fleet™ rolls
                        everything up into one fleet-wide view.
                    </p>

                </div>

            </div>

            <!-- FAQ 3 -->
            <div class="finance-faq-item">

                <button class="finance-faq-question">

                    <span>Can I track driver-wise performance?</span>

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Yes. Revlo Fleet™ tracks earnings, cost and
                        efficiency by driver as well as by vehicle, so you
                        can see who — and what — is actually profitable.
                    </p>

                </div>

            </div>

            <!-- FAQ 4 -->
            <div class="finance-faq-item">

                <button class="finance-faq-question">

                    <span>Is this suitable for cab and rental businesses?</span>

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Absolutely. Revlo Fleet™ is built for cab operators,
                        self-drive and outstation rental companies, and
                        logistics or delivery fleets, alongside traditional
                        owner-operated fleets.
                    </p>

                </div>

            </div>

            <!-- FAQ 5 -->
            <div class="finance-faq-item">

                <button class="finance-faq-question">

                    <span>Does Revlo Fleet™ support EVs as well?</span>

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Yes. Revlo Fleet™ supports petrol, diesel, CNG,
                        hybrid and electric vehicles, all within the same
                        fleet dashboard.
                    </p>

                </div>

            </div>

            <!-- FAQ 6 -->
            <div class="finance-faq-item">

                <button class="finance-faq-question">

                    <span>Is my fleet's data secure?</span>

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="finance-faq-answer">

                    <p>
                        Yes. Your fleet's records belong to you. Revlo
                        protects every vehicle and driver record using
                        secure authentication, encrypted communication, and
                        privacy-focused data handling practices.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    FINAL CTA
===========================================================-->

<section class="finance-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="cta-box">

            <span class="finance-section-tag">

                GET STARTED

            </span>

            <h2>

                Turn Every Vehicle
                Into a Profitable Decision.

            </h2>

            <p>

                Track expenses, monitor driver performance, reduce
                fleet-wide costs and take complete control of your fleet's
                finances with Revlo Fleet™.

            </p>

            <div class="cta-buttons">

                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                    Start Free

                </a>

                <a href="<?= BASE_URL ?>/contact.php" class="btn btn-outline">

                    Schedule Fleet Demo

                </a>

            </div>

        </div>

    </div>

</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script src="<?= BASE_URL ?>/assets/js/finance.js"></script>

</body>
</html>