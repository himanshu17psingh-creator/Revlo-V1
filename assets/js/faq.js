/* ==========================================================
   FAQ — small enhancements for the native <details> accordion
   Replaces the whole of assets/js/faq.js.

   The accordion already works without this file. This adds:
   1. "Only one open at a time" in older browsers that do not
      support the name attribute on <details>.
   2. Opening the right question when someone visits a link
      such as  /#faq-data
========================================================== */
(function () {
  "use strict";

  var items = Array.prototype.slice.call(document.querySelectorAll(".fq-item"));
  if (!items.length) return;

  /* 1. one open at a time, only where the browser does not do it itself */
  var supportsName = "name" in document.createElement("details");

  if (!supportsName) {
    items.forEach(function (item) {
      item.addEventListener("toggle", function () {
        if (!item.open) return;
        items.forEach(function (other) {
          if (other !== item) other.open = false;
        });
      });
    });
  }

  /* 2. open the question named in the URL hash */
  function openFromHash() {
    var id = window.location.hash.slice(1);
    if (!id) return;

    var target = document.getElementById(id);
    if (target && target.classList.contains("fq-item")) {
      target.open = true;
      target.scrollIntoView({ block: "center" });
    }
  }

  openFromHash();
  window.addEventListener("hashchange", openFromHash);
})();