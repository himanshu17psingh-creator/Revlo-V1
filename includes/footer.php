<?php
/*
|--------------------------------------------------------------------------
| includes/footer.php
|--------------------------------------------------------------------------
| Fill in the values below. Anything left empty is simply not shown, so
| the footer never displays a dead link or a blank placeholder.
|
| NOTE: this file no longer prints </body></html>. Each page must end with
| its own </body></html> (index.php already does).
|--------------------------------------------------------------------------
*/

// Social profiles: add the real URL and the icon appears. Leave '' to hide it.
$revloSocials = [
    ['label' => 'Revlo on Facebook',  'icon' => 'fa-facebook-f',  'url' => ''],
    ['label' => 'Revlo on Instagram', 'icon' => 'fa-instagram',   'url' => ''],
    ['label' => 'Revlo on LinkedIn',  'icon' => 'fa-linkedin-in', 'url' => ''],
    ['label' => 'Revlo on X',         'icon' => 'fa-x-twitter',   'url' => ''],
    ['label' => 'Revlo on YouTube',   'icon' => 'fa-youtube',     'url' => ''],
];

// Optional company line, for example:
// 'Revlo is operated by Example Mobility Pvt. Ltd., Pune, Maharashtra. CIN U00000MH2026PTC000000.'
$revloLegalLine = '';
?>
<footer class="site-footer" id="footer">
    <div class="site-footer__container">

        <div class="site-footer__top">

            <!-- BRAND -->
            <div class="site-footer__brand">
                <a href="<?= BASE_URL ?>/index.php" class="site-footer__logo" aria-label="Revlo home">
                    <span class="site-footer__logo-mark" aria-hidden="true">R</span>
                    <span class="site-footer__logo-text">Revlo</span>
                </a>

                <p class="site-footer__tagline">
                    One platform for vehicle owners, fleets and drivers.
                </p>

                <p class="site-footer__notice">
                    Revlo is a platform. We don't employ drivers, and we don't
                    own or operate vehicles.
                </p>

                <?php $revloVisibleSocials = array_filter($revloSocials, function ($s) { return $s['url'] !== ''; }); ?>
                <?php if ($revloVisibleSocials): ?>
                <div class="site-footer__social">
                    <?php foreach ($revloVisibleSocials as $s): ?>
                    <a href="<?= htmlspecialchars($s['url'], ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank" rel="noopener noreferrer"
                       aria-label="<?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa-brands <?= htmlspecialchars($s['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- PRODUCTS -->
            <nav class="site-footer__col" aria-labelledby="footer-products">
                <h2 class="site-footer__heading" id="footer-products">Products</h2>
                <ul>
                    <li><a href="<?= BASE_URL ?>/drive.php">Revlo Drive™</a></li>
                    <li><a href="<?= BASE_URL ?>/care.php">Revlo Care™</a></li>
                    <li><a href="<?= BASE_URL ?>/garage-pub.php">Revlo Garage™</a></li>
                    <li><a href="<?= BASE_URL ?>/revlo-pulse.php">Revlo Pulse™</a></li>
                    <li><a href="<?= BASE_URL ?>/intelligence.php">Revlo Intelligence™</a></li>
                </ul>
            </nav>

            <!-- COMPANY -->
            <nav class="site-footer__col" aria-labelledby="footer-company">
                <h2 class="site-footer__heading" id="footer-company">Company</h2>
                <ul>
                    <li><a href="<?= BASE_URL ?>/index.php#about">About</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php#how-it-works">How it works</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php#pricing">Pricing</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php#faq">FAQ</a></li>
                </ul>
            </nav>

            <!-- LEGAL -->
            <nav class="site-footer__col" aria-labelledby="footer-legal">
                <h2 class="site-footer__heading" id="footer-legal">Legal</h2>
                <ul>
                    <li><a href="<?= BASE_URL ?>/privacy.php">Privacy policy</a></li>
                    <li><a href="<?= BASE_URL ?>/terms.php">Terms of service</a></li>
                    <li><a href="<?= BASE_URL ?>/refund.php">Refunds and cancellations</a></li>
                </ul>
            </nav>

            <!-- CONTACT -->
            <div class="site-footer__col site-footer__contact">
                <h2 class="site-footer__heading" id="footer-contact">Get in touch</h2>
                <p>
                    Questions about Revlo, fleets or driver registration?
                    Write to us and we'll reply.
                </p>
                <a class="site-footer__email" href="mailto:support@revlo.cc">support@revlo.cc</a>
                <a class="site-footer__demo"
                   href="mailto:support@revlo.in?subject=Revlo%20demo%20request">Book a demo</a>
            </div>

        </div>

        <div class="site-footer__bottom">
            <p>&copy; <span id="footer-year"><?= date('Y') ?></span> Revlo. All rights reserved.</p>
            <p class="site-footer__madein">Made in India</p>
        </div>

        <?php if ($revloLegalLine !== ''): ?>
        <p class="site-footer__legalline"><?= htmlspecialchars($revloLegalLine, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

    </div>
</footer>

<!-- AOS animation library (pinned version, integrity-checked) -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"
        integrity="sha384-n1AULnKdMJlK1oQCLNDL9qZsDgXtH6jRYFCpBtWFc+a9Yve0KSoMn575rk755NJZ"
        crossorigin="anonymous"></script>
<script>
(function () {
    "use strict";

    var reduceMotion = window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (window.AOS && !reduceMotion) {
        AOS.init({
            duration: 800,
            easing: "ease-out-cubic",
            once: true,
            offset: 80,
            mirror: false,
            anchorPlacement: "top-bottom"
        });
    } else {
        /* Library blocked, or the visitor prefers less motion:
           make sure nothing stays hidden waiting for an animation. */
        var nodes = document.querySelectorAll("[data-aos]");
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].removeAttribute("data-aos");
        }
    }
})();
</script>