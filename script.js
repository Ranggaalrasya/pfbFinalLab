// script.js - Minimal practical UX helpers for DocHelp

document.addEventListener("DOMContentLoaded", function () {
  // Confirmation dialog before deleting records
  document.querySelectorAll("[data-confirm]").forEach((el) => {
    el.addEventListener("click", function (e) {
      const msg = el.getAttribute("data-confirm") || "Are you sure you want to delete this item?";
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Enforce today as minimum date in appointment booking
  const apptDateInput = document.getElementById("appointment_date");
  if (apptDateInput) {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, "0");
    const dd = String(now.getDate()).padStart(2, "0");
    apptDateInput.min = `${yyyy}-${mm}-${dd}`;
  }

  // Instant thumbnail preview when choosing a payment proof image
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
          preview.style.maxHeight = "120px";
          preview.style.borderRadius = "4px";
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
});
