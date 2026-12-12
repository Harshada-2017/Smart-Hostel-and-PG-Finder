
function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".show-button");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}

const params = new URLSearchParams(window.location.search);
const error = params.get("error");

const errorMessage = document.getElementById("error-message");

if (error === "empty") {
    errorMessage.textContent = "Please enter email and password.";
} else if (error === "email") {
    errorMessage.textContent = "Please enter a valid email.";
} else if (error === "invalid") {
    errorMessage.textContent = "Incorrect email or password.";
} else if (error === "role") {
    errorMessage.textContent = "Invalid user role.";
}
