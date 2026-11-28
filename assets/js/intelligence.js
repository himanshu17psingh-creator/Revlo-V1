/*==========================================================
                REVLO INTELLIGENCE™
==========================================================*/

document.addEventListener("DOMContentLoaded", () => {

    /*======================================================
                        FAQ ACCORDION
    ======================================================*/

    const faqItems = document.querySelectorAll(".intel-faq-item");

    faqItems.forEach(item => {

        const button = item.querySelector(".intel-faq-question");
        const answer = item.querySelector(".intel-faq-answer");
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

                const ans = faq.querySelector(".intel-faq-answer");
                const icn = faq.querySelector(".intel-faq-question i");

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
                FUTURE AI MODULES

AI Typing Animation
Animated Score Rings
Prediction Engine
Live AI Dashboard
Recommendation Engine
Timeline Animation
AI Chat
Neural Background Effects

==========================================================*/