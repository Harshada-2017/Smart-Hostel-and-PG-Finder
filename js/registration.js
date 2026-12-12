function togglePassword(fieldId, button) {
    var passwordField = document.getElementById(fieldId);

    if (passwordField.type === "password") {
        passwordField.type = "text";
        button.innerHTML = "Hide";
    } else {
        passwordField.type = "password";
        button.innerHTML = "Show";
    }
}

// Display registration error
const params = new URLSearchParams(window.location.search);

if (params.get("error") === "1") {
    document.getElementById("error-message").textContent =
        "Registration failed. Please check your details and try again.";
}