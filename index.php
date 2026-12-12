
<?php
// PG and Hostel Finder Homepage
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PG and Hostel Finder | Pune</title>

    <link rel="stylesheet" href="css/home.css">
</head>

<body>

    <!-- Navigation Bar -->
    <header>
        <nav>
            <h2>PG Hostel Finder</h2>

            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="#about">About Us</a></li>
                <li><a href="#locations">Popular Locations</a></li>
                <li><a href="#owner">List Your Property</a></li>
                <li><a href="login.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <h1>Find Your Perfect PG or Hostel in Pune</h1>

        <p>
            Discover comfortable and affordable places
            that feel like home.
        </p>

        <div class="search-box">
            <input type="text" placeholder="📍 Enter Location">

            <select>
                <option value="">Select Room Type</option>
                <option value="Single">Single Sharing</option>
                <option value="Double">Double Sharing</option>
                <option value="Triple">Triple Sharing</option>
            </select>

            <button type="button">Search</button>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section id="about" class="choose-us">
        <h2>Why Choose Us?</h2>

        <div class="features">
            <div class="feature-card">
                <h3>Verified Listings</h3>
                <p>Explore reliable PG and hostel listings.</p>
            </div>

            <div class="feature-card">
                <h3>Easy Search</h3>
                <p>Find properties according to your needs.</p>
            </div>

            <div class="feature-card">
                <h3>Affordable Options</h3>
                <p>Discover accommodation within your budget.</p>
            </div>
        </div>
    </section>

    <!-- Popular Locations -->
    <section id="locations" class="locations">
        <h2>Popular Locations in Pune</h2>

        <div class="location-list">
            <div class="location-card">Kothrud</div>
            <div class="location-card">Viman Nagar</div>
            <div class="location-card">Wakad</div>
            <div class="location-card">Hinjewadi</div>
            <div class="location-card">Karve Nagar</div>
        </div>
    </section>

    <!-- Property Owner Section -->
    <section id="owner" class="owner-section">
        <h2>Are You a Property Owner?</h2>

        <p>List your property and connect with students.</p>

        <a href="registration.php">Register as Owner</a>
    </section>

    <!-- Footer -->
    <footer>
        <p>© 2026 PG and Hostel Finder. All Rights Reserved.</p>
    </footer>

</body>
</html>
