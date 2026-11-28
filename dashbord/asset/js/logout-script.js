document.addEventListener("DOMContentLoaded", () => {

  // for the logout confirmation

  const logoutBtn = document.getElementById("logoutBtn");

  if (logoutBtn) {
    logoutBtn.addEventListener("click", (e) => {
      e.preventDefault();

      const confirmBox = document.createElement("div");
      confirmBox.className = "logout-modal";
      confirmBox.innerHTML = `
        <div class="logout-box">
          <i class="fa-solid fa-right-from-bracket"></i>
          <h3>Confirm Logout</h3>
          <p>Are you sure you want to log out?</p>
          <div class="logout-actions">
            <button class="cancel-btn">Cancel</button>
            <button class="confirm-btn">Logout</button>
          </div>
        </div>
      `;
      document.body.appendChild(confirmBox);

      confirmBox.querySelector(".cancel-btn").onclick = () => confirmBox.remove();
      confirmBox.querySelector(".confirm-btn").onclick = () => {
        confirmBox.classList.add("fade");
        setTimeout(() => {
          
          

          window.location.href = `${BASE_URL}/logout.php`;
        }, 300);
      };
    });
  }

 
    //  VEHICLE SWITCH + PHOTO
  
  const vehicleImage  = document.getElementById("vehicleImage");
  const uploadInput   = document.getElementById("uploadVehiclePhoto");
  const vehicleSelect = document.getElementById("vehicleSelect");
  const vehicleName   = document.getElementById("vehicleName");
  const vehicleReg    = document.getElementById("vehicleReg");
  const vehicleInfo   = document.querySelector(".vehicle-info");

  if (vehicleImage && uploadInput) {
    uploadInput.addEventListener("change", (e) => {
      const file = e.target.files[0];
      if (file) vehicleImage.src = URL.createObjectURL(file);
    });
  }

  const vehicles = {
    "Honda Activa 6G": { reg: "DL8CA1234", img: "images/Honda ACTIVA7g.png" },
    "Hyundai i20 Sportz": { reg: "MH12AB5678", img: "images/ad1.jpeg" },
    "Tata Nexon EV": { reg: "KA03CD9876", img: "images/ad1.jpeg" }
  };

  if (vehicleSelect && vehicleInfo) {
    vehicleSelect.addEventListener("change", () => {
      const v = vehicles[vehicleSelect.value];
      if (!v) return;

      vehicleInfo.classList.add("fade-out");
      setTimeout(() => {
        vehicleName.textContent = vehicleSelect.value;
        vehicleReg.textContent = `Registration No: ${v.reg}`;
        vehicleImage.src = v.img;
        vehicleInfo.classList.remove("fade-out");
      }, 300);
    });
  }

  
    //  SERVICE FORM / ACCORDION
  
  document.querySelectorAll(".acc-header").forEach(btn => {
    btn.addEventListener("click", () => {
      const expanded = btn.getAttribute("aria-expanded") === "true";
      btn.setAttribute("aria-expanded", String(!expanded));
      const panel = document.getElementById(btn.getAttribute("aria-controls"));
      if (panel) panel.hidden = expanded;
    });
  });

  const enableClaim = document.getElementById("enable-claim");
  const claimBlocks = document.querySelectorAll(".claim-fields");

  if (enableClaim && claimBlocks.length) {
    const setClaimEnabled = (enabled) => {
      claimBlocks.forEach(block => {
        block.querySelectorAll("input, select, textarea").forEach(el => {
          el.disabled = !enabled;
        });
      });
    };
    setClaimEnabled(false);
    enableClaim.addEventListener("change", e => setClaimEnabled(e.target.checked));
  }

});
