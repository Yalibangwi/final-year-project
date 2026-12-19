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

// Get venue usage statistics
$stmt = $pdo->prepare("
    SELECT 
        v.name as venue_name,
        v.capacity,
        COUNT(vb.id) as total_bookings,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        COUNT(CASE WHEN vb.status = 'declined' THEN 1 END) as declined_bookings,
        COUNT(CASE WHEN vb.status = 'pending' THEN 1 END) as pending_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_hours ELSE 0 END) as total_hours,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN vb.status = 'approved' THEN vb.total_hours ELSE NULL END) as avg_hours_per_booking
    FROM venues v
    LEFT JOIN venue_bookings vb ON v.id = vb.venue_id
    $where_clause
    GROUP BY v.id, v.name, v.capacity
    ORDER BY total_bookings DESC
");
$stmt->execute($params);
$venue_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get hourly usage breakdown
$stmt = $pdo->prepare("
    SELECT 
        HOUR(vb.start_time) as hour,
        COUNT(*) as bookings,
        SUM(vb.total_hours) as total_hours
    FROM venue_bookings vb
    $where_clause
    GROUP BY HOUR(vb.start_time)
    ORDER BY hour
");
$stmt->execute($params);
$hourly_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get weekly usage pattern
$stmt = $pdo->prepare("
    SELECT 
        DAYOFWEEK(vb.event_date) as day_of_week,
        COUNT(*) as bookings,
        SUM(vb.total_hours) as total_hours
    FROM venue_bookings vb
    $where_clause
    GROUP BY DAYOFWEEK(vb.event_date)
    ORDER BY day_of_week
");
$stmt->execute($params);
$weekly_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly usage trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(vb.event_date, '%Y-%m') as month,
        COUNT(*) as bookings,
        SUM(vb.total_hours) as total_hours,
        SUM(vb.total_amount) as total_revenue
    FROM venue_bookings vb
    $where_clause
    GROUP BY DATE_FORMAT(vb.event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute($params);
$monthly_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top event types
$stmt = $pdo->prepare("
    SELECT 
        vb.reason as event_type,
        COUNT(*) as count,
        SUM(vb.total_hours) as total_hours,
        AVG(vb.total_hours) as avg_hours
    FROM venue_bookings vb
    $where_clause
    GROUP BY vb.reason
    ORDER BY count DESC
    LIMIT 10
");
$stmt->execute($params);
$event_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate overall statistics
$total_bookings = array_sum(array_column($venue_usage, 'total_bookings'));
$total_hours = array_sum(array_column($venue_usage, 'total_hours'));
$total_revenue = array_sum(array_column($venue_usage, 'total_revenue'));
$avg_utilization = $total_bookings > 0 ? ($total_hours / ($total_bookings * 24)) * 100 : 0;

// CSV export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="venue_usage_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($out, ['Venue Usage Report - ' . date('F j, Y')]);
    fputcsv($out, ['Date Range: ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date))]);
    fputcsv($out, ['']);
    
    // Overall Statistics
    fputcsv($out, ['Overall Statistics']);
    fputcsv($out, ['Total Bookings', $total_bookings]);
    fputcsv($out, ['Total Hours', $total_hours]);
    fputcsv($out, ['Total Revenue', 'K' . number_format($total_revenue / 1000, 2)]);
    fputcsv($out, ['Average Utilization Rate', number_format($avg_utilization, 1) . '%']);
    fputcsv($out, ['']);
    
    // Venue Usage Statistics
    fputcsv($out, ['Venue Usage Statistics']);
    fputcsv($out, ['Venue Name', 'Capacity', 'Total Bookings', 'Approved Bookings', 'Declined Bookings', 'Pending Bookings', 'Total Hours', 'Total Revenue', 'Avg Hours per Booking']);
    foreach ($venue_usage as $venue) {
        fputcsv($out, [
            $venue['venue_name'],
            $venue['capacity'],
            $venue['total_bookings'],
            $venue['approved_bookings'],
            $venue['declined_bookings'],
            $venue['pending_bookings'],
            $venue['total_hours'],
            'K' . number_format($venue['total_revenue'] / 1000, 2),
            number_format($venue['avg_hours_per_booking'], 1)
        ]);
    }
    fputcsv($out, ['']);
    
    // Hourly Usage Breakdown
    fputcsv($out, ['Hourly Usage Breakdown']);
    fputcsv($out, ['Hour', 'Bookings', 'Total Hours']);
    foreach ($hourly_usage as $hour) {
        fputcsv($out, [
            date('g:i A', strtotime($hour['hour'] . ':00')),
            $hour['bookings'],
            $hour['total_hours']
        ]);
    }
    fputcsv($out, ['']);
    
    // Weekly Usage Pattern
    fputcsv($out, ['Weekly Usage Pattern']);
    fputcsv($out, ['Day of Week', 'Bookings', 'Total Hours']);
    foreach ($weekly_usage as $day) {
        $day_names = ['', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        fputcsv($out, [
            $day_names[$day['day_of_week']],
            $day['bookings'],
            $day['total_hours']
        ]);
    }
    fputcsv($out, ['']);
    
    // Monthly Usage Trends
    fputcsv($out, ['Monthly Usage Trends']);
    fputcsv($out, ['Month', 'Bookings', 'Total Hours', 'Revenue']);
    foreach ($monthly_usage as $data) {
        fputcsv($out, [
            date('F Y', strtotime($data['month'] . '-01')),
            $data['bookings'],
            $data['total_hours'],
            'K' . number_format($data['total_revenue'] / 1000, 2)
        ]);
    }
    fputcsv($out, ['']);
    
    // Event Types Analysis
    fputcsv($out, ['Event Types Analysis']);
    fputcsv($out, ['Event Type', 'Count', 'Total Hours', 'Average Hours']);
    foreach ($event_types as $data) {
        fputcsv($out, [
            $data['event_type'] ?: 'Not Specified',
            $data['count'],
            $data['total_hours'],
            number_format($data['avg_hours'], 1)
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
        <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Usage Reports</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Detailed analysis of venue utilization and booking patterns</p>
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
                <button type="submit" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">Generate Report</button>
                <a href="venue_usage_report.php" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block;">Reset</a>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Bookings</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($total_bookings) ?></div>
                    </div>
                    <i class="fas fa-calendar-alt" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Hours</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($total_hours) ?></div>
                    </div>
                    <i class="fas fa-clock" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Total Revenue</h3>
                        <div style="font-size: 2.5em; font-weight: 700;">K<?= number_format($total_revenue, 2) ?></div>
                    </div>
                    <i class="fas fa-dollar-sign" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>

            <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 25px; border-radius: 15px; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2em; opacity: 0.9;">Avg Utilization</h3>
                        <div style="font-size: 2.5em; font-weight: 700;"><?= number_format($avg_utilization, 1) ?>%</div>
                    </div>
                    <i class="fas fa-chart-line" style="font-size: 3em; opacity: 0.3;"></i>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Hourly Usage Chart -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Hourly Usage Pattern</h3>
                </div>

                <?php if (!empty($hourly_usage)): ?>
                    <div style="height: 300px; position: relative;">
                        <canvas id="hourlyChart"></canvas>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No hourly data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Weekly Usage Chart -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Weekly Usage Pattern</h3>
                </div>

                <?php if (!empty($weekly_usage)): ?>
                    <div style="height: 300px; position: relative;">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No weekly data available for the selected date range.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Trends -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Monthly Usage Trends</h2>
            </div>

            <?php if (!empty($monthly_usage)): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Month</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Bookings</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Hours</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthly_usage as $data): ?>
                                <tr style="border-bottom: 1px solid #f8f9fa;">
                                    <td style="padding: 16px 14px; font-weight: 600; color: #2c3e50;"><?= date('F Y', strtotime($data['month'] . '-01')) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($data['bookings']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #27ae60; font-weight: 600;"><?= number_format($data['total_hours']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #2c3e50; font-weight: 600;">K<?= number_format($data['total_revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="color: #666; padding: 40px; text-align: center;">
                    <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No monthly data available for the selected date range.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Event Types Analysis -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Event Types Analysis</h2>
            </div>

            <?php if (!empty($event_types)): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Event Type</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Count</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Total Hours</th>
                                <th style="padding: 16px 14px; text-align: center; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Avg Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($event_types as $data): ?>
                                <tr style="border-bottom: 1px solid #f8f9fa;">
                                    <td style="padding: 16px 14px; font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($data['event_type'] ?: 'Not Specified') ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #495057;"><?= number_format($data['count']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #27ae60; font-weight: 600;"><?= number_format($data['total_hours']) ?></td>
                                    <td style="padding: 16px 14px; text-align: center; color: #2c3e50; font-weight: 600;"><?= number_format($data['avg_hours'], 1) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="color: #666; padding: 40px; text-align: center;">
                    <i class="fas fa-calendar-check" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No event type data available for the selected date range.</p>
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

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
function printReport() {
    window.print();
}

// Prepare data for charts
<?php if (!empty($hourly_usage)): ?>
// Hourly Usage Data
const hourlyData = {
    labels: [
        <?php for ($hour = 0; $hour < 24; $hour++): ?>
            <?php 
            $hour_data = array_filter($hourly_usage, function($item) use ($hour) {
                return $item['hour'] == $hour;
            });
            $bookings = !empty($hour_data) ? reset($hour_data)['bookings'] : 0;
            ?>
            '<?= sprintf('%02d:00', $hour) ?>'<?= $hour < 23 ? ',' : '' ?>
        <?php endfor; ?>
    ],
    datasets: [{
        label: 'Bookings',
        data: [
            <?php for ($hour = 0; $hour < 24; $hour++): ?>
                <?php 
                $hour_data = array_filter($hourly_usage, function($item) use ($hour) {
                    return $item['hour'] == $hour;
                });
                $bookings = !empty($hour_data) ? reset($hour_data)['bookings'] : 0;
                ?>
                <?= $bookings ?><?= $hour < 23 ? ',' : '' ?>
            <?php endfor; ?>
        ],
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
};

// Create Hourly Line Chart
const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
new Chart(hourlyCtx, {
    type: 'line',
    data: hourlyData,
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

<?php if (!empty($weekly_usage)): ?>
// Weekly Usage Data
const weeklyData = {
    labels: [
        <?php 
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $day_count = 0;
        foreach ($weekly_usage as $data): 
        ?>
            '<?= $days[$data['day_of_week'] - 1] ?>'<?= $day_count < count($weekly_usage) - 1 ? ',' : '' ?>
        <?php 
        $day_count++;
        endforeach; 
        ?>
    ],
    datasets: [{
        data: [
            <?php 
            $day_count = 0;
            foreach ($weekly_usage as $data): 
            ?>
                <?= $data['bookings'] ?><?= $day_count < count($weekly_usage) - 1 ? ',' : '' ?>
            <?php 
            $day_count++;
            endforeach; 
            ?>
        ],
        backgroundColor: [
            'rgba(52, 152, 219, 0.8)',
            'rgba(39, 174, 96, 0.8)',
            'rgba(230, 126, 34, 0.8)',
            'rgba(155, 89, 182, 0.8)',
            'rgba(231, 76, 60, 0.8)',
            'rgba(241, 196, 15, 0.8)',
            'rgba(149, 165, 166, 0.8)'
        ],
        borderColor: [
            'rgb(52, 152, 219)',
            'rgb(39, 174, 96)',
            'rgb(230, 126, 34)',
            'rgb(155, 89, 182)',
            'rgb(231, 76, 60)',
            'rgb(241, 196, 15)',
            'rgb(149, 165, 166)'
        ],
        borderWidth: 2,
        hoverOffset: 4
    }]
};

// Create Weekly Pie Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
new Chart(weeklyCtx, {
    type: 'pie',
    data: weeklyData,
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
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>


