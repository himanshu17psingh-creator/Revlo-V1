<?php
require_once __DIR__ . '/config.php';
$baseUrl = defined('BASE_URL') ? BASE_URL : '';
$pageTitle = 'Privacy Policy | Revlo';
$pageDescription = 'Privacy Policy for Revlo, a vehicle intelligence platform operated by Himanshu Singh.';
$effectiveDate = '23 August 2026';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
<meta name="robots" content="index,follow">
<?php include __DIR__ . '/includes/head.php'; ?>
<link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/privacy.css">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main>
<section class="legal-hero"><div class="legal-container">
<span class="legal-eyebrow">REVLO · LEGAL</span>
<h1>Privacy Policy</h1>
<p class="legal-lead">Your data belongs to you. This Privacy Policy explains what information Revlo collects, why we use it, how we protect it, and the choices available to you.</p>
<div class="legal-meta"><span><strong>Effective:</strong> <?= htmlspecialchars($effectiveDate) ?></span><span><strong>Applies to:</strong> revlo.cc and Revlo services</span><span><strong>Operator:</strong> Himanshu Singh</span></div>
</div></section>
<section class="legal-content"><div class="legal-container legal-layout">
<aside class="legal-sidebar" aria-label="Privacy Policy contents"><nav class="legal-toc">
<span class="legal-toc-title">On this page</span>
<a href="#overview">Overview</a><a href="#collect">Information we collect</a><a href="#use">How we use information</a><a href="#legal-basis">Why we process data</a><a href="#sharing">Sharing &amp; service providers</a><a href="#payments">Payments</a><a href="#storage">Storage &amp; retention</a><a href="#security">Security</a><a href="#rights">Your rights &amp; choices</a><a href="#cookies">Cookies &amp; similar technologies</a><a href="#location">Location data</a><a href="#children">Children</a><a href="#third-party">Third-party links</a><a href="#changes">Changes</a><a href="#contact">Contact &amp; grievances</a>
</nav></aside>
<article class="legal-document">
<section id="overview" class="legal-section"><span class="legal-number">01</span><h2>Overview</h2>
<p>This Privacy Policy explains how Revlo collects, uses, stores, shares and protects personal data when you visit our website, create an account, use our dashboard, use our mobile application, or otherwise use Revlo services.</p>
<p>Revlo is a vehicle intelligence platform operated by <strong>Himanshu Singh</strong>, currently based in Pune, Maharashtra, India. Revlo is presently operated by an individual and is not represented on this website as an incorporated company.</p>
<div class="legal-callout"><strong>Plain-language promise</strong><p>We aim to collect only the information needed to provide and improve Revlo, explain clearly why we need it, and give you practical ways to manage your information.</p></div>
</section>
<section id="collect" class="legal-section"><span class="legal-number">02</span><h2>Information we collect</h2>
<p>Depending on the features you use, Revlo may collect the following categories of information:</p>
<div class="legal-table-wrap"><table><thead><tr><th>Category</th><th>Examples</th><th>Why we need it</th></tr></thead><tbody>
<tr><td>Account information</td><td>Name, email address, phone number and account credentials.</td><td>To create, secure and manage your account.</td></tr>
<tr><td>Vehicle information</td><td>Vehicle make/model, registration information, fuel type and related vehicle details.</td><td>To provide vehicle management and intelligence features.</td></tr>
<tr><td>Vehicle records</td><td>Odometer readings, refuelling records, fuel price, fuel quantity, expenses, service and repair records.</td><td>To calculate and display mileage, running costs and other vehicle insights.</td></tr>
<tr><td>Usage information</td><td>Feature interactions, pages visited, session information and technical events.</td><td>To operate, secure, troubleshoot and improve Revlo.</td></tr>
<tr><td>Device information</td><td>Browser type, operating system, device information, IP address and diagnostic information.</td><td>Security, compatibility, diagnostics and service operation.</td></tr>
<tr><td>Communications</td><td>Messages, support requests, feedback and information you provide when contacting us.</td><td>To respond to you and improve support.</td></tr>
</tbody></table></div>
<p class="legal-note">We do not intentionally ask you to provide sensitive personal information that is not necessary for the Revlo service.</p>
</section>
<section id="use" class="legal-section"><span class="legal-number">03</span><h2>How we use information</h2><p>We use personal data for purposes connected with operating Revlo, including:</p><ul>
<li>Creating and managing your Revlo account.</li><li>Providing vehicle tracking and management features.</li><li>Calculating mileage, running cost, fuel insights and other analytics from information you provide.</li><li>Maintaining vehicle, fuel, service and ownership records.</li><li>Providing customer support and responding to requests.</li><li>Protecting accounts, preventing misuse and investigating security incidents.</li><li>Diagnosing technical problems and improving reliability.</li><li>Understanding aggregated and de-identified usage patterns to improve Revlo.</li><li>Sending essential service communications.</li><li>Sending optional marketing or product communications where permitted and where you have chosen to receive them.</li><li>Complying with applicable legal obligations.</li>
</ul></section>
<section id="legal-basis" class="legal-section"><span class="legal-number">04</span><h2>Why we process data</h2>
<p>We process personal data only for lawful purposes and in accordance with applicable requirements. Depending on the activity, processing may be based on your consent, on steps necessary to provide the service you request, on legitimate uses recognised by applicable law, or on another lawful basis.</p>
<p>Where consent is required, we aim to provide a clear explanation of the information being requested and the purpose for which it is used. You may withdraw consent where applicable, although doing so may affect features that depend on the relevant information.</p></section>
<section id="sharing" class="legal-section"><span class="legal-number">05</span><h2>Sharing &amp; service providers</h2>
<p>We do not sell your personal data. We may share information only where necessary to operate Revlo, provide a service you request, protect users and the platform, or comply with law.</p>
<h3>Service providers</h3><p>We may use trusted third-party providers for infrastructure, hosting, email or messaging, analytics, security, payments and other technical services. These providers receive only information needed for their assigned function, subject to applicable contractual or legal safeguards.</p>
<h3>Legal and safety reasons</h3><p>We may disclose information where reasonably necessary to comply with a lawful request, court order or legal obligation, or to protect the rights, safety, property or security of Revlo, our users or others.</p>
<h3>Business changes</h3><p>If Revlo is later reorganised, transferred, acquired or its assets are transferred, personal data may be transferred as part of that transaction, subject to applicable law and appropriate protections.</p></section>
<section id="payments" class="legal-section"><span class="legal-number">06</span><h2>Payments</h2>
<p>If paid Revlo services are offered, payment transactions may be processed by a third-party payment provider. Payment credentials such as full card details or banking credentials should be entered through the payment provider's authorised interface, not sent to Revlo through support messages or forms.</p>
<p>Revlo may retain transaction-related information such as a payment reference, amount, currency, subscription status and transaction status when needed for billing, account administration, support, refunds or legal/accounting purposes.</p>
<div class="legal-callout legal-callout-warning"><strong>Payment provider may change</strong><p>The specific payment provider and payment methods available to you may change as Revlo's billing infrastructure develops. The applicable payment provider's own terms and privacy policy may also apply to the transaction.</p></div></section>
<section id="storage" class="legal-section"><span class="legal-number">07</span><h2>Storage &amp; retention</h2>
<p>Revlo stores information using infrastructure selected to support the operation and security of the service. Data may be processed in India or in other locations used by our service providers, subject to applicable law.</p>
<p>We retain personal data for as long as reasonably necessary to provide the service, maintain legitimate business and security records, resolve disputes, comply with legal obligations, or otherwise fulfil the purposes described in this Policy.</p>
<p>Where information is no longer required, we may delete it, anonymise it, or securely isolate it, subject to applicable retention requirements.</p></section>
<section id="security" class="legal-section"><span class="legal-number">08</span><h2>Security</h2>
<p>We use reasonable technical and organisational safeguards appropriate to the nature of the information we process. Depending on the service, these may include HTTPS/TLS, password hashing, authentication controls, access restrictions, input validation, logging and security monitoring.</p>
<p>No internet transmission or storage system can be guaranteed to be completely secure. If we become aware of a security incident affecting your personal data, we will take steps required by applicable law and our incident-response procedures.</p></section>
<section id="rights" class="legal-section"><span class="legal-number">09</span><h2>Your rights &amp; choices</h2>
<p>Subject to applicable law, you may have rights and choices concerning your personal data, including rights to:</p><ul>
<li>Request information about personal data processed by Revlo.</li><li>Request correction of inaccurate or incomplete personal data.</li><li>Request deletion or erasure where applicable.</li><li>Withdraw consent where processing is based on consent.</li><li>Manage optional marketing communications.</li><li>Raise a grievance about our processing of personal data.</li><li>Exercise any additional rights available under applicable Indian law.</li>
</ul><p>To make a privacy request, contact us using the details in the <a href="#contact">Contact &amp; grievances</a> section. We may need to verify your identity before completing a request.</p></section>
<section id="cookies" class="legal-section"><span class="legal-number">10</span><h2>Cookies &amp; similar technologies</h2>
<p>Revlo may use cookies, local storage, session identifiers and similar technologies to keep users signed in, maintain security, remember preferences, support functionality and understand how the service is used.</p>
<p>Essential technologies may be necessary for parts of the service to function. Where non-essential tracking requires consent under applicable law, we will provide an appropriate choice mechanism.</p>
<p>You can also manage cookies through your browser settings. Disabling essential cookies may affect login or other functionality.</p></section>
<section id="location" class="legal-section"><span class="legal-number">11</span><h2>Location data</h2>
<p>Revlo may introduce or provide features that use location information, such as trip or mobility tracking. Location access will be requested only where the relevant feature requires it and subject to the permissions and choices available through your device or the service.</p>
<p>If a feature does not require location information, Revlo does not need location permission merely for ordinary account or vehicle-record functionality.</p></section>
<section id="children" class="legal-section"><span class="legal-number">12</span><h2>Children's privacy</h2><p>Revlo is intended for adults and is not designed for children. We do not knowingly seek to collect personal data from children through the service. If you believe a child has provided personal data to Revlo, please contact us so that we can review and take appropriate action.</p></section>
<section id="third-party" class="legal-section"><span class="legal-number">13</span><h2>Third-party links and services</h2><p>Revlo may link to third-party websites, services, payment providers or data sources. Those services operate under their own terms and privacy policies. Revlo is not responsible for the privacy practices of independent third parties.</p></section>
<section id="changes" class="legal-section"><span class="legal-number">14</span><h2>Changes to this Policy</h2><p>We may update this Privacy Policy when Revlo's features, data practices, service providers or applicable legal requirements change.</p><p>When we make material changes, we will update the effective or last-updated date and, where required, provide an appropriate notice or other communication.</p></section>
<section id="contact" class="legal-section legal-contact-section"><span class="legal-number">15</span><h2>Contact &amp; grievances</h2>
<div class="legal-contact-card"><span class="legal-contact-label">PRIVACY CONTACT</span><h3>Himanshu Singh</h3><p>Operator of Revlo</p>
<div class="legal-contact-details"><div><i class="fa-solid fa-location-dot"></i><span>Pune, Maharashtra, India</span></div><div><i class="fa-solid fa-envelope"></i><a href="mailto:support@revlo.cc">support@revlo.cc</a></div><div><i class="fa-solid fa-globe"></i><a href="<?= $baseUrl ?>/">revlo.cc</a></div></div>
<p class="legal-contact-note">For privacy questions, data access or correction requests, deletion requests, consent-related requests, or grievances concerning personal data, contact us using the email address above.</p></div></section>
<div class="legal-bottom-note"><strong>Last updated:</strong> <?= htmlspecialchars($effectiveDate) ?></div>
</article></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
