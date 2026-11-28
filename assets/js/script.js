/*==========================================================
    REVLO
    Global Script (consolidated)

    Handles
    ✓ Utilities
    ✓ Header
    ✓ Smooth Scroll
    ✓ Waitlist Form
    ✓ Footer Year
    ✓ Mobile Navigation
    ✓ Global Enhancements (perf / a11y / misc)

    NOTE: Everything lives inside ONE IIFE. Nothing is
    attached to window/global scope. There is exactly one
    domReady() call at the bottom that boots every module.
==========================================================*/

(function () {

    "use strict";

    /*==================================================
        DOM READY
    ==================================================*/

    function domReady(callback) {

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", callback);
        } else {
            callback();
        }

    }
    /*==================================================
        SHORTCUTS
    ==================================================*/
    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];

    /*==================================================
        HEADER
    ==================================================*/

    function initHeader() {

        const header = $(".site-header");

        if (!header) return;

        let ticking = false;

        function updateHeader() {

            header.classList.toggle("scrolled", window.scrollY > 15);

            ticking = false;

        }

        function onScroll() {

            if (!ticking) {
                requestAnimationFrame(updateHeader);
                ticking = true;
            }

        }

        window.addEventListener("scroll", onScroll, { passive: true });

        updateHeader();

    }
    /*==================================================
        SMOOTH SCROLL
    ==================================================*/
    function initSmoothScroll() {

        $$('a[href^="#"]').forEach(link => {

            link.addEventListener("click", function (e) {

                const href = this.getAttribute("href");

                if (!href || href === "#") return;

                const target = document.querySelector(href);

                if (!target) return;

                e.preventDefault();

                const header = $(".site-header");

                const offset = header ? header.offsetHeight + 15 : 0;

                window.scrollTo({
                    top: target.getBoundingClientRect().top + window.pageYOffset - offset,
                    behavior: "smooth"
                });

            });

        });

    }
    /*==================================================
        WAITLIST FORM
    ==================================================*/
    function initWaitlist() {

        const form = $("#waitlist-form");

        if (!form) return;

        const input = form.querySelector("input[type='email']");

        const message = $("#waitlist-msg");

        form.addEventListener("submit", function (e) {

            e.preventDefault();

            if (!input) return;

            const value = input.value.trim();

            const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);

            if (!valid) {

                input.classList.add("invalid");

                if (message) {
                    message.textContent = "Please enter a valid email address.";
                    message.classList.add("error");
                }

                input.focus();

                return;

            }

            input.classList.remove("invalid");

            if (message) {
                message.classList.remove("error");
                message.textContent = "Thanks! You're on the waitlist.";
            }

            form.reset();

        });

    }

    /*==================================================
        FOOTER YEAR
    ==================================================*/

    function initFooterYear() {

        const year = $("#footer-year");

        if (!year) return;

        year.textContent = new Date().getFullYear();

    }

    /*==================================================
        MOBILE NAVIGATION

        ✓ Hamburger
        ✓ Overlay
        ✓ Body Scroll Lock
        ✓ ESC Close
        ✓ Click Outside
        ✓ Close On Link Click
        ✓ Resize Recovery
        ✓ Focus Trap / Accessibility
    ==================================================*/

    function initMobileNavigation() {

        const menuToggle = $(".menu-toggle");
        const mobileMenu = $(".mobile-menu");
        const overlay = $(".mobile-overlay");
        const closeButton = $(".close-menu");

        if (!menuToggle || !mobileMenu || !overlay || !closeButton) return;

        const focusableSelectors =
            'a,button,input,textarea,select,[tabindex]:not([tabindex="-1"])';

        let lastFocusedElement = null;

        let isOpen = false;

        function openMenu() {

            if (isOpen) return;

            isOpen = true;

            lastFocusedElement = document.activeElement;

            mobileMenu.classList.add("active");
            overlay.classList.add("active");
            document.body.classList.add("menu-open");
            document.body.style.overflow = "hidden";

            menuToggle.setAttribute("aria-expanded", "true");
            mobileMenu.setAttribute("aria-hidden", "false");

            const firstFocusable = mobileMenu.querySelector(focusableSelectors);

            if (firstFocusable) {
                setTimeout(() => firstFocusable.focus(), 50);
            }

        }

        function closeMenu() {

            if (!isOpen) return;

            isOpen = false;

            mobileMenu.classList.remove("active");
            overlay.classList.remove("active");
            document.body.classList.remove("menu-open");
            document.body.style.overflow = "";

            menuToggle.setAttribute("aria-expanded", "false");
            mobileMenu.setAttribute("aria-hidden", "true");

            if (lastFocusedElement) {
                lastFocusedElement.focus();
            }

        }

        function toggleMenu() {
            isOpen ? closeMenu() : openMenu();
        }

        menuToggle.addEventListener("click", toggleMenu);
        closeButton.addEventListener("click", closeMenu);
        overlay.addEventListener("click", closeMenu);

        mobileMenu.querySelectorAll("a").forEach(link => {
            link.addEventListener("click", closeMenu);
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") closeMenu();
        });

        document.addEventListener("keydown", function (e) {

            if (!isOpen) return;

            if (e.key !== "Tab") return;

            const focusable = [...mobileMenu.querySelectorAll(focusableSelectors)];

            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (e.shiftKey) {
                if (document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                }
            } else {
                if (document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }

        });

        window.addEventListener("resize", function () {
            if (window.innerWidth >= 992) closeMenu();
        });

        window.addEventListener("pageshow", closeMenu);

        document.addEventListener("visibilitychange", function () {
            if (document.hidden) closeMenu();
        });

    }

    /*==================================================
        GLOBAL ENHANCEMENTS

        Performance / Accessibility / Misc utilities
    ==================================================*/

    function initGlobalEnhancements() {

        /* Passive external links */
        $$('a[target="_blank"]').forEach(link => {
            if (!link.hasAttribute("rel")) {
                link.setAttribute("rel", "noopener noreferrer");
            }
        });

        /* Button ripple */
        $$(".btn").forEach(button => {

            button.addEventListener("click", function (e) {

                const ripple = document.createElement("span");

                ripple.className = "btn-ripple";

                const rect = this.getBoundingClientRect();

                ripple.style.left = (e.clientX - rect.left) + "px";
                ripple.style.top = (e.clientY - rect.top) + "px";

                this.appendChild(ripple);

                setTimeout(() => ripple.remove(), 600);

            });

        });

        /* Image lazy loading */
        $$("img").forEach(img => {

            if (!img.hasAttribute("loading")) img.loading = "lazy";
            if (!img.hasAttribute("decoding")) img.decoding = "async";

        });

        /* Reduce motion */
        const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");

        if (reduceMotion.matches) {
            document.documentElement.classList.add("reduced-motion");
        }

        /* Keyboard vs mouse a11y */
        let usingKeyboard = false;

        document.addEventListener("keydown", function () {
            if (!usingKeyboard) {
                usingKeyboard = true;
                document.body.classList.add("using-keyboard");
            }
        });

        document.addEventListener("mousedown", function () {
            usingKeyboard = false;
            document.body.classList.remove("using-keyboard");
        });

        /* Scroll to top */
        const scrollButton = $(".scroll-top");

        if (scrollButton) {

            function updateScrollButton() {
                scrollButton.classList.toggle("show", window.scrollY > 500);
            }

            window.addEventListener("scroll", updateScrollButton, { passive: true });

            scrollButton.addEventListener("click", function () {
                window.scrollTo({ top: 0, behavior: "smooth" });
            });

        }

        /* Header height CSS var */
        const header = $(".site-header");

        if (header) {

            function updateHeaderHeight() {
                document.documentElement.style.setProperty(
                    "--header-height",
                    header.offsetHeight + "px"
                );
            }

            updateHeaderHeight();

            window.addEventListener("resize", updateHeaderHeight);

        }

        /* Viewport height fix (mobile Safari) */
        function updateViewportHeight() {
            document.documentElement.style.setProperty(
                "--vh",
                window.innerHeight * 0.01 + "px"
            );
        }

        updateViewportHeight();

        window.addEventListener("resize", updateViewportHeight);

        /* Prevent double form submit */
        $$("form").forEach(form => {

            form.addEventListener("submit", function () {

                const button = this.querySelector('button[type="submit"]');

                if (!button) return;

                button.disabled = true;

                setTimeout(() => {
                    button.disabled = false;
                }, 3000);

            });

        });

        /* Prevent empty "#" links from jumping */
        
        $$('a[href="#"]').forEach(link => {
            link.addEventListener("click", function (e) {
                e.preventDefault();
            });
        });

    }


// for the notifiction for the upgrade button 


/*==================================================
    PWA INSTALL
==================================================*/

function initPWAInstall() {

    const installButton = $("#install-app-btn");

    if (!installButton) return;

    let deferredPrompt = null;


    /*
     * Browser tells us that Revlo is installable.
     */

    window.addEventListener("beforeinstallprompt", function (event) {

        event.preventDefault();

        deferredPrompt = event;

        installButton.hidden = false;

    });


    /*
     * User clicks "Install App".
     */

    installButton.addEventListener("click", async function () {

        if (!deferredPrompt) return;

        const promptEvent = deferredPrompt;

        deferredPrompt = null;

        installButton.hidden = true;

        await promptEvent.prompt();

        await promptEvent.userChoice;

    });

    /*
     * User successfully installed Revlo.
     */
    window.addEventListener("appinstalled", function () {

        deferredPrompt = null;

        installButton.hidden = true;

    });
}
    /*==================================================
        GLOBAL INIT — single entry point
    ==================================================*/
    domReady(function () {
        initHeader();
        initSmoothScroll();
        initWaitlist();
        initFooterYear();
        initMobileNavigation();
        initGlobalEnhancements();
        initPWAInstall();

    });
})();