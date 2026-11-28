console.log("profile.js loaded");

// Shared helper — generates a self-contained initials avatar (no
// external image dependency, unlike the old hardcoded imgur URL).
// Used whenever the user has no uploaded photo yet.
function initialsAvatarDataUri(name) {
  const initials = (name || "")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .map(w => w[0])
    .slice(0, 2)
    .join("")
    .toUpperCase() || "R";

  const svg =
    `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 88 88'>` +
    `<rect width='88' height='88' rx='44' fill='%23334155'/>` +
    `<text x='50%' y='53%' text-anchor='middle' dominant-baseline='middle' ` +
    `font-family='Arial, sans-serif' font-size='32' font-weight='700' fill='%23FFFFFF'>${initials}</text>` +
    `</svg>`;

  return `data:image/svg+xml;utf8,${svg}`;
}

document.addEventListener("DOMContentLoaded", () => {

//  Elements

  const avatarInput = document.getElementById("avatarInput");
  const avatar      = document.getElementById("avatar");

  const form    = document.getElementById("profileForm");
  const saveBtn = document.getElementById("save-btn");

  const nameInput   = document.getElementById("nameInput");
  const emailInput  = document.getElementById("emailInput");
  const mobileInput = document.getElementById("mobileInput");
  const cityInput   = document.getElementById("cityInput");
  const dlInput     = document.getElementById("dlInput");

  // Hero card display elements (name / email / city chips above the form)
  const profileName  = document.getElementById("profileName");
  const profileEmail = document.getElementById("profileEmail");
  const profileCity  = document.getElementById("profileCity");

  // fronted part aviator — instant local preview on file select

  if (avatarInput && avatar) {
    avatarInput.addEventListener("change", () => {
      const file = avatarInput.files[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = () => {
        avatar.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  // profile data loading
  // FIX: was hardcoded to "/rev/dashbord/asset/api/get-profile.php" —
  // only worked on local XAMPP's /rev/ subfolder, 404s on Hostinger
  // (domain root). Uses the same BASE_URL bridge as every other page.

  fetch(`${BASE_URL}/dashbord/asset/api/get-profile.php`, {
    credentials: "include"
  })
    .then(res => res.json())
    .then(res => {
      if (!res.success || !res.user) return;

      const u = res.user;

      if (nameInput)   nameInput.value   = u.name   || "";
      if (emailInput)  emailInput.value  = u.email  || "";
      if (mobileInput) mobileInput.value = u.mobile || "";
      if (cityInput)   cityInput.value   = u.city   || "";
      if (dlInput)     dlInput.value     = u.driving_license_no || "";

      // FIX: the hero card (name / email / city) was never wired up —
      // these three lines were previously missing entirely, so the
      // card stayed stuck on "—" even after the form fields loaded.
      if (profileName)  profileName.textContent  = u.name  || "Your Name";
      if (profileEmail) profileEmail.textContent = u.email || "—";
      if (profileCity)  profileCity.textContent  = u.city  || "—";

      // FIX: default avatar no longer depends on a dead imgur URL —
      // use the real photo if one exists, otherwise a generated
      // initials avatar.
      if (avatar) {
        avatar.src = u.avatar_url
          ? `${BASE_URL}/${u.avatar_url}?t=${Date.now()}`
          : initialsAvatarDataUri(u.name);
      }
    })
    .catch(err => console.error("Profile load error:", err));

    // for the subscription 
      // ── Plan card ──
  const planNameEl     = document.getElementById("planName");
  const planValidEl    = document.getElementById("planValid");
  const planVehiclesEl = document.getElementById("planVehicles");
  const planNoticeEl   = document.getElementById("planNotice");
  const planActionEl   = document.getElementById("planAction");

  fetch(`${BASE_URL}/dashbord/asset/api/get-plan-status.php`, { credentials: "include" })
    .then(res => res.json())
    .then(p => {
      if (!p.success) return;

      // Plan name
      let name = "No active plan";
      if (p.access_type === "trial") {
        name = "Free trial";
      } else if (p.access_type === "subscribed") {
        const t = p.tier || p.plan_name || "Plan";
        name = t.charAt(0).toUpperCase() + t.slice(1);
        if (p.billing_period) {
          name += " · " + (p.billing_period === "yearly" ? "Yearly" : "Monthly");
        }
      }
      planNameEl.textContent = name;

      // Validity
      if (p.expires) {
        const d = new Date(p.expires.replace(" ", "T"));
        const days = Math.ceil((d - new Date()) / 86400000);
        planValidEl.textContent =
          d.toLocaleDateString("en-IN", { day: "2-digit", month: "short", year: "numeric" }) +
          " · " + Math.max(days, 0) + " day" + (days === 1 ? "" : "s") + " left";
      } else {
        planValidEl.textContent = "—";
      }

      // Vehicles
      planVehiclesEl.textContent = (p.limit !== null)
        ? p.used + " of " + p.limit + " used"
        : p.used + " vehicles";

      if (p.limit !== null && p.used > p.limit) {
        planNoticeEl.textContent =
          "You're over your plan limit. Your vehicles are safe, but you can't add new ones.";
        planNoticeEl.hidden = false;
      }

      // Button: only trial / expired users for now (see note below)
      planActionEl.hidden = false;
      planActionEl.lastChild.textContent =
      p.access_type === "subscribed" ? " Renew plan" : " View plans";
      
    })
    .catch(err => console.error("Plan load error:", err));

  // profile saving

  if (!form || !saveBtn) {
    console.error("Profile form or save button missing");
    return;
  }

  saveBtn.addEventListener("click", () => {
    const data = new FormData(form);

    // FIX: same /rev/ hardcoding issue as the load call above.
    fetch(`${BASE_URL}/dashbord/asset/api/save-profile.php`, {
      method: "POST",
      body: data,
      credentials: "include"
    })
      .then(res => res.json())
      .then(res => {
        if (!res.success) {
          alert(res.message || "Profile update failed");
          return;
        }
        alert("Profile updated successfully");

        // Keep the hero card in sync with whatever was just saved.
        if (profileName)  profileName.textContent  = nameInput?.value  || "Your Name";
        if (profileEmail) profileEmail.textContent = emailInput?.value || "—";
        if (profileCity)  profileCity.textContent  = cityInput?.value  || "—";
      })
      .catch(err => {
        console.error("Save profile error:", err);
        alert("Something went wrong");
      });
  });

  // Photo upload — separate listener from the instant-preview one
  // above; both fire on the same "change" event (preview first, then
  // the real upload replaces it with the saved server path).

  if (avatarInput && avatar) {
    avatarInput.addEventListener("change", () => {
      const file = avatarInput.files[0];
      if (!file) return;

      const formData = new FormData();
      formData.append("image", file);

      fetch(`${BASE_URL}/dashbord/asset/api/update-user-photo.php`, {
        method: "POST",
        body: formData,
        credentials: "include"
      })
        .then(res => {
          if (!res.ok) {
            throw new Error("Network error");
          }
          return res.json();
        })
        .then(res => {
          if (!res.success) {
            alert(res.message || "Upload failed");
            return;
          }

          //  instant UI update + cache bust
          avatar.src = BASE_URL + "/" + res.image_path + "?t=" + Date.now();
        })
        .catch(err => {
          console.error(err);
          alert("Upload failed. Please login again.");
        });
    });
  }

});