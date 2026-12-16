
// Show and Hide Password
function togglePassword() {
    const passwordField = document.getElementById("password");
    const showButton = document.querySelector(".show-button");

    if (passwordField.type === "password") {
        passwordField.type = "text";
        showButton.textContent = "Hide";
    } else {
        passwordField.type = "password";
        showButton.textContent = "Show";
    }
}

// Display Login Error Messages
const params = new URLSearchParams(window.location.search);
const error = params.get("error");
const errorMessage = document.getElementById("error-message");

if (errorMessage) {
    if (error === "empty") {
        errorMessage.textContent = "Please enter your email and password.";
    } else if (error === "invalid") {
        errorMessage.textContent = "Incorrect email or password. Please try again.";
    } else if (error === "inactive") {
        errorMessage.textContent = "Your account is not active.";
    }
}
