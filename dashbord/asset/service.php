<?php
session_start();

include('../../db_connect.php');
require_once __DIR__ . '/../../config.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ensure active vehicle exists
if (!isset($_SESSION['active_vehicle_id'])) {

    $stmt = $conn->prepare("
        SELECT id
        FROM vehicles
        WHERE user_id = ?
        ORDER BY created_at ASC
        LIMIT 1
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($vehicle = $result->fetch_assoc()) {
        $_SESSION['active_vehicle_id'] = $vehicle['id'];
    }
}

$vehicle_id = $_SESSION['active_vehicle_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>" />

    <title>Care™ | Revlo</title>

    <!-- Google Fonts -->

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Shared CSS -->

    <link rel="stylesheet" href="css/sidebar.css?v=<?= filemtime(__DIR__ . '/css/sidebar.css') ?>">
    <link rel="stylesheet" href="css/service.css?v=<?= filemtime(__DIR__ . '/css/service.css') ?>">
    
</head>

<body>

<div class="ambient">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="content">

    <!-- =========================================================
                        CARE HERO
    ========================================================= -->

    <section class="care-hero">

        <div class="care-left">

            <div class="hero-badge">
                <i class="fa-solid fa-shield-heart"></i>
                Care™
            </div>

            <h1>Keep Your Vehicle in Peak Condition</h1>

            <p>
                Track every service, maintenance record and repair in one
                secure place. Stay informed with upcoming service reminders,
                organised maintenance history and insights that help extend
                your vehicle's lifespan.
            </p>

            <a href="service-form.php" class="add-btn">
                    <i class="fa-solid fa-plus"></i>
                    Add Service
                </a>

        </div>

        <div class="care-right">

            <div class="hero-actions">

                <!-- <a href="service-form.php" class="add-btn">
                    <i class="fa-solid fa-plus"></i>
                    Add Service
                </a> -->

                <div class="hero-stat">
                    <strong id="healthScoreStat">98%</strong>
                    <span>Health Score</span>
                </div>

            </div>

        </div>

    </section>

    <!-- for the yr vehicles part  -->

    <!-- =========================================================
                        YOUR VEHICLES
    ========================================================= -->

    <section class="garage-section">

        <div class="section-header">

            <div>
                <h2>Your Vehicles</h2>
                <p>Switch between vehicles to view their service and maintenance details.</p>
            </div>

        </div>

        <div class="vehicle-fleet-grid" id="vehicleFleetGrid">

            <div class="vehicle-fleet-empty">
                <i class="fa-solid fa-car"></i>
                <h3>No Vehicles Found</h3>
                <p>Add a vehicle to start tracking its service history.</p>
            </div>

        </div>

    </section>

    <!-- =========================================================
                    CARE SUMMARY CARDS
    ========================================================= -->

    <section class="garage-section">

        <div class="care-stats-grid">

            <!-- Vehicle Health -->

            <div class="care-stat-card">

                <div class="care-stat-icon health">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>

                <div class="care-stat-content">
                    <span class="care-stat-title">Vehicle Health</span>
                    <h3 class="care-stat-value">Excellent</h3>
                    <p class="care-stat-subtitle">Health Score: 98%</p>
                </div>

            </div>

            <!-- Last Service -->

            <div class="care-stat-card">

                <div class="care-stat-icon service">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>

                <div class="care-stat-content">
                    <span class="care-stat-title">Last Service</span>
                    <h3 class="care-stat-value" id="lastServiceType">--</h3>
                    <p class="care-stat-subtitle" id="lastServiceDate">No records yet</p>
                </div>

            </div>

            <!-- Next Service -->

            <div class="care-stat-card">

                <div class="care-stat-icon reminder">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

                <div class="care-stat-content">
                    <span class="care-stat-title">Next Service</span>
                    <h3 class="care-stat-value" id="nextServiceKm">--</h3>
                    <p class="care-stat-subtitle" id="nextServiceRemaining">No reminder scheduled</p>
                </div>

            </div>

            <!-- Lifetime Maintenance -->

            <div class="care-stat-card">

                <div class="care-stat-icon cost">
                    <i class="fa-solid fa-wallet"></i>
                </div>

                <div class="care-stat-content">
                    <span class="care-stat-title">Lifetime Maintenance</span>
                    <h3 class="care-stat-value" id="lifetimeCost">₹0</h3>
                    <p class="care-stat-subtitle" id="totalServices">0 Services Recorded</p>
                </div>

            </div>

        </div>

    </section>

    <!-- =========================================================
                    UPCOMING MAINTENANCE
    ========================================================= -->

    <section class="garage-section">

        <div class="section-header">

            <div>
                <h2>Upcoming Maintenance</h2>
                <p>Stay ahead of scheduled maintenance and keep your vehicle performing at its best.</p>
            </div>

        </div>

        <div class="maintenance-card">

            <div class="maintenance-header">

                <div>
                    <span class="maintenance-label">Upcoming Service</span>
                    <h3 id="maintenanceService">--</h3>
                </div>

                <div class="maintenance-status" id="maintenanceStatus">
                    Loading...
                </div>

            </div>

            <div class="maintenance-progress">
                <div class="maintenance-progress-fill" id="maintenanceProgress"></div>
            </div>

            <div class="maintenance-stats">

                <div class="maintenance-item">
                    <span>Current Odometer</span>
                    <strong id="maintenanceCurrentKm">--</strong>
                </div>

                <div class="maintenance-item">
                    <span>Last Service</span>
                    <strong id="maintenanceLastKm">--</strong>
                </div>

                <div class="maintenance-item">
                    <span>Next Service</span>
                    <strong id="maintenanceNextKm">--</strong>
                </div>

                <div class="maintenance-item">
                    <span>Remaining</span>
                    <strong id="maintenanceRemaining">--</strong>
                </div>

                <div class="maintenance-item">
                    <span>Recommended Interval</span>
                    <strong id="maintenanceInterval">--</strong>
                </div>

            </div>

        </div>

    </section>

    <!-- =========================================================
                        SERVICE HISTORY
    ========================================================= -->

    <section class="garage-section">

        <div class="section-header">

            <div>
                <h2>Service History</h2>
                <p>View all recorded services for this vehicle.</p>
            </div>

        </div>

        <div class="service-history-list" id="serviceHistoryList">

            <div class="history-empty">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <h3>No Services Found</h3>
                <p>Your recorded services will appear here.</p>
            </div>

        </div>

    </section>

    <!-- =========================================================
                        MAINTENANCE TIPS
    ========================================================= -->

    <section class="garage-section">

        <div class="section-header">

            <div>
                <h2>Maintenance Tips</h2>
                <p>Simple habits that help keep your vehicle reliable.</p>
            </div>

        </div>

        <div class="tips-grid">

            <div class="tip-card">

                <div class="tip-icon">
                    <i class="fa-solid fa-gauge-high"></i>
                </div>

                <div class="tip-content">
                    <h3>Monitor Tyre Pressure</h3>
                    <p>Proper tyre pressure improves safety, fuel efficiency and tyre life.</p>
                </div>

            </div>

            <div class="tip-card">

                <div class="tip-icon">
                    <i class="fa-solid fa-oil-can"></i>
                </div>

                <div class="tip-content">
                    <h3>Service On Time</h3>
                    <p>Regular servicing helps prevent expensive repairs later.</p>
                </div>

            </div>

        </div>

    </section>

    <!-- =========================================================
                            CARE CTA
    ========================================================= -->

    <section class="care-cta">

        <div class="cta-content">
            <span>REVLO CARE™</span>
            <h2>Professional Vehicle Care is Coming.</h2>
            <p>
                Soon you'll be able to discover verified workshops,
                book services, manage digital records and receive
                intelligent maintenance recommendations.
            </p>
        </div>

        <div class="cta-button">
            <a href="#">
                Learn More
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

    </section>

    <div class="care-footer">
        Every service record strengthens your vehicle's maintenance history
        and helps preserve its long-term value with Revlo Care™.
    </div>

</main>

<!-- =========================================================
                SERVICE DETAILS MODAL
========================================================= -->

<div class="service-modal" id="serviceModal">

    <div class="service-modal-content">

        <button
            class="service-modal-close"
            id="closeServiceModal">

            <i class="fa-solid fa-xmark"></i>

        </button>

        <h2 id="modalServiceType">Service Details</h2>

        <div class="modal-grid">

            <div class="modal-item">
                <span>Date</span>
                <strong id="modalDate">--</strong>
            </div>

            <div class="modal-item">
                <span>Workshop</span>
                <strong id="modalWorkshop">--</strong>
            </div>

            <div class="modal-item">
                <span>Odometer</span>
                <strong id="modalOdometer">--</strong>
            </div>

            <div class="modal-item">
                <span>Cost</span>
                <strong id="modalCost">--</strong>
            </div>

        </div>

        <div class="modal-notes">

            <h3>Engine Notes</h3>
            <p id="modalEngineNotes">--</p>

            <h3>Brake Notes</h3>
            <p id="modalBrakeNotes">--</p>

            <h3>Tyre Notes</h3>
            <p id="modalTyreNotes">--</p>

        </div>

        <div class="modal-actions">

            <button
                class="history-view-btn"
                id="editServiceBtn"
                data-id="">

                Edit

            </button>

            <button
                class="history-view-btn"
                id="deleteServiceBtn">

                Delete

            </button>

        </div>

    </div>

</div>
<script src="js/sidebar.js?v=<?= filemtime(__DIR__ . '/js/sidebar.js') ?>"></script>
<script src="js/service.js?v=<?= filemtime(__DIR__ . '/js/service.js') ?>"></script>
</body>
</html>