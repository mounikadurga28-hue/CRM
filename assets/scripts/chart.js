
const canvas = document.getElementById('salesChart');

if (canvas && window.crmMonthlyData) {

    const data = window.crmMonthlyData;

    new Chart(canvas, {
        type: 'line',

        data: {
            labels: [
                'January', 'February', 'March',
                'April', 'May', 'June',
                'July', 'August', 'September',
                'October', 'November', 'December'
            ],

            datasets: [
                {
                    label: 'Customers',
                    data: data.customers,
                    borderColor: '#4776e6',
                    backgroundColor: '#4776e6',
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 3
                },
                {
                    label: 'Employees',
                    data: data.employees,
                    borderColor: '#13b8a6',
                    backgroundColor: '#13b8a6',
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 3
                },
                {
                    label: 'Managers',
                    data: data.managers,
                    borderColor: '#8b5cf6',
                    backgroundColor: '#8b5cf6',
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 3
                },
                {
                    label: 'Products',
                    data: data.products,
                    borderColor: '#f59e0b',
                    backgroundColor: '#f59e0b',
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 3
                },
                {
                    label: 'Sales',
                    data: data.sales,
                    borderColor: '#ef4444',
                    backgroundColor: '#ef4444',
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 3
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            animation: {
                duration: 1800,
                easing: 'easeInOutQuart'
            },

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 18
                    }
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: '#edf0f5'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}
