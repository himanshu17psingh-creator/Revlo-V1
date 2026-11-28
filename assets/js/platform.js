/* ==========================================================
   REVLO PLATFORM — cursor-follow light on the product tiles
   Replaces the whole of assets/js/platform.js.

   Only runs on devices with a mouse, and not when the visitor
   has asked for reduced motion. Everything else works without it.
========================================================== */
(function () {
  "use strict";

  var section = document.getElementById("platform");
  if (!section) return;

  var hasMouse =
    window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches;
  var reduceMotion =
    window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (!hasMouse || reduceMotion) return;

  var tiles = Array.prototype.slice.call(
    section.querySelectorAll(".pf-tile, .pf-engine")
  );

  tiles.forEach(function (tile) {
    var frame = 0;
    var lastEvent = null;

    function update() {
      frame = 0;
      if (!lastEvent) return;

      var rect = tile.getBoundingClientRect();
      if (!rect.width || !rect.height) return;

      var x = ((lastEvent.clientX - rect.left) / rect.width) * 100;
      var y = ((lastEvent.clientY - rect.top) / rect.height) * 100;

      tile.style.setProperty("--mx", x.toFixed(1) + "%");
      tile.style.setProperty("--my", y.toFixed(1) + "%");
    }

    tile.addEventListener("pointermove", function (event) {
      lastEvent = event;
      if (!frame) frame = window.requestAnimationFrame(update);
    });

    tile.addEventListener("pointerleave", function () {
      lastEvent = null;
      if (frame) {
        window.cancelAnimationFrame(frame);
        frame = 0;
      }
      tile.style.setProperty("--mx", "50%");
      tile.style.setProperty("--my", "0%");
    });
  });
})();