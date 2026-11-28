/*=========================================================
                REVLO — OWN YOUR VEHICLE SMARTER
                PUBLIC PAGE JAVASCRIPT
=========================================================*/

document.addEventListener("DOMContentLoaded", () => {


    /*=========================================================
                        FAQ ACCORDION
    =========================================================*/

    const faqItems =
        document.querySelectorAll(".oyv-faq-item");


    faqItems.forEach((item) => {

        const button =
            item.querySelector(".oyv-faq-question");


        /*
         * Safety check.
         * If an FAQ item does not contain its button,
         * simply skip that item.
         */
        if (!button) {
            return;
        }


        const icon =
            button.querySelector("i");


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
             *
             * This keeps the accordion behaviour clean:
             * only one question can remain open at a time.
             */
            faqItems.forEach((faq) => {

                faq.classList.remove("active");


                const faqButton =
                    faq.querySelector(".oyv-faq-question");


                const faqIcon =
                    faqButton?.querySelector("i");


                /*
                 * Update accessibility state.
                 */
                if (faqButton) {

                    faqButton.setAttribute(
                        "aria-expanded",
                        "false"
                    );

                }


                /*
                 * Reset icon to PLUS.
                 */
                if (faqIcon) {

                    faqIcon.classList.remove(
                        "fa-minus"
                    );

                    faqIcon.classList.add(
                        "fa-plus"
                    );

                }

            });


            /*
             * If the clicked FAQ was previously closed,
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


                /*
                 * Change PLUS → MINUS.
                 */
                if (icon) {

                    icon.classList.remove(
                        "fa-plus"
                    );

                    icon.classList.add(
                        "fa-minus"
                    );

                }

            }

        });

    });



    /*=========================================================
                    SMOOTH ANCHOR SCROLL
    =========================================================*/

    /*
     * Handles links such as:
     *
     * #oyv-method
     * #oyv-faq
     * #top
     *
     * without interfering with normal external links.
     */

    document
        .querySelectorAll('a[href^="#"]')
        .forEach((link) => {


            link.addEventListener(
                "click",
                (event) => {


                    const targetId =
                        link.getAttribute("href");


                    /*
                     * Ignore empty anchors.
                     */
                    if (
                        !targetId ||
                        targetId === "#"
                    ) {

                        return;

                    }


                    /*
                     * Find the requested section.
                     */
                    const target =
                        document.querySelector(
                            targetId
                        );


                    /*
                     * If the target does not exist,
                     * don't interfere with the browser.
                     */
                    if (!target) {

                        return;

                    }


                    /*
                     * Prevent the default jump.
                     */
                    event.preventDefault();


                    /*
                     * Smoothly scroll to the section.
                     */
                    target.scrollIntoView({
                        behavior: "smooth",
                        block: "start"
                    });

                }
            );

        });

});