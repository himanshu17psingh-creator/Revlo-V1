/*=========================================================
                REVLO DRIVE PAGE
                PUBLIC PAGE JAVASCRIPT
=========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    /*==========================================
                DRIVE FAQ
    ==========================================*/

    const faqItems = document.querySelectorAll(".drive-faq-item");

    if (!faqItems.length) {
        return;
    }

    faqItems.forEach((item) => {

        const button = item.querySelector(".drive-faq-question");

        if (!button) {
            return;
        }

        const icon = button.querySelector("i");

        // Keep accessibility state synchronized with the HTML.
        button.setAttribute(
            "aria-expanded",
            item.classList.contains("active") ? "true" : "false"
        );

        button.addEventListener("click", () => {

            const isActive = item.classList.contains("active");

            // Close all FAQ items first.
            faqItems.forEach((faq) => {

                faq.classList.remove("active");

                const faqButton = faq.querySelector(".drive-faq-question");
                const faqIcon = faqButton?.querySelector("i");

                if (faqButton) {
                    faqButton.setAttribute("aria-expanded", "false");
                }

                if (faqIcon) {
                    faqIcon.classList.remove("fa-minus");
                    faqIcon.classList.add("fa-plus");
                }

            });

            // Open the selected FAQ unless it was already open.
            if (!isActive) {

                item.classList.add("active");

                button.setAttribute("aria-expanded", "true");

                if (icon) {
                    icon.classList.remove("fa-plus");
                    icon.classList.add("fa-minus");
                }

            }

        });

    });

});