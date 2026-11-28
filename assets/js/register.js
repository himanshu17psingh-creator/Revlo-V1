import { RecaptchaVerifier, signInWithPhoneNumber } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";
import { auth } from "./firebase-config.js";

let confirmationResult = null;

function setupRecaptcha() {
  if (!window.recaptchaVerifier) {
    window.recaptchaVerifier = new RecaptchaVerifier(auth, 'recaptcha-container', {
      size: 'invisible',
      callback: () => {}
    });
  }
}

function showError(id, msg) {
  const el = document.getElementById(id);
  el.textContent = msg;
  el.style.display = 'block';
}

function hideError(id) {
  document.getElementById(id).style.display = 'none';
}

function goBack() {
  if (window.recaptchaVerifier) {
    window.recaptchaVerifier.clear();
    window.recaptchaVerifier = null;
  }
  document.getElementById('step-otp').style.display    = 'none';
  document.getElementById('step-mobile').style.display = 'block';
  const btn = document.getElementById('btn-send-otp');
  btn.textContent = 'Send OTP';
  btn.disabled = false;
}

async function sendOTP() {
  hideError('error-msg');
  const name   = document.getElementById('name').value.trim();
  const mobile = document.getElementById('mobile').value.trim();

  if (!name)  { showError('error-msg', 'Please enter your name.'); return; }
  if (!/^[0-9]{10}$/.test(mobile)) { showError('error-msg', 'Enter a valid 10-digit mobile number.'); return; }

  const btn = document.getElementById('btn-send-otp');
  btn.textContent = 'Sending...';
  btn.disabled = true;

  try {
    setupRecaptcha();
    confirmationResult = await signInWithPhoneNumber(auth, '+91' + mobile, window.recaptchaVerifier);
    document.getElementById('step-mobile').style.display = 'none';
    document.getElementById('step-otp').style.display    = 'block';
    document.getElementById('otp-hint').textContent      = 'OTP sent to +91 ' + mobile;
  } catch (err) {
    console.error(err);
    showError('error-msg', 'Failed to send OTP. Try again.');
    btn.textContent = 'Send OTP';
    btn.disabled = false;
    if (window.recaptchaVerifier) {
      window.recaptchaVerifier.clear();
      window.recaptchaVerifier = null;
    }
  }
}

async function verifyOTP() {
  hideError('error-msg-otp');
  const otp    = document.getElementById('otp-input').value.trim();
  const name   = document.getElementById('name').value.trim();
  const mobile = document.getElementById('mobile').value.trim();

  if (otp.length !== 6) { showError('error-msg-otp', 'Enter the 6-digit OTP.'); return; }

  const btn = document.getElementById('btn-verify-otp');
  btn.textContent = 'Verifying...';
  btn.disabled = true;

  try {
    const result = await confirmationResult.confirm(otp);
    const uid    = result.user.uid;


const res = await fetch('dashbord/asset/api/save-user.php', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json'
  },
  credentials: 'same-origin',
  body: JSON.stringify({
    uid,
    mobile,
    name
  })
});

const data = await res.json();

if (data.success && data.redirect) {

  window.location.href = data.redirect;

} else {

  showError(
    'error-msg-otp',
    data.message || 'Registration failed.'
  );

  btn.textContent = 'Verify & Create Account';
  btn.disabled = false;
}

    
  } catch (err) {
    console.error(err);
    showError('error-msg-otp', 'Invalid OTP. Please try again.');
    btn.textContent = 'Verify & Create Account';
    btn.disabled = false;
  }
}

// Attach events
document.getElementById('btn-send-otp').addEventListener('click', sendOTP);
document.getElementById('btn-verify-otp').addEventListener('click', verifyOTP);
document.getElementById('link-change').addEventListener('click', function(e) { e.preventDefault(); goBack(); });
document.getElementById('link-resend').addEventListener('click', function(e) { e.preventDefault(); goBack(); });