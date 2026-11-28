<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — cookie-consent.php
   Reusable cookie consent banner. Include this file on every
   page, right before </body>, like this:

     <?php include $_SERVER['DOCUMENT_ROOT'] . '/cookie-consent.php'; ?>

   HOW IT WORKS:
   - If the visitor already accepted (we check for a cookie
     called revlo_cookie_consent), this file outputs nothing —
     no flash of the banner on page load.
   - If they haven't accepted yet, it shows a small bar at the
     bottom of the screen with a link to your Privacy Policy
     and an "Accept" button.
   - Clicking Accept sets a cookie that lasts 1 year, so they
     won't see it again for a year (or until they clear cookies).

   WHERE TO PUT THIS FILE:
   Put cookie-consent.php in your site's ROOT folder (the same
   place index.php lives), NOT inside a subfolder — the include
   above uses $_SERVER['DOCUMENT_ROOT'] which always points at
   your root, so the file needs to actually be there.
   ═══════════════════════════════════════════════════════════ */

if (!isset($_COOKIE['revlo_cookie_consent'])):
?>
<div id="cookieConsentBanner" style="
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 99999;
    background: #111827;
    color: rgba(255,255,255,0.85);
    padding: 16px 20px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 16px;
    font-family: 'Outfit', system-ui, sans-serif;
    font-size: 13.5px;
    box-shadow: 0 -4px 20px rgba(0,0,0,0.25);
    border-top: 1px solid rgba(230,57,70,0.25);
">
  <p style="margin:0; max-width: 640px; text-align:center; line-height:1.6;">
    We use cookies to keep you logged in, show local weather, and calculate driving
    distance via Google Maps. See our
    <a href="/privacy.php" style="color:#E63946; font-weight:600;">Privacy Policy</a>
    for details.
  </p>
  <button id="cookieAcceptBtn" style="
      background:#E63946;
      color:#fff;
      border:none;
      border-radius:8px;
      padding:9px 22px;
      font-size:13.5px;
      font-weight:600;
      cursor:pointer;
      white-space:nowrap;
  ">Accept</button>
</div>

<script>
  document.getElementById('cookieAcceptBtn').addEventListener('click', function () {
    // Cookie lasts 1 year. path=/ means it applies to the whole site.
    var oneYear = 60 * 60 * 24 * 365;
    document.cookie = "revlo_cookie_consent=1; path=/; max-age=" + oneYear + "; SameSite=Lax";
    var banner = document.getElementById('cookieConsentBanner');
    if (banner) banner.remove();
  });
</script>
<?php endif; ?>