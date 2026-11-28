/*=========================================================
                REVLO CARE™
=========================================================*/

document.addEventListener("DOMContentLoaded", function () {

    /*==========================================
                CARE FAQ
    ==========================================*/

    const faqItems = document.querySelectorAll(".care-faq-item");

    faqItems.forEach(item => {

        const button = item.querySelector(".care-faq-question");

        button.addEventListener("click", () => {

            const isActive = item.classList.contains("active");

            // Close all FAQ items
            faqItems.forEach(faq => {

                faq.classList.remove("active");

                const icon = faq.querySelector(".care-faq-question i");

                if (icon) {
                    icon.classList.remove("fa-minus");
                    icon.classList.add("fa-plus");
                }

            });

            // Open selected item
            if (!isActive) {

                item.classList.add("active");

                const icon = item.querySelector(".care-faq-question i");

                if (icon) {
                    icon.classList.remove("fa-plus");
                    icon.classList.add("fa-minus");
                }

            }

        });

    });

});