// Get the property photo input
const coverPhoto = document.getElementById("cover_photo");

// Get the image preview area
const imagePreview = document.getElementById("imagePreview");

// Show the selected image
if (coverPhoto) {
    coverPhoto.addEventListener("change", function () {

        const file = this.files[0];

        if (file) {
            imagePreview.src = URL.createObjectURL(file);
            imagePreview.style.display = "block";
        } else {
            imagePreview.src = "";
            imagePreview.style.display = "none";
        }

    });
}