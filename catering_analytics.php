<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has catering admin role
if (!isLoggedIn() || !hasRole('cateringadmin')) {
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
    $where[] = "cr.event_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get catering utilization analytics
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(COALESCE(cr.menu_type, 'No Menu'), 
               CASE WHEN cr.special_requirements IS NOT NULL AND cr.special_requirements != '' 
                    THEN CONCAT(' | ', cr.special_requirements) 
                    ELSE '' END) as menu_type,
        COUNT(cr.id) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE NULL END) as avg_amount,
        (COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) / COUNT(cr.id) * 100) as approval_rate
    FROM catering_requests cr
    $where_clause
    GROUP BY cr.menu_type, cr.special_requirements
    ORDER BY total_requests DESC
");
$stmt->execute($params);
$catering_analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get peak usage times
$stmt = $pdo->prepare("
    SELECT 
        HOUR(cr.start_time) as hour,
        COUNT(*) as requests
    FROM catering_requests cr
    $where_clause
    GROUP BY HOUR(cr.start_time)
    ORDER BY hour
");
$stmt->execute($params);
$peak_hours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(cr.event_date, '%Y-%m') as month,
        COUNT(*) as total_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as revenue
    FROM catering_requests cr
    $where_clause
    GROUP BY DATE_FORMAT(cr.event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user behavior analytics
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(cr.id) as total_requests,
        AVG(cr.total_amount) as avg_amount,
        SUM(cr.total_amount) as total_spent,
        MAX(cr.event_date) as last_request
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    ORDER BY total_requests DESC
    LIMIT 10
");
$stmt->execute($params);
$user_behavior = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get event type popularity
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(COALESCE(cr.menu_type, 'No Menu'), 
               CASE WHEN cr.special_requirements IS NOT NULL AND cr.special_requirements != '' 
                    THEN CONCAT(' | ', cr.special_requirements) 
                    ELSE '' END) as menu_type,
        COUNT(*) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests,
        AVG(cr.number_of_guests) as avg_people
    FROM catering_requests cr
    $where_clause
    GROUP BY cr.menu_type, cr.special_requirements
    ORDER BY total_requests DESC
");
$stmt->execute($params);
$event_popularity = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Catering Analytics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Advanced analytics and insights for catering management optimization</p>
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
                <button type="submit" style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Analytics</button>
                <a href="catering_analytics.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Analytics Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Event Type Analytics -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Event Type Performance</h3>
                </div>

                <?php if (!empty($catering_analytics)): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($catering_analytics as $event): ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <div style="margin: 0; color: #495057; font-size: 13px; line-height: 1.5; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-wrap; font-family: 'Courier New', monospace; max-height: 100px; overflow-y: auto;"><?= htmlspecialchars($event['menu_type']) ?></div>
                                    <span style="background: #e67e22; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?= number_format($event['approval_rate'], 1) ?>% Approval
                                    </span>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
                                    <div>
                                        <span style="color: #7f8c8d;">Total Requests:</span>
                                        <strong style="color: #2c3e50;"><?= number_format($event['total_requests']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Approved:</span>
                                        <strong style="color: #27ae60;"><?= number_format($event['approved_requests']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Total Revenue:</span>
                                        <strong style="color: #e74c3c;">K<?= number_format($event['total_revenue'], 2) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Avg Amount:</span>
                                        <strong style="color: #e67e22;">K<?= number_format($event['avg_amount'], 2) ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No catering data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Peak Catering Hours -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Peak Catering Hours</h3>
                </div>

                <?php if (!empty($peak_hours)): ?>
                    <div style="position: relative; height: 300px;">
                        <canvas id="peakHoursChart"></canvas>
                    </div>
                    <div id="peakHoursLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-clock" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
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
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Monthly Trends</h3>
                </div>

                <?php if (!empty($monthly_trends)): ?>
                    <div style="position: relative; height: 300px;">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                    <div id="monthlyTrendsLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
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
                                        <div style="font-size: 12px; color: #7f8c8d;"><?= $user['total_requests'] ?> requests</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #f39c12;">K<?= number_format($user['total_spent'], 2) ?></div>
                                    <div style="font-size: 11px; color: #7f8c8d;"><?= number_format($user['avg_amount'], 2) ?> avg</div>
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

        <!-- Event Popularity -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Event Type Popularity</h3>
            </div>

            <?php if (!empty($event_popularity)): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                                            <?php foreach ($event_popularity as $event): ?>
                            <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #9b59b6;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                    <div style="margin: 0; color: #495057; font-size: 13px; line-height: 1.5; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-wrap; font-family: 'Courier New', monospace; max-height: 100px; overflow-y: auto;"><?= htmlspecialchars($event['menu_type']) ?></div>
                                    <span style="background: #9b59b6; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?= number_format($event['total_requests']) ?> requests
                                    </span>
                                </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
                                <div>
                                    <span style="color: #7f8c8d;">Approved:</span>
                                    <strong style="color: #27ae60;"><?= number_format($event['approved_requests']) ?></strong>
                                </div>
                                <div>
                                    <span style="color: #7f8c8d;">Avg People:</span>
                                    <strong style="color: #e67e22;"><?= number_format($event['avg_people'], 0) ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="color: #666; padding: 40px; text-align: center;">
                    <i class="fas fa-calendar" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No event popularity data available.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Analytics</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <button onclick="exportToCSV()" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </button>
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
// Chart instances
let peakHoursChart = null;
let monthlyTrendsChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
];

// Initialize charts
function initializeCharts() {
    // Peak Hours Chart
    const peakHoursData = <?= json_encode($peak_hours) ?>;
    if (peakHoursData && peakHoursData.length > 0) {
        createPeakHoursChart(peakHoursData);
    }
    
    // Monthly Trends Chart
    const monthlyTrendsData = <?= json_encode($monthly_trends) ?>;
    if (monthlyTrendsData && monthlyTrendsData.length > 0) {
        createMonthlyTrendsChart(monthlyTrendsData);
    } else {
        console.log('No monthly trends data available');
    }
}

// Create Peak Hours Line Chart
function createPeakHoursChart(data) {
    const canvas = document.getElementById('peakHoursChart');
    if (!canvas) {
        console.error('Peak hours chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    // Prepare data for line chart - Hours from 07:00 to 19:00
    const labels = [];
    const values = [];
    
    // Create data for hours 7 to 19 (07:00 to 19:00)
    for (let hour = 7; hour <= 19; hour++) {
        labels.push(`${hour.toString().padStart(2, '0')}:00`);
        
        // Find data for this hour
        const hourData = data.find(item => parseInt(item.hour) === hour);
        values.push(hourData ? parseInt(hourData.requests) || 0 : 0);
    }
    
    if (peakHoursChart) {
        peakHoursChart.destroy();
    }
    
    peakHoursChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Catering Requests',
                data: values,
                borderColor: 'rgb(52, 152, 219)',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: 'rgb(52, 152, 219)',
                pointBorderColor: 'rgb(52, 152, 219)',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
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
                    borderColor: 'rgb(52, 152, 219)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return 'Requests: ' + context.parsed.y;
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
    
    // Clear the legend since we don't need it for line chart
    const legendContainer = document.getElementById('peakHoursLegend');
    if (legendContainer) {
        legendContainer.innerHTML = '';
    }
}

// Create Monthly Trends Pie Chart
function createMonthlyTrendsChart(data) {
    const canvas = document.getElementById('monthlyTrendsChart');
    if (!canvas) {
        console.error('Monthly trends chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    // Prepare data for pie chart
    const labels = data.map(item => {
        const date = new Date(item.month + '-01');
        return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
    });
    const values = data.map(item => parseFloat(item.revenue) || 0);
    const colors = chartColors.slice(0, data.length);
    
    if (monthlyTrendsChart) {
        monthlyTrendsChart.destroy();
    }
    
    monthlyTrendsChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: colors.map(color => color + '80'),
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false // We'll create custom legend
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: K${value.toFixed(2)} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 1000
            }
        }
    });
    
    // Create custom legend
    createCustomLegend('monthlyTrendsLegend', labels, colors, values);
}

// Create custom legend
function createCustomLegend(containerId, labels, colors, values) {
    const container = document.getElementById(containerId);
    if (!container) {
        console.error(`Legend container ${containerId} not found`);
        return;
    }
    
    container.innerHTML = '';
    
    labels.forEach((label, index) => {
        const legendItem = document.createElement('div');
        legendItem.style.cssText = `
            display: flex; 
            align-items: center; 
            margin: 5px; 
            padding: 8px 12px; 
            background: #ffffff; 
            border: 1px solid #e9ecef; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 500; 
            color: #495057; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        `;
        
        // Add hover effect
        legendItem.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 8px rgba(0,0,0,0.15)';
        });
        
        legendItem.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
        });
        
        const colorBox = document.createElement('div');
        colorBox.style.cssText = `
            width: 14px; 
            height: 14px; 
            background: ${colors[index]}; 
            border-radius: 50%; 
            margin-right: 10px; 
            border: 2px solid #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        `;
        
        const labelText = document.createElement('span');
        labelText.textContent = `${label}: ${values[index]}`;
        labelText.style.cssText = 'color: #495057; font-weight: 500;';
        
        legendItem.appendChild(colorBox);
        legendItem.appendChild(labelText);
        container.appendChild(legendItem);
    });
}

// Update charts with new data
function updateCharts() {
    fetch('get_catering_analytics_data.php?' + new URLSearchParams({
        from: document.querySelector('input[name="from"]')?.value || '',
        to: document.querySelector('input[name="to"]')?.value || ''
    }))
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update Peak Hours Chart
            if (data.peak_hours && data.peak_hours.length > 0) {
                createPeakHoursChart(data.peak_hours);
            }
            
            // Update Monthly Trends Chart
            if (data.monthly_trends && data.monthly_trends.length > 0) {
                createMonthlyTrendsChart(data.monthly_trends);
            }
        }
    })
    .catch(error => {
        console.log('Error updating charts:', error);
    });
}

function exportToCSV() {
    // Implementation for CSV export
    alert('CSV export functionality will be implemented here.');
}

function printAnalytics() {
    window.print();
}

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    
    // Update charts every 30 seconds
    setInterval(updateCharts, 30000);
    
    // Update charts when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateCharts();
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>


