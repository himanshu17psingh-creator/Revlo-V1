
// Revlo Dashboard Scripts — modified for the beautification


(() => {

  /*  SIDEBAR TOGGLE  */
  
  const sidebar = document.getElementById("sidebar");
  const menuBtn = document.getElementById("menuBtn");

  menuBtn?.addEventListener("click", () => {
    sidebar?.classList.toggle("show");
  });

  /*  PROMO CAROUSEL  */

  const promoTrack = document.getElementById("promoTrack");
  const slides = document.querySelectorAll(".promo-slide");
  const nextBtn = document.getElementById("promoNext");
  const prevBtn = document.getElementById("promoPrev");

  let currentSlide = 0;

  function updatePromoCarousel() {
    if (!promoTrack || slides.length === 0) return;
    promoTrack.style.transform = `translateX(-${currentSlide * 100}%)`;
  }

  nextBtn?.addEventListener("click", () => {
    currentSlide = (currentSlide + 1) % slides.length;
    updatePromoCarousel();
  });

  prevBtn?.addEventListener("click", () => {
    currentSlide = (currentSlide - 1 + slides.length) % slides.length;
    updatePromoCarousel();
  });

  if (promoTrack && slides.length > 0) {
    setInterval(() => {
      currentSlide = (currentSlide + 1) % slides.length;
      updatePromoCarousel();
    }, 5000);
  }

  /*  FADE-IN ANIMATION  */

  window.addEventListener("load", () => {
    document
      .querySelectorAll(".service-card, .vehicle-card, .card, .btn")
      .forEach((el, i) => {
        el.style.opacity = 0;
        el.style.transform = "translateY(15px)";
        setTimeout(() => {
          el.style.transition = "all 0.6s ease";
          el.style.opacity = 1;
          el.style.transform = "translateY(0)";
        }, 200 + i * 100);
      });
  });

  /*  UPLOAD BUTTON FEEDBACK  */

  const uploadBtn = document.querySelector(".btn-upload");

  uploadBtn?.addEventListener("click", () => {
    uploadBtn.textContent = "Updated!";
    uploadBtn.style.background = "#bbf7d0";
    setTimeout(() => {
      uploadBtn.textContent = "Update Photo";
      uploadBtn.style.background = "#e0f2fe";
    }, 2000);
  });

//   /*  POST PAYMENT CONFIRM */
//   window.skipConfirm = function () {
//     window.location.href = "dashboard.php";
//   };

// })();
  /*  POST PAYMENT CONFIRM */
  window.skipConfirm = function () {
    window.location.href = "dashboard.php";
  };

  const confirmBtn = document.getElementById("confirmRefuelBtn");
  const quantityInput = document.getElementById("correctedFuelQuantity");

  confirmBtn?.addEventListener("click", () => {
    if (!quantityInput || quantityInput.value.trim() === "") {
      alert("Please check the fuel quantity.");
      return;
    }

    confirmBtn.disabled = true;
    confirmBtn.textContent = "Continuing...";

    window.location.href = "dashboard.php";
  });

})();
