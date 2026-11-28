/*==========================================================
    REVLO - AUDIENCE.JS
    Tabs for the audience section (Owners / Rent out / Fleets).
    Replaces the old cursor-spotlight script.
    - Shows the tab bar (it is hidden in the HTML so that, without
      JavaScript, all three paths stay visible one after another).
    - Click, Left/Right arrows, Home and End all work.
    - Only touches elements inside ".aud".
==========================================================*/

(function () {

    "use strict";

    var root = document.querySelector(".aud");
    if (!root) return;

    var tablist = root.querySelector("[data-aud-tabs]");
    var tabs = Array.prototype.slice.call(root.querySelectorAll(".aud-tab"));
    if (!tablist || !tabs.length) return;

    var panels = tabs.map(function (tab) {
        return document.getElementById(tab.getAttribute("aria-controls"));
    });

    // If any panel is missing, leave the page as plain HTML (all paths visible).
    for (var p = 0; p < panels.length; p++) {
        if (!panels[p]) return;
    }

    root.classList.add("aud-js");
    tablist.hidden = false;

    function select(index, moveFocus) {
        tabs.forEach(function (tab, i) {
            var active = i === index;
            tab.setAttribute("aria-selected", active ? "true" : "false");
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
            panels[i].classList.toggle("is-active", active);
        });
        if (moveFocus) tabs[index].focus();
    }

    tabs.forEach(function (tab, i) {
        tab.addEventListener("click", function () {
            select(i, false);
        });
    });

    tablist.addEventListener("keydown", function (e) {
        var current = tabs.indexOf(document.activeElement);
        if (current < 0) return;

        var next;
        switch (e.key) {
            case "ArrowRight":
                next = (current + 1) % tabs.length;
                break;
            case "ArrowLeft":
                next = (current - 1 + tabs.length) % tabs.length;
                break;
            case "Home":
                next = 0;
                break;
            case "End":
                next = tabs.length - 1;
                break;
            default:
                return;
        }

        e.preventDefault();
        select(next, true);
    });

    select(0, false);

})();