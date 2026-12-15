// Get the search form
const searchForm = document.querySelector(".search-section form");

// Check search form before submitting
searchForm.addEventListener("submit", function(event) {

    // Get entered location and selected room type
    const location = document.querySelector(
        'input[name="location"]'
    ).value.trim();

    const roomType = document.querySelector(
        'select[name="room_type"]'
    ).value;

    // Check whether both fields are empty
    if (location === "" && roomType === "") {

        event.preventDefault();

        alert("Please enter a location or select a room type.");
    }

});