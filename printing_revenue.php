<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Get date range from query parameters or default to current month
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Get revenue statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
        SUM(CASE WHEN status = 'approved' THEN total_amount ELSE 0 END) as approved_revenue,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_requests,
        SUM(CASE WHEN status = 'declined' THEN total_amount ELSE 0 END) as declined_revenue
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get daily revenue data for chart
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ? AND status IN ('approved', 'completed')
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by revenue
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        u.email,
        COUNT(pr.id) as total_requests,
        SUM(pr.total_amount) as total_spent
    FROM printing_requests pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.created_at BETWEEN ? AND ? AND pr.status IN ('approved', 'completed')
    GROUP BY pr.user_id
    ORDER BY total_spent DESC
    LIMIT 10
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly revenue trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        AVG(total_amount) as avg_amount
    FROM printing_requests 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) AND status IN ('approved', 'completed')
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="printing_revenue_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Printing Revenue Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Revenue Statistics
    fputcsv($out, ['Revenue Statistics']);
    fputcsv($out, ['Total Requests', $stats['total_requests'] ?? 0]);
    fputcsv($out, ['Total Revenue', formatCurrency($stats['total_revenue'] ?? 0)]);
    fputcsv($out, ['Average Amount', formatCurrency($stats['avg_amount'] ?? 0)]);
    fputcsv($out, ['Approved Requests', $stats['approved_requests'] ?? 0]);
    fputcsv($out, ['Approved Revenue', formatCurrency($stats['approved_revenue'] ?? 0)]);
    fputcsv($out, ['Declined Requests', $stats['declined_requests'] ?? 0]);
    fputcsv($out, ['Declined Revenue', formatCurrency($stats['declined_revenue'] ?? 0)]);
    fputcsv($out, ['']);
    
    // Daily Revenue Data
    fputcsv($out, ['Daily Revenue Data']);
    fputcsv($out, ['Date', 'Requests', 'Revenue']);
    foreach ($daily_data as $row) {
        fputcsv($out, [date('M j, Y', strtotime($row['date'])), $row['requests'], formatCurrency($row['revenue'])]);
    }
    fputcsv($out, ['']);
    
    // Top Users by Revenue
    fputcsv($out, ['Top Users by Revenue']);
    fputcsv($out, ['User Name', 'Email', 'Total Requests', 'Total Spent']);
    foreach ($top_users as $row) {
        fputcsv($out, [$row['full_name'], $row['email'], $row['total_requests'], formatCurrency($row['total_spent'])]);
    }
    fputcsv($out, ['']);
    
    // Monthly Revenue Trends
    fputcsv($out, ['Monthly Revenue Trends (Last 12 Months)']);
    fputcsv($out, ['Month', 'Requests', 'Revenue', 'Average Amount']);
    foreach ($monthly_trends as $row) {
        fputcsv($out, [
            date('F Y', strtotime($row['month'] . '-01')),
            $row['requests'],
            formatCurrency($row['revenue']),
            formatCurrency($row['avg_amount'])
        ]);
    }
    
    fclose($out);
    exit();
}

// Include the header
require_once 'header_printing_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Printing Revenue Reports</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive financial analysis and revenue tracking for printing services</p>
        </div>

        <!-- Date Range Filter -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <form method="GET" style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                <div>
                    <label for="start_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date:</label>
                    <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                </div>
                <div>
                    <label for="end_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date:</label>
                    <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                </div>
                <div style="align-self: end;">
                    <button type="submit" style="background: #007bff; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; margin-right: 10px;">
                        Generate Revenue
                    </button>
                    <button type="reset" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500;">
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Revenue Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Revenue</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= formatCurrency($stats['total_revenue'] ?? 0) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Period: <?= date('M j', strtotime($start_date)) ?> - <?= date('M j, Y', strtotime($end_date)) ?></div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-print" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #007bff; margin: 0;"><?= $stats['total_requests'] ?? 0 ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">All Requests</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-chart-line" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Average Amount</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;"><?= formatCurrency($stats['avg_amount'] ?? 0) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Per Request</div>
            </div>
        </div>

        <!-- Revenue Chart -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Daily Revenue Trend</h2>
            </div>
            
            <?php if (empty($daily_data)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Revenue Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No revenue data available for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="position: relative; height: 300px;">
                    <canvas id="dailyRevenueChart"></canvas>
                        </div>
                <div id="dailyRevenueLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
            <?php endif; ?>
        </div>

        <!-- Top Users by Revenue -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Top Users by Revenue</h2>
            </div>

            <?php if (empty($top_users)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No User Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No user revenue data available for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Rank</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Requests</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Spent</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Average per Request</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_users as $index => $user): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px;">
                                            <?php if ($index < 3): ?>
                                                <span style="color: <?= $index == 0 ? '#ffd700' : ($index == 1 ? '#c0c0c0' : '#cd7f32') ?>;"><?= $index + 1 ?></span>
                                            <?php else: ?>
                                                <?= $index + 1 ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; flex-direction: column;">
                                            <div style="font-weight: 700; color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($user['full_name']) ?></div>
                                            <div style="font-size: 12px; color: #6c757d;"><?= htmlspecialchars($user['email']) ?></div>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                            <?= htmlspecialchars($user['total_requests']) ?> requests
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #28a745; font-weight: 600;"><?= formatCurrency($user['total_spent']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #6c757d; font-weight: 500;"><?= formatCurrency($user['total_spent'] / $user['total_requests']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Options -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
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
function exportToCSV() {
    // Get current date range from the form
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    // Build the export URL with current date range
    const exportUrl = `?start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}&export=csv`;
    
    // Trigger the CSV download
    window.location.href = exportUrl;
}

function printReport() {
    window.print();
}

// Chart instances
let dailyRevenueChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
];

// Initial data from PHP
<?php if (!empty($daily_data)): ?>
const dailyRevenueData = <?= json_encode($daily_data) ?>;

// Initialize charts
function initializeRevenueCharts() {
    if (dailyRevenueData && dailyRevenueData.length > 0) {
        createDailyRevenueChart(dailyRevenueData);
    } else {
        console.log('No daily revenue data available');
    }
}

// Create Daily Revenue Pie Chart
function createDailyRevenueChart(data) {
    const canvas = document.getElementById('dailyRevenueChart');
    if (!canvas) {
        console.error('Daily revenue chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    // Prepare data for pie chart
    const labels = data.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const values = data.map(item => parseFloat(item.revenue) || 0);
    const colors = chartColors.slice(0, data.length);
    
    if (dailyRevenueChart) {
        dailyRevenueChart.destroy();
    }
    
    dailyRevenueChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6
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
    createCustomLegend('dailyRevenueLegend', labels, colors, values);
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
        labelText.textContent = `${label}: K${values[index].toFixed(2)}`;
        labelText.style.cssText = 'color: #495057; font-weight: 500;';
        
        legendItem.appendChild(colorBox);
        legendItem.appendChild(labelText);
        container.appendChild(legendItem);
    });
}

// Update charts with new data
function updateRevenueCharts() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    fetch(`get_daily_revenue_data.php?start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.length > 0) {
                createDailyRevenueChart(data.data);
            }
        })
        .catch(error => {
            console.log('Error updating charts:', error);
        });
}

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeRevenueCharts();
    
    // Update charts every 30 seconds
    setInterval(updateRevenueCharts, 30000);
    
    // Update charts when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateRevenueCharts();
        }
    });
});
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>
