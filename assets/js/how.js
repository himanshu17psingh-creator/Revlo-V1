/* ==========================================================
   REVLO — HOW IT WORKS
   Replaces the whole of assets/js/how.js.

   - Turns the three paths into tabs (click and arrow keys).
   - Draws the timeline once when it scrolls into view, and
     again each time a different path is chosen.
   Without this file all three paths are simply shown in a row.
========================================================== */
(function () {
  "use strict";

  var section = document.getElementById("how-it-works");
  if (!section) return;

  var tablist = section.querySelector("[data-hiw-tabs]");
  var tabs = Array.prototype.slice.call(section.querySelectorAll(".hiw-tab"));
  var panels = Array.prototype.slice.call(section.querySelectorAll(".hiw-panel"));
  var stage = section.querySelector(".hiw-stage");

  if (!tablist || !tabs.length || !panels.length || !stage) return;

  var reduceMotion =
    window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  var inView = false;

  function panelFor(tab) {
    return document.getElementById(tab.getAttribute("aria-controls"));
  }

  function draw(panel) {
    if (inView && panel) panel.classList.add("is-drawn");
  }

  function activate(tab, moveFocus) {
    var target = panelFor(tab);
    if (!target) return;

    var alreadyActive = tab.getAttribute("aria-selected") === "true" && !target.hidden;

    tabs.forEach(function (t) {
      var selected = t === tab;
      t.setAttribute("aria-selected", String(selected));
      t.tabIndex = selected ? 0 : -1;
    });

    if (moveFocus) tab.focus();
    if (alreadyActive) return;

    panels.forEach(function (panel) {
      if (panel !== target) panel.hidden = true;
    });

    /* Reset while the panel is still hidden, show it, force a layout,
       then draw, so the animation always starts from the beginning. */
    target.classList.remove("is-drawn");
    target.hidden = false;
    void target.offsetWidth;
    draw(target);
  }

  /* ---------- start in JavaScript mode ---------- */
  try {
    section.classList.add("hiw-js");
    tablist.hidden = false;

    var firstTab = tabs.filter(function (t) {
      return t.getAttribute("aria-selected") === "true";
    })[0] || tabs[0];

    var firstPanel = panelFor(firstTab);
    panels.forEach(function (panel) {
      panel.hidden = panel !== firstPanel;
    });

    tabs.forEach(function (tab, index) {
      tab.addEventListener("click", function () {
        activate(tab, false);
      });

      tab.addEventListener("keydown", function (event) {
        var next = null;

        if (event.key === "ArrowRight") next = tabs[(index + 1) % tabs.length];
        else if (event.key === "ArrowLeft") next = tabs[(index - 1 + tabs.length) % tabs.length];
        else if (event.key === "Home") next = tabs[0];
        else if (event.key === "End") next = tabs[tabs.length - 1];

        if (next) {
          event.preventDefault();
          activate(next, true);
        }
      });
    });

    /* ---------- draw the timeline when it comes into view ---------- */
    if (reduceMotion || !("IntersectionObserver" in window)) {
      inView = true;
      draw(firstPanel);
    } else {
      var observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              inView = true;
              panels.forEach(function (panel) {
                if (!panel.hidden) draw(panel);
              });
              observer.disconnect();
            }
          });
        },
        { threshold: 0.3 }
      );
      observer.observe(stage);
    }
  } catch (err) {
    /* If anything fails, fall back to showing every path, fully drawn. */
    section.classList.remove("hiw-js");
    tablist.hidden = true;
    panels.forEach(function (panel) {
      panel.hidden = false;
      panel.classList.add("is-drawn");
    });
  }
})();