// script.js - Interaksi UI DocHelp (Dark Mode, Password Toggle, Strength Meter, Modals, Preview)

document.addEventListener("DOMContentLoaded", function () {
  // 1. Dark / Light Mode toggle dengan persistensi localStorage
  const themeToggle = document.getElementById("themeToggle");
  if (themeToggle) {
    themeToggle.addEventListener("click", function () {
      const isDark = document.documentElement.getAttribute("data-theme") === "dark";
      if (isDark) {
        document.documentElement.removeAttribute("data-theme");
        localStorage.setItem("dochelp_theme", "light");
      } else {
        document.documentElement.setAttribute("data-theme", "dark");
        localStorage.setItem("dochelp_theme", "dark");
      }
    });
  }

  // 2. Toggle tampilkan / sembunyikan password
  const passwordToggles = document.querySelectorAll(".password-toggle");
  passwordToggles.forEach((btn) => {
    btn.addEventListener("click", function () {
      const targetId = btn.getAttribute("data-target");
      const input = document.getElementById(targetId);
      if (!input) return;
      if (input.type === "password") {
        input.type = "text";
        btn.textContent = "Hide";
      } else {
        input.type = "password";
        btn.textContent = "Show";
      }
    });
  });

  // 3. Indikator kekuatan password & kecocokan confirm password (non-blocking)
  const registerForm = document.querySelector('form[action="register.php"]');
  if (registerForm) {
    const passwordInput = document.getElementById("password");
    const confirmInput = document.getElementById("confirm_password");
    const strengthBox = document.getElementById("passwordStrength");
    const strengthFill = document.getElementById("passwordStrengthFill");
    const strengthText = document.getElementById("passwordStrengthText");
    const matchHint = document.getElementById("passwordMatchHint");

    function updateStrength() {
      if (!passwordInput || !strengthBox || !strengthFill || !strengthText) return;
      const val = passwordInput.value;
      if (!val) {
        strengthBox.hidden = true;
        return;
      }
      strengthBox.hidden = false;

      let score = 0;
      if (val.length >= 8) score++;
      if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
      if (/\d/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const levels = [
        { width: "25%", color: "#dc2626", label: "Weak (min 8 characters required)" },
        { width: "50%", color: "#f59e0b", label: "Fair password" },
        { width: "75%", color: "#2563eb", label: "Good password" },
        { width: "100%", color: "#16a34a", label: "Strong password" }
      ];
      const lvl = levels[Math.max(0, score - 1)];
      strengthFill.style.width = lvl.width;
      strengthFill.style.backgroundColor = lvl.color;
      strengthText.textContent = lvl.label;
      strengthText.style.color = lvl.color;
    }

    function updateMatchHint() {
      if (!passwordInput || !confirmInput || !matchHint) return;
      if (!confirmInput.value) {
        matchHint.textContent = "";
        return;
      }
      if (passwordInput.value === confirmInput.value) {
        matchHint.textContent = "Passwords match.";
        matchHint.style.color = "#16a34a";
      } else {
        matchHint.textContent = "Passwords do not match yet.";
        matchHint.style.color = "#dc2626";
      }
    }

    if (passwordInput) {
      passwordInput.addEventListener("input", function () {
        updateStrength();
        updateMatchHint();
      });
    }
    if (confirmInput) {
      confirmInput.addEventListener("input", updateMatchHint);
    }
  }

  // 4. Pembantu buka/tutup modal custom
  function openModal(modal) {
    if (modal) modal.hidden = false;
  }

  function closeModal(modal) {
    if (modal) modal.hidden = true;
  }

  document.querySelectorAll("[data-modal-close]").forEach((btn) => {
    btn.addEventListener("click", function () {
      const modalId = btn.getAttribute("data-modal-close");
      closeModal(document.getElementById(modalId));
    });
  });

  document.querySelectorAll(".modal-overlay").forEach((overlay) => {
    overlay.addEventListener("click", function (e) {
      if (e.target === overlay) {
        closeModal(overlay);
      }
    });
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal-overlay:not([hidden])").forEach(closeModal);
    }
  });

  // 5. Modal konfirmasi hapus custom untuk link/tombol [data-confirm]
  const confirmModal = document.getElementById("confirmModal");
  const confirmMessage = document.getElementById("confirmModalMessage");
  const confirmAction = document.getElementById("confirmModalAction");

  document.querySelectorAll("[data-confirm]").forEach((el) => {
    el.addEventListener("click", function (e) {
      const msg = el.getAttribute("data-confirm") || "Are you sure you want to delete this item?";
      const href = el.getAttribute("href");
      if (confirmModal && confirmMessage && confirmAction && href) {
        e.preventDefault();
        confirmMessage.textContent = msg;
        confirmAction.setAttribute("href", href);
        openModal(confirmModal);
      }
    });
  });

  // 6. Modal lightbox untuk melihat bukti pembayaran di Manage Payments
  const lightboxModal = document.getElementById("lightboxModal");
  const lightboxImg = document.getElementById("lightboxImg");
  const lightboxFullLink = document.getElementById("lightboxFullLink");

  document.querySelectorAll("[data-lightbox-src]").forEach((link) => {
    link.addEventListener("click", function (e) {
      const src = link.getAttribute("data-lightbox-src");
      if (lightboxModal && lightboxImg && lightboxFullLink && src) {
        e.preventDefault();
        lightboxImg.src = src;
        lightboxFullLink.setAttribute("href", src);
        openModal(lightboxModal);
      }
    });
  });

  // 7. Batasi tanggal minimal booking ke hari ini (waktu lokal browser)
  const apptDateInput = document.getElementById("appointment_date");
  if (apptDateInput) {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, "0");
    const dd = String(now.getDate()).padStart(2, "0");
    apptDateInput.min = `${yyyy}-${mm}-${dd}`;
  }

  // 8. Tombol cepat "Use Grand Total" di Payment Page
  const fillGrandTotalBtn = document.getElementById("fillGrandTotalBtn");
  const transferAmountInput = document.getElementById("transfer_amount");
  if (fillGrandTotalBtn && transferAmountInput) {
    fillGrandTotalBtn.addEventListener("click", function () {
      transferAmountInput.value = fillGrandTotalBtn.getAttribute("data-grand-total") || "";
      transferAmountInput.focus();
    });
  }

  // 9. Pratinjau gambar bukti pembayaran langsung sebelum submit
  const proofInput = document.getElementById("proof_image");
  if (proofInput) {
    proofInput.addEventListener("change", function (e) {
      const file = e.target.files[0];
      if (file && (file.type === "image/jpeg" || file.type === "image/png")) {
        let preview = document.getElementById("proof-preview-img");
        if (!preview) {
          preview = document.createElement("img");
          preview.id = "proof-preview-img";
          preview.style.display = "block";
          preview.style.marginTop = "10px";
          preview.style.maxHeight = "140px";
          preview.style.borderRadius = "8px";
          preview.style.border = "1px solid #cbd5e1";
          proofInput.parentNode.appendChild(preview);
        }
        const reader = new FileReader();
        reader.onload = function (evt) {
          preview.src = evt.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // 10. Tombol tutup pada setiap alert
  document.querySelectorAll(".alert").forEach((alertBox) => {
    const closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "alert-close";
    closeBtn.setAttribute("aria-label", "Dismiss message");
    closeBtn.innerHTML = "&times;";
    closeBtn.addEventListener("click", function () {
      alertBox.remove();
    });
    alertBox.appendChild(closeBtn);
  });
});
