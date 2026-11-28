// ═══════════════════════════════════════════════════════════

// rest of the "Service & Identity" section.
// ═══════════════════════════════════════════════════════════
console.log("add-vehicle.js loaded — REVLO-ADD-VEHICLE-VERSION: 2026-06-21-add-vehicle-v4");

document.addEventListener("DOMContentLoaded", () => {

  const form               = document.getElementById("addVehicleForm");
  const fuelTypeSelect      = document.getElementById("fuelTypeId");
  // for the road tax 
  const vehicleTypeSelect  = document.getElementById("vehicleTypeId");
  const roadTaxTypeSelect  = document.getElementById("roadTaxTypeId");
  const electricIdHolder    = document.getElementById("electricFuelTypeId");
  const tankLabel           = document.getElementById("tankLabel");
  const mileageLabel        = document.getElementById("mileageLabel");
  const tankCapacityInput   = document.getElementById("tankCapacityInput");
  const tankCapacityHint    = document.getElementById("tankCapacityHint");
  const companyMileageInput = document.getElementById("companyMileageInput");
  const chargeRateGroup     = document.getElementById("chargeRateGroup");
  const chargeModeGroup     = document.getElementById("chargeModeGroup");
  const fuelSectionTitle    = document.getElementById("fuelSectionTitle");
  const fuelSectionSub      = document.getElementById("fuelSectionSub");
  const regInput            = document.querySelector('[name="registration_number"]');
  // Insurance type elements
  const insuranceTypeSelect = document.getElementById("insuranceTypeId");
  const insuranceCostLabel  = document.getElementById("insuranceCostLabel");
  // EMI / Financing elements
const isFinancedCheckbox = document.getElementById("isFinancedCheckbox");
const emiAmountGroup     = document.getElementById("emiAmountGroup");
const emiMonthsGroup     = document.getElementById("emiMonthsGroup");

// for the today 


const downPaymentInput   = document.getElementById("downPaymentInput");
const loanPrincipalInput = document.getElementById("loanPrincipalInput");
const loanTenureInput    = document.getElementById("loanTenureInput");
const interestPreviewText  = document.getElementById("interestPreviewText");
const interestPreviewValue = document.getElementById("interestPreviewValue");


  // //////////

  const paydStartDateGroup  = document.getElementById("paydStartDateGroup");
  const paydKmSlabGroup     = document.getElementById("paydKmSlabGroup");
  const paydRateGroup       = document.getElementById("paydRateGroup");
  const paydKmSlabSelect    = document.getElementById("paydKmSlabSelect");
  const paydKmSlabCustom    = document.getElementById("paydKmSlabCustomInput");
  const paydKmSlabHidden    = document.getElementById("paydKmSlabHidden");

  if (!form) return;

  const ELECTRIC_FUEL_TYPE_ID = electricIdHolder ? electricIdHolder.value : "";

  // Road Tax Type auto-default flag — once the user manually
  // changes Road Tax Type themselves, we stop overriding it on
  // every subsequent Vehicle Type change. This is what stops a
  // deliberate "Quarterly" choice from snapping back to "Annual"
  // if they tweak Vehicle Type again afterward.


  let roadTaxTypeManuallySet = false;

  
  // for the new sub text and hint id after dding wlse js will fail

  function applyFuelTypeUI() {
    const isElectric =
      ELECTRIC_FUEL_TYPE_ID !== "" &&
      fuelTypeSelect.value === ELECTRIC_FUEL_TYPE_ID;

    if (isElectric) {
      tankLabel.textContent     = "Battery Capacity (kWh)";
      mileageLabel.textContent  = "Claimed Range (km/kWh)";
      tankCapacityInput.placeholder   = "e.g. 2.5";
      companyMileageInput.placeholder = "e.g. 60";
      fuelSectionTitle.textContent = "Battery & Range";
      fuelSectionSub.textContent =
        "Unlocks charge-cost tracking and accurate efficiency — without this, charging sessions can't correct your average efficiency.";
      if (tankCapacityHint) {
        tankCapacityHint.innerHTML =
          '<i class="fa-solid fa-circle-info"></i> Check your owner\'s manual for battery capacity — this is what makes charge sessions improve your efficiency accuracy.';
      }

      chargeRateGroup.hidden = false;
      chargeModeGroup.hidden = false;
    } else {
      tankLabel.textContent     = "Tank Capacity (Litres)";
      mileageLabel.textContent  = "Manufacturer Claimed Mileage (km/l)";
      tankCapacityInput.placeholder   = "e.g. 8.5";
      companyMileageInput.placeholder = "e.g. 50";
      fuelSectionTitle.textContent = "Fuel & Mileage";
      fuelSectionSub.textContent =
        "Unlocks tank-range tracking and accurate mileage — without this, Full/Half tank fills at the pump can't correct your average mileage.";
      if (tankCapacityHint) {
        tankCapacityHint.innerHTML =
          '<i class="fa-solid fa-circle-info"></i> Check your RC book or search "[vehicle name] tank capacity" — this is what makes Full/Half tank fills improve your mileage accuracy.';
      }

      chargeRateGroup.hidden = true;
      chargeModeGroup.hidden = true;
    }
  }


  // end bar 

  if (fuelTypeSelect) {
    fuelTypeSelect.addEventListener("change", applyFuelTypeUI);
    applyFuelTypeUI(); // run once in case of pre-filled value
  }

  /* ───────────────────────────────────────────────────────
     ROAD TAX TYPE — auto-default from Vehicle Type category
     Personal vehicle types default Road Tax Type to one_time,
     commercial types default to annual, matching how road tax
     actually works in India (private vehicles pay a one-time
     lifetime tax, commercial vehicles pay annual/quarterly).
     Never overrides a value the user has manually changed —
     see roadTaxTypeManuallySet above.
  ─────────────────────────────────────────────────────── */
  function applyRoadTaxTypeDefault() {
    if (!vehicleTypeSelect || !roadTaxTypeSelect) return;
    if (roadTaxTypeManuallySet) return; // never override a deliberate user choice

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
    // No call here on page load (unlike applyFuelTypeUI) — Vehicle
    // Type starts on the disabled placeholder option with no
    // data-category, so there's nothing to default to yet.
  }

  if (roadTaxTypeSelect) {
    roadTaxTypeSelect.addEventListener("change", () => {
      roadTaxTypeManuallySet = true;
    });
  }


// for the today work finace 


  if (isFinancedCheckbox) {
    isFinancedCheckbox.addEventListener("change", applyFinancingUI);
    applyFinancingUI();
  }

  [document.getElementById("emiAmountInput"), loanPrincipalInput, loanTenureInput].forEach(input => {
    if (input) input.addEventListener("input", updateInterestPreview);
  });
  /* ───────────────────────────────────────────────────────
     INSURANCE TYPE UI
     Comprehensive / Third-Party keep the form exactly as it
     already was. PAYD reveals three extra fields and relabels
     Insurance Cost -> Base Premium, since for PAYD that number
     is only the fixed third-party-liability portion, not the
     full annual cost the way it is for the other two types.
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
// for the status of the vehicle 

/* ───────────────────────────────────────────────────────
   USAGE MODE — paste inside the DOMContentLoaded handler of
   add-vehicle.js, anywhere before the SUBMIT block.

   Same pattern as applyFuelTypeUI / applyInsuranceTypeUI:
   one set of fields whose labels and options swap per mode.
   Personal vehicle types preselect "I drive it myself";
   commercial types leave it for the owner to choose.
─────────────────────────────────────────────────────── */
const usageRadios   = document.querySelectorAll('input[name="usage_mode"]');
const usageDetails  = document.getElementById("usageDetails");
const usagePayBasis = document.getElementById("usagePayBasis");
let usageManuallySet = false;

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

function applyUsageModeUI() {
  const checked = document.querySelector('input[name="usage_mode"]:checked');
  const mode = checked ? checked.value : "";
  const ui = USAGE_UI[mode];

  if (usageDetails) usageDetails.hidden = !ui;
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

  usageDetails.querySelectorAll(".usage-rent-only").forEach(el => { el.hidden = !ui.rent; });
  usageDetails.querySelectorAll(".usage-end-only").forEach(el => { el.hidden = !ui.end; });
  if (ui.endLabel) document.getElementById("usageEndLabel").textContent = ui.endLabel;
}

usageRadios.forEach(r => r.addEventListener("change", () => {
  usageManuallySet = true;
  applyUsageModeUI();
}));

// Personal vehicle type → preselect "self" (unless the owner already chose)
if (vehicleTypeSelect) {
  vehicleTypeSelect.addEventListener("change", () => {
    if (usageManuallySet) return;
    const opt = vehicleTypeSelect.options[vehicleTypeSelect.selectedIndex];
    if (opt && opt.dataset.category === "personal") {
      const self = document.querySelector('input[name="usage_mode"][value="self"]');
      if (self) { self.checked = true; applyUsageModeUI(); }
    }
  });
}


  // for the finance vehicles 
  /* ───────────────────────────────────────────────────────
   FINANCING / EMI UI
   Checkbox reveals two fields when checked. No label-swap
   logic needed here (unlike insurance), just a simple show/hide.
─────────────────────────────────────────────────────── */


function applyFinancingUI() {
  const isFinanced = isFinancedCheckbox && isFinancedCheckbox.checked;

  document.querySelectorAll(".financing-only").forEach(group => {
    group.hidden = !isFinanced;
  });

  updateInterestPreview();
}
  
  // for the today up and down 

  /* ───────────────────────────────────────────────────────
   INTEREST PREVIEW (informational only, not submitted)
   total_interest = (emi_amount × tenure_months) − loan_principal
   This is the simple total-payable-minus-principal method —
   not a reducing-balance calculation off interest_rate. It only
   needs the three fields we already collect, and interest_rate
   stays a reference field the user can cross-check against,
   not an input to this formula.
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

  //end ba r 

  if (insuranceTypeSelect) {
    insuranceTypeSelect.addEventListener("change", applyInsuranceTypeUI);
    applyInsuranceTypeUI(); // run once in case of pre-filled value
  }

  /* ───────────────────────────────────────────────────────
     PAYD KM SLAB — dropdown + custom input sync
     paydKmSlabSelect and paydKmSlabCustom both have NO name
     attribute on purpose — only paydKmSlabHidden (name=
     "payd_km_slab") is ever submitted. This avoids two fields
     sharing the same name and FormData picking an unpredictable
     one. Both listeners just keep the hidden field's value in
     sync with whichever input is currently the active source.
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
     REGISTRATION NUMBER AUTO-UPPERCASE
  ─────────────────────────────────────────────────────── */
  if (regInput) {
    regInput.addEventListener("input", () => {
      const pos = regInput.selectionStart;
      regInput.value = regInput.value.toUpperCase();
      regInput.setSelectionRange(pos, pos);
    });
  }

  /* ───────────────────────────────────────────────────────
     SUBMIT
     Plain FormData is fine here — there is no file input on
     this form anymore, so a normal x-www-form-urlencoded-style
     POST body works; FormData still serializes regular text/
     number/select fields correctly without needing multipart.
  ─────────────────────────────────────────────────────── */
  form.addEventListener("submit", function (e) {
    e.preventDefault();

    const requiredFields = form.querySelectorAll("[data-required], select[required]");
    for (const field of requiredFields) {
      if (!field.value || !field.value.trim()) {
        field.focus();
        alert("Please fill all required fields (marked with *)");
        return;
      }
    }

    // PAYD guard: if Insurance Type is PAYD and the user left the
    // slab on "Custom" without typing a value, payd_km_slab would
    // submit as an empty string. Better to catch it here than send
    // a half-filled PAYD record to the server.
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
    // for the fleet csrf validation

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

if (!csrfToken) {
    alert("Security token missing. Please refresh the page and try again.");
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHTML;
    }
    return;
}

formData.append("csrf_token", csrfToken);


    // end bar 

    fetch("api/add-vehicle.php", {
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
          alert(res.message || "Failed to add vehicle");
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHTML;
          }
          return;
        }
        window.location.href = "dashboard.php";
      })
      .catch((err) => {
        console.error("ADD VEHICLE ERROR:", err);
        alert("Something went wrong. Please try again.");
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHTML;
        }
      });
  });
  /* ───────────────────────────────────────────────────────
     ENTRANCE ANIMATION (purely cosmetic, additive only)
  ─────────────────────────────────────────────────────── */
  const groups = document.querySelectorAll(".form-group");
  groups.forEach((g, i) => {
    g.style.opacity = "0";
    g.style.transform = "translateY(14px)";
    g.style.transition = "opacity .38s ease, transform .38s ease";
    g.style.transitionDelay = `${i * 35}ms`;
  });
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      groups.forEach((g) => {
        g.style.opacity = "1";
        g.style.transform = "translateY(0)";
      });
    });
  });

});