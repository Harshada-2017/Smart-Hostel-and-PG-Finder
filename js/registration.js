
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


// Wait until HTML is completely loaded
document.addEventListener("DOMContentLoaded", function () {

    const params = new URLSearchParams(window.location.search);

    // Restore previously entered details
    document.querySelector('input[name="name"]').value =
        params.get("name") || "";

    document.querySelector('input[name="email"]').value =
        params.get("email") || "";

    document.querySelector('input[name="phone"]').value =
        params.get("phone") || "";

    document.querySelector('select[name="role"]').value =
        params.get("role") || "";


    // Display error below the correct field
    const field = params.get("field");
    const error = params.get("error");

    if (field && error) {

        const errorElement = document.getElementById(field + "-error");

        if (errorElement) {
            errorElement.textContent = error;
        }
    }

});
