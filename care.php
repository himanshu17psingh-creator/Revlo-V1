<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Revlo Care™ | Smart Vehicle Maintenance";
$pageDescription = "Track service history, maintenance schedules, vehicle health, repairs and reminders with Revlo Care™.";
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/care.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!--==========================================================
                    CARE HERO
===========================================================-->

<section class="care-hero" data-aos="fade-up">

    <div class="container">

        <div class="care-hero-grid">

            <div class="care-content">

                <span class="care-badge">

                    SMART VEHICLE MAINTENANCE™

                </span>

                <h1>

                    Keep Your Vehicle
                    <span>Healthy.</span>

                    Every Journey.

                </h1>

                <p>

                    Revlo Care™ is your intelligent vehicle maintenance companion.
                    Track every service, monitor vehicle health, receive maintenance
                    reminders and build a complete digital service history that protects
                    your investment and improves resale value.

                </p>

                <div class="care-buttons">

                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                        Start Free

                    </a>

                    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">

                        Explore Dashboard

                    </a>

                </div>

            </div>

            <div class="care-card">

                <div class="care-card-header">

                    <h3>

                        Vehicle Health

                    </h3>

                    <span>

                        Excellent

                    </span>

                </div>

                <div class="care-grid">

                    <div>

                        <small>Health Score</small>

                        <h2>94%</h2>

                    </div>

                    <div>

                        <small>Oil Life</small>

                        <h2>72%</h2>

                    </div>

                    <div>

                        <small>Battery</small>

                        <h2>98%</h2>

                    </div>

                    <div>

                        <small>Next Service</small>

                        <h2>850 KM</h2>

                    </div>

                </div>

                <div class="care-score">

                    <span>

                        Maintenance Status

                    </span>

                    <strong>

                        Everything Looks Great

                    </strong>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                WHY REVLO CARE
===========================================================-->

<section class="care-mission" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">

                WHY REVLO CARE™

            </span>

            <h2>

                Maintenance Should Be
                <span>Simple.</span>

            </h2>

            <p>

                Most vehicle owners lose track of service records,
                forget maintenance schedules and only discover
                problems after expensive repairs. Revlo Care™
                organizes everything in one intelligent platform.

            </p>

        </div>

        <div class="care-mission-grid">

            <div class="mission-card" data-aos="fade-up" data-aos-delay="100">

                <div class="mission-icon">

                    <i class="fa-solid fa-book-medical"></i>

                </div>

                <h3>

                    Digital Service Book

                </h3>

                <p>

                    Every service, repair and maintenance record is
                    securely stored forever in one organized timeline.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="200">

                <div class="mission-icon">

                    <i class="fa-solid fa-bell"></i>

                </div>

                <h3>

                    Smart Reminders

                </h3>

                <p>

                    Never miss an oil change, tyre rotation or
                    scheduled service again with intelligent reminders.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="300">

                <div class="mission-icon">

                    <i class="fa-solid fa-heart-pulse"></i>

                </div>

                <h3>

                    Vehicle Health

                </h3>

                <p>

                    Understand your vehicle's overall condition through
                    maintenance insights and health analytics.

                </p>

            </div>

            <div class="mission-card" data-aos="fade-up" data-aos-delay="400">

                <div class="mission-icon">

                    <i class="fa-solid fa-chart-line"></i>

                </div>

                <h3>

                    Better Resale Value

                </h3>

                <p>

                    A complete maintenance history builds buyer trust
                    and increases your vehicle's resale value.

                </p>

            </div>

        </div>

    </div>

</section>


<!--==========================================================
                    CORE FEATURES
===========================================================-->

<section class="care-features" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">
                CARE FEATURES
            </span>

            <h2>
                Everything Your Vehicle
                <span>Needs.</span>
            </h2>

            <p>
                Revlo Care™ keeps every maintenance activity,
                repair, reminder and service record organized
                in one intelligent platform.
            </p>

        </div>

        <div class="care-feature-grid">

            <div class="care-feature-card">

                <div class="care-feature-top">
                    <i class="fa-solid fa-book-medical"></i>
                    <span>Digital Records</span>
                </div>

                <h3>Digital Service Book</h3>

                <p>
                    Store every maintenance record,
                    invoice and workshop visit in one
                    secure digital timeline.
                </p>

            </div>

            <div class="care-feature-card">

                <div class="care-feature-top">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>Maintenance</span>
                </div>

                <h3>Preventive Maintenance</h3>

                <p>
                    Receive intelligent reminders before
                    expensive repairs become necessary.
                </p>

            </div>

            <div class="care-feature-card">

                <div class="care-feature-top">
                    <i class="fa-solid fa-gears"></i>
                    <span>Repairs</span>
                </div>

                <h3>Repair History</h3>

                <p>
                    Every replaced component and repair
                    remains permanently attached to your
                    vehicle profile.
                </p>

            </div>

            <div class="care-feature-card">

                <div class="care-feature-top">
                    <i class="fa-solid fa-heart-pulse"></i>
                    <span>Health</span>
                </div>

                <h3>Vehicle Health Analytics</h3>

                <p>
                    Understand your vehicle's condition
                    through intelligent maintenance
                    insights and health scoring.
                </p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                DIGITAL SERVICE BOOK
===========================================================-->

<section class="service-book" data-aos="fade-up">

    <div class="container">

        <div class="service-book-grid">

            <div class="service-book-content">

                <span class="care-section-tag">

                    DIGITAL SERVICE BOOK

                </span>

                <h2>

                    Every Service.
                    <span>Forever.</span>

                </h2>

                <p>

                    Forget paper invoices and lost service
                    records. Every oil change, repair,
                    inspection and replacement is securely
                    stored and available anytime.

                </p>

                <div class="service-highlights">

                    <div class="service-item">

                        <i class="fa-solid fa-circle-check"></i>

                        Lifetime service history

                    </div>

                    <div class="service-item">

                        <i class="fa-solid fa-circle-check"></i>

                        Upload invoices & bills

                    </div>

                    <div class="service-item">

                        <i class="fa-solid fa-circle-check"></i>

                        Track workshop visits

                    </div>

                    <div class="service-item">

                        <i class="fa-solid fa-circle-check"></i>

                        Improve resale value

                    </div>

                </div>

            </div>

            <div class="service-dashboard">

                <div class="dashboard-header">

                    <h3>

                        Service History

                    </h3>

                    <span>

                        Updated Today

                    </span>

                </div>

                <div class="timeline-card">

                    <div class="timeline-item">

                        <div class="timeline-dot"></div>

                        <div>

                            <h4>Engine Oil Changed</h4>

                            <small>12 July 2026</small>

                        </div>

                    </div>

                    <div class="timeline-item">

                        <div class="timeline-dot"></div>

                        <div>

                            <h4>Brake Pads Replaced</h4>

                            <small>28 May 2026</small>

                        </div>

                    </div>

                    <div class="timeline-item">

                        <div class="timeline-dot"></div>

                        <div>

                            <h4>Wheel Alignment</h4>

                            <small>15 March 2026</small>

                        </div>

                    </div>

                    <div class="timeline-item">

                        <div class="timeline-dot"></div>

                        <div>

                            <h4>Battery Inspection</h4>

                            <small>08 January 2026</small>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
            MAINTENANCE TIMELINE
===========================================================-->

<section class="maintenance-section" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">

                SMART MAINTENANCE

            </span>

            <h2>

                Never Miss
                <span>Important Maintenance.</span>

            </h2>

            <p>

                Revlo continuously monitors your vehicle
                schedule and reminds you before important
                maintenance is due.

            </p>

        </div>

        <div class="maintenance-grid">

            <div class="maintenance-card">

                <i class="fa-solid fa-oil-can"></i>

                <h3>Engine Oil</h3>

                <p>Next service in 850 KM</p>

            </div>

            <div class="maintenance-card">

                <i class="fa-solid fa-fan"></i>

                <h3>Air Filter</h3>

                <p>Replace after 2 months</p>

            </div>

            <div class="maintenance-card">

                <i class="fa-solid fa-car-burst"></i>

                <h3>Brake Inspection</h3>

                <p>Recommended next month</p>

            </div>

            <div class="maintenance-card">

                <i class="fa-solid fa-car-battery"></i>

                <h3>Battery</h3>

                <p>Healthy · 98%</p>

            </div>

            <div class="maintenance-card">

                <i class="fa-solid fa-gauge-high"></i>

                <h3>Tyre Rotation</h3>

                <p>Due after 2,000 KM</p>

            </div>

            <div class="maintenance-card">

                <i class="fa-solid fa-temperature-three-quarters"></i>

                <h3>Coolant Check</h3>

                <p>Recommended after 45 days</p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                VEHICLE HEALTH SCORE
===========================================================-->

<section class="health-score" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">

                VEHICLE HEALTH

            </span>

            <h2>

                Know Your Vehicle's
                <span>True Condition.</span>

            </h2>

            <p>

                Revlo analyzes your maintenance history,
                service intervals and repair records to
                generate an easy-to-understand vehicle
                health score.

            </p>

        </div>

        <div class="health-grid">

            <div class="health-card">

                <div class="health-circle">

                    <div class="health-inner">

                        <h1>94%</h1>

                        <span>Excellent</span>

                    </div>

                </div>

                <div class="health-footer">

                    Overall Vehicle Health

                </div>

            </div>

            <div class="health-insights">

                <div class="health-item">

                    <i class="fa-solid fa-oil-can"></i>

                    <div>

                        <h3>Engine Condition</h3>

                        <p>Excellent · Recently serviced</p>

                    </div>

                </div>

                <div class="health-item">

                    <i class="fa-solid fa-car-battery"></i>

                    <div>

                        <h3>Battery Health</h3>

                        <p>98% Remaining Life</p>

                    </div>

                </div>

                <div class="health-item">

                    <i class="fa-solid fa-gauge-high"></i>

                    <div>

                        <h3>Tyre Health</h3>

                        <p>Balanced & Ready</p>

                    </div>

                </div>

                <div class="health-item">

                    <i class="fa-solid fa-screwdriver-wrench"></i>

                    <div>

                        <h3>Upcoming Service</h3>

                        <p>Due in 850 KM</p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                SERVICE NETWORK
===========================================================-->

<section class="service-network" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">

                SERVICE NETWORK

            </span>

            <h2>

                Find Trusted
                <span>Workshops Nearby.</span>

            </h2>

            <p>

                Discover verified service centres,
                independent garages and doorstep
                maintenance partners near you.

            </p>

        </div>

        <div class="network-grid">

            <div class="network-card featured">

                <div class="network-top">

                    <h3>Revlo Certified Garage</h3>

                    <span>Recommended</span>

                </div>

                <ul>

                    <li><i class="fa-solid fa-location-dot"></i> 2.4 km Away</li>

                    <li><i class="fa-solid fa-star"></i> 4.9 Rating</li>

                    <li><i class="fa-solid fa-clock"></i> Open Today</li>

                    <li><i class="fa-solid fa-truck"></i> Pickup Available</li>

                </ul>

                <a href="#" class="btn btn-primary">

                    Book Service

                </a>

            </div>

            <div class="network-card">

                <div class="network-map">

                    <i class="fa-solid fa-map-location-dot"></i>

                    <h3>Google Maps Integration</h3>

                    <p>

                        Live service centres,
                        navigation and appointment
                        booking will be available
                        here.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    FAQ
===========================================================-->

<section class="care-faq" data-aos="fade-up">

    <div class="container">

        <div class="care-section-header">

            <span class="care-section-tag">

                FAQ

            </span>

            <h2>

                Frequently Asked Questions

            </h2>

        </div>

        <div class="care-faq-wrapper">

            <div class="care-faq-item active">

                <button class="care-faq-question">

                    Can I manage multiple vehicles?

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="care-faq-answer">

                    Yes. Revlo Care allows you to manage multiple personal or commercial vehicles from one account.

                </div>

            </div>

            <div class="care-faq-item">

                <button class="care-faq-question">

                    Can I upload service invoices?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="care-faq-answer">

                    Yes. Store bills, invoices and service receipts digitally forever.

                </div>

            </div>

            <div class="care-faq-item">

                <button class="care-faq-question">

                    Will I receive maintenance reminders?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="care-faq-answer">

                    Absolutely. Revlo reminds you before your next oil change, inspection or scheduled maintenance.

                </div>

            </div>

            <div class="care-faq-item">

                <button class="care-faq-question">

                    Does it increase resale value?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="care-faq-answer">

                    A complete digital maintenance history builds trust with buyers and can improve resale value.

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                FINAL CTA
===========================================================-->

<section class="care-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="cta-box">

            <span class="care-section-tag">

                GET STARTED

            </span>

            <h2>

                Give Your Vehicle
                The Care It Deserves.

            </h2>

            <p>

                Join thousands of vehicle owners using Revlo Care™
                to track maintenance, improve reliability and
                protect long-term vehicle value.

            </p>

            <div class="cta-buttons">

                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                    Start Free

                </a>

                <a href="<?= BASE_URL ?>/contact.php" class="btn btn-outline">

                    Talk to Us

                </a>

            </div>

        </div>

    </div>

</section>


</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<script src="<?= BASE_URL ?>/assets/js/care.js"></script>

</body>
</html>