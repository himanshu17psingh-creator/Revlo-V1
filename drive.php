<?php
require_once __DIR__ . '/config.php';

?>


<!DOCTYPE html>
<html lang="en">

<?php include __DIR__ . '/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/drive.css">

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main>

<!--=========================================
            HERO
==========================================-->


    <section class="drive-hero" data-aos="fade-up">

    <div class="container">

        <div class="drive-hero-grid">

            <!-- LEFT -->

            <div class="drive-content">

                <span class="drive-badge">

                    REVLO DRIVE™

                </span>

                <h1>

                    Understand Every
                    <span>Kilometre</span>
                    You Drive.

                </h1>

                <p>

                    Track fuel, mileage, trips, running costs and vehicle
                    performance from one intelligent dashboard.
                    Revlo Drive™ transforms everyday driving into
                    actionable insights that help you save money.

                </p>

                <div class="drive-buttons">

                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                        Start Tracking

                    </a>

                    <a href="#drive-flow" class="btn btn-outline">

                        See How It Works

                    </a>

                </div>

            </div>

            <!-- RIGHT -->

            <div class="drive-card">

                <div class="drive-card-header">

                    <h3>Today's Drive</h3>

                    <span>Live</span>

                </div>

                <div class="drive-grid">

                    <div>

                        <small>Distance</small>

                        <h2>126 km</h2>

                    </div>

                    <div>

                        <small>Mileage</small>

                        <h2>22.6 km/l</h2>

                    </div>

                    <div>

                        <small>Fuel Used</small>

                        <h2>5.6 L</h2>

                    </div>

                    <div>

                        <small>Trip Cost</small>

                        <h2>₹682</h2>

                    </div>

                </div>

                <div class="drive-score">

                    Driving Efficiency

                    <strong>Excellent</strong>

                </div>

            </div>

        </div>

    </div>

</section>


<!--==========================================================
                    WHY REVLO DRIVE
===========================================================-->


    <section class="drive-mission"
         data-aos="fade-up">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                WHY REVLO DRIVE™

            </span>

            <h2>

                Driving is More Than
                <span>Buying Fuel.</span>

            </h2>

            <p>

                Most people know how much they spend on fuel.
                Very few know how efficiently they drive,
                what every trip actually costs,
                or how their driving habits affect long-term ownership costs.

                Revlo Drive™ transforms everyday driving data into meaningful
                insights that help you save money, improve efficiency,
                and make smarter decisions every time you get behind the wheel.

            </p>

        </div>

        <div class="drive-mission-grid">

            <div class="mission-card">

                <div class="mission-icon">

                    ⛽

                </div>

                <h3>

                    Fuel Intelligence

                </h3>

                <p>

                    Every refuel becomes meaningful.
                    Track fuel prices, consumption,
                    mileage and spending trends over time.

                </p>

            </div>

            <div class="mission-card">

                <div class="mission-icon">

                    🚗

                </div>

                <h3>

                    Driving Intelligence

                </h3>

                <p>

                    Understand how your vehicle is driven.
                    Monitor trips, distance,
                    efficiency and overall vehicle usage.

                </p>

            </div>

            <div class="mission-card">

                <div class="mission-icon">

                    🛣️

                </div>

                <h3>

                    Travel Intelligence

                </h3>

                <p>

                    Plan journeys better,
                    discover smarter fuel stops,
                    and reduce unnecessary travel costs.

                </p>

            </div>

            <div class="mission-card">

                <div class="mission-icon">

                    📊

                </div>

                <h3>

                    Performance Intelligence

                </h3>

                <p>

                    Convert driving data into insights,
                    helping you improve mileage,
                    reduce expenses,
                    and extend vehicle life.

                </p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                DRIVE CAPABILITIES
===========================================================-->


    <section class="drive-capabilities"
         data-aos="fade-up">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                EVERYTHING YOU NEED

            </span>

            <h2>

                One Product.
                <span>Complete Driving Intelligence.</span>

            </h2>

            <p>

                Revlo Drive™ combines fuel analytics, mileage intelligence,
                trip tracking, travel planning, and driving insights into one
                connected experience—helping you understand every kilometre your
                vehicle travels.

            </p>

        </div>

        <div class="capability-grid">

            <!-- Fuel -->

            <div class="capability-card">

                <div class="capability-top">

                    <i class="fa-solid fa-gas-pump"></i>

                    <span>Fuel</span>

                </div>

                <h3>

                    Fuel Intelligence

                </h3>

                <ul>

                    <li>Fuel Log</li>

                    <li>Fuel Price History</li>

                    <li>Fuel Expense Analytics</li>

                    <li>Consumption Trends</li>

                </ul>

            </div>

            <!-- Mileage -->

            <div class="capability-card">

                <div class="capability-top">

                    <i class="fa-solid fa-road"></i>

                    <span>Mileage</span>

                </div>

                <h3>

                    Mileage Intelligence

                </h3>

                <ul>

                    <li>Average Mileage</li>

                    <li>Trip Mileage</li>

                    <li>Lifetime Mileage</li>

                    <li>Efficiency Score</li>

                </ul>

            </div>

            <!-- Travel -->

            <div class="capability-card">

                <div class="capability-top">

                    <i class="fa-solid fa-location-dot"></i>

                    <span>Travel</span>

                </div>

                <h3>

                    Travel Intelligence

                </h3>

                <ul>

                    <li>Trip History</li>

                    <li>Distance Tracking</li>

                    <li>Travel Analytics</li>

                    <li>Smart Route Insights</li>

                </ul>

            </div>

            <!-- Performance -->

            <div class="capability-card">

                <div class="capability-top">

                    <i class="fa-solid fa-chart-line"></i>

                    <span>Performance</span>

                </div>

                <h3>

                    Driving Performance

                </h3>

                <ul>

                    <li>Vehicle Usage</li>

                    <li>Driving Trends</li>

                    <li>Cost per KM</li>

                    <li>Performance Reports</li>

                </ul>

            </div>

        </div>

    </div>

</section>
<!--==========================================================
                DRIVE DASHBOARD SHOWCASE
===========================================================-->


    <section class="drive-showcase"
         data-aos="fade-right">

    <div class="container">

        <div class="showcase-grid">

            <!-- LEFT -->

            <div class="showcase-content">

                <span class="drive-section-tag">

                    LIVE DASHBOARD

                </span>

                <h2>

                    Everything About Your
                    <span>Daily Driving.</span>

                </h2>

                <p>

                    Revlo Drive™ automatically transforms every fuel entry,
                    every kilometre and every trip into useful insights.
                    No spreadsheets. No manual calculations.
                    Just clear, intelligent driving analytics.

                </p>

                <div class="showcase-list">

                    <div class="show-item">

                        <i class="fa-solid fa-check"></i>

                        <span>Live Mileage Analytics</span>

                    </div>

                    <div class="show-item">

                        <i class="fa-solid fa-check"></i>

                        <span>Running Cost Calculator</span>

                    </div>

                    <div class="show-item">

                        <i class="fa-solid fa-check"></i>

                        <span>Trip & Distance History</span>

                    </div>

                    <div class="show-item">

                        <i class="fa-solid fa-check"></i>

                        <span>Fuel Consumption Trends</span>

                    </div>

                    <div class="show-item">

                        <i class="fa-solid fa-check"></i>

                        <span>Vehicle Performance Score</span>

                    </div>

                </div>

            </div>

            <!-- RIGHT -->

            <div class="drive-dashboard">

                <div class="dashboard-top">

                    <div>

                        <small>Vehicle</small>

                        <h3>Maruti Suzuki Swift</h3>

                    </div>

                    <span class="live-dot">

                        ● Live

                    </span>

                </div>

                <div class="dashboard-stats">

                    <div>

                        <small>Mileage</small>

                        <h2>22.6 km/l</h2>

                    </div>

                    <div>

                        <small>Distance</small>

                        <h2>482 km</h2>

                    </div>

                    <div>

                        <small>Fuel Used</small>

                        <h2>21.8 L</h2>

                    </div>

                    <div>

                        <small>Cost / KM</small>

                        <h2>₹5.72</h2>

                    </div>

                </div>

                <div class="graph-placeholder">

                    Monthly Driving Analytics

                </div>

                <div class="dashboard-bottom">

                    <div>

                        <small>This Month</small>

                        <strong>₹8,420 Fuel</strong>

                    </div>

                    <div>

                        <small>Efficiency</small>

                        <strong>Excellent</strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                FROM DATA TO DECISIONS
===========================================================-->


    <section class="drive-flow" id="drive-flow"
         data-aos="fade-left">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                HOW REVLO DRIVE WORKS

            </span>

            <h2>

                Every Drive Creates
                <span>Smarter Decisions.</span>

            </h2>

            <p>

                Revlo Drive™ automatically converts your everyday driving
                activity into valuable insights that reduce costs,
                improve mileage and make every journey more efficient.

            </p>

        </div>

        <div class="flow-timeline">

            <!-- STEP -->

            <div class="flow-step">

                <div class="flow-number">

                    01

                </div>

                <div class="flow-content">

                    <h3>

                        Record Your Fuel

                    </h3>

                    <p>

                        Add fuel amount,
                        odometer reading
                        and fuel price in seconds.

                    </p>

                </div>

            </div>

            <div class="flow-arrow">

                <i class="fa-solid fa-arrow-right"></i>

            </div>

            <!-- STEP -->

            <div class="flow-step">

                <div class="flow-number">

                    02

                </div>

                <div class="flow-content">

                    <h3>

                        Revlo Calculates Everything

                    </h3>

                    <p>

                        Mileage,
                        running cost,
                        consumption
                        and driving efficiency
                        update automatically.

                    </p>

                </div>

            </div>

            <div class="flow-arrow">

                <i class="fa-solid fa-arrow-right"></i>

            </div>

            <!-- STEP -->

            <div class="flow-step">

                <div class="flow-number">

                    03

                </div>

                <div class="flow-content">

                    <h3>

                        Receive Smart Insights

                    </h3>

                    <p>

                        Discover where you can save fuel,
                        improve mileage
                        and reduce ownership costs.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>
<!--==========================================================
                SMART FUEL INTELLIGENCE
===========================================================-->



<section class="fuel-intelligence" data-aos="fade-left">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                SMART FUEL™

            </span>

            <h2>

                Every Refuel Becomes
                <span>Actionable Intelligence.</span>

            </h2>

            <p>

                Revlo Drive™ doesn't just record fuel purchases.
                It analyzes every refuel to help you reduce costs,
                improve mileage, discover fuel trends and make
                smarter fueling decisions over time.

            </p>

        </div>

        <div class="fuel-grid">

            <!-- LEFT -->

            <div class="fuel-dashboard">

                <div class="fuel-header">

                    <h3>

                        Fuel Analytics

                    </h3>

                    <span>

                        This Month

                    </span>

                </div>

                <div class="fuel-stats">

                    <div class="fuel-stat">

                        <small>Total Refuels</small>

                        <h2>12</h2>

                    </div>

                    <div class="fuel-stat">

                        <small>Total Fuel</small>

                        <h2>148 L</h2>

                    </div>

                    <div class="fuel-stat">

                        <small>Fuel Cost</small>

                        <h2>₹14,860</h2>

                    </div>

                    <div class="fuel-stat">

                        <small>Average Mileage</small>

                        <h2>22.8 km/l</h2>

                    </div>

                </div>

                <div class="fuel-chart">

                    Fuel Consumption Trend

                </div>

            </div>

            <!-- RIGHT -->

            <div class="fuel-features">

                <div class="fuel-feature">

                    <i class="fa-solid fa-gas-pump"></i>

                    <div>

                        <h3>

                            Intelligent Fuel Tracking

                        </h3>

                        <p>

                            Track every litre, every refill,
                            and every rupee spent automatically.

                        </p>

                    </div>

                </div>

                <div class="fuel-feature">

                    <i class="fa-solid fa-chart-column"></i>

                    <div>

                        <h3>

                            Fuel Spending Trends

                        </h3>

                        <p>

                            Understand monthly fuel expenses,
                            price fluctuations and usage patterns.

                        </p>

                    </div>

                </div>

                <div class="fuel-feature">

                    <i class="fa-solid fa-road"></i>

                    <div>

                        <h3>

                            Mileage after Every Refuel

                        </h3>

                        <p>

                            Automatically calculate mileage
                            after every fuel entry.

                        </p>

                    </div>

                </div>

                <div class="fuel-feature">

                    <i class="fa-solid fa-wallet"></i>

                    <div>

                        <h3>

                            Cost Per Kilometre

                        </h3>

                        <p>

                            Know the true running cost
                            of your vehicle every day.

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>
<!--==========================================================
            SMART FUEL STATION RECOMMENDATIONS
===========================================================-->


    <section class="smart-fuel"
         data-aos="fade-right">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                SMART FUEL™

            </span>

            <h2>

                Fuel Smarter.
                <span>Not Just Closer.</span>

            </h2>

            <p>

                Revlo Drive™ helps you discover nearby fuel stations,
                compare fuel prices, estimate travel cost,
                and choose the best station based on your journey,
                vehicle and driving history.

            </p>

        </div>

        <div class="smart-fuel-grid">

            <!-- LEFT -->

            <div class="station-list">

                <div class="station-card recommended">

                    <div class="station-top">

                        <h3>

                            Indian Oil

                        </h3>

                        <span>

                            Recommended

                        </span>

                    </div>

                    <div class="station-details">

                        <p>

                            📍 2.4 km Away

                        </p>

                        <p>

                            ⛽ Petrol ₹104.20/L

                        </p>

                        <p>

                            ⭐ 4.8 Rating

                        </p>

                    </div>

                    <button>

                        Navigate

                    </button>

                </div>

                <div class="station-card">

                    <div class="station-top">

                        <h3>

                            HP Petrol Pump

                        </h3>

                    </div>

                    <div class="station-details">

                        <p>

                            📍 3.1 km Away

                        </p>

                        <p>

                            ⛽ Petrol ₹104.50/L

                        </p>

                        <p>

                            ⭐ 4.5 Rating

                        </p>

                    </div>

                </div>

                <div class="station-card">

                    <div class="station-top">

                        <h3>

                            Shell

                        </h3>

                    </div>

                    <div class="station-details">

                        <p>

                            📍 4.2 km Away

                        </p>

                        <p>

                            ⛽ Petrol ₹105.10/L

                        </p>

                        <p>

                            ⭐ Premium Fuel

                        </p>

                    </div>

                </div>

            </div>

            <!-- RIGHT -->

            <div class="fuel-ai">

                <h3>

                    Revlo Recommendation

                </h3>

                <p>

                    Based on today's traffic,
                    your vehicle's average mileage
                    and fuel history,
                    Indian Oil saves approximately

                </p>

                <div class="saving-box">

                    ₹118

                    <small>

                        Estimated Savings

                    </small>

                </div>

                <ul>

                    <li>

                        <i class="fa-solid fa-circle-check"></i>

                        Lowest travel cost

                    </li>

                    <li>

                        <i class="fa-solid fa-circle-check"></i>

                        Best fuel price nearby

                    </li>

                    <li>

                        <i class="fa-solid fa-circle-check"></i>

                        Fastest route available

                    </li>

                    <li>

                        <i class="fa-solid fa-circle-check"></i>

                        Frequently used station

                    </li>

                </ul>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
            SMART TRAVEL & AIRPORT INTELLIGENCE
===========================================================-->


    <section class="travel-intelligence" data-aos="fade-up">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                SMART TRAVEL™

            </span>

            <h2>

                Plan Every Journey
                <span>Before You Drive.</span>

            </h2>

            <p>

                Whether you're travelling across the city,
                driving to the airport,
                or heading out on a highway trip,
                Revlo Drive™ helps you estimate fuel,
                predict travel costs,
                discover fuel stations along the route
                and arrive smarter.

            </p>

        </div>

        <div class="travel-grid">

            <!-- LEFT -->

            <div class="travel-card">

                <div class="trip-header">

                    <h3>

                        Upcoming Journey

                    </h3>

                    <span>

                        Today

                    </span>

                </div>

                <div class="trip-route">

                    <div class="route-item">

                        📍 Home

                    </div>

                    <div class="route-line"></div>

                    <div class="route-item">

                        ✈ Lucknow Airport

                    </div>

                </div>

                <div class="trip-stats">

                    <div>

                        <small>Distance</small>

                        <h2>34 km</h2>

                    </div>

                    <div>

                        <small>ETA</small>

                        <h2>42 min</h2>

                    </div>

                    <div>

                        <small>Fuel Needed</small>

                        <h2>1.6 L</h2>

                    </div>

                    <div>

                        <small>Trip Cost</small>

                        <h2>₹168</h2>

                    </div>

                </div>

            </div>

            <!-- RIGHT -->

            <div class="travel-features">

                <div class="travel-feature">

                    <i class="fa-solid fa-plane-departure"></i>

                    <div>

                        <h3>

                            Airport Assistance

                        </h3>

                        <p>

                            Navigate to nearby airports with
                            intelligent travel planning.

                        </p>

                    </div>

                </div>

                <div class="travel-feature">

                    <i class="fa-solid fa-route"></i>

                    <div>

                        <h3>

                            Route Intelligence

                        </h3>

                        <p>

                            Compare routes,
                            travel time
                            and estimated running costs.

                        </p>

                    </div>

                </div>

                <div class="travel-feature">

                    <i class="fa-solid fa-gas-pump"></i>

                    <div>

                        <h3>

                            Fuel Stops

                        </h3>

                        <p>

                            Discover fuel stations
                            on your route before you travel.

                        </p>

                    </div>

                </div>

                <div class="travel-feature">

                    <i class="fa-solid fa-clock"></i>

                    <div>

                        <h3>

                            Best Departure Time

                        </h3>

                        <p>

                            Avoid traffic and reduce
                            travel time with smart suggestions.

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>
<!--==========================================================
            DRIVING INTELLIGENCE
===========================================================-->


    <section class="driving-intelligence" data-aos="zoom-in">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                DRIVING INTELLIGENCE™

            </span>

            <h2>

                Know Your Driving.
                <span>Improve Every Journey.</span>

            </h2>

            <p>

                Revlo analyzes your driving patterns, mileage,
                efficiency and running costs to generate a
                personalized driving score that helps you save
                fuel, reduce expenses and extend vehicle life.

            </p>

        </div>

        <div class="intelligence-grid">

            <!-- LEFT -->

            <div class="score-card">

                <div class="score-circle">

                    <div class="score-inner">

                        <h1>92</h1>

                        <span>Excellent</span>

                    </div>

                </div>

                <div class="score-footer">

                    Your Driving Score

                </div>

            </div>

            <!-- RIGHT -->

            <div class="insight-grid">

                <div class="insight-card">

                    <i class="fa-solid fa-gauge-high"></i>

                    <h3>Driving Efficiency</h3>

                    <p>

                        Excellent fuel usage with smooth driving
                        patterns.

                    </p>

                </div>

                <div class="insight-card">

                    <i class="fa-solid fa-leaf"></i>

                    <h3>Fuel Saving</h3>

                    <p>

                        You're saving approximately
                        ₹1,420 every month compared
                        to average drivers.

                    </p>

                </div>

                <div class="insight-card">

                    <i class="fa-solid fa-road"></i>

                    <h3>Best Mileage</h3>

                    <p>

                        Your highest recorded mileage
                        is 24.1 km/l.

                    </p>

                </div>

                <div class="insight-card">

                    <i class="fa-solid fa-chart-line"></i>

                    <h3>Vehicle Usage</h3>

                    <p>

                        Your vehicle is used efficiently
                        with balanced daily travel.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                WHO USES REVLO DRIVE
===========================================================-->


    <section class="drive-users"
         data-aos="fade-up">

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                BUILT FOR EVERY DRIVER

            </span>

            <h2>

                One Platform.
                <span>Different Driving Needs.</span>

            </h2>

            <p>

                Whether you drive occasionally, commute every day,
                earn from your vehicle or manage multiple vehicles,
                Revlo Drive™ adapts to your driving journey.

            </p>

        </div>

        <div class="users-grid">

            <div class="user-card">

                <i class="fa-solid fa-car-side"></i>

                <h3>Personal Owners</h3>

                <p>

                    Track fuel, mileage,
                    maintenance and running costs
                    for your personal vehicle.

                </p>

            </div>

            <div class="user-card">

                <i class="fa-solid fa-motorcycle"></i>

                <h3>Bike Riders</h3>

                <p>

                    Monitor every ride,
                    fuel refill and travel expense
                    with ease.

                </p>

            </div>

            <div class="user-card">

                <i class="fa-solid fa-taxi"></i>

                <h3>Taxi Drivers</h3>

                <p>

                    Improve profitability by
                    understanding real operating costs.

                </p>

            </div>

            <div class="user-card">

                <i class="fa-solid fa-box"></i>

                <h3>Delivery Partners</h3>

                <p>

                    Track every kilometre,
                    every delivery and every rupee.

                </p>

            </div>

            <div class="user-card">

                <i class="fa-solid fa-route"></i>

                <h3>Road Trips</h3>

                <p>

                    Estimate fuel,
                    discover nearby stations
                    and plan smarter journeys.

                </p>

            </div>

            <div class="user-card coming-soon">

                <span class="coming-tag">

                    Coming Soon

                </span>

                <i class="fa-solid fa-truck-fast"></i>

                <h3>Fleet Operators</h3>

                <p>

                    Fleet dashboards,
                    driver analytics
                    and vehicle monitoring.

                </p>

            </div>

        </div>

    </div>

</section>

<!--==========================================================
                    DRIVE FAQ
===========================================================-->


<section class="drive-faq" data-aos="fade-up" >

    <div class="container">

        <div class="drive-section-header">

            <span class="drive-section-tag">

                FAQ

            </span>

            <h2>

                Frequently Asked Questions

            </h2>

            <p>

                Everything you need to know about Revlo Drive™.

            </p>

        </div>


            <div class="drive-faq-wrapper">

            <div class="drive-faq-item active">

                <button type="button" class="drive-faq-question" aria-expanded="false">

                    How is mileage calculated?

                    <i class="fa-solid fa-minus"></i>

                </button>

                <div class="drive-faq-answer">

                    Mileage is calculated automatically using your fuel entries and odometer readings, giving you accurate real-world results.

                </div>

            </div>


                <div class="drive-faq-item">

                <button type="button" class="drive-faq-question" aria-expanded="false">

                    Can I track multiple vehicles?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="drive-faq-answer">

                    Yes. Add and manage multiple cars, bikes or commercial vehicles from one account.

                </div>

            </div>

            <div class="drive-faq-item">

                <button type="button" class="drive-faq-question" aria-expanded="false">

                    Does Revlo support bikes?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="drive-faq-answer">

                    Absolutely. Revlo works for motorcycles, scooters, cars, SUVs and commercial vehicles.

                </div>

            </div>

            <div class="drive-faq-item">

                <button type="button" class="drive-faq-question" aria-expanded="false">

                    Can I export reports?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="drive-faq-answer">

                    Yes. Generate downloadable reports for expenses, fuel history, mileage and vehicle performance.

                </div>

            </div>

            <div class="drive-faq-item">

                <button type="button" class="drive-faq-question" aria-expanded="false">

                    Is my vehicle data secure?

                    <i class="fa-solid fa-plus"></i>

                </button>

                <div class="drive-faq-answer">

                    Yes. Your information is encrypted and securely stored. Only you control your vehicle records.

                </div>

            </div>

        </div>

    </div>

</section>
<!--==========================================================
                    FINAL CTA
===========================================================-->


    <section class="drive-final-cta" data-aos="zoom-in-up">

    <div class="container">

        <div class="cta-box">

            <span class="drive-section-tag">

                START TODAY

            </span>

            <h2>

                Drive Smarter.

                <br>

                Spend Less.

                <br>

                Know More.

            </h2>

            <p>

                Every kilometre tells a story.

                Revlo Drive™ helps you understand it with intelligent fuel tracking,
                travel planning, maintenance insights and vehicle analytics.

            </p>

            <div class="cta-buttons">

                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                    Start Tracking Free

                </a>

                <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">

                    Explore Dashboard

                </a>

            </div>

        </div>

    </div>

</section>



</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/drive.js"></script>

</body>
</html>
