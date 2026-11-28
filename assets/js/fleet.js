/*=========================================================
                REVLO FLEET SOLUTIONS™
                PUBLIC PAGE JAVASCRIPT
=========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    /*=========================================================
                        FAQ ACCORDION
    =========================================================*/

    const faqItems =
        document.querySelectorAll(".fleet-faq-item");

    faqItems.forEach((item) => {

        const button =
            item.querySelector(".fleet-faq-question");

        if (!button) {
            return;
        }

        const icon = button.querySelector("i");

        /* Initial accessibility state */
        button.setAttribute(
            "aria-expanded",
            item.classList.contains("active")
                ? "true"
                : "false"
        );


        /*=====================================================
                    FAQ CLICK HANDLER
        =====================================================*/

        button.addEventListener("click", () => {

            const wasActive =
                item.classList.contains("active");


            /*
             * Close every FAQ item first.
             */
            faqItems.forEach((faq) => {

                faq.classList.remove("active");

                const faqButton =
                    faq.querySelector(".fleet-faq-question");

                const faqIcon =
                    faqButton?.querySelector("i");


                if (faqButton) {

                    faqButton.setAttribute(
                        "aria-expanded",
                        "false"
                    );

                }


                if (faqIcon) {

                    faqIcon.classList.remove("fa-minus");

                    faqIcon.classList.add("fa-plus");

                }

            });


            /*
             * If the clicked item was previously closed,
             * open it.
             *
             * If it was already open, leave it closed.
             */
            if (!wasActive) {

                item.classList.add("active");

                button.setAttribute(
                    "aria-expanded",
                    "true"
                );


                if (icon) {

                    icon.classList.remove("fa-plus");

                    icon.classList.add("fa-minus");

                }

            }

        });

    });


    /*=========================================================
                    SMOOTH ANCHOR SCROLL
    =========================================================*/

    document.querySelectorAll('a[href^="#"]').forEach((link) => {

        link.addEventListener("click", (event) => {

            const targetId =
                link.getAttribute("href");


            if (!targetId || targetId === "#") {
                return;
            }


            const target =
                document.querySelector(targetId);


            if (!target) {
                return;
            }


            event.preventDefault();


            target.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

        });

    });


    /*=========================================================
                    EARLY ACCESS FORM
       UI-ONLY FOR NOW — NO DATABASE/API CALL
    =========================================================*/

    const form =
        document.querySelector(".fleet-notify-form");

    const emailInput =
        document.querySelector("#fleet-email");

    const message =
        document.querySelector(".fleet-form-message");


    if (form && emailInput && message) {

        form.addEventListener("submit", (event) => {

            event.preventDefault();

            const email =
                emailInput.value.trim();


            /*---------------------------------------------
                Empty email
            ---------------------------------------------*/

            if (!email) {

                message.textContent =
                    "Please enter your email address.";

                return;

            }


            /*---------------------------------------------
                Invalid email
            ---------------------------------------------*/

            if (!emailInput.checkValidity()) {

                message.textContent =
                    "Please enter a valid email address.";

                return;

            }


            /*---------------------------------------------
                COMING SOON — UI ONLY

                No database/API submission is performed
                at this stage.

                Later this section can be replaced with
                the real Revlo early-access endpoint.
            ---------------------------------------------*/

            message.textContent =
                "You're on the list. We'll notify you when Fleet Solutions is ready.";

            emailInput.value = "";

        });

    }

});