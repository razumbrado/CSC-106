document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("form");
  const idNumber = document.getElementById("idNumber");
  const fname = document.getElementById("fname");
  const lname = document.getElementById("lname");
  const mname = document.getElementById("mname");
  const sex = document.getElementById("sex");
  const email = document.getElementById("email");
  const password = document.getElementById("password");
  const confirmPassword = document.getElementById("confirmPassword");
  const address = document.getElementById("address");
  const togglePassword = document.getElementById("togglePassword");
  const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");

  const inputs = [idNumber, fname, lname, sex, email, password, confirmPassword, address];

  // ✅ Create error spans under each input
  inputs.forEach(input => {
    const errorSpan = document.createElement("span");
    errorSpan.className = "error-message";
    errorSpan.style.color = "red";
    errorSpan.style.fontSize = "0.85em";
    errorSpan.style.display = "block";
    errorSpan.style.marginTop = "4px";
    input.insertAdjacentElement("afterend", errorSpan);
  });

  const idError = idNumber.nextElementSibling;
  const fnameError = fname.nextElementSibling;
  const lnameError = lname.nextElementSibling;
  const sexError = sex.nextElementSibling;
  const emailError = email.nextElementSibling;
  const passwordError = password.nextElementSibling;
  const confirmPasswordError = confirmPassword.nextElementSibling;
  const addressError = address.nextElementSibling;

  // ✅ Generic required check with optional custom message
  function checkRequired(input, errorElement, fieldName, customMessage = null) {
    const value = input.value.trim();
    if (value === "" || (input.tagName === "SELECT" && input.value === "")) {
      errorElement.textContent = customMessage || `${fieldName} is required.`;
      return false;
    } else {
      if (
        errorElement.textContent.endsWith("is required.") ||
        errorElement.textContent === customMessage
      ) {
        errorElement.textContent = "";
      }
      return true;
    }
  }

  // ✅ Real-time validation
  inputs.forEach(input => {
    const errorElement = input.nextElementSibling;
    const fieldName = input.previousElementSibling?.textContent?.replace(" (optional)", "") || "Field";

    input.addEventListener("input", () => {
      // Custom messages for password & confirm password
      if (input === password) {
        checkRequired(password, passwordError, "Password", "Please enter your password");
        checkPassword();
      } else if (input === confirmPassword) {
        checkRequired(confirmPassword, confirmPasswordError, "Confirm Password", "Please confirm your password");
        checkConfirmPassword();
      } else {
        checkRequired(input, errorElement, fieldName);
      }

      if (input === idNumber) checkIDNumber();
      if (input === email) {
        checkEmail();
        checkEmailExistence();
      }
    });

    if (input.tagName === "SELECT") {
      input.addEventListener("change", () => checkRequired(input, errorElement, fieldName));
    }
  });

  // ✅ ID number check (AJAX)
  async function checkIDNumber() {
    const value = idNumber.value.trim();
    if (value !== "") {
      try {
        const res = await fetch("../PHP/student_check_user.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: `idNumber=${encodeURIComponent(value)}`
        });
        const data = await res.text();
        if (data.includes("id_exists")) {
          idError.textContent = "ID Number already exists.";
        } else if (idError.textContent.endsWith("is required.")) {
          // do nothing
        } else {
          idError.textContent = "";
        }
      } catch (err) {
        console.error("Error checking ID number:", err);
      }
    }
  }

  // ✅ Email format
  function checkEmail() {
    const value = email.value.trim();
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (value !== "" && !regex.test(value)) {
      emailError.textContent = "Please enter a valid email address.";
      return false;
    } else if (emailError.textContent.endsWith("is required.")) {
      // do nothing
    } else {
      emailError.textContent = "";
    }
    return true;
  }

  // ✅ Email existence check (AJAX)
  async function checkEmailExistence() {
    const value = email.value.trim();
    if (value !== "") {
      try {
        const res = await fetch("../PHP/student_check_user.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: `email=${encodeURIComponent(value)}`
        });
        const data = await res.text();
        if (data.includes("email_exists")) {
          emailError.textContent = "Email already exists.";
        } else if (
          emailError.textContent.endsWith("is required.") ||
          emailError.textContent.includes("valid email")
        ) {
          // keep existing validation message
        } else {
          emailError.textContent = "";
        }
      } catch (err) {
        console.error("Error checking email:", err);
      }
    }
  }

  // ✅ Password length + strength
  function checkPassword() {
    const value = password.value.trim();
    if (value === "") {
      if (!passwordError.textContent.includes("Please enter your password")) {
        passwordError.textContent = "Please enter your password";
      }
      return false;
    }

    if (value.length < 8) {
      passwordError.textContent = "Password must be at least 8 characters.";
      passwordError.style.color = "red";
      return false;
    }

    let strength = "Weak. Use at least 8 characters with a mix of uppercase, lowercase, numbers, and special characters.";
    let color = "red";

    const hasUpper = /[A-Z]/.test(value);
    const hasLower = /[a-z]/.test(value);
    const hasNumber = /[0-9]/.test(value);
    const hasSpecial = /[!@#$%^&*(),.?\":{}|<>]/.test(value);
    const passed = [hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;

    if (value.length >= 8 && passed >= 3) {
      strength = "Strong";
      color = "green";
    } else if (value.length >= 6 && passed >= 2) {
      strength = "Medium";
      color = "orange";
    }

    passwordError.textContent = `Password strength: ${strength}`;
    passwordError.style.color = color;
    return true;
  }

  // ✅ Confirm password match
  function checkConfirmPassword() {
    if (confirmPassword.value === "") {
      if (!confirmPasswordError.textContent.includes("Please confirm your password")) {
        confirmPasswordError.textContent = "Please confirm your password";
      }
    } else if (confirmPassword.value !== password.value) {
      confirmPasswordError.textContent = "Passwords do not match.";
    } else {
      confirmPasswordError.textContent = "";
    }
  }

  // ✅ Toggle password visibility
  togglePassword.addEventListener("click", () => {
    const type = password.type === "password" ? "text" : "password";
    password.type = type;
    togglePassword.classList.toggle("fa-eye");
    togglePassword.classList.toggle("fa-eye-slash");
  });

  toggleConfirmPassword.addEventListener("click", () => {
    const type = confirmPassword.type === "password" ? "text" : "password";
    confirmPassword.type = type;
    toggleConfirmPassword.classList.toggle("fa-eye");
    toggleConfirmPassword.classList.toggle("fa-eye-slash");
  });

  // ✅ Final form submit validation + database insert
  form.addEventListener("submit", async (e) => {
    e.preventDefault(); // prevent default first
    let valid = true;

    valid = checkRequired(idNumber, idError, "ID Number", "Please enter your ID Number") && valid;
    valid = checkRequired(fname, fnameError, "First Name", "Please enter your first name") && valid;
    valid = checkRequired(lname, lnameError, "Last Name", "Please enter your last name") && valid;
    valid = checkRequired(sex, sexError, "Sex", "Please select your sex") && valid;
    valid = checkRequired(email, emailError, "Email", "Please enter your email") && valid;
    valid = checkRequired(password, passwordError, "Password", "Please enter your password") && valid;
    valid = checkRequired(confirmPassword, confirmPasswordError, "Confirm Password", "Please confirm your password") && valid;
    valid = checkRequired(address, addressError, "Address", "Please enter your address") && valid;

    if (!checkEmail()) valid = false;
    if (!checkPassword()) valid = false;
    if (confirmPassword.value !== password.value) {
      confirmPasswordError.textContent = "Passwords do not match.";
      valid = false;
    }
    if (idError.textContent.includes("exists")) valid = false;
    if (emailError.textContent.includes("exists")) valid = false;

    // 🟢 If all fields are valid → submit via fetch
    if (valid) {
      const formData = new FormData(form);

      try {
        const res = await fetch("../PHP/student_register_insert.php", {
          method: "POST",
          body: formData
        });

        const data = await res.text();
        if (data.trim() === "success") {
          alert("Registration successful! You can now login.");
          form.reset();
          window.location.href = "../PHP/student_login.php";
        } else {
          alert("Registration failed. Please try again.");
        }
      } catch (error) {
        console.error("Error inserting data:", error);
        alert("⚠️ An error occurred while submitting the form.");
      }
    }
  });
});
