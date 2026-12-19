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
$start_date = $_GET['from'] ?? date('Y-m-01');
$end_date = $_GET['to'] ?? date('Y-m-t');

// Build WHERE clause for date filtering
$where = [];
$params = [];
if ($start_date) { 
    $where[] = 'pr.created_at >= ?'; 
    $params[] = $start_date . ' 00:00:00'; 
}
if ($end_date) { 
    $where[] = 'pr.created_at <= ?'; 
    $params[] = $end_date . ' 23:59:59'; 
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Get total statistics
$total_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COALESCE(SUM(pr.total_amount), 0) as total_amount,
        COUNT(CASE WHEN pr.status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN pr.status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN pr.status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN pr.status = 'completed' THEN 1 END) as completed_count
    FROM printing_requests pr
    $whereSql
");
$total_stmt->execute($params);
$totals = $total_stmt->fetch(PDO::FETCH_ASSOC);

// Get status breakdown
$status_stmt = $pdo->prepare("
    SELECT 
        pr.status, 
        COUNT(*) as count,
        SUM(pr.total_amount) as revenue
    FROM printing_requests pr
    $whereSql 
    GROUP BY pr.status
    ORDER BY count DESC
");
$status_stmt->execute($params);
$by_status = $status_stmt->fetchAll(PDO::FETCH_ASSOC);


// Get daily activity for chart
$daily_stmt = $pdo->prepare("
    SELECT 
        DATE(pr.created_at) as date,
        COUNT(*) as requests,
        SUM(pr.total_amount) as revenue
    FROM printing_requests pr
    $whereSql 
    GROUP BY DATE(pr.created_at)
    ORDER BY date DESC
    LIMIT 14
");
$daily_stmt->execute($params);
$daily_activity = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="printing_usage_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Printing Usage Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Statistics
    fputcsv($out, ['Overall Statistics']);
    fputcsv($out, ['Total Requests', $totals['total_requests']]);
    fputcsv($out, ['Total Revenue', formatCurrency($totals['total_amount'])]);
    fputcsv($out, ['Completed Rate', ($totals['total_requests'] > 0 ? round(($totals['completed_count'] / $totals['total_requests']) * 100, 1) : 0) . '%']);
    fputcsv($out, ['']);
    
    // Status Breakdown
    fputcsv($out, ['Status Breakdown']);
    fputcsv($out, ['Status', 'Count', 'Revenue']);
    foreach ($by_status as $row) {
        fputcsv($out, [$row['status'], $row['count'], formatCurrency($row['revenue'])]);
    }
    fputcsv($out, ['']);
    
    // Daily Activity
    fputcsv($out, ['Daily Activity (Last 14 Days)']);
    fputcsv($out, ['Date', 'Requests', 'Revenue']);
    foreach ($daily_activity as $row) {
        fputcsv($out, [date('M j, Y', strtotime($row['date'])), $row['requests'], formatCurrency($row['revenue'])]);
    }
    fputcsv($out, ['']);
    
    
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
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Printing Usage Reports</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive reporting and analytics for printing services</p>
        </div>

        <!-- Date Range Filter -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <form method="GET" style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                <div>
                    <label for="from" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date:</label>
                    <input type="date" id="from" name="from" value="<?= htmlspecialchars($start_date) ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                </div>
                <div>
                    <label for="to" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date:</label>
                    <input type="date" id="to" name="to" value="<?= htmlspecialchars($end_date) ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                </div>
                <div style="align-self: end;">
                    <button type="submit" style="background: #007bff; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; margin-right: 10px; border-bottom: 2px solid #4169e1;">
                        Generate Report
                    </button>
                    <button type="reset" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; border-bottom: 2px solid #4169e1;">
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Key Statistics Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-print" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #007bff; margin: 0;"><?= number_format($totals['total_requests']) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Period: <?= date('M j', strtotime($start_date)) ?> - <?= date('M j, Y', strtotime($end_date)) ?></div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Revenue</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= formatCurrency($totals['total_amount']) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">All Requests</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-chart-pie" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Completed Rate</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;">
                    <?= $totals['total_requests'] > 0 ? round(($totals['completed_count'] / $totals['total_requests']) * 100, 1) : 0 ?>%
                </p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Success Rate</div>
            </div>
        </div>

        <!-- Status Distribution -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Request Status Overview</h2>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 12px; border: 2px solid #ffeaa7;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #856404;"><?= $totals['pending_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #856404; margin: 8px 0;">Pending</div>
                    <div style="font-size: 1em; color: #856404;">
                        <?= $totals['total_requests'] > 0 ? round(($totals['pending_count'] / $totals['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 12px; border: 2px solid #f5c6cb;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #721c24;"><?= $totals['declined_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #721c24; margin: 8px 0;">Declined</div>
                    <div style="font-size: 1em; color: #721c24;">
                        <?= $totals['total_requests'] > 0 ? round(($totals['declined_count'] / $totals['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #d4edda; border-radius: 12px; border: 2px solid #c3e6cb;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #155724;"><?= $totals['completed_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #155724; margin: 8px 0;">Completed</div>
                    <div style="font-size: 1em; color: #155724;">
                        <?= $totals['total_requests'] > 0 ? round(($totals['completed_count'] / $totals['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Activity Chart -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Daily Activity Trend</h2>
            </div>
            
            <?php if (empty($daily_activity)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Activity Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No daily activity data available for the selected period.</p>
                </div>
            <?php else: ?>
                <div style="position: relative; height: 300px;">
                    <canvas id="dailyActivityChart"></canvas>
                        </div>
                <div id="dailyActivityLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
            <?php endif; ?>
        </div>


        <!-- Export Options -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Options</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <button onclick="exportToCSV()" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; border-bottom: 2px solid #4169e1;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </button>
                <button onclick="printReport()" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; border-bottom: 2px solid #4169e1;">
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
    const fromDate = document.getElementById('from').value;
    const toDate = document.getElementById('to').value;
    
    // Build the export URL with current date range
    const exportUrl = `?from=${encodeURIComponent(fromDate)}&to=${encodeURIComponent(toDate)}&export=csv`;
    
    // Trigger the CSV download
    window.location.href = exportUrl;
}

function printReport() {
    window.print();
}

// Chart instances
let dailyActivityChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
];

// Initial data from PHP
<?php if (!empty($daily_activity)): ?>
const dailyActivityData = <?= json_encode($daily_activity) ?>;

// Create Daily Activity Pie Chart
function createDailyActivityChart(data) {
    const canvas = document.getElementById('dailyActivityChart');
    if (!canvas) {
        console.error('Daily activity chart canvas not found');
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
    
    if (dailyActivityChart) {
        dailyActivityChart.destroy();
    }
    
    dailyActivityChart = new Chart(ctx, {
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
                            return `${label}: ${value} requests (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
    
    // Create custom legend
    createCustomLegend(data, values, colors);
}

// Create custom legend
function createCustomLegend(data, values, colors) {
    const legendContainer = document.getElementById('dailyActivityLegend');
    if (!legendContainer) return;
    
    const total = values.reduce((a, b) => a + b, 0);
    let legendHTML = '';
    
    data.forEach((item, index) => {
        const percentage = total > 0 ? ((values[index] / total) * 100).toFixed(1) : 0;
        const date = new Date(item.date);
        const label = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        
        legendHTML += `
            <div style="display: flex; align-items: center; margin: 5px 10px; padding: 8px 12px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef;">
                <div style="width: 16px; height: 16px; background: ${colors[index]}; border-radius: 3px; margin-right: 10px; border: 1px solid white;"></div>
                <div style="font-size: 0.9em; color: #333; font-weight: 500;">${label}</div>
                <div style="font-size: 0.9em; font-weight: 600; color: #666; margin-left: auto;">${values[index]} (${percentage}%)</div>
            </div>
        `;
    });
    
    legendContainer.innerHTML = legendHTML;
}

// Function to update charts with new data
function updateDailyActivityChart() {
    const fromDate = document.getElementById('from').value;
    const toDate = document.getElementById('to').value;
    
    fetch(`get_daily_activity_reports.php?from=${encodeURIComponent(fromDate)}&to=${encodeURIComponent(toDate)}`)
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data) {
                createDailyActivityChart(result.data);
            }
        })
        .catch(error => {
            console.log('Error updating daily activity chart:', error);
        });
}

// Initialize chart when page loads
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($daily_activity)): ?>
    createDailyActivityChart(dailyActivityData);
    
    // Update chart every 30 seconds
    setInterval(updateDailyActivityChart, 30000);
    
    // Update chart when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateDailyActivityChart();
        }
    });
    <?php endif; ?>
});
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>