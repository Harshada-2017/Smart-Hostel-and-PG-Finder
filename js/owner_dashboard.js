
document.addEventListener("DOMContentLoaded", function () {

    fetch("../backend/owner_dashboard.php")
        .then(function (response) {
            if (!response.ok) {
                throw new Error("Unable to load dashboard data.");
            }

            return response.json();
        })
        .then(function (data) {

            if (!data.success) {
                throw new Error(data.message || "Something went wrong.");
            }

            // Owner name
            document.getElementById("ownerName").textContent = data.owner_name;
            document.getElementById("welcomeName").textContent = data.owner_name;

            // Dashboard statistics
            document.getElementById("totalProperties").textContent = data.total_properties;
            document.getElementById("totalListings").textContent = data.total_listings;
            document.getElementById("activeListings").textContent = data.active_listings;
            document.getElementById("pendingListings").textContent = data.pending_listings;

            // Recent properties
            const table = document.getElementById("propertyTable");
            table.replaceChildren();

            if (data.recent_properties.length === 0) {
                const row = document.createElement("tr");
                const cell = document.createElement("td");

                cell.colSpan = 7;
                cell.className = "message-cell";
                cell.textContent = "You have not added any properties yet.";

                row.appendChild(cell);
                table.appendChild(row);
                return;
            }

            data.recent_properties.forEach(function (property) {

                const row = document.createElement("tr");

                const values = [
                    property.property_name,
                    property.location,
                    property.property_type,
                    "₹" + Number(property.monthly_rent).toLocaleString("en-IN"),
                    property.availability,
                    property.status
                ];

                values.forEach(function (value) {
                    const cell = document.createElement("td");
                    cell.textContent = value || "-";
                    row.appendChild(cell);
                });

                const actionCell = document.createElement("td");
                const link = document.createElement("a");

                link.href = "../backend/property_details.php?id=" +
                    encodeURIComponent(property.accommodation_id);

                link.textContent = "View Details";
                link.className = "view-link";

                actionCell.appendChild(link);
                row.appendChild(actionCell);

                table.appendChild(row);
            });

        })
        .catch(function (error) {
            document.getElementById("propertyTable").innerHTML =
                '<tr><td colspan="7" class="message-cell">Unable to load dashboard. Please login again or try later.</td></tr>';

            console.error(error);
        });

});
