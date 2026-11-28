<?php
require_once __DIR__ . '/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/garage-pub.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!-- ==========================================================
                     HERO
=========================================================== -->

<section class="garage-hero" data-aos="fade-up">

    <div class="garage-hero-glow" aria-hidden="true"></div>

    <div class="container">

        <div class="garage-hero-grid">

            <!-- LEFT -->
            <div class="garage-content">

                <span class="garage-badge">
                    REVLO GARAGE™
                </span>

                <h1>
                    Your Vehicle.
                    <span>One Digital Home.</span>
                </h1>

                <p>
                    Keep every vehicle, document, service record, ownership
                    detail and cost insight organised in one simple place.
                    Revlo Garage™ gives you a complete view of what you own
                    and how it is being managed.
                </p>

                <div class="garage-buttons">

                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">
                        Create Your Garage
                    </a>

                    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">
                        Explore Revlo
                    </a>

                </div>

            </div>

            <!-- RIGHT — PRODUCT PREVIEW -->
            <div class="garage-preview">

                <div class="garage-preview-top">

                    <div>
                        <small>MY GARAGE</small>
                        <h3>Vehicle Overview</h3>
                    </div>

                    <span class="garage-live">
                        <i class="fa-solid fa-circle"></i> Active
                    </span>

                </div>

                <div class="garage-vehicle-card">

                    <div class="garage-vehicle-icon">
                        <i class="fa-solid fa-car-side"></i>
                    </div>

                    <div class="garage-vehicle-name">
                        <small>ACTIVE VEHICLE</small>
                        <h3>Maruti Suzuki Swift</h3>
                        <span>UP 32 AB 1234</span>
                    </div>

                </div>

                <div class="garage-preview-stats">

                    <div>
                        <small>Ownership</small>
                        <strong>Active</strong>
                    </div>

                    <div>
                        <small>Documents</small>
                        <strong>4 / 4</strong>
                    </div>

                    <div>
                        <small>Recent Activity</small>
                        <strong>5</strong>
                    </div>

                    <div>
                        <small>Ownership Cost</small>
                        <strong>₹2.84L</strong>
                    </div>

                </div>

                <div class="garage-preview-footer">

                    <span>
                        <i class="fa-solid fa-shield-halved"></i>
                        Vehicle records organised
                    </span>

                    <i class="fa-solid fa-arrow-right"></i>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  WHY REVLO GARAGE
=========================================================== -->

<section class="garage-mission" data-aos="fade-up">

    <div class="container">

        <div class="garage-section-header">

            <span class="garage-section-tag">
                WHY REVLO GARAGE™
            </span>

            <h2>
                Owning a Vehicle
                <span>Shouldn't Feel Disorganised.</span>
            </h2>

            <p>
                Vehicle ownership creates documents, service records, fuel
                history, expenses and important dates. Revlo Garage™ brings
                those pieces together so you always have a clear picture
                of your vehicle.
            </p>

        </div>

        <div class="garage-mission-grid">

            <div class="garage-mission-card">

                <div class="garage-mission-icon">
                    <i class="fa-solid fa-car"></i>
                </div>

                <h3>Every Vehicle in One Place</h3>

                <p>
                    Add and manage your vehicles from one connected garage,
                    with an active vehicle view that keeps your information
                    organised.
                </p>

            </div>

            <div class="garage-mission-card">

                <div class="garage-mission-icon">
                    <i class="fa-solid fa-folder-open"></i>
                </div>

                <h3>Records That Stay Together</h3>

                <p>
                    Keep important vehicle information, photos and documents
                    connected to the vehicle they belong to.
                </p>

            </div>

            <div class="garage-mission-card">

                <div class="garage-mission-icon">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>

                <h3>Know What Ownership Costs</h3>

                <p>
                    See ownership and cost information in context instead of
                    keeping vehicle expenses scattered across notes and files.
                </p>

            </div>

            <div class="garage-mission-card">

                <div class="garage-mission-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <h3>See Your Vehicle's Story</h3>

                <p>
                    Recent activity gives you a simple timeline of important
                    events connected to your vehicle.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  GARAGE CAPABILITIES
=========================================================== -->

<section class="garage-capabilities" data-aos="fade-up">

    <div class="container">

        <div class="garage-section-header">

            <span class="garage-section-tag">
                YOUR GARAGE
            </span>

            <h2>
                Everything Important.
                <span>Connected to the Vehicle.</span>
            </h2>

            <p>
                Revlo Garage™ gives each vehicle its own organised digital
                space — from basic ownership information to documents,
                activity and cost visibility.
            </p>

        </div>

        <div class="garage-capability-grid">

            <div class="garage-capability-card">

                <div class="garage-capability-top">
                    <i class="fa-solid fa-car"></i>
                    <span>VEHICLES</span>
                </div>

                <h3>Vehicle Management</h3>

                <ul>
                    <li>Add multiple vehicles</li>
                    <li>Switch between vehicles</li>
                    <li>Set an active vehicle</li>
                    <li>Keep vehicle information organised</li>
                </ul>

            </div>

            <div class="garage-capability-card">

                <div class="garage-capability-top">
                    <i class="fa-solid fa-file-shield"></i>
                    <span>DOCUMENTS</span>
                </div>

                <h3>Vehicle Documents</h3>

                <ul>
                    <li>Keep vehicle documents together</li>
                    <li>Track important ownership records</li>
                    <li>Store vehicle photos</li>
                    <li>Keep records connected to the vehicle</li>
                </ul>

            </div>

            <div class="garage-capability-card">

                <div class="garage-capability-top">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>MAINTENANCE</span>
                </div>

                <h3>Service History</h3>

                <ul>
                    <li>View service activity</li>
                    <li>Keep maintenance records organised</li>
                    <li>Connect service activity to the vehicle</li>
                    <li>Build a useful ownership history</li>
                </ul>

            </div>

            <div class="garage-capability-card">

                <div class="garage-capability-top">
                    <i class="fa-solid fa-wallet"></i>
                    <span>COST</span>
                </div>

                <h3>Ownership Cost</h3>

                <ul>
                    <li>Understand total ownership cost</li>
                    <li>See cost information in one place</li>
                    <li>Connect running expenses with the vehicle</li>
                    <li>Build a clearer financial picture</li>
                </ul>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  VEHICLE PROFILE SHOWCASE
=========================================================== -->

<section class="garage-showcase" data-aos="fade-right">

    <div class="container">

        <div class="garage-showcase-grid">

            <!-- LEFT -->
            <div class="garage-showcase-content">

                <span class="garage-section-tag">
                    YOUR VEHICLE PROFILE
                </span>

                <h2>
                    One Vehicle.
                    <span>One Complete View.</span>
                </h2>

                <p>
                    Instead of searching through different apps, folders and
                    messages, Revlo Garage™ gives every vehicle a central
                    place for its ownership information and activity.
                </p>

                <div class="garage-showcase-list">

                    <div class="garage-show-item">
                        <i class="fa-solid fa-check"></i>
                        <span>Vehicle information at a glance</span>
                    </div>

                    <div class="garage-show-item">
                        <i class="fa-solid fa-check"></i>
                        <span>Ownership and compliance visibility</span>
                    </div>

                    <div class="garage-show-item">
                        <i class="fa-solid fa-check"></i>
                        <span>Documents and vehicle photos</span>
                    </div>

                    <div class="garage-show-item">
                        <i class="fa-solid fa-check"></i>
                        <span>Recent vehicle activity</span>
                    </div>

                    <div class="garage-show-item">
                        <i class="fa-solid fa-check"></i>
                        <span>Total ownership cost view</span>
                    </div>

                </div>

            </div>

            <!-- RIGHT -->
            <div class="garage-dashboard">

                <div class="garage-dashboard-header">

                    <div>
                        <small>ACTIVE VEHICLE</small>
                        <h3>Maruti Suzuki Swift</h3>
                    </div>

                    <span class="garage-status">
                        <i class="fa-solid fa-circle"></i>
                        Active
                    </span>

                </div>

                <div class="garage-dashboard-metrics">

                    <div>
                        <small>Insurance</small>
                        <strong>Valid</strong>
                    </div>

                    <div>
                        <small>PUC</small>
                        <strong>Valid</strong>
                    </div>

                    <div>
                        <small>Service Records</small>
                        <strong>8</strong>
                    </div>

                    <div>
                        <small>Recent Activity</small>
                        <strong>5</strong>
                    </div>

                </div>

                <div class="garage-dashboard-cost">

                    <div>
                        <small>Total Ownership Cost</small>
                        <strong>₹2,84,600</strong>
                    </div>

                    <span>
                        <i class="fa-solid fa-chart-line"></i>
                        TCO
                    </span>

                </div>

                <div class="garage-dashboard-timeline">

                    <div class="garage-timeline-heading">
                        <strong>Recent Activity</strong>
                        <span>View All</span>
                    </div>

                    <div class="garage-timeline-item">
                        <span class="timeline-dot"></span>
                        <div>
                            <strong>Service recorded</strong>
                            <small>12 Aug 2026</small>
                        </div>
                    </div>

                    <div class="garage-timeline-item">
                        <span class="timeline-dot"></span>
                        <div>
                            <strong>Fuel entry added</strong>
                            <small>09 Aug 2026</small>
                        </div>
                    </div>

                    <div class="garage-timeline-item">
                        <span class="timeline-dot"></span>
                        <div>
                            <strong>Document updated</strong>
                            <small>02 Aug 2026</small>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  OWNERSHIP INTELLIGENCE
=========================================================== -->

<section class="garage-intelligence" data-aos="fade-up">

    <div class="container">

        <div class="garage-section-header">

            <span class="garage-section-tag">
                OWNERSHIP INTELLIGENCE
            </span>

            <h2>
                Don't Just Store Vehicle Data.
                <span>Understand It.</span>
            </h2>

            <p>
                Your Garage becomes more useful when your vehicle information
                is connected. Revlo brings together vehicle activity and
                ownership cost information to give you a clearer picture.
            </p>

        </div>

        <div class="garage-intelligence-grid">

            <div class="garage-tco-card">

                <div class="garage-tco-header">
                    <div>
                        <small>OWNERSHIP INSIGHT</small>
                        <h3>Total Cost of Ownership</h3>
                    </div>

                    <i class="fa-solid fa-chart-column"></i>
                </div>

                <div class="garage-tco-value">
                    <small>Illustrative vehicle ownership cost</small>
                    <strong>₹2.84L</strong>
                </div>

                <div class="garage-tco-bars">

                    <div class="tco-bar-row">
                        <span>Purchase & Taxes</span>
                        <div><i style="width:78%"></i></div>
                    </div>

                    <div class="tco-bar-row">
                        <span>Fuel & Running</span>
                        <div><i style="width:55%"></i></div>
                    </div>

                    <div class="tco-bar-row">
                        <span>Maintenance</span>
                        <div><i style="width:31%"></i></div>
                    </div>

                </div>

                <p class="garage-demo-note">
                    Example values shown for demonstration.
                </p>

            </div>

            <div class="garage-insight-list">

                <div class="garage-insight-item">

                    <i class="fa-solid fa-receipt"></i>

                    <div>
                        <h3>Know the Bigger Picture</h3>
                        <p>
                            Move beyond individual expenses and understand
                            ownership as a complete cost.
                        </p>
                    </div>

                </div>

                <div class="garage-insight-item">

                    <i class="fa-solid fa-clock"></i>

                    <div>
                        <h3>Keep the History Intact</h3>
                        <p>
                            Vehicle activity stays connected to the vehicle,
                            making its ownership story easier to follow.
                        </p>
                    </div>

                </div>

                <div class="garage-insight-item">

                    <i class="fa-solid fa-arrow-trend-up"></i>

                    <div>
                        <h3>Make Better Ownership Decisions</h3>
                        <p>
                            A clearer record helps you understand what your
                            vehicle is costing you over time.
                        </p>
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  HOW GARAGE WORKS
=========================================================== -->

<section class="garage-flow" data-aos="fade-left">

    <div class="container">

        <div class="garage-section-header">

            <span class="garage-section-tag">
                HOW REVLO GARAGE WORKS
            </span>

            <h2>
                Start Simple.
                <span>Build Your Vehicle's Story.</span>
            </h2>

            <p>
                Revlo Garage™ is designed to grow with your ownership journey.
                Start with your vehicle and keep adding useful information
                as you use it.
            </p>

        </div>

        <div class="garage-flow-grid">

            <div class="garage-flow-step">

                <div class="garage-flow-number">
                    01
                </div>

                <div>
                    <h3>Add Your Vehicle</h3>
                    <p>
                        Create a digital profile for each vehicle you own.
                    </p>
                </div>

            </div>

            <div class="garage-flow-arrow">
                <i class="fa-solid fa-arrow-right"></i>
            </div>

            <div class="garage-flow-step">

                <div class="garage-flow-number">
                    02
                </div>

                <div>
                    <h3>Keep Records Together</h3>
                    <p>
                        Add documents, photos, service activity and other
                        important vehicle information.
                    </p>
                </div>

            </div>

            <div class="garage-flow-arrow">
                <i class="fa-solid fa-arrow-right"></i>
            </div>

            <div class="garage-flow-step">

                <div class="garage-flow-number">
                    03
                </div>

                <div>
                    <h3>Understand Ownership</h3>
                    <p>
                        Use your connected vehicle data to see activity,
                        costs and the bigger ownership picture.
                    </p>
                </div>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  WHO IS GARAGE FOR
=========================================================== -->

<section class="garage-audience" data-aos="fade-up">

    <div class="container">

        <div class="garage-section-header">

            <span class="garage-section-tag">
                BUILT FOR VEHICLE OWNERS
            </span>

            <h2>
                Whether You Own One Vehicle
                <span>or Several.</span>
            </h2>

            <p>
                Garage is designed to give every vehicle owner a cleaner,
                simpler way to organise and understand vehicle ownership.
            </p>

        </div>

        <div class="garage-audience-grid">

            <div class="garage-audience-card">

                <div class="garage-audience-icon">
                    <i class="fa-solid fa-user"></i>
                </div>

                <h3>Personal Owners</h3>

                <p>
                    Keep your vehicle records, documents, service history
                    and ownership information organised.
                </p>

            </div>

            <div class="garage-audience-card">

                <div class="garage-audience-icon">
                    <i class="fa-solid fa-car-side"></i>
                </div>

                <h3>Multi-Vehicle Owners</h3>

                <p>
                    Manage multiple vehicles without losing track of which
                    information belongs to which vehicle.
                </p>

            </div>

            <div class="garage-audience-card">

                <div class="garage-audience-icon">
                    <i class="fa-solid fa-briefcase"></i>
                </div>

                <h3>Professional Drivers</h3>

                <p>
                    Maintain a clearer vehicle record while connecting
                    ownership information with your wider Revlo experience.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================================
                  FINAL CTA
=========================================================== -->

<section class="garage-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="garage-cta-box">

            <span class="garage-section-tag">
                BUILD YOUR GARAGE
            </span>

            <h2>
                Your Vehicle Has a Story.
                <br>
                <span>Keep It All in One Place.</span>
            </h2>

            <p>
                Start building your digital garage today and bring your
                vehicle information, records and ownership insights together.
            </p>

            <div class="garage-cta-buttons">

                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">
                    Create Your Garage
                </a>

                <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">
                    Explore Revlo
                </a>

            </div>

        </div>

    </div>

</section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<script src="<?= BASE_URL ?>/assets/js/garage-pub.js"></script>

</body>
</html>
