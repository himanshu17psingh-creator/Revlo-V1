/* ==========================================================
   REVLO — MRC.JS
   Mileage Reality Check™

   Public-facing vehicle mileage analysis.

   Responsibilities:
   - Vehicle search
   - Vehicle selection
   - Claimed mileage
   - Actual mileage
   - Distance and frequency
   - Fuel price
   - Mileage gap calculation
   - Fuel leakage calculation
   - Efficiency score
   - Optimization estimate
   - Result rendering
   - Validation
   - MRC state handoff

   Vehicle master data:
   - Loaded from Revlo MySQL database
   - Served through mrc-search-vehicles.php
   - No vehicle master data is stored in this JS file

   IMPORTANT:
   Existing calculation formulas and DOM selector
   contracts are intentionally preserved.
========================================================== */

(function () {

    "use strict";


    /* ======================================================
       01. MRC ROOT
    ======================================================= */

    // const hero = document.querySelector(".hero");

    // if (!hero) {
    //     return;
    // }


    /* ======================================================
   01. MRC ROOT
======================================================= */

const mrc = document.querySelector(".hero-reality");

if (!mrc) {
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

    const carSearch = mrc.querySelector(
        "#heroCarSearch"
    );

    const suggestionsBox = mrc.querySelector(
        "#heroVehicleSuggestions"
    );

    const searchClear = mrc.querySelector(
        "#heroCarSearchClear"
    );

    const selectedVehicle = mrc.querySelector(
        "#heroSelectedVehicle"
    );

    const selectedVehicleName = mrc.querySelector(
        "#heroSelectedVehicleName"
    );

    const changeVehicleButton = mrc.querySelector(
        "#heroChangeVehicle"
    );

    const actualMileageInput = mrc.querySelector(
        "#heroActualMileage"
    );

    /*
        Manual claimed mileage fallback.

        Shown when a searched vehicle is not found
        in the Revlo database.
    */

    const manualClaimedMileageField = mrc.querySelector(
        "#heroManualClaimedMileageField"
    );

    const manualClaimedMileageInput = mrc.querySelector(
        "#heroManualClaimedMileage"
    );

    const distanceInput = mrc.querySelector(
        "#heroDistance"
    );

    const distanceType = mrc.querySelector(
        "#heroDistanceType"
    );

    const fuelPriceInput = mrc.querySelector(
        "#heroFuelPrice"
    );

    const calculateButton = mrc.querySelector(
        "#heroCalculateReality"
    );

    const resultEmpty = mrc.querySelector(
        "#heroResultEmpty"
    );

    const resultCalculated = mrc.querySelector(
        "#heroResultCalculated"
    );

    const claimedMileageResult = mrc.querySelector(
        "#heroClaimedMileage"
    );

    const actualMileageResult = mrc.querySelector(
        "#heroActualMileageResult"
    );

    const efficiencyGap = mrc.querySelector(
        "#heroEfficiencyGap"
    );

    const efficiencyBar = mrc.querySelector(
        "#heroEfficiencyBar"
    );

    const monthlyLoss = mrc.querySelector(
        "#heroMonthlyLoss"
    );

    const yearlyLoss = mrc.querySelector(
        "#heroYearlyLoss"
    );

    const dailyLoss = mrc.querySelector(
        "#heroDailyLoss"
    );

    const costPerKm = mrc.querySelector(
        "#heroCostPerKm"
    );

    const efficiencyScore = mrc.querySelector(
        "#heroEfficiencyScore"
    );

    const insightText = mrc.querySelector(
        "#heroInsightText"
    );

    const optimizedSaving = mrc.querySelector(
        "#heroOptimizedSaving"
    );

    const moneyResultValue = mrc.querySelector(
        ".money-result-value"
    );

    const unlockInsights = mrc.querySelector(
        "#heroUnlockInsights"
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
            "Revlo MRC: Required calculator elements are missing."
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

    function initializeMrc() {

    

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


    

    initializeMrc();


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



})();