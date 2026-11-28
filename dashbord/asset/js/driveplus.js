/* ═══════════════════════════════════════════════════════════
   REVLO — driveplus.js
   Navigation handoff, trip cost estimate (manual OR auto via
   Places Autocomplete + Distance Matrix), fuel readiness (via
   api/get-tank-status.php), and live nearby stations (via
   api/near-byfs.php).

   v2: now listens for the sidebar's "revlo:vehicleSwitched"
   event and re-fetches cost-per-km / EV flag / tank status for
   the newly active vehicle — no full page reload required.
   ═══════════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

    const destinationInput   = document.getElementById('destinationInput');
    const startNavBtn        = document.getElementById('startNavBtn');
    const qaStartNav          = document.getElementById('qaStartNav');
    const qaStations          = document.getElementById('qaStations');

    const tripDestination    = document.getElementById('tripDestination');
    const tripDistance       = document.getElementById('tripDistance');
    const tripEstimateBtn    = document.getElementById('tripEstimateBtn');
    const tripCostPerKm      = document.getElementById('tripCostPerKm');
    const tripResultDistance = document.getElementById('tripResultDistance');
    const tripResultTotal    = document.getElementById('tripResultTotal');
    const heroCostEstimate   = document.getElementById('heroCostEstimate');
    const distanceStatus     = document.getElementById('distanceStatus');

    const fuelReadiness = document.getElementById('fuelReadiness');
    const frRequired     = document.getElementById('frRequired');
    const frLeft         = document.getElementById('frLeft');
    const frRange        = document.getElementById('frRange');
    const frStatus       = document.getElementById('frStatus');
    const frStatusText   = document.getElementById('frStatusText');

    const stationGrid = document.getElementById('stationGrid');

    // NOTE: these were `const` before — now `let`, since a vehicle
    // switch needs to reassign them after re-fetching dashboard data.
    let costPerKm = (window.revloDrive && window.revloDrive.costPerKm) || 0;
    let isEV      = (window.revloDrive && window.revloDrive.isEV) || false;

    tripCostPerKm.textContent = costPerKm ? `₹${costPerKm.toFixed(2)}` : '₹—';

    let selectedPlaceId = null; // set only when a real Autocomplete suggestion is chosen

    /* ===========================================
       TANK STATUS — fetched once on load, and again
       after a vehicle switch (see bottom of file).
       =========================================== */

    let tankStatus = null;

    async function loadTankStatus() {
        try {
            const res = await fetch('api/get-tank-status.php', { credentials: 'include' });
            const data = await res.json();
            tankStatus = data.success ? data : null;
        } catch (err) {
            console.error('Tank status fetch failed:', err);
            tankStatus = null;
        }
    }

    /* ===========================================
       NAVIGATION
       =========================================== */

    function startNavigation() {
        const destination = destinationInput.value.trim();

        if (destination) {
            const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}`;
            window.open(url, '_blank');
            return;
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const { latitude, longitude } = pos.coords;
                    window.open(`https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`, '_blank');
                },
                () => window.open('https://www.google.com/maps', '_blank')
            );
        } else {
            window.open('https://www.google.com/maps', '_blank');
        }
    }

    startNavBtn.addEventListener('click', startNavigation);

    qaStartNav.addEventListener('click', () => {
        destinationInput.focus();
    });

    qaStations.addEventListener('click', () => {
        document.getElementById('stationsSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    /* ===========================================
       AUTO-DISTANCE via Places Autocomplete +
       Distance Matrix. Falls back to manual entry
       on any failure — never blocks the field.
       ===========================================
       Google Maps JS is loaded async in driveplus.php.
       Poll briefly for window.google before attaching
       Autocomplete, since script load timing isn't
       guaranteed relative to this file. */

    function setDistanceStatus(message, type) {
        if (!distanceStatus) return;
        distanceStatus.textContent = message || '';
        distanceStatus.className = 'distance-status' + (type ? ` ${type}` : '');
    }

    function initAutocomplete() {
        if (!window.google || !window.google.maps || !window.google.maps.places) return;

        const autocomplete = new google.maps.places.Autocomplete(destinationInput, {
            fields: ['place_id', 'formatted_address', 'name'],
        });

        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();

            if (!place || !place.place_id) {
                // User typed free text and hit enter without picking a
                // suggestion — no place_id available, fall back to manual.
                selectedPlaceId = null;
                setDistanceStatus('Pick a suggestion from the list to auto-calculate distance, or enter it manually below.', 'muted');
                return;
            }

            selectedPlaceId = place.place_id;
            tripDestination.value = place.formatted_address || place.name || destinationInput.value;

            fetchAutoDistance(selectedPlaceId);
        });
    }

    function pollForGoogleMaps(attemptsLeft) {
        if (window.google && window.google.maps && window.google.maps.places) {
            initAutocomplete();
            return;
        }
        if (attemptsLeft <= 0) {
            console.warn('Google Maps failed to load — destination search will work as plain text only.');
            return;
        }
        setTimeout(() => pollForGoogleMaps(attemptsLeft - 1), 300);
    }

    function fetchAutoDistance(placeId) {
        setDistanceStatus('Calculating distance…', 'muted');

        if (!navigator.geolocation) {
            setDistanceStatus('Location not supported — enter distance manually.', 'muted');
            return;
        }

        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const { latitude, longitude } = pos.coords;

                try {
                    const res = await fetch(
                        `api/get-trip-distance.php?origin_lat=${latitude}&origin_lng=${longitude}&destination_place_id=${encodeURIComponent(placeId)}`,
                        { credentials: 'include' }
                    );
                    const data = await res.json();

                    if (!data.success) {
                        setDistanceStatus(data.message || 'Could not calculate distance — enter it manually.', 'muted');
                        return;
                    }

                    tripDistance.value = data.distance_km;
                    const durationNote = data.duration_text ? ` · about ${data.duration_text}` : '';
                    setDistanceStatus(`Auto-calculated: ${data.distance_km} km${durationNote}`, 'success');

                    runEstimate();
                } catch (err) {
                    console.error('Trip distance fetch failed:', err);
                    setDistanceStatus('Could not calculate distance — enter it manually.', 'muted');
                }
            },
            () => {
                setDistanceStatus('Enable location to auto-calculate distance, or enter it manually.', 'muted');
            },
            { timeout: 10000, maximumAge: 5 * 60 * 1000 }
        );
    }

    // If the person edits the distance field by hand after an
    // auto-calculation, treat it as an intentional manual override —
    // clear the status note so it doesn't claim a stale auto-value.
    tripDistance.addEventListener('input', () => {
        setDistanceStatus('', null);
    });

    /* ===========================================
       TRIP COST + FUEL READINESS
       =========================================== */

    function renderFuelReadiness(distance) {
        if (!tankStatus) {
            fuelReadiness.classList.add('hidden');
            return;
        }

        const avgMileage = tankStatus.average_mileage_kmpl;
        const fuelLeft    = tankStatus.remaining_fuel_liters;
        const rangeKm     = tankStatus.remaining_range_km;

        if (!avgMileage || avgMileage <= 0) {
            fuelReadiness.classList.add('hidden');
            return;
        }

        const fuelRequired = distance / avgMileage;

        frRequired.textContent = `${fuelRequired.toFixed(1)} L`;
        frLeft.textContent     = `${fuelLeft.toFixed(1)} L`;
        frRange.textContent    = `${rangeKm} km`;

        frStatus.classList.remove('enough', 'short');

        if (fuelLeft >= fuelRequired) {
            const spare = (fuelLeft - fuelRequired).toFixed(1);
            frStatus.classList.add('enough');
            frStatusText.textContent = `You have enough fuel for this trip, with about ${spare} L to spare.`;
        } else {
            const shortBy = (fuelRequired - fuelLeft).toFixed(1);
            frStatus.classList.add('short');
            frStatusText.textContent = `You'll need to refuel — this trip needs about ${shortBy} L more than what's in your tank.`;
        }

        fuelReadiness.classList.remove('hidden');
    }

    function runEstimate() {
        const distance = parseFloat(tripDistance.value);

        if (!distance || distance <= 0) {
            tripResultDistance.textContent = '— km';
            tripResultTotal.textContent = '₹—';
            heroCostEstimate.textContent = '₹—';
            fuelReadiness.classList.add('hidden');
            return;
        }

        const total = distance * costPerKm;

        tripResultDistance.textContent = `${distance.toFixed(1)} km`;
        tripResultTotal.textContent = `₹${total.toFixed(0)}`;
        heroCostEstimate.textContent = `₹${total.toFixed(0)}`;

        renderFuelReadiness(distance);
    }

    tripEstimateBtn.addEventListener('click', runEstimate);

    /* ===========================================
       NEARBY STATIONS — real data via near-byfs.php
       =========================================== */

    const QUEUE_LABELS = { none: "No wait", some: "Some wait", long: "Long wait" };

    function cheapestGradeAt(station) {
        if (!station.grades || station.grades.length === 0) return null;
        return station.grades.reduce((min, g) =>
            g.price_per_litre < min.price_per_litre ? g : min
        );
    }

    function stationCardHTML(station, badge) {
        const grade = cheapestGradeAt(station);
        const priceText = grade ? `₹${grade.price_per_litre.toFixed(2)}/L` : 'No price yet';
        const queueText = grade && grade.queue_rating ? QUEUE_LABELS[grade.queue_rating] : '—';

        const badgeHTML = badge === 'recommended'
            ? `<span class="station-badge recommended"><i class="fa-solid fa-star"></i> Recommended</span>`
            : badge === 'cheapest'
            ? `<span class="station-badge cheapest"><i class="fa-solid fa-tags"></i> Cheapest</span>`
            : '';

        const safeName = (station.brand || station.name || 'Station').replace(/</g, '&lt;');

        return `
            <div class="station-card">
                ${badgeHTML}
                <div class="station-icon">
                    <i class="fa-solid ${isEV ? 'fa-bolt' : 'fa-gas-pump'}"></i>
                </div>
                <h3>${safeName}</h3>
                <div class="station-meta">
                    <div><span>Price</span><strong>${priceText}</strong></div>
                    <div><span>Distance</span><strong>${station.distance_km} km</strong></div>
                    <div><span>Queue</span><strong>${queueText}</strong></div>
                </div>
                <button type="button" class="station-nav-btn"
                        data-lat="${station.lat}" data-lng="${station.lng}">
                    <i class="fa-solid fa-diamond-turn-right"></i>
                    Navigate
                </button>
            </div>
        `;
    }

    function bindStationNavButtons() {
        document.querySelectorAll('.station-nav-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lat = btn.dataset.lat;
                const lng = btn.dataset.lng;
                window.open(`https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`, '_blank');
            });
        });
    }

    function renderStations(stations) {
        if (!stations || stations.length === 0) {
            stationGrid.innerHTML = `<p class="station-loading">No stations found nearby.</p>`;
            return;
        }

        let cheapestIdx = -1;
        let cheapestPrice = Infinity;

        stations.forEach((s, i) => {
            const grade = cheapestGradeAt(s);
            if (grade && grade.price_per_litre < cheapestPrice) {
                cheapestPrice = grade.price_per_litre;
                cheapestIdx = i;
            }
        });

        stationGrid.innerHTML = stations.map((s, i) => {
            const badge = i === 0 ? 'recommended' : (i === cheapestIdx ? 'cheapest' : null);
            return stationCardHTML(s, badge);
        }).join('');

        bindStationNavButtons();
    }

    async function loadStations(lat, lng) {
        try {
            const res = await fetch(`api/near-byfs.php?lat=${lat}&lng=${lng}`, { credentials: 'include' });
            const data = await res.json();

            if (!data.success || !data.stations) {
                stationGrid.innerHTML = `<p class="station-loading">Couldn't load stations.</p>`;
                return;
            }

            renderStations(data.stations);
        } catch (err) {
            console.error('Nearby stations fetch failed:', err);
            stationGrid.innerHTML = `<p class="station-loading">Couldn't load stations.</p>`;
        }
    }

    function initStations() {
        if (!('geolocation' in navigator)) {
            stationGrid.innerHTML = `<p class="station-loading">Location not supported.</p>`;
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => loadStations(pos.coords.latitude, pos.coords.longitude),
            () => {
                stationGrid.innerHTML = `<p class="station-loading">Enable location to see nearby stations.</p>`;
            },
            { timeout: 10000, maximumAge: 5 * 60 * 1000 }
        );
    }

    /* ===========================================
       VEHICLE SWITCH — refresh cost/EV/tank data
       live when the sidebar switches the active
       vehicle, no full page reload needed.

       sidebar.js already updates the session's
       active_vehicle_id via api/set-active-vehicle.php
       BEFORE it fires this event, and
       get-dashboard-data.php reads that same session
       value when called with no vehicle_id param — so
       this fetch automatically returns data for the
       vehicle that was just switched to.
       =========================================== */

    async function refreshForActiveVehicle() {
        try {
            const res = await fetch('api/get-dashboard-data.php', { credentials: 'include' });
            const data = await res.json();

            if (!data.success) {
                console.error('Dashboard data refresh failed after vehicle switch:', data.message);
                return;
            }

            const metrics = data.metrics || {};
            costPerKm = parseFloat(metrics.trueCostKm ?? metrics.fuelCostKm ?? 0) || 0;

            const fuelTypeLower = (data.vehicle && data.vehicle.fuelType ? data.vehicle.fuelType : '').toLowerCase();
            isEV = (fuelTypeLower === 'electric' || fuelTypeLower === 'ev');

            // Keep the global in sync too, in case anything else on
            // the page reads window.revloDrive directly.
            window.revloDrive = window.revloDrive || {};
            window.revloDrive.costPerKm = costPerKm;
            window.revloDrive.isEV = isEV;

            tripCostPerKm.textContent = costPerKm ? `₹${costPerKm.toFixed(2)}` : '₹—';

            // Station icons (fuel pump vs bolt) depend on isEV, and
            // the section heading text does too — re-render both.
            const stationsHeading = document.querySelector('#stationsSection h2');
            const stationsSub     = document.querySelector('#stationsSection .section-header p');
            if (stationsHeading) {
                stationsHeading.textContent = isEV ? 'Nearby Charging Stations' : 'Nearby Fuel Stations';
            }
            if (stationsSub) {
                stationsSub.textContent = 'Sorted by distance and price, live from Revlo\'s network.';
            }

            const qaStationsIcon = document.querySelector('#qaStations .quick-icon');
            const qaStationsH3   = document.querySelector('#qaStations h3');
            const qaStationsP    = document.querySelector('#qaStations p');
            if (qaStationsIcon) {
                qaStationsIcon.classList.toggle('orange', isEV);
                qaStationsIcon.classList.toggle('green', !isEV);
                const icon = qaStationsIcon.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-bolt', isEV);
                    icon.classList.toggle('fa-gas-pump', !isEV);
                }
            }
            if (qaStationsH3) qaStationsH3.textContent = isEV ? 'Charging Stations' : 'Fuel Stations';
            if (qaStationsP)  qaStationsP.textContent  = isEV
                ? 'Nearby chargers, sorted by distance.'
                : 'Nearby pumps, sorted by price and distance.';

            // Recompute the trip total against the new cost-per-km if
            // a distance is already sitting in the field, and refresh
            // tank status + re-render nearby stations for the new vehicle.
            runEstimate();
            await loadTankStatus();
            if (tripDistance.value) renderFuelReadiness(parseFloat(tripDistance.value));
            initStations();
        } catch (err) {
            console.error('Failed to refresh Drive page after vehicle switch:', err);
        }
    }

    document.addEventListener('revlo:vehicleSwitched', refreshForActiveVehicle);

    /* ===========================================
       INIT
       =========================================== */

    loadTankStatus();
    initStations();
    pollForGoogleMaps(15); // ~4.5s max wait for Maps JS to load
});