/*==========================================================
    REVLO - HERO.JS
    Carousel for the hero section (3 slides).

    - Crossfade is done by CSS; this file only switches the
      .is-active class and keeps everything else in step.
    - Autoplay runs only while the hero is on screen, the tab
      is visible, and nothing is holding it (mouse over it,
      keyboard focus inside it, or the pause button).
    - Previous / next arrows, dots, Left/Right arrow keys
      (when focus is on the controls) and touch swipe.
    - Respects "reduce motion": no autoplay, pause button hidden.
    - The controls are hidden in the HTML. They are shown here,
      so without JavaScript slide 1 simply stays on screen.
    - Only touches elements inside [data-hero].
==========================================================*/

(function () {

    "use strict";

    var root = document.querySelector("[data-hero]");
    if (!root) return;

    var slidesWrap = root.querySelector("[data-hero-slides]");
    var slides = Array.prototype.slice.call(root.querySelectorAll("[data-hero-slide]"));
    var dots = Array.prototype.slice.call(root.querySelectorAll("[data-hero-dot]"));
    var controls = root.querySelector("[data-hero-controls]");
    var prevBtn = root.querySelector("[data-hero-prev]");
    var nextBtn = root.querySelector("[data-hero-next]");
    var pauseBtn = root.querySelector("[data-hero-pause]");
    var counter = root.querySelector("[data-hero-current]");

    var count = slides.length;

    // One slide (or none): nothing to do, leave the page as plain HTML.
    if (!slidesWrap || count < 2) return;

    /* ---------- autoplay time: read from CSS so it is set in one place ---------- */

    function readInterval() {
        var raw = window.getComputedStyle(root).getPropertyValue("--hero-interval");
        var match = /^\s*([\d.]+)\s*(ms|s)\s*$/.exec(raw || "");
        if (!match) return 6500;
        var value = parseFloat(match[1]);
        return match[2] === "s" ? value * 1000 : value;
    }

    var INTERVAL = readInterval();

    /* ---------- state ---------- */

    var index = 0;
    var timer = null;
    var startedAt = 0;
    var remaining = INTERVAL;

    var reduceQuery = window.matchMedia ? window.matchMedia("(prefers-reduced-motion: reduce)") : null;
    var reduced = !!(reduceQuery && reduceQuery.matches);

    var userPaused = false;     // pause button
    var hoverPaused = false;    // mouse over the hero
    var focusPaused = false;    // keyboard focus inside the hero
    var hiddenPaused = document.hidden === true;   // browser tab not visible
    var inView = !("IntersectionObserver" in window);   // hero on screen

    function pad(n) {
        return n < 10 ? "0" + n : String(n);
    }

    /* ---------- run / pause ---------- */

    function canRun() {
        return !reduced && !userPaused && !hoverPaused && !focusPaused && !hiddenPaused && inView;
    }

    // Called after anything that could start or stop autoplay.
    function sync() {
        var run = canRun();

        root.classList.toggle("is-static", reduced);
        root.classList.toggle("is-paused", !run && !reduced);

        // Slide changes are announced only when they are not automatic.
        slidesWrap.setAttribute("aria-live", run ? "off" : "polite");

        if (run && timer === null) {
            startedAt = Date.now();
            timer = window.setTimeout(advance, remaining);
        } else if (!run && timer !== null) {
            window.clearTimeout(timer);
            timer = null;
            remaining = Math.max(300, remaining - (Date.now() - startedAt));
        }
    }

    function advance() {
        timer = null;
        go((index + 1) % count);
    }

    /* ---------- show a slide ---------- */

    function go(next) {
        if (next === index) return;

        window.clearTimeout(timer);
        timer = null;
        remaining = INTERVAL;

        slides.forEach(function (slide, i) {
            var active = i === next;
            slide.classList.toggle("is-active", active);
            if (active) {
                slide.removeAttribute("inert");
            } else {
                slide.setAttribute("inert", "");
            }
        });

        dots.forEach(function (dot, i) {
            var active = i === next;
            dot.classList.toggle("is-active", active);
            if (active) {
                dot.setAttribute("aria-current", "true");
            } else {
                dot.removeAttribute("aria-current");
            }
        });

        if (counter) counter.textContent = pad(next + 1);

        index = next;
        sync();
    }

    function step(direction) {
        go((index + direction + count) % count);
    }

    /* ---------- show the controls and wire them up ---------- */

    if (controls) controls.hidden = false;

    if (prevBtn) prevBtn.addEventListener("click", function () { step(-1); });
    if (nextBtn) nextBtn.addEventListener("click", function () { step(1); });

    dots.forEach(function (dot, i) {
        dot.addEventListener("click", function () { go(i); });
    });

    function setPauseButton() {
        if (!pauseBtn) return;
        pauseBtn.hidden = reduced;   // nothing to pause when autoplay is off
        pauseBtn.setAttribute("aria-pressed", userPaused ? "true" : "false");
        pauseBtn.setAttribute("aria-label", userPaused ? "Play slideshow" : "Pause slideshow");
    }

    if (pauseBtn) {
        pauseBtn.addEventListener("click", function () {
            userPaused = !userPaused;
            setPauseButton();
            sync();
        });
    }

    /* ---------- pause while the visitor is interacting ---------- */

    root.addEventListener("mouseenter", function () {
        hoverPaused = true;
        sync();
    });

    root.addEventListener("mouseleave", function () {
        hoverPaused = false;
        sync();
    });

    // Only keyboard focus pauses. A mouse click on a dot should not
    // leave the slideshow stuck.
    root.addEventListener("focusin", function (e) {
        var keyboard = true;
        try {
            keyboard = e.target.matches(":focus-visible");
        } catch (err) {
            keyboard = true;
        }
        if (keyboard) {
            focusPaused = true;
            sync();
        }
    });

    root.addEventListener("focusout", function (e) {
        if (!root.contains(e.relatedTarget)) {
            focusPaused = false;
            sync();
        }
    });

    document.addEventListener("visibilitychange", function () {
        hiddenPaused = document.hidden === true;
        sync();
    });

    /* ---------- only run while the hero is on screen ---------- */

    if ("IntersectionObserver" in window) {
        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    inView = entry.isIntersecting;
                    sync();
                });
            },
            { threshold: 0.35 }
        );
        observer.observe(root);
    }

    /* ---------- keyboard: Left / Right on the controls ---------- */

    root.addEventListener("keydown", function (e) {
        if (e.key !== "ArrowLeft" && e.key !== "ArrowRight") return;
        if (!controls || !controls.contains(e.target)) return;   // never hijack the slide links

        e.preventDefault();
        step(e.key === "ArrowRight" ? 1 : -1);
    });

    /* ---------- touch swipe ---------- */

    var touchX = 0;
    var touchY = 0;
    var touching = false;

    slidesWrap.addEventListener("touchstart", function (e) {
        if (e.touches.length !== 1) {
            touching = false;
            return;
        }
        touching = true;
        touchX = e.touches[0].clientX;
        touchY = e.touches[0].clientY;
    }, { passive: true });

    slidesWrap.addEventListener("touchend", function (e) {
        if (!touching) return;
        touching = false;

        var dx = e.changedTouches[0].clientX - touchX;
        var dy = e.changedTouches[0].clientY - touchY;

        // a clear horizontal swipe only, so vertical scrolling is never blocked
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            step(dx < 0 ? 1 : -1);
        }
    }, { passive: true });

    /* ---------- reduced motion can change while the page is open ---------- */

    function onReduceChange(e) {
        reduced = e.matches;
        setPauseButton();
        sync();
    }

    if (reduceQuery) {
        if (reduceQuery.addEventListener) {
            reduceQuery.addEventListener("change", onReduceChange);
        } else if (reduceQuery.addListener) {
            reduceQuery.addListener(onReduceChange);
        }
    }

    /* ---------- load the other two photos once the page is ready ---------- */

    function preload() {
        slides.forEach(function (slide) {
            var img = slide.querySelector(".hero-img");
            if (img) img.loading = "eager";
        });
    }

    if (document.readyState === "complete") {
        preload();
    } else {
        window.addEventListener("load", preload);
    }

    /* ---------- start ---------- */

    setPauseButton();
    sync();

})();