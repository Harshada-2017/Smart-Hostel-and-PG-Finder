
// Show or hide password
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


// Read error and previously entered details
const params = new URLSearchParams(window.location.search);


// Restore previously entered details
if (params.has("name")) {
    document.querySelector('input[name="name"]').value =
        params.get("name");
}

if (params.has("email")) {
    document.querySelector('input[name="email"]').value =
        params.get("email");
}

if (params.has("phone")) {
    document.querySelector('input[name="phone"]').value =
        params.get("phone");
}

if (params.has("role")) {
    document.querySelector('select[name="role"]').value =
        params.get("role");
}


// Display error below the correct field
const field = params.get("field");
const error = params.get("error");

if (field && error) {

    const errorElement = document.getElementById(
        field === "general" ? "general-error" : field + "-error"
    );

    if (errorElement) {
        errorElement.textContent = error;
    }
}
