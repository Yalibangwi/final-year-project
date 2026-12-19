<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has venue admin role
if (!isLoggedIn() || !hasRole('venueadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Get date range from query parameters or default to current month
$start_date = $_GET['from'] ?? date('Y-m-01');
$end_date = $_GET['to'] ?? date('Y-m-t');

// Build WHERE clause for date filtering
$where = [];
$params = [];
if ($start_date && $end_date) {
    $where[] = "vb.event_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get venue utilization analytics
$stmt = $pdo->prepare("
    SELECT 
        v.name as venue_name,
        COUNT(vb.id) as total_bookings,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_hours ELSE 0 END) as total_hours,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_amount,
        (COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) / COUNT(vb.id) * 100) as approval_rate
    FROM venues v
    LEFT JOIN venue_bookings vb ON v.id = vb.venue_id
    $where_clause
    GROUP BY v.id, v.name
    ORDER BY total_bookings DESC
");
$stmt->execute($params);
$venue_analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get peak usage times
$stmt = $pdo->prepare("
    SELECT 
        HOUR(vb.start_time) as hour,
        COUNT(*) as bookings
    FROM venue_bookings vb
    $where_clause
    GROUP BY HOUR(vb.start_time)
    ORDER BY hour
");
$stmt->execute($params);
$peak_hours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(vb.event_date, '%Y-%m') as month,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as revenue
    FROM venue_bookings vb
    $where_clause
    GROUP BY DATE_FORMAT(vb.event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user behavior analytics
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(vb.id) as total_bookings,
        AVG(vb.total_amount) as avg_amount,
        SUM(vb.total_hours) as total_hours,
        MAX(vb.event_date) as last_booking
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    ORDER BY total_bookings DESC
    LIMIT 10
");
$stmt->execute($params);
$user_behavior = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="venue_analytics_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Venue Analytics Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Venue Utilization Analytics
    fputcsv($out, ['Venue Utilization Analytics']);
    fputcsv($out, ['Venue Name', 'Total Bookings', 'Approved Bookings', 'Total Hours', 'Average Amount', 'Approval Rate (%)']);
    foreach ($venue_analytics as $venue) {
        fputcsv($out, [
            $venue['venue_name'],
            $venue['total_bookings'],
            $venue['approved_bookings'],
            $venue['total_hours'],
            'K' . number_format($venue['avg_amount'] / 1000, 2),
            number_format($venue['approval_rate'], 1)
        ]);
    }
    fputcsv($out, ['']);
    
    // Peak Usage Times
    fputcsv($out, ['Peak Usage Times']);
    fputcsv($out, ['Hour', 'Bookings']);
    foreach ($peak_hours as $hour) {
        fputcsv($out, [
            date('g:i A', strtotime($hour['hour'] . ':00')),
            $hour['bookings']
        ]);
    }
    fputcsv($out, ['']);
    
    // Monthly Trends
    fputcsv($out, ['Monthly Trends']);
    fputcsv($out, ['Month', 'Total Bookings', 'Revenue']);
    foreach ($monthly_trends as $trend) {
        fputcsv($out, [
            date('F Y', strtotime($trend['month'] . '-01')),
            $trend['total_bookings'],
            'K' . number_format($trend['revenue'] / 1000, 2)
        ]);
    }
    fputcsv($out, ['']);
    
    // User Behavior Analytics
    fputcsv($out, ['User Behavior Analytics']);
    fputcsv($out, ['User Name', 'Total Bookings', 'Average Amount', 'Total Hours', 'Last Booking']);
    foreach ($user_behavior as $user) {
        fputcsv($out, [
            $user['full_name'],
            $user['total_bookings'],
            'K' . number_format($user['avg_amount'] / 1000, 2),
            $user['total_hours'],
            date('M j, Y', strtotime($user['last_booking']))
        ]);
    }
    
    fclose($out);
    exit();
}

require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Analytics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Advanced analytics and insights for venue management optimization</p>
        </div>

        <!-- Date Filter -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <form method="GET" style="display: flex; gap: 20px; align-items: end; flex-wrap: wrap;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date:</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($start_date) ?>" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date:</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($end_date) ?>" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <button type="submit" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Analytics</button>
                <a href="venue_analytics.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Analytics Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Venue Utilization Chart -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Venue Utilization</h3>
                </div>

                <?php if (!empty($venue_analytics)): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($venue_analytics as $venue): ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <h4 style="margin: 0; color: #2c3e50; font-size: 16px;"><?= htmlspecialchars($venue['venue_name']) ?></h4>
                                    <span style="background: #3498db; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?= number_format($venue['approval_rate'], 1) ?>% Approval
                                    </span>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
                                    <div>
                                        <span style="color: #7f8c8d;">Total Bookings:</span>
                                        <strong style="color: #2c3e50;"><?= number_format($venue['total_bookings']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Approved:</span>
                                        <strong style="color: #27ae60;"><?= number_format($venue['approved_bookings']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Total Hours:</span>
                                        <strong style="color: #2c3e50;"><?= number_format($venue['total_hours']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Avg Amount:</span>
                                        <strong style="color: #e74c3c;">K<?= number_format($venue['avg_amount'], 2) ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No venue data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Peak Usage Hours -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Peak Usage Hours</h3>
                </div>

                <?php if (!empty($peak_hours)): ?>
                    <div style="height: 300px; position: relative;">
                        <canvas id="peakHoursChart"></canvas>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No peak hour data available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Trends and User Behavior -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Monthly Trends -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Monthly Revenue Trends</h3>
                </div>

                <?php if (!empty($monthly_trends)): ?>
                    <div class="chart-container" style="height: 300px; position: relative;">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-bar" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No trend data available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- User Behavior -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Users by Activity</h3>
                </div>

                <?php if (!empty($user_behavior)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($user_behavior as $index => $user): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f8f9fa;">
                                <div style="display: flex; align-items: center;">
                                    <div style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); color: white; width: 25px; height: 25px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; margin-right: 12px; font-size: 12px;">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: #2c3e50; font-size: 14px;"><?= htmlspecialchars($user['full_name']) ?></div>
                                        <div style="font-size: 12px; color: #7f8c8d;"><?= $user['total_bookings'] ?> bookings</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #f39c12;">K<?= number_format($user['avg_amount'], 2) ?></div>
                                    <div style="font-size: 11px; color: #7f8c8d;"><?= $user['total_hours'] ?> hours</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No user behavior data available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Analytics</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="?from=<?= urlencode($start_date) ?>&to=<?= urlencode($end_date) ?>&export=csv" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </a>
                <button onclick="printAnalytics()" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-print" style="margin-right: 8px;"></i>Print Analytics
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
function printAnalytics() {
    window.print();
}

// Prepare data for charts
<?php if (!empty($peak_hours)): ?>
// Peak Hours Data - Complete 24-hour data like Venue Usage Report
const peakHoursData = {
    labels: [
        <?php for ($hour = 0; $hour < 24; $hour++): ?>
            '<?= sprintf('%02d:00', $hour) ?>'<?= $hour < 23 ? ',' : '' ?>
        <?php endfor; ?>
    ],
    datasets: [{
        label: 'Bookings',
        data: [
            <?php for ($hour = 0; $hour < 24; $hour++): ?>
                <?php 
                $hour_data = array_filter($peak_hours, function($item) use ($hour) {
                    return $item['hour'] == $hour;
                });
                $bookings = !empty($hour_data) ? reset($hour_data)['bookings'] : 0;
                ?>
                <?= $bookings ?><?= $hour < 23 ? ',' : '' ?>
            <?php endfor; ?>
        ],
        borderColor: 'rgb(231, 76, 60)',
        backgroundColor: 'rgba(231, 76, 60, 0.1)',
        borderWidth: 3,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: 'rgb(231, 76, 60)',
        pointBorderColor: 'rgb(231, 76, 60)',
        pointRadius: 4,
        pointHoverRadius: 6
    }]
};

// Create Peak Hours Line Chart
const peakHoursCtx = document.getElementById('peakHoursChart').getContext('2d');
new Chart(peakHoursCtx, {
    type: 'line',
    data: peakHoursData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: 'white',
                bodyColor: 'white',
                borderColor: 'rgb(231, 76, 60)',
                borderWidth: 1,
                callbacks: {
                    label: function(context) {
                        return 'Bookings: ' + context.parsed.y;
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)'
                },
                ticks: {
                    color: '#666',
                    maxTicksLimit: 12
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)'
                },
                ticks: {
                    color: '#666',
                    stepSize: 1
                }
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    }
});
<?php endif; ?>

<?php if (!empty($monthly_trends)): ?>
// Monthly Trends Data - Pie Chart with Real-time Updates
let monthlyTrendsChart;

// Color palette for the pie chart
const monthlyColors = [
    'rgba(52, 152, 219, 0.8)',
    'rgba(39, 174, 96, 0.8)',
    'rgba(230, 126, 34, 0.8)',
    'rgba(155, 89, 182, 0.8)',
    'rgba(231, 76, 60, 0.8)',
    'rgba(241, 196, 15, 0.8)',
    'rgba(149, 165, 166, 0.8)',
    'rgba(26, 188, 156, 0.8)',
    'rgba(46, 204, 113, 0.8)',
    'rgba(52, 73, 94, 0.8)',
    'rgba(127, 140, 141, 0.8)',
    'rgba(142, 68, 173, 0.8)'
];

const monthlyBorderColors = [
    'rgb(52, 152, 219)',
    'rgb(39, 174, 96)',
    'rgb(230, 126, 34)',
    'rgb(155, 89, 182)',
    'rgb(231, 76, 60)',
    'rgb(241, 196, 15)',
    'rgb(149, 165, 166)',
    'rgb(26, 188, 156)',
    'rgb(46, 204, 113)',
    'rgb(52, 73, 94)',
    'rgb(127, 140, 141)',
    'rgb(142, 68, 173)'
];

// Initial data
const initialMonthlyTrendsData = {
    labels: [
        <?php foreach ($monthly_trends as $index => $trend): ?>
            '<?= date('M Y', strtotime($trend['month'] . '-01')) ?>'<?= $index < count($monthly_trends) - 1 ? ',' : '' ?>
        <?php endforeach; ?>
    ],
    datasets: [{
        data: [
            <?php foreach ($monthly_trends as $index => $trend): ?>
                <?= $trend['revenue'] ?><?= $index < count($monthly_trends) - 1 ? ',' : '' ?>
            <?php endforeach; ?>
        ],
        backgroundColor: monthlyColors.slice(0, <?= count($monthly_trends) ?>),
        borderColor: monthlyBorderColors.slice(0, <?= count($monthly_trends) ?>),
        borderWidth: 2,
        hoverOffset: 4
    }]
};

// Function to update chart data
function updateMonthlyTrendsChart() {
    const fromDate = document.querySelector('input[name="from"]').value || '<?= $start_date ?>';
    const toDate = document.querySelector('input[name="to"]').value || '<?= $end_date ?>';
    
    fetch(`get_monthly_trends_data.php?from=${fromDate}&to=${toDate}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update chart data
                monthlyTrendsChart.data.labels = data.data.labels;
                monthlyTrendsChart.data.datasets[0].data = data.data.revenue;
                
                // Update colors to match new data length
                const dataLength = data.data.labels.length;
                monthlyTrendsChart.data.datasets[0].backgroundColor = monthlyColors.slice(0, dataLength);
                monthlyTrendsChart.data.datasets[0].borderColor = monthlyBorderColors.slice(0, dataLength);
                
                // Update the chart
                monthlyTrendsChart.update('active');
                
                // Show update timestamp
                showUpdateNotification('Monthly trends updated at ' + data.timestamp);
            } else {
                console.error('Error fetching monthly trends data:', data.error);
            }
        })
        .catch(error => {
            console.error('Error fetching monthly trends data:', error);
        });
}

// Create Monthly Trends Pie Chart
const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
monthlyTrendsChart = new Chart(monthlyTrendsCtx, {
    type: 'pie',
    data: initialMonthlyTrendsData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true,
                    color: '#333',
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: 'white',
                bodyColor: 'white',
                borderColor: 'rgba(255, 255, 255, 0.2)',
                borderWidth: 1,
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        const revenue = context.parsed;
                        const formattedRevenue = revenue >= 1000 ? 'K' + (revenue / 1000).toFixed(2) : revenue.toFixed(2);
                        return context.label + ': K' + revenue.toFixed(2) + ' revenue (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Auto-refresh every 30 seconds
setInterval(updateMonthlyTrendsChart, 30000);

// Function to show update notification
function showUpdateNotification(message) {
    // Create notification element
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        z-index: 1000;
        font-size: 14px;
        font-weight: 500;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.style.opacity = '1';
        notification.style.transform = 'translateX(0)';
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>
