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

// Get overall revenue statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_requests,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_amount,
        MIN(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as min_amount,
        MAX(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as max_amount
    FROM venue_bookings vb
    $where_clause
");
$stmt->execute($params);
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get daily revenue data for chart
$stmt = $pdo->prepare("
    SELECT
        vb.event_date as date,
        COUNT(*) as requests,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as revenue
    FROM venue_bookings vb
    $where_clause
    GROUP BY vb.event_date
    ORDER BY date
");
$stmt->execute($params);
$daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by revenue
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(vb.id) as total_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_spent
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    HAVING total_spent > 0
    ORDER BY total_spent DESC
    LIMIT 10
");
$stmt->execute($params);
$top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get venue revenue breakdown
$stmt = $pdo->prepare("
    SELECT 
        v.name as venue_name,
        COUNT(vb.id) as total_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_revenue
    FROM venues v
    LEFT JOIN venue_bookings vb ON v.id = vb.venue_id
    $where_clause
    GROUP BY v.id, v.name
    ORDER BY total_revenue DESC
");
$stmt->execute($params);
$venue_revenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="venue_revenue_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Venue Revenue Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Revenue Statistics
    fputcsv($out, ['Overall Revenue Statistics']);
    fputcsv($out, ['Total Revenue', 'K' . number_format($overall_stats['total_revenue'], 2)]);
    fputcsv($out, ['Total Requests', $overall_stats['total_requests'] ?? 0]);
    fputcsv($out, ['Approved Requests', $overall_stats['approved_requests'] ?? 0]);
    fputcsv($out, ['Average Amount', 'K' . number_format($overall_stats['avg_amount'], 2)]);
    fputcsv($out, ['Min Amount', 'K' . number_format($overall_stats['min_amount'], 2)]);
    fputcsv($out, ['Max Amount', 'K' . number_format($overall_stats['max_amount'], 2)]);
    fputcsv($out, ['']);
    
    // Daily Revenue Data
    fputcsv($out, ['Daily Revenue Trends']);
    fputcsv($out, ['Date', 'Requests', 'Revenue']);
    foreach ($daily_data as $data) {
        fputcsv($out, [
            date('M j, Y', strtotime($data['date'])),
            $data['requests'],
            'K' . number_format($data['revenue'] / 1000, 2)
        ]);
    }
    fputcsv($out, ['']);
    
    // Top Users by Revenue
    fputcsv($out, ['Top Users by Revenue']);
    fputcsv($out, ['User Name', 'Total Bookings', 'Total Spent']);
    foreach ($top_users as $user) {
        fputcsv($out, [
            $user['full_name'],
            $user['total_bookings'],
            'K' . number_format($user['total_spent'] / 1000, 2)
        ]);
    }
    fputcsv($out, ['']);
    
    // Venue Revenue Breakdown
    fputcsv($out, ['Venue Revenue Breakdown']);
    fputcsv($out, ['Venue Name', 'Total Bookings', 'Total Revenue', 'Average Revenue']);
    foreach ($venue_revenue as $venue) {
        fputcsv($out, [
            $venue['venue_name'],
            $venue['total_bookings'],
            'K' . number_format($venue['total_revenue'] / 1000, 2),
            'K' . number_format($venue['avg_revenue'] / 1000, 2)
        ]);
    }
    
    fclose($out);
    exit();
}

// Include the header
require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Revenue Reports</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive revenue analytics and financial insights</p>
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
                <a href="venue_revenue.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Revenue Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Revenue</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($overall_stats['total_revenue'], 2) ?></div>
                    </div>
                    <i class="fas fa-dollar-sign" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Requests</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($overall_stats['total_requests']) ?></div>
                    </div>
                    <i class="fas fa-calendar-alt" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Average Amount</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($overall_stats['avg_amount'], 2) ?></div>
                    </div>
                    <i class="fas fa-chart-line" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Approved Requests</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($overall_stats['approved_requests']) ?></div>
                    </div>
                    <i class="fas fa-check-circle" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>
        </div>

        <!-- Revenue Chart and Top Users -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Daily Revenue Chart -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Daily Revenue Trends</h3>
                </div>

                <?php if (!empty($daily_data)): ?>
                    <?php 
                    $max_revenue = max(array_column($daily_data, 'revenue'));
                    ?>
                    <div style="height: 300px; display: flex; align-items: end; gap: 2px; padding: 20px 0;">
                        <?php foreach ($daily_data as $data): ?>
                            <div style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                                <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 100%; max-width: 40px; height: <?= max(20, ($data['revenue'] / max($max_revenue, 1)) * 200) ?>px; border-radius: 4px 4px 0 0; margin-bottom: 8px;"></div>
                                <div style="font-size: 10px; color: #666; text-align: center; transform: rotate(-45deg); transform-origin: top left; white-space: nowrap;">
                                    <?= date('M j', strtotime($data['date'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-bar" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No revenue data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Users by Revenue -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Users by Revenue</h3>
                </div>

                <?php if (!empty($top_users)): ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($top_users as $index => $user): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px 0; border-bottom: 1px solid #f8f9fa;">
                                <div style="display: flex; align-items: center;">
                                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; margin-right: 15px;">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($user['full_name']) ?></div>
                                        <div style="font-size: 12px; color: #6c757d;"><?= $user['total_bookings'] ?> bookings</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #e74c3c;">K<?= number_format($user['total_spent'], 2) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-users" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No user revenue data available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Venue Revenue Breakdown -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Venue Revenue Breakdown</h2>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                    <thead>
                        <tr style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white;">
                            <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Venue</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Bookings</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Revenue</th>
                            <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Average Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($venue_revenue as $venue): ?>
                            <tr style="border-bottom: 1px solid #f8f9fa;">
                                <td style="padding: 16px 14px; font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($venue['venue_name']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($venue['total_bookings']) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #27ae60; font-weight: 600;">K<?= number_format($venue['total_revenue'], 2) ?></td>
                                <td style="padding: 16px 14px; text-align: center; color: #6c757d;">K<?= number_format($venue['avg_revenue'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Export Options</h2>
            </div>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="?from=<?= urlencode($start_date) ?>&to=<?= urlencode($end_date) ?>&export=csv" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </a>
                <button onclick="printReport()" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-print" style="margin-right: 8px;"></i>Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function printReport() {
    window.print();
}
</script>

<?php require_once 'footer.php'; ?>
