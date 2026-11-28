/*==========================================================
                    REVLO FLEET™
==========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    /*======================================================
                FLEET EXPENSE DISTRIBUTION CHART
    ======================================================*/

    (function initFleetExpenseChart() {

        const canvas = document.getElementById("fleetExpenseChart");

        if (!canvas) {
            return;
        }

        if (typeof Chart === "undefined") {
            console.warn("Revlo Fleet: Chart.js failed to load, skipping expense chart.");
            return;
        }

        const labels = (canvas.dataset.labels || "")
            .split(",")
            .map(label => label.trim())
            .filter(Boolean);

        const values = (canvas.dataset.values || "")
            .split(",")
            .map(value => Number(value.trim()))
            .filter(value => Number.isFinite(value));

        if (!labels.length || labels.length !== values.length) {
            console.warn("Revlo Fleet: Expense chart data is missing or mismatched.");
            return;
        }

        const fleetBluePalette = [
            "#2563EB",
            "#60A5FA",
            "#1E40AF",
            "#93C5FD",
            "#1E3A8A",
            "#BFDBFE"
        ];

        new Chart(canvas, {

            type: "doughnut",

            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map(
                        (_, index) => fleetBluePalette[index % fleetBluePalette.length]
                    ),
                    borderColor: "#ffffff",
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "62%",
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            usePointStyle: true,
                            pointStyle: "circle",
                            padding: 18,
                            font: {
                                family: "inherit",
                                size: 12
                            },
                            color: "#444"
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return " " + context.label + ": " + context.parsed + "%";
                            }
                        }
                    }
                }
            }

        });

    })();

    /*======================================================
                        FAQ ACCORDION
    ======================================================*/

    const faqItems = document.querySelectorAll(".finance-faq-item");

    faqItems.forEach(item => {

        const button = item.querySelector(".finance-faq-question");
        const answer = item.querySelector(".finance-faq-answer");
        const icon = button.querySelector("i");

        answer.style.maxHeight = "0px";
        answer.style.overflow = "hidden";
        answer.style.transition = "max-height .35s ease, padding .35s ease";

        if(item.classList.contains("active")){

            answer.style.maxHeight = answer.scrollHeight + "px";
            icon.classList.remove("fa-plus");
            icon.classList.add("fa-minus");

        }

        button.addEventListener("click", () => {

            const isOpen = item.classList.contains("active");

            faqItems.forEach(faq => {

                faq.classList.remove("active");

                const ans = faq.querySelector(".finance-faq-answer");
                const icn = faq.querySelector(".finance-faq-question i");

                ans.style.maxHeight = "0px";

                icn.classList.remove("fa-minus");
                icn.classList.add("fa-plus");

            });

            if(!isOpen){

                item.classList.add("active");

                answer.style.maxHeight = answer.scrollHeight + "px";

                icon.classList.remove("fa-plus");
                icon.classList.add("fa-minus");

            }

        });

    });

});

/*==========================================================
        FUTURE MODULES

Driver Performance Leaderboard
EMI Countdown Across Fleet
Fleet Financial Reports
Fleet Budget Analysis

==========================================================*/