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

// Get comprehensive statistics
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
");
$stmt->execute();
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as today_requests,
        SUM(total_amount) as today_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as today_approved
    FROM printing_requests 
    WHERE DATE(created_at) = CURDATE()
");
$stmt->execute();
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this week's statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as week_requests,
        SUM(total_amount) as week_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as week_approved
    FROM printing_requests 
    WHERE YEARWEEK(created_at) = YEARWEEK(NOW())
");
$stmt->execute();
$week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this month's statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as month_requests,
        SUM(total_amount) as month_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as month_approved
    FROM printing_requests 
    WHERE YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())
");
$stmt->execute();
$month_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get document type statistics with date filtering
$document_stmt = $pdo->prepare("
    SELECT 
        CASE 
            WHEN document_file LIKE '%.pdf' THEN 'PDF'
            WHEN document_file LIKE '%.doc' THEN 'DOC'
            WHEN document_file LIKE '%.docx' THEN 'DOCX'
            ELSE 'Other'
        END as document_type,
        COUNT(*) as count,
        SUM(total_amount) as revenue
    FROM printing_requests pr
    $whereSql
    GROUP BY 
        CASE 
            WHEN document_file LIKE '%.pdf' THEN 'PDF'
            WHEN document_file LIKE '%.doc' THEN 'DOC'
            WHEN document_file LIKE '%.docx' THEN 'DOCX'
            ELSE 'Other'
        END
    ORDER BY count DESC
");
$document_stmt->execute($params);
$document_types = $document_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user role statistics with date filtering
$role_stmt = $pdo->prepare("
    SELECT 
        u.role,
        COUNT(pr.id) as total_requests,
        SUM(pr.total_amount) as total_spent,
        AVG(pr.total_amount) as avg_spent,
        COUNT(CASE WHEN pr.status = 'completed' THEN 1 END) as completed_requests
    FROM printing_requests pr
    JOIN users u ON pr.user_id = u.id
    $whereSql
    GROUP BY u.role
    ORDER BY total_requests DESC
");
$role_stmt->execute($params);
$role_stats = $role_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily activity for the filtered date range
$daily_stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM printing_requests pr
    $whereSql
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$daily_stmt->execute($params);
$daily_activity = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filtered statistics for the date range
$filtered_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount
    FROM printing_requests pr
    $whereSql
");
$filtered_stmt->execute($params);
$filtered_stats = $filtered_stmt->fetch(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="printing_statistics_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Printing Statistics Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Statistics (All Time)
    fputcsv($out, ['Overall Statistics (All Time)']);
    fputcsv($out, ['Total Requests', $overall_stats['total_requests'] ?? 0]);
    fputcsv($out, ['Total Revenue', formatCurrency($overall_stats['total_revenue'] ?? 0)]);
    fputcsv($out, ['Average Amount', formatCurrency($overall_stats['avg_amount'] ?? 0)]);
    fputcsv($out, ['Min Amount', formatCurrency($overall_stats['min_amount'] ?? 0)]);
    fputcsv($out, ['Max Amount', formatCurrency($overall_stats['max_amount'] ?? 0)]);
    fputcsv($out, ['Completed Rate', ($overall_stats['total_requests'] > 0 ? round(($overall_stats['completed_count'] / $overall_stats['total_requests']) * 100, 1) : 0) . '%']);
    fputcsv($out, ['']);
    
    // Filtered Statistics (Date Range)
    fputcsv($out, ['Filtered Statistics (Selected Date Range)']);
    fputcsv($out, ['Total Requests', $filtered_stats['total_requests'] ?? 0]);
    fputcsv($out, ['Total Revenue', formatCurrency($filtered_stats['total_revenue'] ?? 0)]);
    fputcsv($out, ['Average Amount', formatCurrency($filtered_stats['avg_amount'] ?? 0)]);
    fputcsv($out, ['Completed Rate', ($filtered_stats['total_requests'] > 0 ? round(($filtered_stats['completed_count'] / $filtered_stats['total_requests']) * 100, 1) : 0) . '%']);
    fputcsv($out, ['']);
    
    // Time-based Statistics
    fputcsv($out, ['Time-based Statistics']);
    fputcsv($out, ['Period', 'Requests', 'Revenue', 'Approved']);
    fputcsv($out, ['Today', $today_stats['today_requests'] ?? 0, formatCurrency($today_stats['today_revenue'] ?? 0), $today_stats['today_approved'] ?? 0]);
    fputcsv($out, ['This Week', $week_stats['week_requests'] ?? 0, formatCurrency($week_stats['week_revenue'] ?? 0), $week_stats['week_approved'] ?? 0]);
    fputcsv($out, ['This Month', $month_stats['month_requests'] ?? 0, formatCurrency($month_stats['month_revenue'] ?? 0), $month_stats['month_approved'] ?? 0]);
    fputcsv($out, ['']);
    
    // Document Type Statistics
    fputcsv($out, ['Document Type Statistics']);
    fputcsv($out, ['Document Type', 'Count', 'Revenue']);
    foreach ($document_types as $row) {
        fputcsv($out, [$row['document_type'], $row['count'], formatCurrency($row['revenue'])]);
    }
    fputcsv($out, ['']);
    
    // User Role Statistics
    fputcsv($out, ['User Role Statistics']);
    fputcsv($out, ['Role', 'Total Requests', 'Total Spent', 'Average Spent', 'Approved Requests']);
    foreach ($role_stats as $row) {
        fputcsv($out, [$row['role'], $row['total_requests'], formatCurrency($row['total_spent']), formatCurrency($row['avg_spent']), $row['approved_requests']]);
    }
    fputcsv($out, ['']);
    
    // Daily Activity
    fputcsv($out, ['Daily Activity']);
    fputcsv($out, ['Date', 'Requests', 'Revenue', 'Approved']);
    foreach ($daily_activity as $row) {
        fputcsv($out, [date('M j, Y', strtotime($row['date'])), $row['requests'], formatCurrency($row['revenue']), $row['approved']]);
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
        <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Printing Statistics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive statistical overview and performance metrics</p>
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
                        Generate Statistic
                    </button>
                    <a href="printing_statistics.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; text-decoration: none; display: inline-block;">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-print" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Requests</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #007bff; margin: 0;"><?= $filtered_stats['total_requests'] ?? 0 ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">Selected Period</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Revenue</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #28a745; margin: 0;"><?= formatCurrency($filtered_stats['total_revenue'] ?? 0) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">Selected Period</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-chart-line" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Avg Amount</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #ffc107; margin: 0;"><?= formatCurrency($filtered_stats['avg_amount'] ?? 0) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">Per Request</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-percentage" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Completed Rate</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #17a2b8; margin: 0;">
                    <?= $filtered_stats['total_requests'] > 0 ? round(($filtered_stats['completed_count'] / $filtered_stats['total_requests']) * 100, 1) : 0 ?>%
                </p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">Success Rate</div>
            </div>
        </div>

        <!-- Time-based Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <!-- Today's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Today's Activity</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $today_stats['today_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;"><?= formatCurrency($today_stats['today_revenue'] ?? 0) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>

            <!-- This Week's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">This Week</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $week_stats['week_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;"><?= formatCurrency($week_stats['week_revenue'] ?? 0) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>

            <!-- This Month's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">This Month</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $month_stats['month_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;"><?= formatCurrency($month_stats['month_revenue'] ?? 0) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Distribution -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Request Status Overview</h2>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 12px; border: 2px solid #ffeaa7;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #856404;"><?= $filtered_stats['pending_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #856404; margin: 8px 0;">Pending</div>
                    <div style="font-size: 1em; color: #856404;">
                        <?= $filtered_stats['total_requests'] > 0 ? round(($filtered_stats['pending_count'] / $filtered_stats['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 12px; border: 2px solid #f5c6cb;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #721c24;"><?= $filtered_stats['declined_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #721c24; margin: 8px 0;">Declined</div>
                    <div style="font-size: 1em; color: #721c24;">
                        <?= $filtered_stats['total_requests'] > 0 ? round(($filtered_stats['declined_count'] / $filtered_stats['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #d4edda; border-radius: 12px; border: 2px solid #c3e6cb;">
                    <div style="font-size: 2.5em; font-weight: bold; color: #155724;"><?= $filtered_stats['completed_count'] ?? 0 ?></div>
                    <div style="font-size: 1.2em; font-weight: 600; color: #155724; margin: 8px 0;">Completed</div>
                    <div style="font-size: 1em; color: #155724;">
                        <?= $filtered_stats['total_requests'] > 0 ? round(($filtered_stats['completed_count'] / $filtered_stats['total_requests']) * 100, 1) : 0 ?>%
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Type Statistics -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Document Type Analysis</h2>
            </div>

            <?php if (empty($document_types)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-file-alt" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Document Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No document type statistics available.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Document Type</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Count</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Revenue</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($document_types as $index => $type): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px;">
                                            <?= htmlspecialchars($type['document_type']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                            <?= htmlspecialchars($type['count']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #28a745; font-weight: 600;"><?= formatCurrency($type['revenue']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #6c757d; font-weight: 500;">
                                            <?= $overall_stats['total_requests'] > 0 ? round(($type['count'] / $overall_stats['total_requests']) * 100, 1) : 0 ?>%
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- User Role Statistics -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">User Activity by Role</h2>
            </div>

            <?php if (empty($role_stats)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No User Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No user role statistics available.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="user-role-table" style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User Role</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Requests</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Spent</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Avg Spent</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Completed Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($role_stats as $index => $role): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px; text-transform: capitalize;">
                                            <?= htmlspecialchars($role['role']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                            <?= htmlspecialchars($role['total_requests']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #28a745; font-weight: 600;"><?= formatCurrency($role['total_spent']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #6c757d; font-weight: 500;"><?= formatCurrency($role['avg_spent']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #17a2b8; font-weight: 600;">
                                            <?= $role['total_requests'] > 0 ? round(($role['completed_requests'] / $role['total_requests']) * 100, 1) : 0 ?>%
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Daily Activity Chart -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Daily Activity (<?= date('M j', strtotime($start_date)) ?> - <?= date('M j, Y', strtotime($end_date)) ?>)</h2>
            </div>
            
            <?php if (empty($daily_activity)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Activity Data</h3>
                    <p style="margin: 0; font-size: 1.1em;">No daily activity data available for the selected date range.</p>
                </div>
            <?php else: 
                // Calculate total requests first
                $total_requests = array_sum(array_column($daily_activity, 'requests'));
                $colors = ['#fd7e14', '#ff9500', '#ffb84d', '#ffcc80', '#ffd9b3', '#ffe6cc', '#f2f2f2'];
            ?>
                <div style="display: flex; align-items: center; justify-content: center; gap: 40px; padding: 20px 0;">
                    
                    <!-- Pie Chart -->
                    <div style="position: relative; height: 300px;">
                        <canvas id="dailyActivityChart"></canvas>
                    </div>
                    <div id="dailyActivityLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Options -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #fd7e14 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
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
let dailyActivityChart = null;

// Chart colors
const chartColors = [
    '#fd7e14', '#ff9500', '#ffb84d', '#ffcc80', '#ffd9b3', '#ffe6cc', '#f2f2f2',
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6'
];

// Initialize charts
function initializeStatsCharts() {
    // Daily Activity Chart
    const dailyActivityData = <?= json_encode($daily_activity) ?>;
    if (dailyActivityData && dailyActivityData.length > 0) {
        createDailyActivityChart(dailyActivityData);
    } else {
        console.log('No daily activity data available');
    }
}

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
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 1000
            }
        }
    });
    
    // Create custom legend
    createCustomLegend('dailyActivityLegend', labels, colors, values);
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
function updateStatsCharts() {
    const startDate = document.getElementById('start_date')?.value || '';
    const endDate = document.getElementById('end_date')?.value || '';
    
    fetch('get_daily_activity_statistics.php?' + new URLSearchParams({
        start_date: startDate,
        end_date: endDate
    }))
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update Daily Activity Chart
            if (data.daily_activity && data.daily_activity.length > 0) {
                createDailyActivityChart(data.daily_activity);
            }
        }
    })
    .catch(error => {
        console.log('Error updating charts:', error);
    });
}

// Function to update user role statistics table
function updateUserRoleTable() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    const url = `get_user_role_statistics.php?start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`;
    
    fetch(url)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const tbody = document.querySelector('.user-role-table tbody');
                if (tbody) {
                    let tableHTML = '';
                    
                    result.data.forEach((role, index) => {
                        const completedRate = role.total_requests > 0 ? 
                            ((role.completed_requests / role.total_requests) * 100).toFixed(1) : 0;
                        
                        tableHTML += `
                            <tr style="background: ${index % 2 == 0 ? '#ffffff' : '#f8f9fa'}; transition: all 0.3s ease;">
                                <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                    <div style="font-weight: 700; color: #2c3e50; font-size: 13px; text-transform: capitalize;">
                                        ${role.role}
                                    </div>
                                </td>
                                <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                    <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                        ${role.total_requests}
                                    </div>
                                </td>
                                <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                    <div style="font-size: 13px; color: #28a745; font-weight: 600;">K${parseFloat(role.total_spent).toFixed(2)}</div>
                                </td>
                                <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                    <div style="font-size: 13px; color: #6c757d; font-weight: 500;">K${parseFloat(role.avg_spent).toFixed(2)}</div>
                                </td>
                                <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                    <div style="font-size: 13px; color: #17a2b8; font-weight: 600;">
                                        ${completedRate}%
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    
                    tbody.innerHTML = tableHTML;
                }
            }
        })
        .catch(error => {
            console.error('Error fetching user role statistics:', error);
        });
}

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

// Real-time updates and initialization
document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts
    initializeStatsCharts();
    
    // Set up real-time updates for charts every 30 seconds
    setInterval(updateStatsCharts, 30000);
    
    // Set up real-time updates for user role table every 30 seconds
    setInterval(updateUserRoleTable, 30000);
});
</script>

<?php require_once 'footer.php'; ?>


