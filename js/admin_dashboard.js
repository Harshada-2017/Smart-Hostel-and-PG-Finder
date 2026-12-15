
// Get registration data passed from PHP
const dashboardData = window.registrationChartData;


// Create registration graph
const ctx = document.getElementById('registrationChart');

if (ctx && window.Chart) {

    new Chart(ctx, {

        type: 'line',

        data: {

            labels: dashboardData.labels,

            datasets: [

                {
                    label: 'Students',

                    data: dashboardData.students,

                    borderColor: '#3478C9',

                    backgroundColor: '#3478C9',

                    tension: 0.3
                },

                {
                    label: 'Owners',

                    data: dashboardData.owners,

                    borderColor: '#E5A443',

                    backgroundColor: '#E5A443',

                    tension: 0.3
                }

            ]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }

                }

            }

        }

    });

}


// Display recently joined users
const tableBody = document.getElementById('recentUsersTable');

if (tableBody) {

    const users = dashboardData.recentUsers;

    if (users.length > 0) {

        users.forEach(function(user) {

            const row = document.createElement('tr');

            const nameCell = document.createElement('td');
            nameCell.textContent = user.name;

            const roleCell = document.createElement('td');
            roleCell.textContent = user.role;

            const dateCell = document.createElement('td');
            dateCell.textContent = user.date;

            row.appendChild(nameCell);
            row.appendChild(roleCell);
            row.appendChild(dateCell);

            tableBody.appendChild(row);

        });

    } else {

        const row = document.createElement('tr');

        const cell = document.createElement('td');

        cell.colSpan = 3;
        cell.textContent = 'No users registered yet.';

        row.appendChild(cell);

        tableBody.appendChild(row);

    }

}
