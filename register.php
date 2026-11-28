<!DOCTYPE html>
<html lang="en">
<head>

<?php
require_once __DIR__.'/config.php';
?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account | Revlo</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="auth-card" style="width:440px;">

  <!-- Step 1: Mobile + Name -->
   
  <div id="step-mobile">
    <h1 style="text-align:center;margin-bottom:8px;">Create Account &#128640;</h1>
    <p style="text-align:center;margin-bottom:28px;">Join the intelligent vehicle network.</p>

    <div class="form-group">
      <label>Full Name</label>
      <input type="text" id="name" placeholder="Raju Singh" autocomplete="off">
    </div>

    <div class="form-group">
      <label>Mobile Number</label>
      <div style="display:flex;gap:10px;align-items:center;">
        <span style="color:rgba(255,255,255,0.7);font-size:14px;white-space:nowrap;padding:14px 12px;background:rgba(0,0,0,0.4);border:1px solid rgba(255,255,255,0.14);border-radius:14px;">+91</span>
        <input type="tel" id="mobile" placeholder="9876543210" maxlength="10" style="flex:1;">
      </div>
    </div>

    <div id="recaptcha-container" style="margin-bottom:16px;"></div>
    <div id="error-msg" style="color:#ff6b6b;font-size:13px;margin-bottom:12px;display:none;text-align:center;"></div>

    <button id="btn-send-otp">Send OTP</button>

    <p class="signup-link">Already have an account? <a href="login.php">Login</a></p>
  </div>

  <!-- Step 2: OTP Entry -->
  <div id="step-otp" style="display:none;">
    <h1 style="text-align:center;margin-bottom:8px;">Verify OTP &#128272;</h1>
    <p style="text-align:center;margin-bottom:28px;" id="otp-hint">Enter the 6-digit code sent to your number.</p>

    <div class="form-group">
      <label>OTP Code</label>
      <input type="number" id="otp-input" placeholder="123456">
    </div>

    <div id="error-msg-otp" style="color:#ff6b6b;font-size:13px;margin-bottom:12px;display:none;text-align:center;"></div>

    <button id="btn-verify-otp">Verify &amp; Create Account</button>

    <p class="signup-link" style="margin-top:14px;">
      <a href="#" id="link-resend" style="color:rgba(255,255,255,0.6);font-size:13px;">Resend OTP</a>
      &nbsp;&middot;&nbsp;
      <a href="#" id="link-change" style="color:rgba(255,255,255,0.6);font-size:13px;">Change Number</a>
    </p>
  </div>

</div>

<script type="module" src="<?= BASE_URL ?>/assets/js/register.js"></script>
<?php include __DIR__ . '/cookie-consent.php'; ?>

</body>
</html>