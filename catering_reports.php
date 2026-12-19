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

// Get comprehensive catering usage data
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(COALESCE(cr.menu_type, 'No Menu'), 
               CASE WHEN cr.special_requirements IS NOT NULL AND cr.special_requirements != '' 
                    THEN CONCAT(' | ', cr.special_requirements) 
                    ELSE '' END) as menu_type,
        COUNT(cr.id) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests,
        COUNT(CASE WHEN cr.status = 'declined' THEN 1 END) as declined_requests,
        COUNT(CASE WHEN cr.status = 'pending' THEN 1 END) as pending_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE NULL END) as avg_amount,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.number_of_guests ELSE 0 END) as total_people
    FROM catering_requests cr
    $where_clause
    GROUP BY cr.menu_type, cr.special_requirements
    ORDER BY total_requests DESC
");
$stmt->execute($params);
$catering_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get overall statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN cr.status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN cr.status = 'pending' THEN 1 END) as pending_count,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as avg_amount,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.number_of_guests ELSE 0 END) as total_people
    FROM catering_requests cr
    $where_clause
");
$stmt->execute($params);
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get daily usage data for chart
$stmt = $pdo->prepare("
    SELECT
        cr.event_date as date,
        COUNT(*) as requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as revenue
    FROM catering_requests cr
    $where_clause
    GROUP BY cr.event_date
    ORDER BY date
");
$stmt->execute($params);
$daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by requests
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(cr.id) as total_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_spent
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    ORDER BY total_requests DESC
    LIMIT 10
");
$stmt->execute($params);
$top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include the header
require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Catering Usage Reports</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive analytics and insights for catering management</p>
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
                <button type="submit" style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Report</button>
                <a href="catering_reports.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Requests</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($overall_stats['total_requests']) ?></div>
                    </div>
                    <i class="fas fa-utensils" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Approved Requests</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($overall_stats['approved_count']) ?></div>
                    </div>
                    <i class="fas fa-check-circle" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Revenue</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($overall_stats['total_revenue'], 2) ?></div>
                    </div>
                    <i class="fas fa-dollar-sign" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total People</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($overall_stats['total_people']) ?></div>
                    </div>
                    <i class="fas fa-users" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Daily Usage Chart -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Daily Usage Trends</h3>
                </div>

                <?php if (!empty($daily_data)): ?>
                    <div style="position: relative; height: 300px;">
                        <canvas id="dailyUsageChart"></canvas>
                    </div>
                    <div id="dailyUsageLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-bar" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Users -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Users by Requests</h3>
                </div>

                <?php if (!empty($top_users)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($top_users as $index => $user): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px 0; border-bottom: 1px solid #f8f9fa;">
                                <div style="display: flex; align-items: center;">
                                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; margin-right: 15px;">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($user['full_name']) ?></div>
                                        <div style="font-size: 12px; color: #7f8c8d;"><?= $user['total_requests'] ?> requests</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #27ae60;">K<?= number_format($user['total_spent'], 2) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No user data available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Event Type Performance Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Event Type Performance Breakdown</h2>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                    <thead>
                        <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white;">
                            <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Menu Type</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Requests</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Approved</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Declined</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Pending</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Revenue</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">People</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($catering_data as $event): ?>
                            <tr style="border-bottom: 1px solid #f8f9fa;">
                                <td style="padding: 16px 14px; color: #2c3e50; max-width: 300px;">
                                    <div style="color: #495057; font-size: 13px; line-height: 1.5; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-wrap; font-family: 'Courier New', monospace; max-height: 100px; overflow-y: auto;"><?= htmlspecialchars($event['menu_type']) ?></div>
                                </td>
                                <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($event['total_requests']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #27ae60; font-weight: 600;"><?= number_format($event['approved_requests']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #e74c3c; font-weight: 600;"><?= number_format($event['declined_requests']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #f39c12; font-weight: 600;"><?= number_format($event['pending_requests']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #2c3e50; font-weight: 600;">K<?= number_format($event['total_revenue'], 2) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($event['total_people']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Options</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <button onclick="exportToCSV()" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </button>
                <button onclick="printReport()" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-print" style="margin-right: 8px;"></i>Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Chart instances
let dailyUsageChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
];

// Initialize charts
function initializeReportsCharts() {
    const dailyUsageData = <?= json_encode($daily_data) ?>;
    if (dailyUsageData && dailyUsageData.length > 0) {
        createDailyUsageChart(dailyUsageData);
    }
}

// Create Daily Usage Pie Chart
function createDailyUsageChart(data) {
    const canvas = document.getElementById('dailyUsageChart');
    if (!canvas) {
        console.error('Daily usage chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    // Prepare data for pie chart
    const labels = data.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const values = data.map(item => parseInt(item.requests) || 0);
    const colors = chartColors.slice(0, data.length);
    
    if (dailyUsageChart) {
        dailyUsageChart.destroy();
    }
    
    dailyUsageChart = new Chart(ctx, {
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
                            return `${label}: ${value} requests (${percentage}%)`;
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
    createCustomLegend('dailyUsageLegend', labels, colors, values);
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
function updateReportsCharts() {
    fetch('get_catering_reports_data.php')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.daily_data && data.daily_data.length > 0) {
            createDailyUsageChart(data.daily_data);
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

function printReport() {
    window.print();
}

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeReportsCharts();
    
    // Update charts every 30 seconds
    setInterval(updateReportsCharts, 30000);
    
    // Update charts when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateReportsCharts();
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>


