document.addEventListener("DOMContentLoaded", () => {
    const updateStatus = document.getElementById("updateStatus")?.value || "";
    const strengthText = document.getElementById("strength-text");
    const confirmError = document.getElementById("confirm-error");
    const newPass = document.getElementById("new_password");
    const confirmPass = document.getElementById("confirm_password");
    const oldPass = document.getElementById("old_password");
    const oldPassError = document.getElementById("old-pass-error");
    let passwordStrength = "Weak";
  
    // ✅ Show alert messages
    if (updateStatus) {
      setTimeout(() => {
        switch (updateStatus) {
          case "success":
            alert("✅ Your account has been successfully updated!");
            window.location.href = "?page=personnel_account";
            break;
          case "failed":
            alert("❌ Failed to update account. Please try again.");
            break;
          case "empty_username":
            alert("⚠️ Username cannot be empty!");
            break;
          case "short_password":
            alert("⚠️ Password must be at least 8 characters long!");
            break;
          case "password_mismatch":
            alert("❌ New password and confirm password do not match!");
            break;
          case "weak_password":
            alert("❌ Password too weak. Use uppercase, number, and symbol!");
            break;
        }
      }, 150);
    }
  
    // Remove old password error when typing
    oldPass?.addEventListener("input", () => (oldPassError.textContent = ""));
  
    // Password strength meter
    newPass?.addEventListener("input", () => {
      const val = newPass.value;
      passwordStrength = "Weak";
      let color = "red";
  
      if (val.length >= 8 && /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) {
        passwordStrength = "Strong";
        color = "green";
      } else if (val.length >= 6 && /[A-Z0-9]/.test(val)) {
        passwordStrength = "Medium";
        color = "orange";
      }
  
      strengthText.textContent = val ? `Strength: ${passwordStrength}` : "";
      strengthText.style.color = color;
    });
  
    // Confirm password check
    confirmPass?.addEventListener("input", () => {
      confirmError.textContent = confirmPass.value !== newPass.value ? "❌ Passwords do not match." : "";
    });
  
    // Toggle eye visibility
    document.querySelectorAll(".toggle-eye").forEach((icon) => {
      icon.addEventListener("click", () => {
        const target = document.getElementById(icon.dataset.target);
        if (!target) return;
        if (target.type === "password") {
          target.type = "text";
          icon.classList.replace("fa-eye", "fa-eye-slash");
        } else {
          target.type = "password";
          icon.classList.replace("fa-eye-slash", "fa-eye");
        }
      });
    });
  
    // Validation before submit
    window.validateBeforeSubmit = function () {
      const oldVal = oldPass.value.trim();
      const newVal = newPass.value.trim();
      const confirmVal = confirmPass.value.trim();
  
      if (oldVal || newVal || confirmVal) {
        if (passwordStrength !== "Strong") {
          strengthText.textContent = "❌ Password too weak. Please create a stronger password.";
          strengthText.style.color = "red";
          return false;
        }
        if (newVal !== confirmVal) {
          confirmError.textContent = "❌ Passwords do not match.";
          return false;
        }
      }
      return true;
    };
  });
  