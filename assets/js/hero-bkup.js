/* ==========================================================
   REVLO — HERO.JS
   Mileage Reality Check™ + Scene-Driven Hero Rotation

   Frontend experience for the public MRC calculator.

   Vehicle master data:
   - Loaded from Revlo MySQL database
   - Served through mrc-search-vehicles.php
   - No vehicle master data is stored in this JS file

   CHANGE IN THIS PASS
   --------------------
   The hero background rotation now drives three full "scenes"
   (Vehicle Analytics / Vehicle Intelligence / Fleet), not just
   three photos. Each scene owns its own:
     - background image + focal point
     - eyebrow label/status
     - headline (two lines)
     - lede paragraph
     - primary CTA (label / href / icon)

   The Mileage Reality Check calculator itself is INTENTIONALLY
   left untouched and always mileage-focused — per the agreed
   direction, slides 2 and 3 do not try to feed the calculator;
   they route to their own dedicated pages via the primary CTA.

   Includes:
   - Vehicle search
   - Vehicle selection
   - Claimed mileage autofill
   - Actual mileage input
   - Distance + frequency
   - Fuel price
   - Mileage gap calculation
   - Monthly fuel leakage
   - Yearly fuel impact
   - Running cost / km
   - Daily impact
   - Efficiency score
   - Optimization estimate
   - Animated result reveal
   - Number count-up
   - Validation
   - Mobile-friendly behaviour
   - Scene-driven hero rotation (image + copy + CTA)

   Production hardening in this pass:
   - stale vehicle-search cancellation
   - same-origin fetch credentials + no-store search responses
   - accessible busy/expanded states
   - visibility-aware scene timer
   - existing calculation formulas and selector contract preserved

   This file contains presentation and calculation logic only.
========================================================== */

(function () {

    "use strict";


    /* ======================================================
       01. HERO ROOT
    ======================================================= */

    const hero = document.querySelector(".hero");

    if (!hero) {
        return;
    }


    /* ======================================================
       02. REDUCED MOTION
    ======================================================= */

    const reduceMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;


    /* ======================================================
       03. MRC VEHICLE DATABASE API

       Vehicle data is now loaded from the Revlo
       master vehicle database through PHP.

       The frontend does NOT contain a vehicle database.
    ======================================================= */

    const MRC_VEHICLE_API =
        "mrc-search-vehicles.php";


    /* ======================================================
       04. DEFAULT VALUES
    ======================================================= */

    const DEFAULT_FUEL_PRICE = 104.20;

    const DAYS_PER_MONTH = 30;

    const WEEKS_PER_MONTH = 52 / 12;

    const OPTIMIZATION_FACTOR = 0.75;


    /* ======================================================
       05. DOM REFERENCES
    ======================================================= */

    const carSearch = hero.querySelector(
        "#heroCarSearch"
    );

    const suggestionsBox = hero.querySelector(
        "#heroVehicleSuggestions"
    );

    const searchClear = hero.querySelector(
        "#heroCarSearchClear"
    );

    const selectedVehicle = hero.querySelector(
        "#heroSelectedVehicle"
    );

    const selectedVehicleName = hero.querySelector(
        "#heroSelectedVehicleName"
    );

    const changeVehicleButton = hero.querySelector(
        "#heroChangeVehicle"
    );

    const actualMileageInput = hero.querySelector(
        "#heroActualMileage"
    );

    /*
        Manual claimed mileage fallback.

        Shown when a searched vehicle is not found
        in the Revlo database.
    */

    const manualClaimedMileageField = hero.querySelector(
        "#heroManualClaimedMileageField"
    );

    const manualClaimedMileageInput = hero.querySelector(
        "#heroManualClaimedMileage"
    );

    const distanceInput = hero.querySelector(
        "#heroDistance"
    );

    const distanceType = hero.querySelector(
        "#heroDistanceType"
    );

    const fuelPriceInput = hero.querySelector(
        "#heroFuelPrice"
    );

    const calculateButton = hero.querySelector(
        "#heroCalculateReality"
    );

    const resultEmpty = hero.querySelector(
        "#heroResultEmpty"
    );

    const resultCalculated = hero.querySelector(
        "#heroResultCalculated"
    );

    const claimedMileageResult = hero.querySelector(
        "#heroClaimedMileage"
    );

    const actualMileageResult = hero.querySelector(
        "#heroActualMileageResult"
    );

    const efficiencyGap = hero.querySelector(
        "#heroEfficiencyGap"
    );

    const efficiencyBar = hero.querySelector(
        "#heroEfficiencyBar"
    );

    const monthlyLoss = hero.querySelector(
        "#heroMonthlyLoss"
    );

    const yearlyLoss = hero.querySelector(
        "#heroYearlyLoss"
    );

    const dailyLoss = hero.querySelector(
        "#heroDailyLoss"
    );

    const costPerKm = hero.querySelector(
        "#heroCostPerKm"
    );

    const efficiencyScore = hero.querySelector(
        "#heroEfficiencyScore"
    );

    const insightText = hero.querySelector(
        "#heroInsightText"
    );

    const optimizedSaving = hero.querySelector(
        "#heroOptimizedSaving"
    );

    const moneyResultValue = hero.querySelector(
        ".money-result-value"
    );

    const unlockInsights = hero.querySelector(
        "#heroUnlockInsights"
    );


    /* ======================================================
       05B. SCENE TEXT DOM REFERENCES

       These IDs need to exist in the hero markup.

       Every lookup is defensive: if an ID is missing,
       scene rotation still runs and simply skips updating
       that particular piece of text.
    ======================================================= */

    const heroEyebrowLabel = hero.querySelector(
        "#heroEyebrowLabel"
    );

    const heroEyebrowStatus = hero.querySelector(
        "#heroEyebrowStatus"
    );

    const heroTitleMain = hero.querySelector(
        "#heroTitleMain"
    );

    const heroTitleAccent = hero.querySelector(
        "#heroTitleAccent"
    );

    const heroLede = hero.querySelector(
        "#heroLede"
    );

    const heroPrimaryCta = hero.querySelector(
        "#heroPrimaryCta"
    );

    const heroPrimaryCtaLabel = hero.querySelector(
        "#heroPrimaryCtaLabel"
    );

    const heroPrimaryCtaIcon = hero.querySelector(
        "#heroPrimaryCtaIcon"
    );


    /* ======================================================
       06. STATE
    ======================================================= */

    let selectedVehicleData = null;

    let lastCalculation = null;

    // Production search guard: cancel stale requests so rapid typing
    // never leaves unnecessary requests running in the background.
    let vehicleSearchController = null;
    let vehicleSearchRequestId = 0;

    let searchTimer = null;


    /* ======================================================
       07. SAFETY CHECK
    ======================================================= */

    if (
        !carSearch ||
        !suggestionsBox ||
        !actualMileageInput ||
        !distanceInput ||
        !distanceType ||
        !fuelPriceInput ||
        !calculateButton
    ) {

        console.warn(
            "Revlo Hero: Required calculator elements are missing."
        );

        return;
    }


    /* ======================================================
       08. FORMATTERS
    ======================================================= */

    function formatCurrency(value) {

        if (!Number.isFinite(value)) {
            return "₹0";
        }

        return "₹" +
            Math.round(value).toLocaleString("en-IN");
    }


    function formatCurrencyDecimal(value) {

        if (!Number.isFinite(value)) {
            return "₹0.00";
        }

        return "₹" +
            value.toLocaleString(
                "en-IN",
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );
    }


    function formatNumber(
        value,
        decimals = 1
    ) {

        if (!Number.isFinite(value)) {
            return "0";
        }

        return value.toLocaleString(
            "en-IN",
            {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }
        );
    }


    function clamp(
        value,
        min,
        max
    ) {

        return Math.min(
            Math.max(value, min),
            max
        );
    }


    /* ======================================================
       09. VEHICLE DISPLAY NAME
    ======================================================= */

    function getVehicleName(vehicle) {

        if (!vehicle) {
            return "";
        }

        if (vehicle.name) {
            return vehicle.name;
        }

        return vehicle.brand || "";
    }


    /* ======================================================
       10. SEARCH NORMALIZATION
    ======================================================= */

    function normalizeSearch(value) {

        return String(value || "")
            .trim()
            .toLowerCase()
            .replace(/\s+/g, " ");
    }


    /* ======================================================
       11. VEHICLE SEARCH
    ======================================================= */

    async function searchVehicles(query) {

        const normalized =
            normalizeSearch(query);

        if (!normalized) {
            return [];
        }

        try {

            if (vehicleSearchController) {
                vehicleSearchController.abort();
            }

            vehicleSearchController = new AbortController();
            const requestId = ++vehicleSearchRequestId;

            const response = await fetch(
                MRC_VEHICLE_API +
                "?q=" +
                encodeURIComponent(normalized),
                {
                    method: "GET",
                    headers: {
                        "Accept": "application/json"
                    },
                    signal: vehicleSearchController.signal,
                    cache: "no-store",
                    credentials: "same-origin"
                }
            );

            if (!response.ok) {

                throw new Error(
                    "Vehicle search request failed: " +
                    response.status
                );
            }

            const data =
                await response.json();

            if (requestId !== vehicleSearchRequestId) {
                return [];
            }

            if (
                !data ||
                data.success !== true ||
                !Array.isArray(data.vehicles)
            ) {
                return [];
            }

            return data.vehicles
                .slice(0, 6)
                .map(function (vehicle) {

                    return {

                        id:
                            Number(vehicle.id) || 0,

                        sourceId:
                            vehicle.sourceId || null,

                        sourceSlug:
                            vehicle.sourceSlug || "",

                        brand:
                            vehicle.brand || "",

                        name:
                            vehicle.name || "",

                        fuel:
                            vehicle.fuelType || "",

                        claimedMileage:
                            Number(
                                vehicle.claimedMileage
                            ) || 0,

                        variants:
                            Array.isArray(
                                vehicle.variants
                            )
                                ? vehicle.variants
                                : []

                    };

                });

        } catch (error) {

            if (error && error.name === "AbortError") {
                return [];
            }

            console.error(
                "Revlo vehicle search failed:",
                error
            );

            return [];
        }
    }


    /* ======================================================
       12. RENDER SUGGESTIONS
    ======================================================= */

    function renderSuggestions(results) {

        suggestionsBox.innerHTML = "";


        if (!results.length) {

            suggestionsBox.hidden = true;

            if (
                manualClaimedMileageField &&
                carSearch.value.trim().length > 0
            ) {

                manualClaimedMileageField.hidden =
                    false;
            }

            return;
        }


        results.forEach(function (vehicle) {

            if (manualClaimedMileageField) {

                manualClaimedMileageField.hidden =
                    true;
            }


            const button =
                document.createElement("button");


            button.type = "button";


            button.className =
                "vehicle-suggestion";


            button.setAttribute(
                "role",
                "option"
            );

            button.setAttribute(
                "aria-selected",
                "false"
            );


            const name =
                document.createElement("span");


            name.textContent =
                getVehicleName(vehicle);


            const details =
                document.createElement("small");


            details.textContent =
                vehicle.fuel +
                " · " +
                formatNumber(
                    vehicle.claimedMileage,
                    1
                ) +
                " km/l";


            button.appendChild(name);

            button.appendChild(details);


            button.addEventListener(
                "click",
                function () {

                    selectVehicle(vehicle);

                }
            );


            suggestionsBox.appendChild(button);

        });


        suggestionsBox.hidden = false;

        suggestionsBox.setAttribute("aria-expanded", "true");
    }


    /* ======================================================
       13. SELECT VEHICLE
    ======================================================= */

    function selectVehicle(vehicle) {

        if (!vehicle) {
            return;
        }


        selectedVehicleData = vehicle;


        if (manualClaimedMileageField) {

            manualClaimedMileageField.hidden =
                true;
        }


        if (manualClaimedMileageInput) {

            manualClaimedMileageInput.value =
                "";
        }


        carSearch.value =
            getVehicleName(vehicle);


        if (selectedVehicleName) {

            selectedVehicleName.textContent =
                getVehicleName(vehicle);
        }


        if (selectedVehicle) {

            selectedVehicle.hidden =
                false;
        }


        if (searchClear) {

            searchClear.hidden =
                false;
        }


        suggestionsBox.innerHTML =
            "";

        suggestionsBox.hidden =
            true;


        /*
            Focus actual mileage so the visitor naturally
            continues through the experience.
        */

        setTimeout(
            function () {

                actualMileageInput.focus();

            },
            120
        );
    }


    /* ======================================================
       14. CLEAR VEHICLE
    ======================================================= */

    function clearVehicle() {

        selectedVehicleData =
            null;


        carSearch.value =
            "";


        if (manualClaimedMileageInput) {

            manualClaimedMileageInput.value =
                "";
        }


        if (manualClaimedMileageField) {

            manualClaimedMileageField.hidden =
                true;
        }


        if (selectedVehicle) {

            selectedVehicle.hidden =
                true;
        }


        if (searchClear) {

            searchClear.hidden =
                true;
        }


        suggestionsBox.innerHTML =
            "";

        suggestionsBox.hidden =
            true;
    }


    /* ======================================================
       15. SEARCH INPUT EVENT
    ======================================================= */

    carSearch.addEventListener(
        "input",
        function () {

            const query =
                carSearch.value.trim();


            if (searchClear) {

                searchClear.hidden =
                    query.length === 0;
            }


            /*
                If the user modifies the selected vehicle
                manually, clear the previous selection.
            */

            if (
                selectedVehicleData &&
                query !==
                    getVehicleName(
                        selectedVehicleData
                    )
            ) {

                selectedVehicleData =
                    null;


                if (selectedVehicle) {

                    selectedVehicle.hidden =
                        true;
                }
            }


            clearTimeout(searchTimer);


            if (!query) {

                suggestionsBox.innerHTML =
                    "";

                suggestionsBox.hidden =
                    true;

                suggestionsBox.setAttribute("aria-expanded", "false");


                if (manualClaimedMileageField) {

                    manualClaimedMileageField.hidden =
                        true;
                }


                return;
            }


            searchTimer =
                setTimeout(
                    async function () {

                        const results =
                            await searchVehicles(
                                query
                            );


                        if (
                            carSearch.value.trim() ===
                            query
                        ) {

                            renderSuggestions(
                                results
                            );
                        }

                    },
                    180
                );

        }
    );


    /* ======================================================
       16. CLEAR BUTTON
    ======================================================= */

    if (searchClear) {

        searchClear.addEventListener(
            "click",
            function () {

                clearVehicle();

                carSearch.focus();

            }
        );
    }


    /* ======================================================
       17. CHANGE VEHICLE
    ======================================================= */

    if (changeVehicleButton) {

        changeVehicleButton.addEventListener(
            "click",
            function () {

                clearVehicle();

                carSearch.focus();

            }
        );
    }


    /* ======================================================
       18. CLOSE SUGGESTIONS OUTSIDE
    ======================================================= */

    document.addEventListener(
        "click",
        function (event) {

            if (
                !event.target.closest(
                    ".reality-field--vehicle"
                )
            ) {

                suggestionsBox.hidden =
                    true;

                suggestionsBox.setAttribute("aria-expanded", "false");
            }

        }
    );


    /* ======================================================
       19. KEYBOARD NAVIGATION
    ======================================================= */

    carSearch.addEventListener(
        "keydown",
        function (event) {

            if (event.key === "Escape") {

                suggestionsBox.hidden =
                    true;

                suggestionsBox.setAttribute("aria-expanded", "false");

                return;
            }


            if (event.key === "Enter") {

                const firstSuggestion =
                    suggestionsBox.querySelector(
                        ".vehicle-suggestion"
                    );


                if (
                    firstSuggestion &&
                    !suggestionsBox.hidden
                ) {

                    event.preventDefault();

                    firstSuggestion.click();
                }
            }

        }
    );


    /* ======================================================
       20. DEFAULT FUEL PRICE
    ======================================================= */

    function initializeFuelPrice() {

        if (!fuelPriceInput.value) {

            fuelPriceInput.value =
                DEFAULT_FUEL_PRICE.toFixed(2);
        }
    }


    initializeFuelPrice();


    /* ======================================================
       21. GET CLAIMED MILEAGE
    ======================================================= */

    function getClaimedMileage() {

        /*
            Priority 1:
            Claimed mileage supplied by the
            Revlo vehicle database.
        */

        if (
            selectedVehicleData &&
            Number.isFinite(
                Number(
                    selectedVehicleData.claimedMileage
                )
            ) &&
            Number(
                selectedVehicleData.claimedMileage
            ) > 0
        ) {

            return Number(
                selectedVehicleData.claimedMileage
            );
        }


        /*
            Priority 2:
            Manually entered manufacturer
            claimed mileage.
        */

        if (manualClaimedMileageInput) {

            const manualValue =
                Number(
                    manualClaimedMileageInput.value
                );


            if (
                Number.isFinite(manualValue) &&
                manualValue > 0
            ) {

                return manualValue;
            }
        }


        return 0;
    }


    /* ======================================================
       22. DISTANCE → MONTHLY DISTANCE
    ======================================================= */

    function getMonthlyDistance() {

        const distance =
            Number(
                distanceInput.value
            );


        if (
            !Number.isFinite(distance) ||
            distance <= 0
        ) {

            return 0;
        }


        const type =
            distanceType.value;


        if (type === "daily") {

            return distance *
                DAYS_PER_MONTH;
        }


        if (type === "weekly") {

            return distance *
                WEEKS_PER_MONTH;
        }


        return distance;
    }
        /* ======================================================
       23. CALCULATION ENGINE
    ======================================================= */

    function calculateReality() {

        const claimed =
            getClaimedMileage();


        const actual =
            Number(
                actualMileageInput.value
            );


        const monthlyDistance =
            getMonthlyDistance();


        const fuelPrice =
            Number(
                fuelPriceInput.value
            );


        /* -----------------------------------------------
           VALIDATION
        ------------------------------------------------ */

        if (
            !Number.isFinite(claimed) ||
            claimed <= 0
        ) {

            if (
                manualClaimedMileageField &&
                !manualClaimedMileageField.hidden
            ) {

                showValidationError(
                    "Please enter your vehicle's claimed mileage."
                );


                if (manualClaimedMileageInput) {

                    manualClaimedMileageInput.focus();
                }

            } else {

                showValidationError(
                    "Please select your vehicle first."
                );

                carSearch.focus();
            }


            return null;
        }


        if (
            !Number.isFinite(actual) ||
            actual <= 0
        ) {

            showValidationError(
                "Please enter your actual mileage."
            );


            actualMileageInput.focus();


            return null;
        }


        if (actual > 200) {

            showValidationError(
                "Please enter a realistic mileage value."
            );


            actualMileageInput.focus();


            return null;
        }


        if (
            !Number.isFinite(monthlyDistance) ||
            monthlyDistance <= 0
        ) {

            showValidationError(
                "Please enter how far you drive."
            );


            distanceInput.focus();


            return null;
        }


        if (
            !Number.isFinite(fuelPrice) ||
            fuelPrice <= 0
        ) {

            showValidationError(
                "Please enter the fuel price."
            );


            fuelPriceInput.focus();


            return null;
        }


        /* -----------------------------------------------
           EFFICIENCY GAP
        ------------------------------------------------ */

        const gap =
            claimed - actual;


        const gapPercent =
            (gap / claimed) * 100;


        const positiveGapPercent =
            Math.max(
                gapPercent,
                0
            );


        /* -----------------------------------------------
           FUEL CONSUMPTION
        ------------------------------------------------ */

        const actualFuel =
            monthlyDistance /
            actual;


        const expectedFuel =
            monthlyDistance /
            claimed;


        const excessFuel =
            Math.max(
                actualFuel -
                expectedFuel,
                0
            );


        /* -----------------------------------------------
           MONTHLY LOSS
        ------------------------------------------------ */

        const monthlyFuelLeakage =
            excessFuel *
            fuelPrice;


        /* -----------------------------------------------
           YEARLY LOSS
        ------------------------------------------------ */

        const yearlyFuelLeakage =
            monthlyFuelLeakage *
            12;


        /* -----------------------------------------------
           DAILY LOSS
        ------------------------------------------------ */

        const dailyFuelLeakage =
            monthlyFuelLeakage /
            DAYS_PER_MONTH;


        /* -----------------------------------------------
           ACTUAL RUNNING FUEL COST / KM
        ------------------------------------------------ */

        const fuelCostPerKm =
            fuelPrice /
            actual;


        /* -----------------------------------------------
           EFFICIENCY SCORE
        ------------------------------------------------ */

        const efficiencyScoreValue =
            clamp(
                (actual / claimed) *
                    100,
                0,
                100
            );


        /* -----------------------------------------------
           OPTIMIZATION TARGET
        ------------------------------------------------ */

        const recoverableGap =
            Math.max(
                claimed -
                actual,
                0
            ) *
            OPTIMIZATION_FACTOR;


        const optimizedMileage =
            actual +
            recoverableGap;


        const currentMonthlyFuelCost =
            (
                monthlyDistance /
                actual
            ) *
            fuelPrice;


        const optimizedMonthlyFuelCost =
            (
                monthlyDistance /
                optimizedMileage
            ) *
            fuelPrice;


        const potentialMonthlySaving =
            Math.max(
                currentMonthlyFuelCost -
                optimizedMonthlyFuelCost,
                0
            );


        const potentialYearlySaving =
            potentialMonthlySaving *
            12;


        return {

            claimedMileage:
                claimed,

            actualMileage:
                actual,

            monthlyDistance:
                monthlyDistance,

            fuelPrice:
                fuelPrice,

            gap:
                gap,

            gapPercent:
                gapPercent,

            positiveGapPercent:
                positiveGapPercent,

            actualFuel:
                actualFuel,

            expectedFuel:
                expectedFuel,

            excessFuel:
                excessFuel,

            monthlyFuelLeakage:
                monthlyFuelLeakage,

            yearlyFuelLeakage:
                yearlyFuelLeakage,

            dailyFuelLeakage:
                dailyFuelLeakage,

            fuelCostPerKm:
                fuelCostPerKm,

            efficiencyScore:
                efficiencyScoreValue,

            optimizedMileage:
                optimizedMileage,

            potentialMonthlySaving:
                potentialMonthlySaving,

            potentialYearlySaving:
                potentialYearlySaving

        };
    }


    /* ======================================================
       24. VALIDATION MESSAGE
    ======================================================= */

    function showValidationError(message) {

        calculateButton.classList.add(
            "is-error"
        );


        const buttonText =
            calculateButton.querySelector(
                "span"
            );


        if (buttonText) {

            const originalText =
                buttonText.dataset.originalText ||
                buttonText.textContent;


            buttonText.dataset.originalText =
                originalText;


            buttonText.textContent =
                message;


            setTimeout(
                function () {

                    buttonText.textContent =
                        originalText;


                    calculateButton.classList.remove(
                        "is-error"
                    );

                },
                2200
            );
        }
    }


    /* ======================================================
       25. COUNT-UP ENGINE
    ======================================================= */

    function animateNumber(
        element,
        target,
        formatter,
        duration = 1000
    ) {

        if (!element) {
            return;
        }


        if (reduceMotion) {

            element.textContent =
                formatter(target);

            return;
        }


        const startTime =
            performance.now();


        const startValue =
            0;


        function easeOutExpo(t) {

            return t === 1
                ? 1
                : 1 -
                    Math.pow(
                        2,
                        -10 * t
                    );
        }


        function frame(now) {

            const elapsed =
                now -
                startTime;


            const progress =
                Math.min(
                    elapsed /
                        duration,
                    1
                );


            const eased =
                easeOutExpo(
                    progress
                );


            const value =
                startValue +
                (
                    target -
                    startValue
                ) *
                eased;


            element.textContent =
                formatter(value);


            if (progress < 1) {

                requestAnimationFrame(
                    frame
                );
            }
        }


        requestAnimationFrame(
            frame
        );
    }


    /* ======================================================
       26. RESULT TEXT
    ======================================================= */

    function buildInsight(data) {

        if (!data) {
            return "";
        }


        if (
            data.actualMileage >=
            data.claimedMileage
        ) {

            return (
                "Your actual mileage is meeting or " +
                "beating the expected figure. " +
                "Revlo can help you understand what is " +
                "keeping your vehicle efficient."
            );
        }


        if (
            data.positiveGapPercent >=
            20
        ) {

            return (
                "Your actual mileage is significantly " +
                "below the expected figure. This gap " +
                "could be creating a noticeable fuel cost."
            );
        }


        if (
            data.positiveGapPercent >=
            10
        ) {

            return (
                "Your vehicle is running below its " +
                "expected efficiency. Revlo can help " +
                "identify where the gap may be coming from."
            );
        }


        return (
            "There is a measurable efficiency gap. " +
            "Revlo can help you understand the factors " +
            "behind it and where optimization may help."
        );
    }


    /* ======================================================
       27. UPDATE RESULT UI
    ======================================================= */

    function updateResults(data) {

        if (!data) {
            return;
        }


        lastCalculation =
            data;


        claimedMileageResult.textContent =
            formatNumber(
                data.claimedMileage,
                1
            );


        actualMileageResult.textContent =
            formatNumber(
                data.actualMileage,
                1
            );


        efficiencyGap.textContent =
            (
                data.gapPercent >= 0
                    ? "−"
                    : "+"
            ) +
            Math.abs(
                data.gapPercent
            ).toFixed(1) +
            "%";


        const barWidth =
            clamp(
                data.efficiencyScore,
                0,
                100
            );


        if (reduceMotion) {

            efficiencyBar.style.width =
                barWidth + "%";

        } else {

            efficiencyBar.style.width =
                "0%";


            requestAnimationFrame(
                function () {

                    requestAnimationFrame(
                        function () {

                            efficiencyBar.style.width =
                                barWidth + "%";

                        }
                    );

                }
            );
        }


        animateNumber(
            monthlyLoss,
            data.monthlyFuelLeakage,
            function (value) {

                return Math.round(value)
                    .toLocaleString("en-IN");

            },
            1200
        );


        animateNumber(
            yearlyLoss,
            data.yearlyFuelLeakage,
            function (value) {

                return formatCurrency(
                    value
                );

            },
            1350
        );


        animateNumber(
            dailyLoss,
            data.dailyFuelLeakage,
            function (value) {

                return formatCurrency(
                    value
                );

            },
            900
        );


        animateNumber(
            costPerKm,
            data.fuelCostPerKm,
            function (value) {

                return (
                    formatCurrencyDecimal(
                        value
                    ) +
                    "/km"
                );

            },
            900
        );


        animateNumber(
            efficiencyScore,
            data.efficiencyScore,
            function (value) {

                return (
                    Math.round(value) +
                    "%"
                );

            },
            900
        );


        insightText.textContent =
            buildInsight(data);


        animateNumber(
            optimizedSaving,
            data.potentialYearlySaving,
            function (value) {

                return formatCurrency(
                    value
                );

            },
            1200
        );


        if (resultEmpty) {

            resultEmpty.hidden =
                true;
        }


        if (resultCalculated) {

            resultCalculated.hidden =
                false;


            resultCalculated.classList.remove(
                "is-revealing"
            );


            void resultCalculated.offsetWidth;


            resultCalculated.classList.add(
                "is-revealing"
            );
        }


        if (moneyResultValue) {

            moneyResultValue.classList.remove(
                "is-counting"
            );


            void moneyResultValue.offsetWidth;


            moneyResultValue.classList.add(
                "is-counting"
            );
        }


        if (resultCalculated) {

            resultCalculated.setAttribute(
                "aria-label",
                "Mileage Reality Check result. " +
                "Estimated monthly fuel leakage " +
                formatCurrency(
                    data.monthlyFuelLeakage
                ) +
                ". Estimated annual impact " +
                formatCurrency(
                    data.yearlyFuelLeakage
                ) +
                "."
            );
        }
    }


    /* ======================================================
       28. CALCULATE BUTTON
    ======================================================= */

    calculateButton.addEventListener(
        "click",
        function () {

            if (calculateButton.disabled) {
                return;
            }

            calculateButton.setAttribute("aria-busy", "true");

            const data =
                calculateReality();


            if (!data) {
                calculateButton.removeAttribute("aria-busy");
                return;
            }


            const buttonText =
                calculateButton.querySelector(
                    "span"
                );


            if (buttonText) {

                buttonText.textContent =
                    "Analysis Complete";
            }


            calculateButton.classList.add(
                "is-complete"
            );


            setTimeout(
                function () {

                    if (buttonText) {

                        buttonText.textContent =
                            "Calculate My Reality";
                    }


                    calculateButton.classList.remove(
                        "is-complete"
                    );

                },
                1800
            );


            updateResults(data);


            if (
                window.innerWidth <= 700 &&
                resultCalculated
            ) {

                setTimeout(
                    function () {

                        resultCalculated.scrollIntoView(
                            {
                                behavior:
                                    reduceMotion
                                        ? "auto"
                                        : "smooth",

                                block:
                                    "start"
                            }
                        );

                    },
                    350
                );
            }
        }
    );


    /* ======================================================
       29. ENTER KEY SUPPORT
    ======================================================= */

    [
        actualMileageInput,
        distanceInput,
        fuelPriceInput
    ].forEach(function (input) {

        input.addEventListener(
            "keydown",
            function (event) {

                if (
                    event.key ===
                    "Enter"
                ) {

                    event.preventDefault();

                    calculateButton.click();
                }
            }
        );
    });


    /* ======================================================
       30. LIVE INPUT SANITIZATION
    ======================================================= */

    actualMileageInput.addEventListener(
        "input",
        function () {

            const value =
                Number(
                    actualMileageInput.value
                );


            if (
                Number.isFinite(value) &&
                value > 200
            ) {

                actualMileageInput.value =
                    "200";
            }
        }
    );


    distanceInput.addEventListener(
        "input",
        function () {

            const value =
                Number(
                    distanceInput.value
                );


            if (
                Number.isFinite(value) &&
                value > 100000
            ) {

                distanceInput.value =
                    "100000";
            }
        }
    );


    fuelPriceInput.addEventListener(
        "input",
        function () {

            const value =
                Number(
                    fuelPriceInput.value
                );


            if (
                Number.isFinite(value) &&
                value > 500
            ) {

                fuelPriceInput.value =
                    "500";
            }
        }
    );


    /* ======================================================
       31. RESULT CTA
    ======================================================= */

    if (unlockInsights) {

        unlockInsights.addEventListener(
            "click",
            function () {

                if (lastCalculation) {

                    try {

                        sessionStorage.setItem(
                            "revloRealityCheck",
                            JSON.stringify({

                                vehicle:
                                    selectedVehicleData
                                        ? getVehicleName(
                                            selectedVehicleData
                                        )
                                        : null,

                                claimedMileage:
                                    lastCalculation
                                        .claimedMileage,

                                actualMileage:
                                    lastCalculation
                                        .actualMileage,

                                monthlyDistance:
                                    lastCalculation
                                        .monthlyDistance,

                                fuelPrice:
                                    lastCalculation
                                        .fuelPrice,

                                monthlyLeakage:
                                    lastCalculation
                                        .monthlyFuelLeakage,

                                yearlyImpact:
                                    lastCalculation
                                        .yearlyFuelLeakage,

                                potentialSaving:
                                    lastCalculation
                                        .potentialYearlySaving

                            })
                        );

                    } catch (error) {

                        /*
                            Storage may be disabled.
                            Navigation still works.
                        */

                    }
                }
            }
        );
    }


    /* ======================================================
       32. INITIAL UI STATE
    ======================================================= */

    function initializeHero() {

        if (resultCalculated) {

            resultCalculated.hidden =
                true;
        }


        if (resultEmpty) {

            resultEmpty.hidden =
                false;
        }


        if (selectedVehicle) {

            selectedVehicle.hidden =
                true;
        }


        if (searchClear) {

            searchClear.hidden =
                true;
        }


        suggestionsBox.hidden =
            true;

        suggestionsBox.setAttribute("aria-expanded", "false");


        if (manualClaimedMileageField) {

            manualClaimedMileageField.hidden =
                true;
        }


        if (manualClaimedMileageInput) {

            manualClaimedMileageInput.value =
                "";
        }


        if (monthlyLoss) {

            monthlyLoss.textContent =
                "0";
        }


        if (yearlyLoss) {

            yearlyLoss.textContent =
                "₹0";
        }


        if (dailyLoss) {

            dailyLoss.textContent =
                "₹0";
        }


        if (costPerKm) {

            costPerKm.textContent =
                "₹0/km";
        }


        if (efficiencyScore) {

            efficiencyScore.textContent =
                "0%";
        }


        if (optimizedSaving) {

            optimizedSaving.textContent =
                "₹0";
        }
    }


    initializeHero();


    window.RevloHero = {

        getState: function () {

            return {

                selectedVehicle:
                    selectedVehicleData,

                calculation:
                    lastCalculation

            };
        }

    };


    /* ======================================================
       35. SCENE-DRIVEN CINEMATIC HERO BACKGROUND

       Three scenes rotate through the hero:

         1. Vehicle Analytics   — mileage / fuel cost
                                    (feeds the calculator below)

         2. Vehicle Intelligence — Drive / Care / Garage
                                    (routes to care.php)

         3. Fleet                — Revlo Pro / commercial
                                    (routes to register.php)

       Each scene owns its photo, headline, lede and CTA.

       The calculator is NOT scene-aware on purpose.
       It always stays anchored to mileage.

       Slides 2 and 3 are teasers with their own CTA,
       not alternate calculators.

       Editing note:
       To add a 4th scene, add one object to
       heroMotionScenes below. No other code needs
       to change.
    ======================================================= */

    const heroMotion =
        hero.querySelector(
            ".hero-motion"
        );


    const heroMotionSlideA =
        hero.querySelector(
            ".hero-motion-slide--a"
        );


    const heroMotionSlideB =
        hero.querySelector(
            ".hero-motion-slide--b"
        );


    if (
        heroMotion &&
        heroMotionSlideA &&
        heroMotionSlideB &&
        !reduceMotion
    ) {

        const heroBaseUrl =
            hero.dataset.baseUrl || "";


        const heroMotionScenes = [

            /* --------------------------------------------
               SCENE 1 — VEHICLE ANALYTICS
               Mirrors the live Mileage Reality Check below.
            -------------------------------------------- */

            {

                src:
                    heroBaseUrl +
                    "/assets/images/hero/vehicle.jpg",

                focalPoint:
                    "50% 45%",

                theme:
                    "dark-scrim",

                eyebrowLabel:
                    "Revlo Intelligence™",

                eyebrowStatus:
                    "Vehicle Analytics",

                titleMain:
                    "Check your Vehicle",

                titleAccent:
                    "Mileage Loss.",

                lede:
                    "Fuel, mileage, maintenance and every " +
                    "kilometre affect your money. Revlo turns " +
                    "your vehicle data into insights that help " +
                    "you understand the cost, find the leakage " +
                    "and make smarter decisions.",

                primaryCta: {

                    label:
                        "Find My Vehicle Cost",

                    href:
                        "#mileage-reality-check",

                    icon:
                        "fa-arrow-down"

                }

            },


            /* --------------------------------------------
               SCENE 2 — VEHICLE INTELLIGENCE
               Drive + Care + Garage.
            -------------------------------------------- */

            {

                src:
                    heroBaseUrl +
                    "/assets/images/hero/intelligence.jpg",

                focalPoint:
                    "55% 40%",

                theme:
                    "dark-scrim",

                eyebrowLabel:
                    "Revlo Intelligence™",

                eyebrowStatus:
                    "Vehicle Intelligence",

                titleMain:
                    "Every Vehicle,",

                titleAccent:
                    "Fully Understood.",

                lede:
                    "From daily journeys to service history and " +
                    "documents, Revlo brings Drive, Care and " +
                    "Garage together so nothing about your " +
                    "vehicle is left to guesswork.",

                primaryCta: {

                    label:
                        "Explore Revlo Care",

                    href:
                        heroBaseUrl +
                        "/care.php",

                    icon:
                        "fa-arrow-right"

                }

            },


            /* --------------------------------------------
               SCENE 3 — FLEET
               Revlo Pro / commercial.
            -------------------------------------------- */

            {

                src:
                    heroBaseUrl +
                    "/assets/images/hero/fleet.jpg",

                focalPoint:
                    "50% 50%",

                theme:
                    "dark-scrim",

                eyebrowLabel:
                    "Revlo Pro",

                eyebrowStatus:
                    "Fleet Intelligence",

                titleMain:
                    "Every Vehicle.",

                titleAccent:
                    "One Business View.",

                lede:
                    "Track earnings, running cost and profit " +
                    "across your entire fleet — Ola, Uber, " +
                    "Rapido, taxis and trucks — in a single " +
                    "business-ready dashboard.",

                primaryCta: {

                    label:
                        "Grow My Business",

                    href:
                        heroBaseUrl +
                        "/register.php",

                    icon:
                        "fa-arrow-right"

                }

            }

        ];


        const SLIDE_DURATION =
            6000;


        const TEXT_FADE_DURATION =
            260;


        let heroMotionIndex =
            0;


        let motionActive =
            false;


        let activeLayer =
            heroMotionSlideA;


        let idleLayer =
            heroMotionSlideB;


        let slideTimer =
            null;


        /* ------------------------------------------------
           TEXT + CTA SYNC

           Cross-fades the eyebrow/headline/lede/CTA so the
           text change doesn't feel like a jump-cut against
           the slower image dissolve.
        ------------------------------------------------- */

        function applySceneText(scene) {

            if (!scene) {
                return;
            }


            const textNodes = [

                heroEyebrowLabel,

                heroEyebrowStatus,

                heroTitleMain,

                heroTitleAccent,

                heroLede,

                heroPrimaryCta

            ].filter(Boolean);


            textNodes.forEach(
                function (node) {

                    node.style.transition =
                        "opacity " +
                        TEXT_FADE_DURATION +
                        "ms ease";


                    node.style.opacity =
                        "0";

                }
            );


            setTimeout(
                function () {

                    if (heroEyebrowLabel) {

                        heroEyebrowLabel.textContent =
                            scene.eyebrowLabel ||
                            "";
                    }


                    if (heroEyebrowStatus) {

                        heroEyebrowStatus.textContent =
                            scene.eyebrowStatus ||
                            "";
                    }


                    if (heroTitleMain) {

                        heroTitleMain.textContent =
                            scene.titleMain ||
                            "";
                    }


                    if (heroTitleAccent) {

                        heroTitleAccent.textContent =
                            scene.titleAccent ||
                            "";
                    }


                    if (heroLede) {

                        heroLede.textContent =
                            scene.lede ||
                            "";
                    }


                    if (
                        heroPrimaryCta &&
                        scene.primaryCta
                    ) {

                        heroPrimaryCta.setAttribute(
                            "href",
                            scene.primaryCta.href ||
                            "#"
                        );


                        if (heroPrimaryCtaLabel) {

                            heroPrimaryCtaLabel.textContent =
                                scene.primaryCta.label ||
                                "";
                        }


                        if (
                            heroPrimaryCtaIcon &&
                            scene.primaryCta.icon
                        ) {

                            heroPrimaryCtaIcon.className =
                                "fa-solid " +
                                scene.primaryCta.icon;
                        }
                    }


                    textNodes.forEach(
                        function (node) {

                            node.style.opacity =
                                "1";

                        }
                    );

                },
                TEXT_FADE_DURATION
            );
        }


        function applySceneTheme(scene) {

            if (!scene) {
                return;
            }


            hero.setAttribute(
                "data-hero-theme",
                scene.theme ||
                "dark-scrim"
            );
        }


        function stopHeroMotion() {

            motionActive =
                false;


            clearTimeout(
                slideTimer
            );


            heroMotionSlideA.classList.remove(
                "is-active"
            );


            heroMotionSlideB.classList.remove(
                "is-active"
            );
        }


        function preloadImage(src) {

            return new Promise(
                function (
                    resolve,
                    reject
                ) {

                    const img =
                        new Image();


                    img.onload =
                        function () {

                            resolve(src);

                        };


                    img.onerror =
                        function () {

                            reject(src);

                        };


                    img.src =
                        src;

                }
            );
        }


        function advanceHeroMotion() {

            heroMotionIndex =
                (
                    heroMotionIndex +
                    1
                ) %
                heroMotionScenes.length;


            loadHeroMotionScene(
                heroMotionIndex
            );
        }


        function loadHeroMotionScene(index) {

            const scene =
                heroMotionScenes[index];


            if (!scene) {

                stopHeroMotion();

                return;
            }


            motionActive =
                true;


            preloadImage(
                scene.src
            )
                .then(
                    function (src) {

                        idleLayer.src =
                            src;


                        idleLayer.style.objectPosition =
                            scene.focalPoint ||
                            "50% 50%";


                        idleLayer.classList.add(
                            "is-active"
                        );


                        activeLayer.classList.remove(
                            "is-active"
                        );


                        const temp =
                            activeLayer;


                        activeLayer =
                            idleLayer;


                        idleLayer =
                            temp;


                        applySceneTheme(
                            scene
                        );


                        applySceneText(
                            scene
                        );


                        slideTimer =
                            setTimeout(
                                advanceHeroMotion,
                                SLIDE_DURATION
                            );

                    }
                )
                .catch(
                    function () {

                        console.warn(
                            "Revlo Hero: image scene failed to load, skipping:",
                            scene.src
                        );


                        advanceHeroMotion();

                    }
                );
        }


        loadHeroMotionScene(
            heroMotionIndex
        );


        const heroMotionObserver =
            new IntersectionObserver(
                function (entries) {

                    const entry =
                        entries[0];


                    if (
                        !entry.isIntersecting &&
                        entry.intersectionRatio === 0
                    ) {

                        if (motionActive) {

                            stopHeroMotion();
                        }


                        return;
                    }


                    if (
                        entry.isIntersecting &&
                        !motionActive
                    ) {

                        heroMotionIndex =
                            0;


                        loadHeroMotionScene(
                            heroMotionIndex
                        );
                    }

                },
                {
                    threshold: 0
                }
            );


        heroMotionObserver.observe(
            hero
        );

        document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
                stopHeroMotion();
                return;
            }

            if (document.visibilityState === "visible" &&
                hero.getBoundingClientRect().bottom > 0 &&
                hero.getBoundingClientRect().top < window.innerHeight) {
                loadHeroMotionScene(heroMotionIndex);
            }
        });

    } else if (heroMotion) {

        /*
            Reduced-motion / no-carousel fallback.

            Still apply scene 1's text once so the page
            isn't blank, but never animate or rotate.
        */

        const heroBaseUrl =
            hero.dataset.baseUrl || "";


        if (heroEyebrowStatus) {

            heroEyebrowStatus.textContent =
                "Vehicle Analytics";
        }
    }

})();


// for the new hero

/* ==========================================================
   AUDIENCE TABS — click + arrow-key switching
   No autoplay, no timers. The visitor always drives this.
========================================================== */
(function () {
  "use strict";
 
  var tabs = Array.prototype.slice.call(
    document.querySelectorAll(".audience-tab")
  );
  var panels = Array.prototype.slice.call(
    document.querySelectorAll(".audience-panel")
  );
 
  if (!tabs.length || !panels.length) return;
 
  function activate(tab) {
    tabs.forEach(function (t) {
      var selected = t === tab;
      t.setAttribute("aria-selected", String(selected));
      t.tabIndex = selected ? 0 : -1;
    });
 
    panels.forEach(function (panel) {
      var match = panel.id === tab.getAttribute("aria-controls");
      panel.hidden = !match;
      panel.classList.toggle("is-active", match);
    });
  }
 
  tabs.forEach(function (tab, index) {
    tab.addEventListener("click", function () {
      activate(tab);
    });
 
    tab.addEventListener("keydown", function (event) {
      var next = null;
 
      if (event.key === "ArrowRight") next = tabs[(index + 1) % tabs.length];
      if (event.key === "ArrowLeft") next = tabs[(index - 1 + tabs.length) % tabs.length];
 
      if (next) {
        event.preventDefault();
        next.focus();
        activate(next);
      }
    });
  });
})();

 