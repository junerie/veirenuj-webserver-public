<!DOCTYPE html>
<html>
<head>
    <title>Simple Chart Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h2>Chart Test</h2>
        <canvas id="testChart" height="100"></canvas>
    </div>

    <script>
        // Test data
        const testChartData = {
            "VENDO_1": {
                "2025-10": {
                    "display_name": "October 2025",
                    "year": "2025",
                    "month": "2025-10",
                    "total_sales": 100,
                    "reset_count": 1
                }
            },
            "JOAN_FREE": {
                "2025-10": {
                    "display_name": "October 2025",
                    "year": "2025",
                    "month": "2025-10",
                    "total_sales": 100,
                    "reset_count": 1
                }
            }
        };

        const testLeaderboardData = {
            "VENDO_1": {
                "monthly": 150
            },
            "JOAN_FREE": {
                "monthly": 120
            }
        };

        // Function to create test chart
        function createTestChart() {
            const ctx = document.getElementById('testChart');
            if (!ctx) return;

            // Prepare chart data
            let chartData = testChartData;
            let labels = [];
            const vendors = Object.keys(chartData);

            // Create labels
            if (vendors.length > 0) {
                const firstVendor = vendors[0];
                labels = Object.keys(chartData[firstVendor]).map(key => chartData[firstVendor][key].display_name);
            }

            // Add "Current" label
            labels.push('Current');

            // Prepare dataset for each vendor
            const datasets = vendors.map((vendor, index) => {
                // Historical data
                let vendorData = Object.keys(chartData[vendor]).map(key => chartData[vendor][key].total_sales);
                
                // Add current data point
                const currentSales = testLeaderboardData[vendor] ? (testLeaderboardData[vendor].monthly || 0) : 0;
                vendorData.push(currentSales);

                // Define colors for each vendor
                const colors = [
                    'rgba(255, 99, 132, 0.7)',
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(255, 205, 86, 0.7)',
                    'rgba(75, 192, 192, 0.7)',
                    'rgba(153, 102, 255, 0.7)',
                    'rgba(255, 159, 64, 0.7)'
                ];

                const borderColors = [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 205, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)'
                ];

                return {
                    label: vendor,
                    data: vendorData,
                    backgroundColor: colors[index % colors.length],
                    borderColor: borderColors[index % borderColors.length],
                    borderWidth: 1
                };
            });

            // Create new chart
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: 'rgba(0, 0, 0, 0.8)',
                                callback: function(value) {
                                    return '₱' + value.toLocaleString();
                                }
                            }
                        },
                        x: {
                            ticks: {
                                color: 'rgba(0, 0, 0, 0.8)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: 'rgba(0, 0, 0, 0.8)'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ₱' + context.parsed.y.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }

        // Initialize chart when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createTestChart();
        });
    </script>
</body>
</html>