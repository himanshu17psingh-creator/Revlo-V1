/* =========================================================
   REVLO — sidebar.js
   Shared Sidebar / Vehicle Switcher
   =========================================================
   Responsibilities:
     1. Open / close vehicle switcher popover.
     2. Switch active vehicle through the existing API.
     3. Update the sidebar vehicle pill instantly.
     4. Update the active vehicle checkmark.
     5. Notify other page scripts after vehicle switching.
   ========================================================= */

(function () {
    "use strict";

    /* =====================================================
       ELEMENTS
       ===================================================== */

    const pill = document.getElementById("sidebarVehiclePill");
    const switchBtn = document.getElementById("svpSwitchBtn");
    const popover = document.getElementById("svpPopover");
    const popoverList = document.getElementById("svpPopoverList");
    const popoverClose = document.getElementById("svpPopoverClose");

    const nameEl = document.getElementById("sb-vehicleName");
    const typeEl = document.getElementById("sb-vehicleType");
    const dotEl = document.getElementById("sb-vehicleDot");

    /*
     * If the sidebar does not exist on the current page,
     * stop safely.
     */
    if (!pill || !popover) {
        return;
    }


    /* =====================================================
       POPOVER POSITION
       ===================================================== */

    function positionPopover() {

        /*
         * On mobile the CSS handles the position using
         * position: fixed, so don't apply desktop coordinates.
         */
        if (window.innerWidth <= 768) {
            popover.style.top = "";
            popover.style.left = "";
            return;
        }

        const rect = pill.getBoundingClientRect();

        popover.style.top = (rect.bottom + 6) + "px";
        popover.style.left = rect.left + "px";
    }


    /* =====================================================
       OPEN POPOVER
       ===================================================== */

    function openPopover() {

        positionPopover();

        popover.classList.add("open");

        if (switchBtn) {
            switchBtn.setAttribute("aria-expanded", "true");
        }
    }


    /* =====================================================
       CLOSE POPOVER
       ===================================================== */

    function closePopover() {

        popover.classList.remove("open");

        if (switchBtn) {
            switchBtn.setAttribute("aria-expanded", "false");
        }
    }


    /* =====================================================
       TOGGLE POPOVER
       ===================================================== */

    function togglePopover(event) {

        if (event) {
            event.stopPropagation();
        }

        if (popover.classList.contains("open")) {
            closePopover();
        } else {
            openPopover();
        }
    }


    /* =====================================================
       INITIAL ARIA STATE
       ===================================================== */

    if (switchBtn) {
        switchBtn.setAttribute("aria-expanded", "false");
    }


    /* =====================================================
       SWITCH BUTTON
       ===================================================== */

    if (switchBtn) {

        switchBtn.addEventListener("click", function (event) {

            event.preventDefault();
            event.stopPropagation();

            togglePopover(event);
        });
    }


    /* =====================================================
       VEHICLE PILL
       ===================================================== */

    pill.addEventListener("click", function (event) {

        /*
         * Do not toggle twice when clicking the switch button.
         */
        if (
            switchBtn &&
            (
                event.target === switchBtn ||
                switchBtn.contains(event.target)
            )
        ) {
            return;
        }

        togglePopover(event);
    });


    /* =====================================================
       POPOVER CLOSE BUTTON
       ===================================================== */

    if (popoverClose) {

        popoverClose.addEventListener("click", function (event) {

            event.preventDefault();
            event.stopPropagation();

            closePopover();
        });
    }


    /* =====================================================
       CLICK OUTSIDE
       ===================================================== */

    document.addEventListener("click", function (event) {

        if (
            !popover.contains(event.target) &&
            !pill.contains(event.target)
        ) {
            closePopover();
        }
    });


    /* =====================================================
       ESCAPE KEY
       ===================================================== */

    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {
            closePopover();
        }
    });


    /* =====================================================
       WINDOW RESIZE
       ===================================================== */

    window.addEventListener("resize", function () {

        if (popover.classList.contains("open")) {
            positionPopover();
        }
    });


    /* =====================================================
       VEHICLE SWITCHING
       ===================================================== */

    if (popoverList) {

        popoverList.addEventListener("click", function (event) {

            const item = event.target.closest(".svp-popover-item");

            if (!item) {
                return;
            }

            /*
             * Read vehicle information from the PHP-generated
             * data attributes.
             */
            const vehicleId = item.dataset.vehicleId;
            const vehicleName = item.dataset.vehicleName || "—";
            const vehicleType = item.dataset.vehicleType || "—";

            if (!vehicleId) {
                console.error(
                    "Revlo: vehicle ID is missing."
                );

                return;
            }


            /*
             * Prevent another request while this vehicle
             * is already being switched.
             */
            if (item.classList.contains("switching")) {
                return;
            }


            /* =================================================
               CSRF TOKEN
               ================================================= */

            const csrfMeta = document.querySelector(
                'meta[name="csrf-token"]'
            );

            const csrfToken = csrfMeta
                ? csrfMeta.getAttribute("content")
                : "";


            /* =================================================
               LOADING STATE
               ================================================= */

            item.classList.add("switching");
            popoverList.classList.add("is-switching");


            /* =================================================
               API REQUEST
               ================================================= */

            fetch("api/set-active-vehicle.php", {
                method: "POST",

                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },

                credentials: "include",

                body: JSON.stringify({
                    vehicle_id: vehicleId
                })
            })

            .then(function (response) {

                if (!response.ok) {
                    throw new Error(
                        "HTTP error " + response.status
                    );
                }

                return response.json();
            })

            .then(function (result) {

                /*
                 * API returned an unsuccessful response.
                 */
                if (!result || !result.success) {

                    console.error(
                        "Vehicle switch failed:",
                        result && result.message
                            ? result.message
                            : "Unknown error"
                    );

                    return;
                }


                /* =============================================
                   UPDATE ACTIVE VEHICLE ITEM
                   ============================================= */

                const vehicleItems =
                    popoverList.querySelectorAll(
                        ".svp-popover-item"
                    );


                vehicleItems.forEach(function (vehicleItem) {

                    const isActive =
                        vehicleItem === item;


                    /*
                     * Active class.
                     */
                    vehicleItem.classList.toggle(
                        "active",
                        isActive
                    );


                    /*
                     * Existing checkmark.
                     */
                    const existingCheck =
                        vehicleItem.querySelector(
                            ".svp-item-check"
                        );


                    /*
                     * Add checkmark to newly active vehicle.
                     */
                    if (isActive && !existingCheck) {

                        const check =
                            document.createElement("i");

                        check.className =
                            "fa-solid fa-check svp-item-check";

                        check.setAttribute(
                            "aria-hidden",
                            "true"
                        );

                        vehicleItem.appendChild(check);
                    }


                    /*
                     * Remove checkmark from all other vehicles.
                     */
                    if (!isActive && existingCheck) {
                        existingCheck.remove();
                    }
                });


                /* =============================================
                   UPDATE SIDEBAR VEHICLE PILL
                   ============================================= */

                window.updateSidebarVehicle(
                    vehicleName,
                    vehicleType
                );


                /* =============================================
                   CLOSE POPOVER
                   ============================================= */

                closePopover();


                /* =============================================
                   NOTIFY OTHER REVLO SCRIPTS
                   ============================================= */

                document.dispatchEvent(
                    new CustomEvent(
                        "revlo:vehicleSwitched",
                        {
                            detail: {
                                id: vehicleId,
                                name: vehicleName,
                                type: vehicleType
                            }
                        }
                    )
                );

            })

            .catch(function (error) {

                console.error(
                    "Sidebar vehicle switch error:",
                    error
                );

            })

            .finally(function () {

                item.classList.remove("switching");

                popoverList.classList.remove(
                    "is-switching"
                );
            });
        });
    }


    /* =====================================================
       PUBLIC SIDEBAR UPDATE FUNCTION
       =====================================================
       Other pages can call:

       window.updateSidebarVehicle(
           "My Car",
           "CNG"
       );
       ===================================================== */

    window.updateSidebarVehicle = function (name, type) {

        if (nameEl) {
            nameEl.textContent = name || "—";
        }

        if (typeEl) {
            typeEl.textContent = type || "—";
        }

        /*
         * Vehicle is considered active after a successful
         * switch.
         */
        if (dotEl) {
            dotEl.classList.remove("inactive");
        }
    };


})();


/* =========================================================
   MOBILE DRAWER — single owner for every page.
   Openers: #hamburger (dashboard) and #mobileMenuBtn (other pages).
   ========================================================= */
(function () {
    "use strict";

    const sidebar = document.getElementById("sidebar");
    if (!sidebar) return;

    const overlay  = document.getElementById("sidebarOverlay");
    const closeBtn = document.getElementById("sidebarClose");
    const openers  = document.querySelectorAll("#hamburger, #mobileMenuBtn");
    const MOBILE   = window.matchMedia("(max-width: 768px)");

    let lastOpener = null;

    function setOpen(isOpen, opener) {
        sidebar.classList.toggle("open", isOpen);
        if (overlay) overlay.classList.toggle("active", isOpen);
        document.body.classList.toggle("sidebar-open", isOpen);
        openers.forEach(function (b) { b.setAttribute("aria-expanded", String(isOpen)); });

        if (isOpen) {
            lastOpener = opener || null;
            if (closeBtn) closeBtn.focus();
        } else if (lastOpener) {
            lastOpener.focus();
            lastOpener = null;
        }
    }

    openers.forEach(function (btn) {
        btn.setAttribute("aria-controls", "sidebar");
        btn.setAttribute("aria-expanded", "false");
        btn.addEventListener("click", function () { setOpen(true, btn); });
    });

    if (closeBtn) closeBtn.addEventListener("click", function () { setOpen(false); });
    if (overlay)  overlay.addEventListener("click", function () { setOpen(false); });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && sidebar.classList.contains("open")) setOpen(false);
    });

    // Never leave the drawer "open" after rotating or resizing to desktop width.
    MOBILE.addEventListener("change", function (e) {
        if (!e.matches) setOpen(false);
    });

    // After switching vehicle on mobile, close the drawer so the updated page is visible.
    document.addEventListener("revlo:vehicleSwitched", function () {
        if (MOBILE.matches) setOpen(false);
    });
})();