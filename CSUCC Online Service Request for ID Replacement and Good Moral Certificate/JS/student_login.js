document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("form");
    const idNumber = document.getElementById("idNumber");
    const password = document.getElementById("password");
    const showPassword = document.getElementById("showPassword");

    // Toggle show password
    showPassword.addEventListener("change", () => {
        password.type = showPassword.checked ? "text" : "password";
    });

    // Show error below a specific field
    function showFieldError(input, msg) {
        let errorBox = input.nextElementSibling;
        if (!errorBox || !errorBox.classList.contains("error-message")) {
            errorBox = document.createElement("div");
            errorBox.className = "error-message";
            errorBox.style.color = "red";
            errorBox.style.fontSize = "14px";
            errorBox.style.marginTop = "3px";
            input.insertAdjacentElement("afterend", errorBox);
        }
        errorBox.textContent = msg;
    }

    // Remove error
    function removeFieldError(input) {
        const errorBox = input.nextElementSibling;
        if (errorBox && errorBox.classList.contains("error-message")) {
            errorBox.remove();
        }
    }

    // Real-time validation
    idNumber.addEventListener("input", () => {
        if (idNumber.value.trim() === "") {
            showFieldError(idNumber, "ID Number is required");
        } else {
            removeFieldError(idNumber);
        }
    });

    password.addEventListener("input", () => {
        if (password.value.trim() === "") {
            showFieldError(password, "Password is required");
        } else {
            removeFieldError(password);
        }
    });

    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        const idVal = idNumber.value.trim();
        const passVal = password.value.trim();

        let hasError = false;

        if (idVal === "") {
            showFieldError(idNumber, "ID Number is required");
            hasError = true;
        } else {
            removeFieldError(idNumber);
        }

        if (passVal === "") {
            showFieldError(password, "Password is required");
            hasError = true;
        } else {
            removeFieldError(password);
        }

        if (hasError) return;

        try {
            const res = await fetch("../PHP/student_login_process.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ idNumber: idVal, password: passVal }),
            });

            const data = await res.json();

            if (data.success) {
                window.location.href = "../PHP/student_home.php";
            } else {
                showFieldError(password, data.message);
            }
        } catch (err) {
            console.error("Login error:", err);
            showFieldError(password, "Something went wrong. Please try again.");
        }
    });
});
