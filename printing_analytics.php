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

// Get comprehensive analytics data
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount,
        MIN(total_amount) as min_amount,
        MAX(total_amount) as max_amount
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$analytics = $stmt->fetch(PDO::FETCH_ASSOC);

// Get monthly trends for the last 12 months
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        AVG(total_amount) as avg_amount
    FROM printing_requests 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get status distribution
$stmt = $pdo->prepare("
    SELECT 
        status,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM printing_requests WHERE created_at BETWEEN ? AND ?), 2) as percentage
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ?
    GROUP BY status
    ORDER BY count DESC
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59', $start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$status_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user activity patterns
$stmt = $pdo->prepare("
    SELECT 
        u.role,
        COUNT(pr.id) as total_requests,
        SUM(pr.total_amount) as total_spent,
        AVG(pr.total_amount) as avg_spent
    FROM printing_requests pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.created_at BETWEEN ? AND ?
    GROUP BY u.role
    ORDER BY total_requests DESC
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$user_patterns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get peak usage hours
$stmt = $pdo->prepare("
    SELECT 
        HOUR(created_at) as hour,
        COUNT(*) as requests
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ?
    GROUP BY HOUR(created_at)
    ORDER BY requests DESC
    LIMIT 5
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$peak_hours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="printing_analytics_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Printing Analytics Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Analytics
    fputcsv($out, ['Overall Analytics']);
    fputcsv($out, ['Total Requests', $analytics['total_requests'] ?? 0]);
    fputcsv($out, ['Total Revenue', formatCurrency($analytics['total_revenue'] ?? 0)]);
    fputcsv($out, ['Average Amount', formatCurrency($analytics['avg_amount'] ?? 0)]);
    fputcsv($out, ['Min Amount', formatCurrency($analytics['min_amount'] ?? 0)]);
    fputcsv($out, ['Max Amount', formatCurrency($analytics['max_amount'] ?? 0)]);
    fputcsv($out, ['Completed Rate', ($analytics['total_requests'] > 0 ? round(($analytics['completed_count'] / $analytics['total_requests']) * 100, 1) : 0) . '%']);
    fputcsv($out, ['']);
    
    // Status Distribution
    fputcsv($out, ['Status Distribution']);
    fputcsv($out, ['Status', 'Count', 'Percentage']);
    foreach ($status_distribution as $row) {
        fputcsv($out, [$row['status'], $row['count'], $row['percentage'] . '%']);
    }
    fputcsv($out, ['']);
    
    // Monthly Trends
    fputcsv($out, ['Monthly Trends (Last 12 Months)']);
    fputcsv($out, ['Month', 'Requests', 'Revenue', 'Average Amount']);
    foreach ($monthly_trends as $row) {
        fputcsv($out, [
            date('F Y', strtotime($row['month'] . '-01')),
            $row['requests'],
            formatCurrency($row['revenue']),
            formatCurrency($row['avg_amount'])
        ]);
    }
    fputcsv($out, ['']);
    
    // User Activity Patterns
    fputcsv($out, ['User Activity Patterns']);
    fputcsv($out, ['Role', 'Total Requests', 'Total Spent', 'Average Spent']);
    foreach ($user_patterns as $row) {
        fputcsv($out, [$row['role'], $row['total_requests'], formatCurrency($row['total_spent']), formatCurrency($row['avg_spent'])]);
    }
    fputcsv($out, ['']);
    
    // Peak Usage Hours
    fputcsv($out, ['Peak Usage Hours']);
    fputcsv($out, ['Hour', 'Requests']);
    foreach ($peak_hours as $row) {
        fputcsv($out, [date('g:i A', strtotime($row['hour'] . ':00')), $row['requests']]);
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
        <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Printing Analytics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Advanced analytics and insights for printing service optimization</p>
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
                        Generate Analytics
                    </button>
                    <button type="reset" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500;">
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Key Metrics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-print" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Requests</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #007bff; margin: 0;"><?= $analytics['total_requests'] ?? 0 ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Revenue</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #28a745; margin: 0;"><?= formatCurrency($analytics['total_revenue'] ?? 0) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-chart-line" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Avg Amount</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #ffc107; margin: 0;"><?= formatCurrency($analytics['avg_amount'] ?? 0) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-percentage" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Completed Rate</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #17a2b8; margin: 0;">
                    <?= $analytics['total_requests'] > 0 ? round(($analytics['completed_count'] / $analytics['total_requests']) * 100, 1) : 0 ?>%
                </p>
            </div>
        </div>

        <!-- Status Distribution Chart -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Request Status Distribution</h2>
            </div>
            
            <?php if (empty($status_distribution)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Data Available</h3>
                    <p style="margin: 0; font-size: 1.1em;">No status distribution data for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <?php foreach ($status_distribution as $status): ?>
                        <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 12px; border: 2px solid #e9ecef;">
                            <div style="font-size: 2.5em; font-weight: bold; color: 
                                <?= $status['status'] === 'approved' ? '#28a745' : 
                                   ($status['status'] === 'pending' ? '#ffc107' : 
                                   ($status['status'] === 'declined' ? '#dc3545' : '#6c757d')) ?>;">
                                <?= $status['count'] ?>
                            </div>
                            <div style="font-size: 1.2em; font-weight: 600; color: #333; margin: 8px 0; text-transform: capitalize;">
                                <?= htmlspecialchars($status['status']) ?>
                            </div>
                            <div style="font-size: 1em; color: #6c757d;">
                                <?= $status['percentage'] ?>%
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Monthly Trends -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Monthly Trends (Last 12 Months)</h2>
            </div>
            
            <?php if (empty($monthly_trends)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Trend Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No monthly trend data available.</p>
                </div>
            <?php else: ?>
                <div style="position: relative; height: 300px;">
                    <canvas id="monthlyTrendsChart"></canvas>
                </div>
                <div id="monthlyTrendsLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
            <?php endif; ?>
        </div>

        <!-- User Activity Patterns -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">User Activity by Role</h2>
            </div>

            <?php if (empty($user_patterns)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No User Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No user activity data available for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User Role</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Requests</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Spent</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Average Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_patterns as $index => $pattern): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px; text-transform: capitalize;">
                                            <?= htmlspecialchars($pattern['role']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                            <?= htmlspecialchars($pattern['total_requests']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #28a745; font-weight: 600;"><?= formatCurrency($pattern['total_spent']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #6c757d; font-weight: 500;"><?= formatCurrency($pattern['avg_spent']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Peak Usage Hours -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Peak Usage Hours</h2>
            </div>

            <?php if (empty($peak_hours)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Time Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No peak usage hour data available for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="position: relative; height: 300px;">
                    <canvas id="peakHoursChart"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Options -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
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
let monthlyTrendsChart = null;
let peakHoursChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
];

// Initial data from PHP
<?php if (!empty($monthly_trends)): ?>
const monthlyTrendsData = <?= json_encode($monthly_trends) ?>;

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
    createCustomLegend('monthlyTrendsLegend', labels, colors, values);
}
<?php endif; ?>

<?php if (!empty($peak_hours)): ?>
const peakHoursData = <?= json_encode($peak_hours) ?>;

// Create Peak Hours Line Chart
function createPeakHoursChart(data) {
    const canvas = document.getElementById('peakHoursChart');
    if (!canvas) {
        console.error('Peak hours chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    // Prepare data for line chart - Complete 24-hour data
    const labels = [];
    const values = [];
    
    // Create data for all 24 hours (00:00 to 23:00)
    for (let hour = 0; hour < 24; hour++) {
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
                label: 'Requests',
                data: values,
                borderColor: 'rgb(52, 152, 219)',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: 'rgb(52, 152, 219)',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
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
                    callbacks: {
                        label: function(context) {
                            return `Requests: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}
<?php endif; ?>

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

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($monthly_trends)): ?>
    createMonthlyTrendsChart(monthlyTrendsData);
    <?php endif; ?>
    
    <?php if (!empty($peak_hours)): ?>
    createPeakHoursChart(peakHoursData);
    <?php endif; ?>
    
    // Update charts every 30 seconds
    setInterval(function() {
        // You can add real-time updates here if needed
    }, 30000);
    
    // Update charts when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            // Refresh charts when page becomes visible
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>
