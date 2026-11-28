/*==========================================================
    REVLO — OUR DIFFERENCE
    Triggers the check/x icon reveal once the comparison
    table scrolls into view. No dependencies.
==========================================================*/

(function () {
    "use strict";

    var section = document.querySelector(".df-section");
    if (!section) return;

    var compare = section.querySelector(".df-compare");

    function reveal() {
        section.classList.add("df-inview");
    }

    if ("IntersectionObserver" in window && compare) {
        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        reveal();
                        observer.disconnect();
                    }
                });
            },
            { threshold: 0.25 }
        );
        observer.observe(compare);
    } else {
        reveal();
    }
})();