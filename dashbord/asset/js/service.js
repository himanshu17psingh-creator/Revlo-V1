/*=========================================================
                    REVLO CARE™
                    service.js
=========================================================*/

let currentOdometer = 0;

/*=========================================================
                    INITIALIZE
=========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    loadCareData();

    // react when the sidebar switches the active vehicle —
    // no page reload needed, everything on this page refreshes in place
    document.addEventListener("revlo:vehicleSwitched", () => {
        loadCareData();
    });

});

/*=========================================================
        SINGLE ENTRY POINT — re-runs the full load chain.
        loadCurrentOdometer() already chains into
        loadServiceSummary() internally, so calling this one
        function re-fetches odometer + services + re-renders
        every card, the maintenance panel, and the history list.
        loadVehicleFleet() runs alongside it to refresh the
        Your Vehicles section too.
=========================================================*/

function loadCareData() {

    loadCurrentOdometer();
    loadVehicleFleet();

}
/*=========================================================
        SAFE DATE FORMATTER

        get-services.php returns `date` as NULL whenever the
        underlying `service_date` column is the MySQL zero-date
        ('0000-00-00'). new Date(null) silently resolves to
        epoch zero — "1 Jan 1970" — which looks like a real
        answer instead of missing data. This checks for that
        before formatting, same principle as edit-vehicle.php's
        existing safeDate() helper on the PHP side.
=========================================================*/

function formatServiceDate(dateString) {

    if (!dateString) return "Date not recorded";

    const parsed = new Date(dateString);

    if (isNaN(parsed.getTime())) return "Date not recorded";

    return parsed.toLocaleDateString("en-IN", {

        day: "numeric",

        month: "short",

        year: "numeric"

    });

}

/*=========================================================
                LOAD CURRENT ODOMETER
=========================================================*/

function loadCurrentOdometer() {

    fetch("api/get-current-odometer.php", {

        credentials: "include"

    })

    .then(response => response.json())

    .then(data => {

        if (!data.success) {

            console.error("Unable to fetch current odometer.");

            return;

        }

        currentOdometer = Number(data.current_odometer || 0);

        loadServiceSummary();

    })

    .catch(error => {

        console.error("Current Odometer Error:", error);

    });

}

/*=========================================================
                LOAD VEHICLE FLEET
=========================================================*/

function loadVehicleFleet() {

    fetch("api/get-vehicle-overview.php", {

        credentials: "include"

    })

    .then(response => response.json())

    .then(result => {

        if (!result.success) {

            console.error("Unable to fetch vehicle overview.");

            return;

        }

        renderVehicleFleet(result.vehicles || [], result.active_vehicle_id);

    })

    .catch(error => {

        console.error("Vehicle Overview Error:", error);

    });

}

function renderVehicleFleet(vehicles, activeVehicleId) {

    const container = document.getElementById("vehicleFleetGrid");

    if (!container) return;

    if (!vehicles.length) {

        container.innerHTML = `
            <div class="vehicle-fleet-empty">
                <i class="fa-solid fa-car"></i>
                <h3>No Vehicles Found</h3>
                <p>Add a vehicle to start tracking its service history.</p>
            </div>
        `;

        return;

    }

    let html = "";

    vehicles.forEach(vehicle => {

        const isActive = Number(vehicle.id) === Number(activeVehicleId);

        const lastServiceLine = vehicle.last_service_type
            ? `${vehicle.last_service_type} • ${formatServiceDate(vehicle.last_service_date)}`
            : "No services recorded";

        html += `
        <div class="vehicle-fleet-card ${isActive ? 'active' : ''}" data-vehicle-id="${vehicle.id}">

            <div class="vfc-top">
                <div class="vfc-icon">
                    <i class="fa-solid fa-car"></i>
                </div>
                ${isActive ? '<span class="vfc-active-badge">Active</span>' : ''}
            </div>

            <h3>${vehicle.name}</h3>
            <p class="vfc-reg">${vehicle.reg_no}</p>

            <div class="vfc-meta">
                <span>${vehicle.vehicle_type}</span>
                <span>${vehicle.fuel_type}</span>
            </div>

            <div class="vfc-service">
                <span>Last Service</span>
                <strong>${lastServiceLine}</strong>
            </div>

        </div>
        `;

    });

    container.innerHTML = html;

}

/*=========================================================
                LOAD CARE SUMMARY
=========================================================*/

function loadServiceSummary() {

    fetch("api/get-services.php", {

        credentials: "include"

    })

    .then(response => response.json())

    .then(result => {

        if (!result.success) {

            console.error("Unable to fetch services.");

            return;

        }

        const services = result.data || [];

        /*
            FIX: previously this was `if (!result.success ||
            !services.length) return;` — which meant switching
            to a vehicle with zero service records left every
            card, the maintenance panel, and the history list
            showing whatever the PREVIOUSLY selected vehicle's
            data was, since nothing ever got cleared.

            Now an empty result explicitly resets the whole
            page to its empty state instead of silently doing
            nothing.
        */

        if (!services.length) {

            resetCareSummary();

            renderServiceHistory([]);

            return;

        }

        const latest = services[0];

        updateLastService(latest);

        updateNextService(latest);

        updateLifetimeMaintenance(services);

        updateUpcomingMaintenance(latest);

        renderServiceHistory(services);

    })

    .catch(error => {

        console.error("Care Summary Error:", error);

    });

}

/*=========================================================
        RESET CARE SUMMARY (NO SERVICES ON THIS VEHICLE)

        Mirrors the exact empty-state defaults already baked
        into care.php's markup, so switching to a vehicle with
        no service history looks identical to a fresh page load
        instead of leaking the previous vehicle's numbers.
=========================================================*/

function resetCareSummary() {

    // Last Service card
    document.getElementById("lastServiceType").textContent = "--";
    document.getElementById("lastServiceDate").textContent = "No records yet";

    // Next Service card
    document.getElementById("nextServiceKm").textContent = "--";
    document.getElementById("nextServiceRemaining").textContent = "No reminder scheduled";

    // Lifetime Maintenance card
    document.getElementById("lifetimeCost").textContent = "₹0";
    document.getElementById("totalServices").textContent = "0 Services Recorded";

    // Upcoming Maintenance panel
    document.getElementById("maintenanceService").textContent = "--";
    document.getElementById("maintenanceCurrentKm").textContent =
        currentOdometer.toLocaleString("en-IN") + " km";
    document.getElementById("maintenanceLastKm").textContent = "--";
    document.getElementById("maintenanceNextKm").textContent = "--";
    document.getElementById("maintenanceInterval").textContent = "--";
    document.getElementById("maintenanceRemaining").textContent = "--";

    const status = document.getElementById("maintenanceStatus");
    status.textContent = "No Reminder Set";
    status.className = "maintenance-status";

    const progress = document.getElementById("maintenanceProgress");
    progress.style.width = "0%";

}

/*=========================================================
                    LAST SERVICE
=========================================================*/

function updateLastService(service) {

    document.getElementById("lastServiceType").textContent =
        service.service_type;

    document.getElementById("lastServiceDate").textContent =
        `${formatServiceDate(service.date)} • ${Number(service.odometer_km).toLocaleString("en-IN")} km`;

}

/*=========================================================
                    NEXT SERVICE
=========================================================*/

function updateNextService(service) {

    const nextKm =
        Number(service.next_service_km || 0);

    document.getElementById("nextServiceKm").textContent =
        nextKm
            ? nextKm.toLocaleString("en-IN") + " km"
            : "--";

    if (!nextKm) {

        document.getElementById("nextServiceRemaining").textContent =
            "No reminder available";

        return;

    }

    const remaining =
        nextKm - currentOdometer;

    if (remaining > 0) {

        document.getElementById("nextServiceRemaining").textContent =
            remaining.toLocaleString("en-IN") +
            " km Remaining";

    } else {

        document.getElementById("nextServiceRemaining").textContent =
            "Overdue by " +
            Math.abs(remaining).toLocaleString("en-IN") +
            " km";

    }

}

/*=========================================================
                LIFETIME MAINTENANCE
=========================================================*/

function updateLifetimeMaintenance(services) {

    let totalCost = 0;

    services.forEach(service => {

        totalCost += Number(service.service_cost || 0);

    });

    document.getElementById("lifetimeCost").textContent =
        "₹" + totalCost.toLocaleString("en-IN");

    document.getElementById("totalServices").textContent =
        services.length + " Services Recorded";

}

/*=========================================================
                UPCOMING MAINTENANCE
=========================================================*/

function updateUpcomingMaintenance(service) {

    document.getElementById("maintenanceService").textContent =
        service.service_type;

    document.getElementById("maintenanceCurrentKm").textContent =
        currentOdometer.toLocaleString("en-IN") + " km";

    document.getElementById("maintenanceLastKm").textContent =
        Number(service.odometer_km).toLocaleString("en-IN") + " km";

    const nextKm = Number(service.next_service_km || 0);

    const status =
        document.getElementById("maintenanceStatus");

    const remainingText =
        document.getElementById("maintenanceRemaining");

    const progress =
        document.getElementById("maintenanceProgress");

    /* No next-service value set — match the honest fallback the
       top "Next Service" summary card already uses, instead of
       subtracting against zero and showing a negative interval
       or a fake "overdue by 69,870 km". */
    if (!nextKm) {

        document.getElementById("maintenanceNextKm").textContent = "--";
        document.getElementById("maintenanceInterval").textContent = "--";

        status.textContent = "No Reminder Set";
        status.className = "maintenance-status";

        remainingText.textContent = "No reminder scheduled";

        progress.style.width = "0%";

        return;

    }

    document.getElementById("maintenanceNextKm").textContent =
        nextKm.toLocaleString("en-IN") + " km";

    const interval =
        nextKm - Number(service.odometer_km);

    document.getElementById("maintenanceInterval").textContent =
        interval.toLocaleString("en-IN") + " km";

    const remaining =
        nextKm - currentOdometer;

    if (remaining <= 0) {

        status.textContent = "Service Due";

        status.className =
            "maintenance-status due";

        remainingText.textContent =
            Math.abs(remaining).toLocaleString("en-IN") +
            " km Overdue";

        progress.style.width = "100%";

    } else {

        status.textContent = "On Track";

        status.className =
            "maintenance-status good";

        remainingText.textContent =
            remaining.toLocaleString("en-IN") +
            " km Remaining";

        const totalDistance = interval;

        let percentage = 0;

        if (totalDistance > 0) {

            percentage =
                ((currentOdometer -
                    Number(service.odometer_km)) /
                    totalDistance) * 100;

            percentage =
                Math.max(
                    0,
                    Math.min(percentage, 100)
                );

        }

        progress.style.width =
            percentage + "%";

    }

}

/*=========================================================
                SERVICE HISTORY
=========================================================*/

function renderServiceHistory(services) {

    const container =
        document.getElementById("serviceHistoryList");

    if (!container) return;

    /*==========================================
                EMPTY STATE
    ==========================================*/

    if (!services.length) {

        container.innerHTML = `

            <div class="history-empty">

                <i class="fa-solid fa-clock-rotate-left"></i>

                <h3>No Services Found</h3>

                <p>Your recorded services will appear here.</p>

            </div>

        `;

        return;

    }

    let html = "";

    services.forEach(service => {

        const formattedDate = formatServiceDate(service.date);

        const encodedService =
            encodeURIComponent(
                JSON.stringify(service)
            );

        html += `

        <div class="history-card">

            <div class="history-left">

                <div class="history-icon">

                    <i class="fa-solid fa-screwdriver-wrench"></i>

                </div>

            </div>

            <div class="history-body">

                <h3>${service.service_type}</h3>

                <p>${formattedDate}</p>

            </div>

            <div class="history-right">

                <div>

                    <span>Odometer</span>

                    <strong>

                        ${Number(service.odometer_km).toLocaleString("en-IN")} km

                    </strong>

                </div>

                <div>

                    <span>Cost</span>

                    <strong>

                        ₹${Number(service.service_cost || 0).toLocaleString("en-IN")}

                    </strong>

                </div>

                <button
                    class="history-view-btn"
                    data-service="${encodedService}">

                    View Details

                </button>

            </div>

        </div>

        `;

    });

    container.innerHTML = html;

}

/*=========================================================
            VIEW DETAILS (OPEN MODAL)
=========================================================*/

document.addEventListener("click", function (e) {

    const button =
        e.target.closest(".history-view-btn");

    if (!button) return;

    /*
        IMPORTANT

        The Edit button also has the class
        history-view-btn.

        It DOES NOT have data-service.

        Ignore it here.
    */

    if (!button.dataset.service) return;

    const service =
        JSON.parse(
            decodeURIComponent(
                button.dataset.service
            )
        );

    openServiceModal(service);

});

/*=========================================================
        SWITCH VEHICLE (FLEET CARD CLICK)
=========================================================*/

document.addEventListener("click", function (e) {

    const card = e.target.closest(".vehicle-fleet-card");

    if (!card) return;

    if (card.classList.contains("active")) return;

    switchActiveVehicleFromCard(card.dataset.vehicleId);

});

/*=========================================================
                OPEN SERVICE MODAL
=========================================================*/

function openServiceModal(service) {

    document.getElementById("modalServiceType").textContent =
        service.service_type || "--";

    document.getElementById("modalDate").textContent =
        formatServiceDate(service.date);

    document.getElementById("modalWorkshop").textContent =
        service.workshop || "--";

    document.getElementById("modalOdometer").textContent =
        Number(service.odometer_km || 0)
            .toLocaleString("en-IN") + " km";

    document.getElementById("modalCost").textContent =
        "₹" +
        Number(service.service_cost || 0)
            .toLocaleString("en-IN");

    document.getElementById("modalEngineNotes").textContent =
        service.engine_notes || "No notes available";

    document.getElementById("modalBrakeNotes").textContent =
        service.brake_notes || "No notes available";

    document.getElementById("modalTyreNotes").textContent =
        service.tyre_notes || "No notes available";

    /*
        Store Service ID
        for Edit/Delete
    */

    document.getElementById("editServiceBtn").dataset.id =
        service.id;

    document.getElementById("serviceModal")
        .classList.add("active");

}

/*=========================================================
                CLOSE SERVICE MODAL
=========================================================*/

const serviceModal =
    document.getElementById("serviceModal");

const closeServiceModal =
    document.getElementById("closeServiceModal");

if (closeServiceModal) {

    closeServiceModal.addEventListener("click", () => {

        serviceModal.classList.remove("active");

    });

}

/*=========================================================
            CLOSE ON BACKDROP CLICK
=========================================================*/

if (serviceModal) {

    serviceModal.addEventListener("click", function (e) {

        if (e.target === this) {

            this.classList.remove("active");

        }

    });

}

/*=========================================================
                ESC KEY TO CLOSE
=========================================================*/

document.addEventListener("keydown", function (e) {

    if (e.key === "Escape") {

        serviceModal.classList.remove("active");

    }

});

/*=========================================================
                EDIT SERVICE
=========================================================*/

const editButton =
    document.getElementById("editServiceBtn");

if (editButton) {

    editButton.addEventListener("click", function () {

        const serviceId = this.dataset.id;

        if (!serviceId) return;

        window.location.href =
            "service-form.php?id=" + serviceId;

    });

}

/*=========================================================
                DELETE SERVICE
=========================================================*/

const deleteButton =
    document.getElementById("deleteServiceBtn");

if (deleteButton) {

    deleteButton.addEventListener("click", function () {

        const serviceId =
            editButton.dataset.id;

        if (!serviceId) return;

        const confirmDelete =
            confirm(
                "Delete this service record?"
            );

        if (!confirmDelete) return;

        

        alert("Delete feature will be connected next.");

    });

}

/*=========================================================
            SWITCH ACTIVE VEHICLE (FLEET CARD)
=========================================================*/

function switchActiveVehicleFromCard(vehicleId) {

    const csrfMeta  = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : null;

    fetch("api/set-active-vehicle.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken || ""
        },

        credentials: "include",

        body: JSON.stringify({ vehicle_id: vehicleId })

    })

    .then(response => response.json())

    .then(result => {

        if (!result.success) {

            console.error("Vehicle switch failed:", result.message);

            return;

        }

        // Reuses the SAME event sidebar.js already dispatches on
        // switch — this is what re-runs loadCareData() (and, via
        // it, loadVehicleFleet()) above.
        document.dispatchEvent(
            new CustomEvent("revlo:vehicleSwitched", { detail: { id: vehicleId } })
        );

    })

    .catch(error => {

        console.error("Vehicle Switch Error:", error);

    });

}

/*=========================================================
                HELPER FUNCTIONS
=========================================================*/

function formatDate(dateString) {

    return formatServiceDate(dateString);

}

function formatCurrency(amount) {

    return "₹" +
        Number(amount || 0)
            .toLocaleString("en-IN");

}

function formatKm(value) {

    return Number(value || 0)
        .toLocaleString("en-IN") + " km";

}