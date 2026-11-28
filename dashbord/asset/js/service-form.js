// service-form.js
// Used on the standalone service-form.php page (Care™).
//
// Structure:
//   1. Original form logic — UNCHANGED (review summary, next-service
//      calculator, fetch submission to api/save-service.php).
//   2. NEW — Service Source & Service Type card interactivity, for the
//      premium rebuild. Fully separate, namespaced, and defensive
//      (every lookup is null-checked) so it can never break section 1
//      even if a future markup change removes one of these elements.

(() => {
  const form = document.getElementById('serviceForm');
  if (!form) return;

  const serviceDate = document.getElementById('serviceDate');
  // const nextHint = document.getElementById('nextServiceHint');
  const reviewBtn = document.getElementById('reviewBtn');
  const reviewBox = document.getElementById('reviewBox');

  // Auto suggest next service (6 months)

  

  // Review summary

  reviewBtn.addEventListener('click', () => {
    reviewBox.hidden = false;

    reviewBox.querySelector('[data-review="service"]').textContent =
      form.service_type.value || '-';

    reviewBox.querySelector('[data-review="date"]').textContent =
      form.service_date.value || '-';

    reviewBox.querySelector('[data-review="odometer"]').textContent =
      form.odometer_km.value || '-';

    reviewBox.querySelector('[data-review="cost"]').textContent =
      form.service_cost.value || '0';

    reviewBox.querySelector('[data-review="workshop"]').textContent =
      form.workshop.value || '-';

    reviewBox.scrollIntoView({ behavior: 'smooth' });
  });

})();

// for the next service logic part 
/*==========================================
        NEXT SERVICE CALCULATOR
==========================================*/

const odometerInput = document.getElementById("odometer");
const intervalSelect = document.getElementById("serviceInterval");

const customGroup = document.getElementById("customIntervalGroup");
const customInput = document.getElementById("customInterval");

const hiddenNextKm = document.getElementById("nextServiceKm");
const preview = document.getElementById("nextServicePreview");

function updateNextServiceKm() {

    const currentKm = parseInt(odometerInput.value);

    if (isNaN(currentKm)) {

        hiddenNextKm.value = "";
        preview.textContent = "";

        return;
    }

    let interval = intervalSelect.value;

    if (interval === "custom") {

        customGroup.style.display = "block";

        interval = parseInt(customInput.value);

    } else {

        customGroup.style.display = "none";

        interval = parseInt(interval);
    }

    if (isNaN(interval)) {

        hiddenNextKm.value = "";
        preview.textContent = "";

        return;
    }

    const nextKm = currentKm + interval;

    hiddenNextKm.value = nextKm;

    preview.innerHTML =
        `<strong>Next Service At:</strong> ${nextKm.toLocaleString()} km`;

}

odometerInput.addEventListener("input", updateNextServiceKm);

intervalSelect.addEventListener("change", updateNextServiceKm);

customInput.addEventListener("input", updateNextServiceKm);

// Js submission via fetching

document.getElementById("serviceForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const form = e.target;
  const formData = new FormData(form);

  const res = await fetch(
    `${window.BASE_URL}/dashbord/asset/api/save-service.php`,
    {
        method: "POST",
        body: formData
    }
);

  

  const data = await res.json();

  if (data.success) {
    alert("Service saved successfully");
    form.reset();
  } else {
    alert(data.message || "Failed to save service");
  }
});

/* ═══════════════════════════════════════════════════════════════
   PREMIUM ADDITIONS — Service Source & Service Type card pickers
   Added for the Care™ redesign (self / partner / Revlo Care source
   model). Does not touch anything above — only reads/writes the new
   hidden inputs (#serviceSource, #partnerId, #revloWaitlist) and the
   existing #serviceType select via its normal .value + change event,
   so the review-summary and submit logic above needs no changes.
   ═══════════════════════════════════════════════════════════════ */
(() => {
  const sourceGrid    = document.getElementById('sourceGrid');
  const partnerNote   = document.getElementById('partnerNote');
  const revloNote     = document.getElementById('revloNote');
  const sourceInput   = document.getElementById('serviceSource');
  const workshopLabel = document.getElementById('workshopLabel');
  const waitlistBox   = document.getElementById('waitlistCheck');
  const waitlistInput = document.getElementById('revloWaitlist');
  const reviewSeal    = document.getElementById('reviewSeal');

  function setSource(value, cardEl) {
    if (sourceInput) sourceInput.value = value;

    if (sourceGrid) {
      sourceGrid.querySelectorAll('.source-card').forEach((card) => {
        const active = card === cardEl;
        card.classList.toggle('is-active', active);
        card.setAttribute('aria-checked', active ? 'true' : 'false');
      });
    }

    if (partnerNote) partnerNote.hidden = value !== 'partner';
    if (revloNote) revloNote.hidden = value !== 'revlo';

    if (workshopLabel) {
      workshopLabel.textContent =
        value === 'partner' ? 'Workshop (Partner)' :
        value === 'revlo'   ? 'Workshop (Revlo Care — manual for now)' :
        'Workshop';
    }

    if (reviewSeal) reviewSeal.hidden = value === 'self';
  }

  if (sourceGrid) {
    sourceGrid.addEventListener('click', (e) => {
      const card = e.target.closest('.source-card');
      if (!card) return;
      setSource(card.getAttribute('data-source'), card);
    });
  }

  if (waitlistBox && waitlistInput) {
    waitlistBox.addEventListener('change', () => {
      waitlistInput.value = waitlistBox.checked ? '1' : '0';
    });
  }

  // Icon-card picker writes into the original #serviceType select and
  // fires a native change event — the review-summary logic above reads
  // form.service_type.value, so it keeps working without modification.
  const typeGrid = document.getElementById('typeGrid');
  const typeSelect = document.getElementById('serviceType');

  if (typeGrid && typeSelect) {
    typeGrid.addEventListener('click', (e) => {
      const card = e.target.closest('.type-card');
      if (!card) return;

      typeSelect.value = card.getAttribute('data-type');
      typeSelect.dispatchEvent(new Event('change', { bubbles: true }));

      typeGrid.querySelectorAll('.type-card').forEach((c) => {
        const active = c === card;
        c.classList.toggle('is-active', active);
        c.setAttribute('aria-checked', active ? 'true' : 'false');
      });
    });
  }
})();