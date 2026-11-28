/*=========================================================
                REVLO PRO™ — MOBILITY SOLUTION
                PUBLIC PAGE JAVASCRIPT
=========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    /*=========================================================
                        FAQ ACCORDION
    =========================================================*/

    const faqItems =
        document.querySelectorAll(".mobility-faq-item");

    faqItems.forEach((item) => {

        const button =
            item.querySelector(".mobility-faq-question");

        if (!button) {
            return;
        }

        const icon = button.querySelector("i");

        /*
         * Set the initial accessibility state.
         */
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
                    faq.querySelector(".mobility-faq-question");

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
             * If it was already open, it remains closed.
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


            /*
             * Ignore empty anchors.
             */
            if (!targetId || targetId === "#") {
                return;
            }


            const target =
                document.querySelector(targetId);


            /*
             * If the target does not exist,
             * allow the browser's normal behaviour.
             */
            if (!target) {
                return;
            }


            event.preventDefault();


            /*
             * Smoothly move to the requested section.
             */
            target.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

        });

    });

});