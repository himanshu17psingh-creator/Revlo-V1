<?php
require_once __DIR__.'/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>

<title>Refund & Cancellation Policy | Revlo</title>

<meta name="description" content="Refund & Cancellation Policy">

<?php include __DIR__.'/includes/head.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/legal.css">

</head>

<body>

<?php include __DIR__.'/includes/header.php'; ?>

<div class="wrap">

  <div class="eyebrow">Legal</div>
  <h1>Refund &amp; Cancellation Policy</h1>
  <div class="meta">Effective date: <strong>9 July 2026</strong> &nbsp;·&nbsp; Last updated: <strong>9 July 2026</strong> &nbsp;·&nbsp; Applies to: <strong>revlo.cc</strong> and the Revlo mobile app</div>



  <p class="intro">
    This Refund &amp; Cancellation Policy explains how subscription cancellations, billing, and refund requests are handled for users of the Revlo platform. By purchasing a paid Subscription, you agree to this Policy, which should be read together with our
    <a href="<?= BASE_URL ?>/terms.php">Terms &amp; Conditions</a>.
</p>
  




  <div class="toc">
    <h2>Contents</h2>
    <ol>
      <li><a href="#cancellation">Cancelling your subscription</a></li>
      <li><a href="#refunds">Refund eligibility</a></li>
      <li><a href="#process">How to request a refund</a></li>
      <li><a href="#timeline">Refund timeline</a></li>
      <li><a href="#failed">Failed &amp; duplicate payments</a></li>
      <li><a href="#trials">Free trials &amp; free tier</a></li>
      <li><a href="#changes">Changes to this Policy</a></li>
      <li><a href="#contact">Contact us</a></li>
    </ol>
  </div>

  <section id="cancellation">
    <h2><span class="num">01</span>Cancelling your subscription</h2>
    <p>You can cancel your Subscription at any time from your Account settings, or by emailing
      <a href="mailto:support@revlo.cc">support@revlo.cc</a>. Cancellation stops future auto-renewal charges, and
      you retain access to paid features until the end of your current billing period — we do not cut off access
      mid-cycle when you cancel.</p>
  </section>

  <section id="refunds">
    <h2><span class="num">02</span>Refund eligibility</h2>
    <p>Because Revlo provides digital access to software features rather than a physical product, fees already
      charged for a billing period are generally <strong>non-refundable</strong> once that period has started. This
      reflects that the Subscription unlocks usable access immediately upon payment.</p>
    <p>We will consider a refund, in whole or in part, in the following cases:</p>
    <ul>
      <li>You were charged more than once for the same billing period (duplicate charge);</li>
      <li>You were charged after successfully cancelling before the renewal date;</li>
      <li>A verified technical fault on our end prevented you from accessing paid features for a significant part of
        the billing period;</li>
      <li>You were charged due to a clear pricing or billing error by Revlo.</li>
    </ul>
    <div class="callout">
      Dissatisfaction with calculator outputs, estimates, or analytics accuracy is not, by itself, grounds for a
      refund, since these are informational tools dependent on the data you provide (see our
      <a href="<?= BASE_URL ?>/terms.php">Terms &amp; Conditions</a>).
    </div>
  </section>

  <section id="process">
    <h2><span class="num">03</span>How to request a refund</h2>
    <p>Email <a href="mailto:support@revlo.cc">support@revlo.cc</a> within <strong>7 days</strong> of the charge,
      with your registered email/phone number and the transaction reference from your payment confirmation. We may
      ask for additional details to verify the issue before processing a refund.</p>
  </section>

  <section id="timeline">
    <h2><span class="num">04</span>Refund timeline</h2>
    <p>Approved refunds are initiated to your original payment method within <strong>7–10 business days</strong> of
      approval. Depending on your bank or payment provider, it may take a further 3–7 business days for the amount
      to reflect in your account. Revlo does not charge any processing fee on approved refunds; however, gateway or
      bank charges (if any) may be deducted as applicable.</p>
  </section>

  <section id="failed">
    <h2><span class="num">05</span>Failed &amp; duplicate payments</h2>
    <p>If a payment fails but an amount was debited from your account, it is typically auto-reversed by your bank or
      our payment gateway partner within 5–7 business days. If it is not reversed automatically, contact us with
      your transaction reference and we will help resolve it with the payment gateway partner.</p>
  </section>

  <section id="trials">
    <h2><span class="num">06</span>Free trials &amp; free tier</h2>
    <p>Where Revlo offers a free trial or free-tier plan, no payment is collected during that period, and therefore
      no refund applies. If a paid Subscription begins automatically at the end of a trial, you will be notified in
      advance so you can cancel before being charged.</p>
  </section>

  <section id="changes">
    <h2><span class="num">07</span>Changes to this Policy</h2>
    <p>We may update this Policy from time to time. Material changes will be notified via the Platform or email at
      least 7 days before taking effect. The "Last updated" date above reflects the most recent revision.</p>
  </section>

  <hr class="div">

  <section id="contact" style="margin-bottom:0;">
    <div class="contact-box">
      <h2><span class="num">08</span>Contact us</h2>
      <p>For cancellations, refund requests, or billing questions:</p>
      <p style="color:var(--paper);font-family:var(--mono);font-size:14px;">

    Revlo<br>

    India<br>

    Email:
    <a href="mailto:support@revlo.cc">support@revlo.cc</a>

</p>
    </div>
  </section>

</div>

<?php include __DIR__.'/includes/footer.php'; ?>

</body>
</html>