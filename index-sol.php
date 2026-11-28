<?php
require_once __DIR__ . '/config.php';

$pageTitle = "Own Your Vehicle Smarter | Revlo";
$pageDescription = "Understand your vehicle, its real running cost, ownership cost, fuel, maintenance and performance with Revlo.";
$baseUrl = defined('BASE_URL') ? BASE_URL : '';
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/includes/head.php'; ?>
<link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/solutions.css">
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main>

<section class="oyv-hero" id="top">
<div class="container">
<div class="oyv-hero-grid">
<div class="oyv-hero-copy">
<span class="oyv-kicker"><i class="fa-solid fa-car-side"></i> PERSONAL VEHICLE OWNERSHIP</span>
<h1>Own your vehicle.<span>Understand it better.</span></h1>
<p>Your vehicle costs more than its fuel bill. Revlo brings fuel, mileage, maintenance and ownership costs together so you can understand what your vehicle is really costing you.</p>
<div class="oyv-actions">
<a href="<?= $baseUrl ?>/register.php" class="oyv-btn oyv-btn-primary">Start Tracking <i class="fa-solid fa-arrow-right"></i></a>
<a href="#oyv-method" class="oyv-btn oyv-btn-secondary">See How It Works</a>
</div>
<div class="oyv-proof">
<span><i class="fa-solid fa-check"></i> Real running cost</span>
<span><i class="fa-solid fa-check"></i> Fuel intelligence</span>
<span><i class="fa-solid fa-check"></i> Vehicle history</span>
</div>
</div>

<div class="oyv-dashboard">
<div class="oyv-window"><div class="oyv-window-dots"><span></span><span></span><span></span></div><strong>Revlo</strong><span class="oyv-live"><i class="fa-solid fa-circle"></i> Vehicle intelligence</span></div>
<div class="oyv-dashboard-body">
<div class="oyv-dashboard-head"><div><small>VEHICLE OVERVIEW</small><strong>Your Vehicle</strong></div><span class="oyv-health"><i class="fa-solid fa-circle-check"></i> Healthy record</span></div>
<div class="oyv-vehicle-strip"><div class="oyv-vehicle-icon"><i class="fa-solid fa-car-side"></i></div><div><strong>Daily Driver</strong><span>Personal vehicle</span></div><span class="oyv-vehicle-status">Active</span></div>
<div class="oyv-metrics">
<div class="oyv-metric"><span>Running Cost</span><strong>₹6.42/km</strong><small>Current estimate</small></div>
<div class="oyv-metric"><span>Average Mileage</span><strong>16.8 km/L</strong><small>Based on records</small></div>
<div class="oyv-metric oyv-metric-green"><span>Fuel Cost</span><strong>₹8,960</strong><small>This month</small></div>
</div>
<div class="oyv-dashboard-insight"><div class="oyv-insight-icon"><i class="fa-solid fa-lightbulb"></i></div><div><span>REVLO INSIGHT</span><strong>Your vehicle's real cost is more than fuel alone.</strong></div></div>
<div class="oyv-dashboard-foot"><span><i class="fa-solid fa-chart-line"></i> Ownership intelligence</span><strong>View full picture <i class="fa-solid fa-arrow-right"></i></strong></div>
</div>
</div>
</div>
</div>
</section>

<section class="oyv-problem" data-aos="fade-up">
<div class="container">
<div class="oyv-section-heading"><span class="oyv-section-tag">THE OWNERSHIP PROBLEM</span><h2>You know what you paid.<span>Do you know what it costs?</span></h2><p>The purchase price is only the beginning. Fuel, servicing, repairs, insurance, taxes and everyday running add up over the life of a vehicle.</p></div>
<div class="oyv-problem-grid">
<article class="oyv-problem-card"><div class="oyv-problem-icon"><i class="fa-solid fa-gas-pump"></i></div><span>01</span><h3>Fuel is only one part</h3><p>Your fuel bill tells you what you spent on fuel, not what it takes to keep the vehicle running.</p></article>
<article class="oyv-problem-card"><div class="oyv-problem-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div><span>02</span><h3>Maintenance is easy to forget</h3><p>Service history and upcoming work become harder to manage when records are scattered across invoices, messages and memory.</p></article>
<article class="oyv-problem-card"><div class="oyv-problem-icon"><i class="fa-solid fa-calculator"></i></div><span>03</span><h3>Ownership cost is bigger</h3><p>Depreciation, insurance, taxes, servicing and running costs all contribute to the economics of ownership.</p></article>
</div>
</div>
</section>

<section class="oyv-picture" data-aos="fade-up">
<div class="container">
<div class="oyv-section-heading"><span class="oyv-section-tag">THE REVLO VIEW</span><h2>One vehicle.<span>The complete ownership picture.</span></h2><p>Revlo is designed to connect the everyday information around your vehicle into one clearer ownership view.</p></div>
<div class="oyv-feature-grid">
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-gauge-high"></i></div><span>01</span><h3>Running Cost</h3><p>Understand what your vehicle costs to run and how that cost changes over time.</p></article>
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-gas-pump"></i></div><span>02</span><h3>Fuel & Mileage</h3><p>Track fuel activity, mileage and price information to build a clearer picture of fuel efficiency.</p></article>
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div><span>03</span><h3>Service & Repairs</h3><p>Keep your vehicle's service and repair history organised and easier to follow.</p></article>
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-shield-halved"></i></div><span>04</span><h3>Vehicle Health</h3><p>Stay aware of important ownership records and vehicle-related requirements.</p></article>
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-chart-line"></i></div><span>05</span><h3>Ownership Insights</h3><p>Turn your vehicle history into useful insights instead of keeping isolated records.</p></article>
<article class="oyv-feature-card"><div class="oyv-feature-icon"><i class="fa-solid fa-brain"></i></div><span>06</span><h3>Smarter Decisions</h3><p>Use your vehicle data to make better decisions about running, maintaining and owning it.</p></article>
</div>
</div>
</section>

<section class="oyv-tco" data-aos="fade-up">
<div class="container"><div class="oyv-tco-grid">
<div class="oyv-tco-copy"><span class="oyv-section-tag">TOTAL COST OF OWNERSHIP</span><h2>The price tag is <span>not the full story.</span></h2><p>A smarter ownership view considers the costs that continue after you drive away from the dealership. Revlo is built to help you understand those costs over time.</p>
<div class="oyv-tco-list"><div><i class="fa-solid fa-check"></i><span>Fuel and everyday running costs</span></div><div><i class="fa-solid fa-check"></i><span>Service and repair expenses</span></div><div><i class="fa-solid fa-check"></i><span>Insurance and ownership expenses</span></div><div><i class="fa-solid fa-check"></i><span>Vehicle value and long-term ownership context</span></div></div></div>
<div class="oyv-tco-card"><div class="oyv-tco-card-head"><div><span>ILLUSTRATIVE OWNERSHIP VIEW</span><strong>₹4.86/km</strong><small>Estimated total ownership cost</small></div><div class="oyv-tco-icon"><i class="fa-solid fa-chart-pie"></i></div></div><div class="oyv-tco-breakdown"><div><span>Fuel & Running</span><strong>₹2.74/km</strong></div><div><span>Service & Repairs</span><strong>₹0.58/km</strong></div><div><span>Ownership Costs</span><strong>₹1.54/km</strong></div></div><div class="oyv-tco-note"><i class="fa-solid fa-circle-info"></i><span>Example only. Actual cost depends on your vehicle, usage and records.</span></div></div>
</div></div>
</section>

<section class="oyv-method" id="oyv-method" data-aos="fade-up">
<div class="container"><div class="oyv-section-heading"><span class="oyv-section-tag">HOW REVLO WORKS</span><h2>Record.<span>Understand. Decide.</span></h2><p>Start with the information you already have and build a clearer picture of your vehicle as you use it.</p></div>
<div class="oyv-steps">
<article class="oyv-step"><div class="oyv-step-number">01</div><div class="oyv-step-icon"><i class="fa-solid fa-clipboard-list"></i></div><h3>Record</h3><p>Add your vehicle and keep track of fuel, mileage, service and ownership activity.</p></article>
<div class="oyv-step-connector"><i class="fa-solid fa-arrow-right"></i></div>
<article class="oyv-step"><div class="oyv-step-number">02</div><div class="oyv-step-icon"><i class="fa-solid fa-chart-line"></i></div><h3>Understand</h3><p>See the costs, trends and vehicle information that matter to your ownership.</p></article>
<div class="oyv-step-connector"><i class="fa-solid fa-arrow-right"></i></div>
<article class="oyv-step"><div class="oyv-step-number">03</div><div class="oyv-step-icon"><i class="fa-solid fa-lightbulb"></i></div><h3>Decide Better</h3><p>Use the picture to make smarter decisions about your vehicle and its future.</p></article>
</div></div>
</section>

<section class="oyv-journey" data-aos="fade-up">
<div class="container"><div class="oyv-journey-box"><div class="oyv-journey-copy"><span class="oyv-section-tag">YOUR OWNERSHIP JOURNEY</span><h2>Better records today.<span>Better decisions tomorrow.</span></h2><p>The longer you use Revlo, the more useful your vehicle history can become. Your records create context for the decisions you make later.</p></div>
<div class="oyv-journey-path">
<div class="oyv-journey-node oyv-journey-active"><span>01</span><i class="fa-solid fa-car"></i><strong>Add Vehicle</strong></div><div class="oyv-journey-line"></div>
<div class="oyv-journey-node"><span>02</span><i class="fa-solid fa-receipt"></i><strong>Build History</strong></div><div class="oyv-journey-line"></div>
<div class="oyv-journey-node"><span>03</span><i class="fa-solid fa-chart-line"></i><strong>Understand</strong></div><div class="oyv-journey-line"></div>
<div class="oyv-journey-node"><span>04</span><i class="fa-solid fa-lightbulb"></i><strong>Decide Better</strong></div>
</div></div></div>
</section>

<section class="oyv-audience" data-aos="fade-up">
<div class="container"><div class="oyv-section-heading"><span class="oyv-section-tag">BUILT FOR OWNERS</span><h2>Whether you drive every day <span>or only on weekends.</span></h2><p>Revlo is for vehicle owners who want more visibility into the cost, condition and history of what they own.</p></div>
<div class="oyv-audience-grid">
<article class="oyv-audience-card"><div class="oyv-audience-icon"><i class="fa-solid fa-car"></i></div><h3>Daily Drivers</h3><p>Understand the everyday fuel and running cost of the vehicle you depend on.</p></article>
<article class="oyv-audience-card"><div class="oyv-audience-icon"><i class="fa-solid fa-road"></i></div><h3>High-Mileage Owners</h3><p>Track mileage, fuel efficiency and running costs as your kilometres add up.</p></article>
<article class="oyv-audience-card"><div class="oyv-audience-icon"><i class="fa-solid fa-house"></i></div><h3>Family Vehicles</h3><p>Keep a clearer ownership record for a vehicle shared across the household.</p></article>
<article class="oyv-audience-card oyv-audience-featured"><div class="oyv-audience-icon"><i class="fa-solid fa-chart-column"></i></div><h3>Smart Owners</h3><p>Make ownership decisions using actual vehicle history instead of guesswork.</p></article>
</div></div>
</section>

<section class="oyv-faq" id="oyv-faq" data-aos="fade-up">
<div class="container"><div class="oyv-section-heading"><span class="oyv-section-tag">FAQ</span><h2>Questions about <span>Revlo ownership?</span></h2><p>A quick look at the personal vehicle ownership experience.</p></div>
<div class="oyv-faq-wrapper">
<div class="oyv-faq-item active"><button type="button" class="oyv-faq-question" aria-expanded="true">What does Revlo help me track?<i class="fa-solid fa-minus"></i></button><div class="oyv-faq-answer">Revlo is designed to bring together vehicle information such as fuel, mileage, running costs, service and repair history, and other ownership-related information.</div></div>
<div class="oyv-faq-item"><button type="button" class="oyv-faq-question" aria-expanded="false">Can Revlo show my real running cost?<i class="fa-solid fa-plus"></i></button><div class="oyv-faq-answer">Revlo is designed to calculate and present running-cost information from the vehicle records you maintain, helping you understand the cost of using your vehicle.</div></div>
<div class="oyv-faq-item"><button type="button" class="oyv-faq-question" aria-expanded="false">Does Revlo only track fuel?<i class="fa-solid fa-plus"></i></button><div class="oyv-faq-answer">No. Fuel is one part of the ownership picture. Revlo is intended to connect fuel, mileage, service, repairs, vehicle health and broader ownership costs.</div></div>
<div class="oyv-faq-item"><button type="button" class="oyv-faq-question" aria-expanded="false">Do I need to enter everything from day one?<i class="fa-solid fa-plus"></i></button><div class="oyv-faq-answer">No. You can start with the information you have and build your vehicle history over time. The value comes from creating a useful record of your ownership.</div></div>
<div class="oyv-faq-item"><button type="button" class="oyv-faq-question" aria-expanded="false">Is Revlo useful for more than one vehicle?<i class="fa-solid fa-plus"></i></button><div class="oyv-faq-answer">Yes. Revlo is designed around vehicle ownership and can support a broader vehicle picture as your needs grow. Fleet-specific capabilities are part of the wider Revlo roadmap.</div></div>
</div></div>
</section>

<section class="oyv-final-cta">
<div class="container"><div class="oyv-cta-box"><span class="oyv-section-tag">OWN IT SMARTER</span><h2>Your vehicle is more <span>than a monthly expense.</span></h2><p>Start building a clearer picture of what you own, what it costs and how it performs.</p><div class="oyv-actions"><a href="<?= $baseUrl ?>/register.php" class="oyv-btn oyv-btn-white">Get Started Free <i class="fa-solid fa-arrow-right"></i></a><a href="#oyv-faq" class="oyv-btn oyv-btn-ghost">Have Questions?</a></div></div></div>
</section>

</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script src="<?= $baseUrl ?>/assets/js/own-vehicle-smarter.js"></script>

</body>
</html>
