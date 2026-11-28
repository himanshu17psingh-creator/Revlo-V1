/* ==========================================================
   WHY REVLO — filter chips + one-time entrance
   Without this file the whole comparison is still visible.
========================================================== */
(function () {
  "use strict";

  var root = document.getElementById("why-revlo");
  if (!root) return;

  var table = root.querySelector("[data-wr-table]");
  var bar = root.querySelector("[data-wr-filters]");
  var status = root.querySelector("[data-wr-status]");
  var groups = Array.prototype.slice.call(root.querySelectorAll(".wr-group"));
  var chips = bar ? Array.prototype.slice.call(bar.querySelectorAll(".wr-chip")) : [];

  if (!table) return;

  var reduceMotion =
    window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- entrance: the blue column draws once, then answers fade in ---------- */
  function reveal() {
    table.classList.add("is-in");
  }

  try {
    if (reduceMotion || !("IntersectionObserver" in window)) {
      reveal();
    } else {
      root.classList.add("wr-js");
      var observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              reveal();
              observer.disconnect();
            }
          });
        },
        { threshold: 0.15 }
      );
      observer.observe(table);
    }
  } catch (err) {
    /* if anything goes wrong, show everything */
    root.classList.remove("wr-js");
    reveal();
  }

  /* ---------- filter chips ---------- */
  if (!bar || !chips.length || !groups.length) return;

  bar.hidden = false;

  function applyFilter(value, label) {

        var hasMatch = groups.some(function (g) {
      return g.getAttribute("data-audience") === value;
    });
    if (value !== "all" && !hasMatch) value = "all";
    chips.forEach(function (chip) {
      chip.setAttribute("aria-pressed", String(chip.getAttribute("data-filter") === value));
    });

    groups.forEach(function (group) {
      group.hidden = !(value === "all" || group.getAttribute("data-audience") === value);
    });

    if (status) {
      status.textContent =
        value === "all" ? "Showing all comparisons" : "Showing comparisons for " + label;
    }
  }

  chips.forEach(function (chip) {
    chip.addEventListener("click", function () {
      applyFilter(chip.getAttribute("data-filter"), chip.textContent.trim());
    });
  });
})();