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

// Get comprehensive statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount,
        MIN(total_amount) as min_amount,
        MAX(total_amount) as max_amount,
        SUM(total_hours) as total_hours,
        AVG(total_hours) as avg_hours
    FROM venue_bookings vb
    $where_clause
");
$stmt->execute($params);
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's statistics (respecting date filter if set)
$today_where = "DATE(event_date) = CURDATE()";
$today_params = [];
if (!empty($where)) {
    $today_where .= " AND " . implode(' AND ', $where);
    $today_params = $params;
}

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as today_bookings,
        SUM(total_amount) as today_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as today_approved
    FROM venue_bookings vb
    WHERE $today_where
");
$stmt->execute($today_params);
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this week's statistics (respecting date filter if set)
$week_where = "YEARWEEK(event_date) = YEARWEEK(NOW())";
$week_params = [];
if (!empty($where)) {
    $week_where .= " AND " . implode(' AND ', $where);
    $week_params = $params;
}

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as week_bookings,
        SUM(total_amount) as week_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as week_approved
    FROM venue_bookings vb
    WHERE $week_where
");
$stmt->execute($week_params);
$week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this month's statistics (respecting date filter if set)
$month_where = "YEAR(event_date) = YEAR(NOW()) AND MONTH(event_date) = MONTH(NOW())";
$month_params = [];
if (!empty($where)) {
    $month_where .= " AND " . implode(' AND ', $where);
    $month_params = $params;
}

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as month_bookings,
        SUM(total_amount) as month_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as month_approved
    FROM venue_bookings vb
    WHERE $month_where
");
$stmt->execute($month_params);
$month_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get venue performance statistics
$stmt = $pdo->prepare("
    SELECT 
        v.name as venue_name,
        COUNT(vb.id) as total_bookings,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_revenue,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_hours ELSE 0 END) as total_hours,
        (COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) / COUNT(vb.id) * 100) as success_rate
    FROM venues v
    LEFT JOIN venue_bookings vb ON v.id = vb.venue_id
    $where_clause
    GROUP BY v.id, v.name
    ORDER BY total_revenue DESC
    LIMIT 10
");
$stmt->execute($params);
$venue_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user role statistics
$stmt = $pdo->prepare("
    SELECT 
        u.role,
        COUNT(vb.id) as total_bookings,
        SUM(vb.total_amount) as total_spent,
        AVG(vb.total_amount) as avg_spent,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    $where_clause
    GROUP BY u.role
    ORDER BY total_bookings DESC
");
$stmt->execute($params);
$role_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily activity for the last 7 days
$stmt = $pdo->prepare("
    SELECT 
        DATE(event_date) as date,
        COUNT(*) as bookings,
        SUM(total_amount) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM venue_bookings vb
    WHERE event_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    " . (!empty($where) ? "AND " . implode(' AND ', $where) : "") . "
    GROUP BY DATE(event_date)
    ORDER BY date DESC
");
$stmt->execute($params);
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends for the last 12 months
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(event_date, '%Y-%m') as month,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'approved' THEN total_amount ELSE 0 END) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_bookings
    FROM venue_bookings vb
    WHERE event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    " . (!empty($where) ? "AND " . implode(' AND ', $where) : "") . "
    GROUP BY DATE_FORMAT(event_date, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by spending
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(vb.id) as total_bookings,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_spent,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_spent,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_hours ELSE 0 END) as total_hours,
        MAX(vb.event_date) as last_booking_date
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    HAVING total_bookings > 0
    ORDER BY total_spent DESC
    LIMIT 15
");
$stmt->execute($params);
$user_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="venue_statistics_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Venue Statistics Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Statistics
    fputcsv($out, ['Overall Statistics']);
    fputcsv($out, ['Total Bookings', $overall_stats['total_bookings'] ?? 0]);
    fputcsv($out, ['Pending Bookings', $overall_stats['pending_count'] ?? 0]);
    fputcsv($out, ['Approved Bookings', $overall_stats['approved_count'] ?? 0]);
    fputcsv($out, ['Declined Bookings', $overall_stats['declined_count'] ?? 0]);
    fputcsv($out, ['Cancelled Bookings', $overall_stats['cancelled_count'] ?? 0]);
    fputcsv($out, ['Total Revenue', 'K' . number_format(($overall_stats['total_revenue'] ?? 0), 2)]);
    fputcsv($out, ['Average Amount', 'K' . number_format(($overall_stats['avg_amount'] ?? 0), 2)]);
    fputcsv($out, ['Total Hours', $overall_stats['total_hours'] ?? 0]);
    fputcsv($out, ['Approval Rate', ($overall_stats['total_bookings'] > 0 ? round(($overall_stats['approved_count'] / $overall_stats['total_bookings']) * 100, 1) : 0) . '%']);
    fputcsv($out, ['']);
    
    // Venue Performance
    fputcsv($out, ['Venue Performance']);
    fputcsv($out, ['Venue Name', 'Total Bookings', 'Approved Bookings', 'Total Revenue', 'Total Hours', 'Success Rate (%)']);
    foreach ($venue_performance as $venue) {
        fputcsv($out, [
            $venue['venue_name'],
            $venue['total_bookings'],
            $venue['approved_bookings'],
            'K' . number_format($venue['total_revenue'], 2),
            $venue['total_hours'],
            number_format($venue['success_rate'], 1)
        ]);
    }
    fputcsv($out, ['']);
    
    // Monthly Trends
    fputcsv($out, ['Monthly Trends']);
    fputcsv($out, ['Month', 'Total Bookings', 'Revenue', 'Approved Bookings']);
    foreach ($monthly_trends as $trend) {
        fputcsv($out, [
            date('F Y', strtotime($trend['month'] . '-01')),
            $trend['total_bookings'],
            'K' . number_format($trend['revenue'], 2),
            $trend['approved_bookings']
        ]);
    }
    fputcsv($out, ['']);
    
    // Top Users
    fputcsv($out, ['Top Users by Spending']);
    fputcsv($out, ['User Name', 'Total Bookings', 'Approved Bookings', 'Total Spent', 'Total Hours']);
    foreach ($user_stats as $user) {
        fputcsv($out, [
            $user['full_name'],
            $user['total_bookings'],
            $user['approved_bookings'],
            'K' . number_format($user['total_spent'], 2),
            $user['total_hours']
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
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Statistics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive statistical overview and performance metrics for venue management</p>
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
                <button type="submit" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Statistics</button>
                <a href="venue_statistics.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-calendar" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Bookings</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #007bff; margin: 0;"><?= $overall_stats['total_bookings'] ?? 0 ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;"><?= $start_date && $end_date ? 'Selected Period' : 'All Time' ?></div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Revenue</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #28a745; margin: 0;">K<?= number_format(($overall_stats['total_revenue'] ?? 0), 2) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;"><?= $start_date && $end_date ? 'Selected Period' : 'All Time' ?></div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-clock" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Hours</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #ffc107; margin: 0;"><?= number_format($overall_stats['total_hours'] ?? 0) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;"><?= $start_date && $end_date ? 'Selected Period' : 'All Time' ?></div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-percentage" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Approval Rate</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #17a2b8; margin: 0;">
                    <?= $overall_stats['total_bookings'] > 0 ? round(($overall_stats['approved_count'] / $overall_stats['total_bookings']) * 100, 1) : 0 ?>%
                </p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;"><?= $start_date && $end_date ? 'Selected Period' : 'Success Rate' ?></div>
            </div>
        </div>

        <!-- Time-based Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <!-- Today's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Today's Activity</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $today_stats['today_bookings'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Bookings</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format(($today_stats['today_revenue'] ?? 0), 2) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>

            <!-- This Week's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">This Week</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $week_stats['week_bookings'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Bookings</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format(($week_stats['week_revenue'] ?? 0), 2) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>

            <!-- This Month's Stats -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 4px; height: 25px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">This Month</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $month_stats['month_bookings'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Bookings</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format(($month_stats['month_revenue'] ?? 0), 2) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Statistics Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Venue Performance -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Venues by Revenue</h3>
                </div>

                <?php if (!empty($venue_performance)): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($venue_performance as $venue): ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <h4 style="margin: 0; color: #2c3e50; font-size: 16px;"><?= htmlspecialchars($venue['venue_name']) ?></h4>
                                    <span style="background: #3498db; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?= number_format($venue['success_rate'], 1) ?>% Success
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
                                        <span style="color: #7f8c8d;">Total Revenue:</span>
                                        <strong style="color: #e74c3c;">K<?= number_format($venue['total_revenue'], 2) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #7f8c8d;">Total Hours:</span>
                                        <strong style="color: #2c3e50;"><?= number_format($venue['total_hours']) ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No venue performance data available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Daily Activity -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Daily Activity (Last 7 Days)</h3>
                </div>

                <?php if (!empty($daily_activity)): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($daily_activity as $day): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f8f9fa;">
                                <div>
                                    <div style="font-weight: 600; color: #2c3e50;"><?= date('M d, Y', strtotime($day['date'])) ?></div>
                                    <div style="font-size: 12px; color: #7f8c8d;"><?= number_format($day['bookings']) ?> bookings</div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #27ae60;">K<?= number_format($day['revenue'], 2) ?></div>
                                    <div style="font-size: 11px; color: #7f8c8d;"><?= $day['approved'] ?> approved</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-calendar-day" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No daily activity data available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Trends and User Statistics -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Monthly Trends -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Monthly Trends (Last 12 Months)</h3>
                </div>

                <?php if (!empty($monthly_trends)): ?>
                    <div style="height: 300px; position: relative;">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No trend data available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Users -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Users by Spending</h3>
                </div>

                <?php if (!empty($user_stats)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach (array_slice($user_stats, 0, 8) as $index => $user): ?>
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
                                    <div style="font-weight: 600; color: #f39c12;">K<?= number_format($user['total_spent'], 2) ?></div>
                                    <div style="font-size: 11px; color: #7f8c8d;"><?= $user['total_hours'] ?> hours</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No user statistics available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Statistics</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="?from=<?= urlencode($start_date) ?>&to=<?= urlencode($end_date) ?>&export=csv" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </a>
                <button onclick="printStatistics()" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-print" style="margin-right: 8px;"></i>Print Statistics
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
function printStatistics() {
    window.print();
}

// Monthly Trends Pie Chart
<?php if (!empty($monthly_trends)): ?>
const monthlyTrendsData = {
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
        backgroundColor: [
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
        ],
        borderColor: [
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
        ],
        borderWidth: 2,
        hoverOffset: 4
    }]
};

// Create Monthly Trends Pie Chart
const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
new Chart(monthlyTrendsCtx, {
    type: 'pie',
    data: monthlyTrendsData,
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
                        return context.label + ': K' + revenue.toFixed(2) + ' revenue (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>
