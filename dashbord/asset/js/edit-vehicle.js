// ═══════════════════════════════════════════════════════════
// REVLO — edit-vehicle.js  (PRODUCTION v2)
// v: 2026-06-23-edit-vehicle-v2
//
// CHANGE FROM v1:
// Added insurance type/PAYD, road tax type, and EMI/financing
// UI logic — ported from add-vehicle.js. Unlike add-vehicle.js,
// applyInsuranceTypeUI() and applyFinancingUI() both run once on
// page load (same reasoning as applyFuelTypeUI() below) so a
// pre-filled PAYD or financed vehicle shows its extra fields
// immediately, not only after the user touches a dropdown.
//
// applyRoadTaxTypeDefault() deliberately does NOT run on load —
// same as add-vehicle.js — since the saved road_tax_type should
// stand as-is until the user actively changes Vehicle Type.
// ═══════════════════════════════════════════════════════════
console.log("edit-vehicle.js loaded — REVLO-EDIT-VEHICLE-VERSION: 2026-06-23-edit-vehicle-v3");

// Redirect to this same page for the newly active vehicle,
// so the form always reflects the vehicle shown in the sidebar pill.
document.addEventListener("revlo:vehicleSwitched", (e) => {
  const newId = e.detail.id;
  if (!newId) return;
  window.location.href = `edit-vehicle.php?vehicle_id=${encodeURIComponent(newId)}`;
});

document.addEventListener("DOMContentLoaded", () => {

  const form                = document.getElementById("editVehicleForm");
  const fuelTypeSelect      = document.getElementById("fuelTypeId");
  const electricIdHolder    = document.getElementById("electricFuelTypeId");
  const tankLabel           = document.getElementById("tankLabel");
  const mileageLabel        = document.getElementById("mileageLabel");
  const tankCapacityInput   = document.getElementById("tankCapacityInput");
  const companyMileageInput = document.getElementById("companyMileageInput");
  const chargeRateGroup     = document.getElementById("chargeRateGroup");
  const chargeModeGroup     = document.getElementById("chargeModeGroup");
  const fuelSectionTitle    = document.getElementById("fuelSectionTitle");
  const fuelSectionSub      = document.getElementById("fuelSectionSub");
  const regInput            = document.querySelector('[name="registration_number"]');

  // Vehicle Type / Road Tax Type elements
  const vehicleTypeSelect  = document.getElementById("vehicleTypeId");
  const roadTaxTypeSelect  = document.getElementById("roadTaxTypeId");

  // Insurance type elements
  const insuranceTypeSelect = document.getElementById("insuranceTypeId");
  const insuranceCostLabel  = document.getElementById("insuranceCostLabel");
  const paydStartDateGroup  = document.getElementById("paydStartDateGroup");
  const paydKmSlabGroup     = document.getElementById("paydKmSlabGroup");
  const paydRateGroup       = document.getElementById("paydRateGroup");
  const paydKmSlabSelect    = document.getElementById("paydKmSlabSelect");
  const paydKmSlabCustom    = document.getElementById("paydKmSlabCustomInput");
  const paydKmSlabHidden    = document.getElementById("paydKmSlabHidden");

  

    // EMI / Financing elements


  const isFinancedCheckbox = document.getElementById("isFinancedCheckbox");
  const downPaymentInput     = document.getElementById("downPaymentInput");
  const loanPrincipalInput   = document.getElementById("loanPrincipalInput");
  const loanTenureInput      = document.getElementById("loanTenureInput");
  const interestPreviewText  = document.getElementById("interestPreviewText");
  const interestPreviewValue = document.getElementById("interestPreviewValue");

  if (!form) return;

  const ELECTRIC_FUEL_TYPE_ID = electricIdHolder ? electricIdHolder.value : "";

  // Road Tax Type auto-default flag — starts false, same as
  // add-vehicle.js. The saved road_tax_type is left untouched
  // on load; this only kicks in if the user actively changes
  // Vehicle Type afterward, same behavior as the add flow.

  let roadTaxTypeManuallySet = false;

  /* ───────────────────────────────────────────────────────
     EV vs FUEL FIELD SWAP — identical to add-vehicle.js
     Runs on change AND on page load (so pre-filled EV
     vehicles show their fields immediately without the
     user having to touch the dropdown).
  ─────────────────────────────────────────────────────── */
  function applyFuelTypeUI() {
    const isElectric =
      ELECTRIC_FUEL_TYPE_ID !== "" &&
      fuelTypeSelect.value === ELECTRIC_FUEL_TYPE_ID;

    if (isElectric) {
      tankLabel.textContent          = "Battery Capacity (kWh)";
      mileageLabel.textContent       = "Claimed Range (km/kWh)";
      tankCapacityInput.placeholder  = "e.g. 2.5";
      companyMileageInput.placeholder = "e.g. 60";
      fuelSectionTitle.textContent   = "Battery & Range";
      fuelSectionSub.textContent     =
        "Unlocks charge-cost tracking and \"vs. claimed range\" insight on your dashboard";
      chargeRateGroup.hidden = false;
      chargeModeGroup.hidden = false;
    } else {
      tankLabel.textContent          = "Tank Capacity (Litres)";
      mileageLabel.textContent       = "Manufacturer Claimed Mileage (km/l)";
      tankCapacityInput.placeholder  = "e.g. 8.5";
      companyMileageInput.placeholder = "e.g. 50";
      fuelSectionTitle.textContent   = "Fuel & Mileage";
      fuelSectionSub.textContent     =
        "Unlocks tank-range tracking and \"vs. claimed mileage\" insight on your dashboard";
      chargeRateGroup.hidden = true;
      chargeModeGroup.hidden = true;
    }
  }

  if (fuelTypeSelect) {
    fuelTypeSelect.addEventListener("change", applyFuelTypeUI);

    /* ↓ CRITICAL for edit page: 
    run immediately so a pre-filled
       electric vehicle shows its charge fields on first load,
       not only after the user touches the dropdown. */

    applyFuelTypeUI();
  }

  /* ───────────────────────────────────────────────────────
     ROAD TAX TYPE — auto-default from Vehicle Type category
     Same logic as add-vehicle.js. Deliberately NOT called on
     page load — the saved road_tax_type is authoritative until
     the user actively changes Vehicle Type themselves.
  ─────────────────────────────────────────────────────── */


  function applyRoadTaxTypeDefault() {
    if (!vehicleTypeSelect || !roadTaxTypeSelect) return;
    if (roadTaxTypeManuallySet) return; // never override a deliberate user choice important 

    const selectedOption = vehicleTypeSelect.options[vehicleTypeSelect.selectedIndex];
    const category = selectedOption ? selectedOption.dataset.category : null;

    if (category === "commercial") {
      roadTaxTypeSelect.value = "annual";
    } else if (category === "personal") {
      roadTaxTypeSelect.value = "one_time";
    }
  }

  if (vehicleTypeSelect) {
    vehicleTypeSelect.addEventListener("change", applyRoadTaxTypeDefault);
  }

  if (roadTaxTypeSelect) {
    roadTaxTypeSelect.addEventListener("change", () => {
      roadTaxTypeManuallySet = true;
    });
  }

  /* ───────────────────────────────────────────────────────
     INSURANCE TYPE UI
     Same as add-vehicle.js, but ALSO runs once on page load
     (see the call right after this block) so a vehicle saved
     as PAYD shows its three extra fields immediately.
  ─────────────────────────────────────────────────────── */

  function applyInsuranceTypeUI() {
    const isPayd = insuranceTypeSelect && insuranceTypeSelect.value === "payd";

    if (paydStartDateGroup) paydStartDateGroup.hidden = !isPayd;
    if (paydKmSlabGroup)    paydKmSlabGroup.hidden    = !isPayd;
    if (paydRateGroup)      paydRateGroup.hidden      = !isPayd;

    if (insuranceCostLabel) {
      insuranceCostLabel.textContent = isPayd
        ? "Base Premium (₹/year)"
        : "Insurance Cost (₹/year)";
    }
  }

  if (insuranceTypeSelect) {
    insuranceTypeSelect.addEventListener("change", applyInsuranceTypeUI);

    /* ↓ CRITICAL for edit page: run immediately so a pre-filled
       PAYD vehicle shows its fields on first load. */

    applyInsuranceTypeUI();
  }

  /* ───────────────────────────────────────────────────────
     PAYD KM SLAB — dropdown + custom input sync
     Identical logic to add-vehicle.js. On page load, the
     select/custom-input/hidden-field values are already
     correctly set server-side (see edit-vehicle.php's
     $paydKmSlabIsCustom logic), so no extra sync call is
     needed here beyond wiring the listeners for subsequent
     user interaction.
  ─────────────────────────────────────────────────────── */

  function syncPaydKmSlabFromSelect() {
    if (!paydKmSlabSelect || !paydKmSlabHidden) return;

    if (paydKmSlabSelect.value === "custom") {
      if (paydKmSlabCustom) {
        paydKmSlabCustom.hidden = false;

        // Custom input starts blank so the user isn't left with
        // a stale preset value silently carried over as "custom".

        paydKmSlabCustom.value = "";
        paydKmSlabHidden.value = "";
        paydKmSlabCustom.focus();
      }
    } else {
      if (paydKmSlabCustom) {
        paydKmSlabCustom.hidden = true;
        paydKmSlabCustom.value = "";
      }
      paydKmSlabHidden.value = paydKmSlabSelect.value;
    }
  }

  if (paydKmSlabSelect) {
    paydKmSlabSelect.addEventListener("change", syncPaydKmSlabFromSelect);
  }

  if (paydKmSlabCustom) {
    paydKmSlabCustom.addEventListener("input", () => {
      if (paydKmSlabHidden) {
        paydKmSlabHidden.value = paydKmSlabCustom.value;
      }
    });
  }

  /* ───────────────────────────────────────────────────────
     FINANCING / EMI UI
     Same as add-vehicle.js, but ALSO runs once on page load
     so a vehicle saved with is_financed = 1 shows its EMI
     fields immediately.
  ─────────────────────────────────────────────────────── */



    /* ───────────────────────────────────────────────────────
     FINANCING / EMI UI
     Same as add-vehicle.js — toggles by .financing-only class
     so the 5 loan-detail fields ride along with the original
     2 without needing individual refs. ALSO runs once on page
     load (unlike add-vehicle.js) so a vehicle saved with
     is_financed = 1 shows every financing field, pre-filled,
     immediately on first render.
  ─────────────────────────────────────────────────────── */
  function applyFinancingUI() {
    const isFinanced = isFinancedCheckbox && isFinancedCheckbox.checked;

    document.querySelectorAll(".financing-only").forEach(group => {
      group.hidden = !isFinanced;
    });

    updateInterestPreview();
  }

  /* ───────────────────────────────────────────────────────
     INTEREST PREVIEW (informational only, not submitted)
     Identical formula and behavior to add-vehicle.js. On this
     page it also runs once on load via applyFinancingUI() above,
     so a pre-filled financed vehicle shows its interest total
     immediately instead of only after the user retypes a value.
  ─────────────────────────────────────────────────────── */
  function updateInterestPreview() {
    if (!interestPreviewText || !interestPreviewValue) return;
    if (!isFinancedCheckbox || !isFinancedCheckbox.checked) {
      interestPreviewText.hidden = true;
      return;
    }

    const emi       = parseFloat(document.getElementById("emiAmountInput")?.value);
    const principal = parseFloat(loanPrincipalInput?.value);
    const tenure     = parseInt(loanTenureInput?.value, 10);

    if (!emi || !principal || !tenure || emi <= 0 || principal <= 0 || tenure <= 0) {
      interestPreviewText.hidden = true;
      return;
    }

    const totalPayable = emi * tenure;
    const totalInterest = totalPayable - principal;

    if (totalInterest <= 0) {
      interestPreviewText.hidden = true;
      return;
    }

    interestPreviewValue.textContent =
      `Over ${tenure} months you'll pay ≈ ₹${totalInterest.toLocaleString("en-IN", { maximumFractionDigits: 0 })} in interest (total payable ≈ ₹${totalPayable.toLocaleString("en-IN", { maximumFractionDigits: 0 })}).`;
    interestPreviewText.hidden = false;
  }

  if (isFinancedCheckbox) {
    isFinancedCheckbox.addEventListener("change", applyFinancingUI);
    /* ↓ CRITICAL for edit page: run immediately so a pre-checked
       (financed) vehicle shows all its financing fields, and the
       interest preview, on first load. */
    applyFinancingUI();
  }

  [document.getElementById("emiAmountInput"), loanPrincipalInput, loanTenureInput].forEach(input => {
    if (input) input.addEventListener("input", updateInterestPreview);
  });

  

  // for the end 

  // if (isFinancedCheckbox) {
  //   isFinancedCheckbox.addEventListener("change", applyFinancingUI);
  //   /* ↓ CRITICAL for edit page: run immediately so a pre-checked
  //      (financed) vehicle shows its EMI fields on first load. */
  //   applyFinancingUI();
  // }

  /* ───────────────────────────────────────────────────────
     REGISTRATION NUMBER AUTO-UPPERCASE (identical to add-vehicle.js)
  ─────────────────────────────────────────────────────── */


  if (regInput) {
    regInput.addEventListener("input", () => {
      const pos = regInput.selectionStart;
      regInput.value = regInput.value.toUpperCase();
      regInput.setSelectionRange(pos, pos);
    });
  }

  /* ───────────────────────────────────────────────────────
     USAGE MODE
     Same labels/options per mode as add-vehicle.js, plus the
     edit-only parts:
       - runs once on page load, so a driver / rented-out / contract
         vehicle opens with its saved details already showing
       - the saved Pay Type is re-applied AFTER the options are built
         (they are created by JS, so the server cannot pre-select it)
       - does NOT auto-pick a mode from Vehicle Type — the saved mode
         stands until the owner changes it
       - leaving the saved mode clears the details (so the previous
         driver's name never carries over to a new renter), and going
         back to the saved mode restores them
  ─────────────────────────────────────────────────────── */
  const usageSection    = document.getElementById("usageSection");
  const usageRadios     = document.querySelectorAll('input[name="usage_mode"]');
  const usageDetails    = document.getElementById("usageDetails");
  const usagePayBasis   = document.getElementById("usagePayBasis");
  const usageChangeNote = document.getElementById("usageChangeNote");
  const usageChangeText = document.getElementById("usageChangeNoteText");

  const USAGE_SAVED_MODE  = usageDetails ? (usageDetails.dataset.savedMode || "self") : "self";
  const USAGE_SAVED_BASIS = usagePayBasis ? (usagePayBasis.dataset.saved || "") : "";

  const USAGE_UI = {
    driver: {
      party: "Driver Name", phone: "Driver Phone", basisLabel: "Pay Type", amount: "Pay Amount (₹)",
      basis: [["salary_monthly", "Monthly salary"], ["per_day", "Per day"], ["per_trip", "Per trip"], ["commission", "Commission (%)"]],
      rent: false, end: false
    },
    rented_out: {
      party: "Renter Name", phone: "Renter Phone", basisLabel: "Rent Period", amount: "Rent Amount (₹)",
      basis: [["monthly", "Monthly"], ["weekly", "Weekly"], ["daily", "Daily"]],
      rent: true, end: true, endLabel: "Rent Ends On"
    },
    contract: {
      party: "Company Name", phone: "Contact Phone", basisLabel: "Contract Type", amount: "Contract Amount (₹)",
      basis: [["monthly_fixed", "Fixed monthly"], ["per_km", "Per km"]],
      rent: false, end: true, endLabel: "Contract Ends On"
    }
  };

  // The detail inputs, and a snapshot of what the server pre-filled
  const usageFields = usageDetails
    ? Array.from(usageDetails.querySelectorAll("input[name], select[name]")).filter(el => el.name !== "pay_basis")
    : [];
  const usageSnapshot = usageFields.map(el => el.value);
  let usagePrevMode = USAGE_SAVED_MODE;

  function currentUsageMode() {
    const checked = document.querySelector('input[name="usage_mode"]:checked');
    return checked ? checked.value : "";
  }

  function applyUsageModeUI() {
    const mode = currentUsageMode();
    const ui = USAGE_UI[mode];

    if (usageDetails) usageDetails.hidden = !ui;

    // Note: only when an existing arrangement is being replaced
    if (usageChangeNote && usageChangeText) {
      const replacing = USAGE_SAVED_MODE !== "self" && mode !== "" && mode !== USAGE_SAVED_MODE;
      usageChangeNote.hidden = !replacing;
      if (replacing) {
        usageChangeText.textContent = (mode === "self")
          ? "Your current arrangement will be marked as ended today and kept in the history."
          : "Your current arrangement will be marked as ended on the start date below (today if left blank) and kept in the history. The details below start a new one.";
      }
    }

    if (!ui) return;

    document.getElementById("usagePartyLabel").textContent  = ui.party;
    document.getElementById("usagePhoneLabel").textContent  = ui.phone;
    document.getElementById("usageBasisLabel").textContent  = ui.basisLabel;
    document.getElementById("usageAmountLabel").textContent = ui.amount;

    usagePayBasis.innerHTML = "";
    ui.basis.forEach(([value, label]) => {
      const opt = document.createElement("option");
      opt.value = value;
      opt.textContent = label;
      usagePayBasis.appendChild(opt);
    });

    // Re-apply the saved Pay Type — only for the saved mode, and only if
    // that option exists (assigning a missing value would blank the select).
    if (mode === USAGE_SAVED_MODE && USAGE_SAVED_BASIS &&
        Array.from(usagePayBasis.options).some(o => o.value === USAGE_SAVED_BASIS)) {
      usagePayBasis.value = USAGE_SAVED_BASIS;
    }

    usageDetails.querySelectorAll(".usage-rent-only").forEach(el => { el.hidden = !ui.rent; });
    usageDetails.querySelectorAll(".usage-end-only").forEach(el => { el.hidden = !ui.end; });
    if (ui.endLabel) document.getElementById("usageEndLabel").textContent = ui.endLabel;
  }

  usageRadios.forEach(r => r.addEventListener("change", () => {
    const mode = currentUsageMode();

    if (mode === USAGE_SAVED_MODE) {
      // Back to the saved arrangement: restore exactly what was saved
      usageFields.forEach((el, i) => { el.value = usageSnapshot[i]; });
    } else if (usagePrevMode === USAGE_SAVED_MODE) {
      // Leaving the saved arrangement: start the new one blank
      usageFields.forEach(el => { el.value = ""; });
    }
    // (changing between two non-saved modes keeps whatever was typed)

    usagePrevMode = mode;
    applyUsageModeUI();
  }));

  /* ↓ CRITICAL for edit page: run immediately so the saved mode's
     fields, labels and Pay Type show on first load. */
  applyUsageModeUI();

  /* ───────────────────────────────────────────────────────
     SUBMIT
  ─────────────────────────────────────────────────────── */
  
  form.addEventListener("submit", function (e) {
    e.preventDefault();

    /* Required field check — same as add-vehicle.js */
    const requiredFields = form.querySelectorAll("[data-required], select[required]");
    for (const field of requiredFields) {
      if (!field.value || !field.value.trim()) {
        field.focus();
        alert("Please fill all required fields (marked with *)");
        return;
      }
    }

    /* Usage mode must be chosen (a radio is always pre-selected on the
       edit page, so this only guards against a broken page state) */
    if (!currentUsageMode()) {
      if (usageSection) usageSection.scrollIntoView({ behavior: "smooth", block: "center" });
      alert("Please choose how this vehicle is used.");
      return;
    }

    // PAYD guard — identical to add-vehicle.js
    if (insuranceTypeSelect && insuranceTypeSelect.value === "payd" &&
        paydKmSlabSelect && paydKmSlabSelect.value === "custom" &&
        paydKmSlabHidden && paydKmSlabHidden.value.trim() === "") {
      paydKmSlabCustom.focus();
      alert("Please enter a custom km slab value, or pick one of the presets.");
      return;
    }

    const submitBtn = form.querySelector(".primary-btn");
    const originalBtnHTML = submitBtn ? submitBtn.innerHTML : null;
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="btn-text">Saving…</span>';
    }

    const formData = new FormData(form);

    fetch("api/update-vehicle.php", {
      method: "POST",
      body: formData
    })
      .then(async (res) => {
        const text = await res.text();
        if (!text) throw new Error("Empty response from server");
        try {
          return JSON.parse(text);
        } catch (parseErr) {
          console.error("Non-JSON response:", text);
          throw new Error("Unexpected server response");
        }
      })
      .then((res) => {
        if (!res.success) {
          alert(res.message || "Failed to update vehicle");
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHTML;
          }
          return;
        }
        /* Go back to Vehicle Log so the user sees the updated
           details immediately rather than landing on the dashboard. */
        window.location.href = "vehicle-log.php";
      })
      .catch((err) => {
        console.error("EDIT VEHICLE ERROR:", err);
        alert("Something went wrong. Please try again.");
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHTML;
        }
      });
  });

  /* ───────────────────────────────────────────────────────
     ENTRANCE ANIMATION (identical to add-vehicle.js)
  ─────────────────────────────────────────────────────── */
  const groups = document.querySelectorAll(".form-group");
  groups.forEach((g, i) => {
    g.style.opacity    = "0";
    g.style.transform  = "translateY(14px)";
    g.style.transition = "opacity .38s ease, transform .38s ease";
    g.style.transitionDelay = `${i * 35}ms`;
  });
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      groups.forEach((g) => {
        g.style.opacity   = "1";
        g.style.transform = "translateY(0)";
      });
    });
  });

});