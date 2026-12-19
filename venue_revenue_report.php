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

// Get revenue statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE NULL END) as avg_amount_per_booking
    FROM venue_bookings vb
    $where_clause
");
$stmt->execute($params);
$revenue_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get revenue by venue
$stmt = $pdo->prepare("
    SELECT 
        v.name as venue_name,
        COUNT(vb.id) as total_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue
    FROM venues v
    LEFT JOIN venue_bookings vb ON v.id = vb.venue_id
    $where_clause
    GROUP BY v.id, v.name
    ORDER BY total_revenue DESC
");
$stmt->execute($params);
$venue_revenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate conversion rate
$conversion_rate = $revenue_stats['total_bookings'] > 0 ? ($revenue_stats['approved_bookings'] / $revenue_stats['total_bookings']) * 100 : 0;

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="venue_revenue_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Venue Revenue Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Revenue Statistics
    fputcsv($out, ['Revenue Statistics']);
    fputcsv($out, ['Total Bookings', $revenue_stats['total_bookings'] ?? 0]);
    fputcsv($out, ['Approved Bookings', $revenue_stats['approved_bookings'] ?? 0]);
    fputcsv($out, ['Total Revenue', 'K' . number_format(($revenue_stats['total_revenue'] ?? 0) / 1000, 2)]);
    fputcsv($out, ['Average Amount per Booking', 'K' . number_format(($revenue_stats['avg_amount_per_booking'] ?? 0) / 1000, 2)]);
    fputcsv($out, ['Conversion Rate', number_format($conversion_rate, 1) . '%']);
    fputcsv($out, ['']);
    
    // Revenue by Venue
    fputcsv($out, ['Revenue by Venue']);
    fputcsv($out, ['Venue Name', 'Total Bookings', 'Total Revenue']);
    foreach ($venue_revenue as $venue) {
        fputcsv($out, [
            $venue['venue_name'],
            $venue['total_bookings'],
            'K' . number_format($venue['total_revenue'] / 1000, 2)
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
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive financial analysis and revenue insights for venue management</p>
        </div>

        <!-- Date Filter -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <form method="GET" style="display: flex; gap: 20px; align-items: end; flex-wrap: wrap;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date:</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($start_date) ?>" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date:</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($end_date) ?>" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <button type="submit" style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Revenue</button>
                <a href="venue_revenue_report.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Revenue Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Revenue</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($revenue_stats['total_revenue'], 2) ?></div>
                    </div>
                    <i class="fas fa-dollar-sign" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Approved Bookings</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($revenue_stats['approved_bookings']) ?></div>
                    </div>
                    <i class="fas fa-check-circle" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Conversion Rate</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($conversion_rate, 1) ?>%</div>
                    </div>
                    <i class="fas fa-percentage" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Avg per Booking</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($revenue_stats['avg_amount_per_booking'], 2) ?></div>
                    </div>
                    <i class="fas fa-chart-line" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>
        </div>

        <!-- Revenue by Venue -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Revenue by Venue</h2>
            </div>

            <?php if (!empty($venue_revenue)): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Venue</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Bookings</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($venue_revenue as $venue): ?>
                                <tr style="border-bottom: 1px solid #f8f9fa;">
                                    <td style="padding: 16px 14px; font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($venue['venue_name']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($venue['total_bookings']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #e67e22; font-weight: 600;">K<?= number_format($venue['total_revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="color: #666; padding: 40px; text-align: center;">
                    <i class="fas fa-building" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No venue revenue data available for the selected date range.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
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
