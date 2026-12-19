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

// Get comprehensive statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount,
        MIN(total_amount) as min_amount,
        MAX(total_amount) as max_amount,
        SUM(number_of_guests) as total_people,
        AVG(number_of_guests) as avg_people
    FROM catering_requests
");
$stmt->execute();
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's statistics (requests created today)
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as today_requests,
        SUM(total_amount) as today_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as today_approved
    FROM catering_requests 
    WHERE DATE(created_at) = CURDATE()
");
$stmt->execute();
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this week's statistics (requests created this week)
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as week_requests,
        SUM(total_amount) as week_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as week_approved
    FROM catering_requests 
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
    FROM catering_requests 
    WHERE YEAR(event_date) = YEAR(NOW()) AND MONTH(event_date) = MONTH(NOW())
");
$stmt->execute();
$month_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get event type performance statistics
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(COALESCE(cr.menu_type, 'No Menu'), 
               CASE WHEN cr.special_requirements IS NOT NULL AND cr.special_requirements != '' 
                    THEN CONCAT(' | ', cr.special_requirements) 
                    ELSE '' END) as menu_type,
        COUNT(cr.id) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE NULL END) as avg_revenue,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.number_of_guests ELSE 0 END) as total_guests,
        (COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) / COUNT(cr.id) * 100) as success_rate
    FROM catering_requests cr
    GROUP BY cr.menu_type, cr.special_requirements
    ORDER BY total_revenue DESC
    LIMIT 10
");
$stmt->execute();
$event_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user role statistics
$stmt = $pdo->prepare("
    SELECT 
        u.role,
        COUNT(cr.id) as total_requests,
        SUM(cr.total_amount) as total_spent,
        AVG(cr.total_amount) as avg_spent,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    GROUP BY u.role
    ORDER BY total_requests DESC
");
$stmt->execute();
$role_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily activity for the last 7 days
$stmt = $pdo->prepare("
    SELECT 
        DATE(event_date) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM catering_requests 
    WHERE event_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(event_date)
    ORDER BY date DESC
");
$stmt->execute();
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends for the last 12 months
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(event_date, '%Y-%m') as month,
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'approved' THEN total_amount ELSE 0 END) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests
    FROM catering_requests 
    WHERE event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(event_date, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute();
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by spending
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(cr.id) as total_requests,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_spent,
        AVG(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE NULL END) as avg_spent,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.number_of_guests ELSE 0 END) as total_people,
        MAX(cr.event_date) as last_request_date
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    GROUP BY u.id, u.full_name
    HAVING total_requests > 0
    ORDER BY total_spent DESC
    LIMIT 15
");
$stmt->execute();
$user_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Catering Statistics Dashboard</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Comprehensive statistical overview and performance metrics for catering management</p>
        </div>

        <!-- Date Range Filter -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; gap: 20px; align-items: end; flex-wrap: wrap;">
                <div>
                    <label for="from_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date:</label>
                    <input type="date" id="from_date" name="from_date" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <div>
                    <label for="to_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date:</label>
                    <input type="date" id="to_date" name="to_date" style="padding: 12px 16px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; min-width: 200px;">
                </div>
                <button id="generateAnalytics" style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    Generate Statistics
                </button>
                <button id="resetFilter" style="background: #6c757d; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    Reset
                </button>
            </div>
            <div id="dateRangeInfo" style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #e67e22; display: none;">
                <span style="color: #333; font-weight: 600;">Showing analytics for: </span>
                <span id="dateRangeText" style="color: #e67e22; font-weight: 600;"></span>
            </div>
        </div>

        <!-- Overall Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-utensils" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Requests</h3>
                <p class="total-requests" style="font-size: 1.8em; font-weight: bold; color: #e67e22; margin: 0;"><?= $overall_stats['total_requests'] ?? 0 ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">All Time</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-dollar-sign" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Revenue</h3>
                <p class="total-revenue" style="font-size: 1.8em; font-weight: bold; color: #28a745; margin: 0;">K<?= number_format($overall_stats['total_revenue'] ?? 0, 2) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">All Time</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-users" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total People</h3>
                <p class="total-people" style="font-size: 1.8em; font-weight: bold; color: #ffc107; margin: 0;"><?= number_format($overall_stats['total_people'] ?? 0) ?></p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">All Time</div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-percentage" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Approval Rate</h3>
                <p class="approval-rate" style="font-size: 1.8em; font-weight: bold; color: #17a2b8; margin: 0;">
                    <?= $overall_stats['total_requests'] > 0 ? round(($overall_stats['approved_count'] / $overall_stats['total_requests']) * 100, 1) : 0 ?>%
                </p>
                <div style="font-size: 0.8em; color: #6c757d; margin-top: 5px;">Success Rate</div>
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
                        <div class="today-requests" style="font-size: 2em; font-weight: bold; color: #e67e22;"><?= $today_stats['today_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div class="today-revenue" style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format($today_stats['today_revenue'] ?? 0, 2) ?></div>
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
                        <div class="week-requests" style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $week_stats['week_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div class="week-revenue" style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format($week_stats['week_revenue'] ?? 0, 2) ?></div>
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
                        <div style="font-size: 2em; font-weight: bold; color: #007bff;"><?= $month_stats['month_requests'] ?? 0 ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Requests</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2em; font-weight: bold; color: #28a745;">K<?= number_format($month_stats['month_revenue'] ?? 0, 2) ?></div>
                        <div style="font-size: 0.9em; color: #6c757d;">Revenue</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Statistics Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <style>
                @media (max-width: 768px) {
                    .menu-type-container {
                        flex-direction: column !important;
                    }
                    .menu-type-content {
                        margin-right: 0 !important;
                        margin-bottom: 10px !important;
                    }
                    .menu-type-scrollable {
                        max-height: 80px !important;
                        font-size: 12px !important;
                    }
                }
                .menu-type-scrollable::-webkit-scrollbar {
                    width: 8px;
                }
                .menu-type-scrollable::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 4px;
                    border: 1px solid #ddd;
                }
                .menu-type-scrollable::-webkit-scrollbar-thumb {
                    background: #007bff;
                    border-radius: 4px;
                    border: 1px solid #f1f1f1;
                }
                .menu-type-scrollable::-webkit-scrollbar-thumb:hover {
                    background: #0056b3;
                }
                .menu-type-scrollable::-webkit-scrollbar-corner {
                    background: #f1f1f1;
                }
                /* Firefox scrollbar */
                .menu-type-scrollable {
                    scrollbar-width: thin;
                    scrollbar-color: #007bff #f1f1f1;
                }
            </style>
            <!-- Event Performance -->
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 25px;">
                    <div style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Top Event Types by Revenue</h3>
                </div>

                <?php if (!empty($event_performance)): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($event_performance as $event): ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <div class="menu-type-container" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                    <div class="menu-type-content" style="flex: 1; margin-right: 15px; min-width: 0;">
                                        <div class="menu-type-scrollable" style="color: #495057; font-size: 13px; line-height: 1.5; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-wrap; padding: 10px; background: white; border: 1px solid #e9ecef; border-radius: 4px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1); font-family: 'Courier New', monospace; max-height: 100px; overflow-y: auto;"><?= htmlspecialchars($event['menu_type']) ?></div>
                                    </div>
                                    <span style="background: #3498db; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; white-space: nowrap; flex-shrink: 0;">
                                        <?= number_format($event['success_rate'], 1) ?>% Success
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
                                        <span style="color: #7f8c8d;">Total Guests:</span>
                                        <strong style="color: #2c3e50;"><?= number_format($event['total_guests']) ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-pie" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No event performance data available.</p>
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
                    <div style="position: relative; height: 300px;">
                        <canvas id="dailyActivityChart"></canvas>
                    </div>
                    <div id="dailyActivityLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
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
                    <div style="position: relative; height: 300px;">
                        <canvas id="monthlyTrendsStatsChart"></canvas>
                    </div>
                    <div id="monthlyTrendsStatsLegend" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;"></div>
                <?php else: ?>
                    <div style="color: #666; padding: 40px; text-align: center;">
                        <i class="fas fa-chart-line" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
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
                                        <div style="font-size: 12px; color: #7f8c8d;"><?= $user['total_requests'] ?> requests</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #f39c12;">K<?= number_format($user['total_spent'], 2) ?></div>
                                    <div style="font-size: 11px; color: #7f8c8d;"><?= $user['total_people'] ?> people</div>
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
                <button onclick="exportToCSV()" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-download" style="margin-right: 8px;"></i>Export to CSV
                </button>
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
// Chart instances
let dailyActivityChart = null;
let monthlyTrendsStatsChart = null;

// Chart colors
const chartColors = [
    '#e74c3c', '#c0392b', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71', 
    '#27ae60', '#1abc9c', '#16a085', '#3498db', '#2980b9', '#9b59b6', 
    '#8e44ad', '#e91e63', '#ad1457', '#795548', '#607d8b', '#34495e'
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
    
    // Monthly Trends Chart
    const monthlyTrendsData = <?= json_encode($monthly_trends) ?>;
    if (monthlyTrendsData && monthlyTrendsData.length > 0) {
        createMonthlyTrendsStatsChart(monthlyTrendsData);
    } else {
        console.log('No monthly trends data available');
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
    createCustomLegend('dailyActivityLegend', labels, colors, values);
}

// Create Monthly Trends Pie Chart
function createMonthlyTrendsStatsChart(data) {
    const canvas = document.getElementById('monthlyTrendsStatsChart');
    if (!canvas) {
        console.error('Monthly trends stats chart canvas not found');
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
    
    if (monthlyTrendsStatsChart) {
        monthlyTrendsStatsChart.destroy();
    }
    
    monthlyTrendsStatsChart = new Chart(ctx, {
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
    createCustomLegend('monthlyTrendsStatsLegend', labels, colors, values);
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
    const fromDate = document.getElementById('from_date')?.value || '';
    const toDate = document.getElementById('to_date')?.value || '';
    
    fetch('get_catering_statistics_data.php?' + new URLSearchParams({
        from_date: fromDate,
        to_date: toDate
    }))
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update Daily Activity Chart
            if (data.daily_activity && data.daily_activity.length > 0) {
                createDailyActivityChart(data.daily_activity);
            }
            
            // Update Monthly Trends Chart
            if (data.monthly_trends && data.monthly_trends.length > 0) {
                createMonthlyTrendsStatsChart(data.monthly_trends);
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

function printStatistics() {
    window.print();
}

// Real-time updates and date range filtering
document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts
    initializeStatsCharts();
    
    const fromDateInput = document.getElementById('from_date');
    const toDateInput = document.getElementById('to_date');
    const generateBtn = document.getElementById('generateAnalytics');
    const resetBtn = document.getElementById('resetFilter');
    const dateRangeInfo = document.getElementById('dateRangeInfo');
    const dateRangeText = document.getElementById('dateRangeText');
    
    // Function to update the statistics cards
    function updateStatistics(useDateFilter = false) {
        let url = 'get_catering_statistics.php';
        
        if (useDateFilter) {
            const fromDate = fromDateInput.value;
            const toDate = toDateInput.value;
            
            if (fromDate || toDate) {
                const params = new URLSearchParams();
                if (fromDate) params.append('from_date', fromDate);
                if (toDate) params.append('to_date', toDate);
                url += '?' + params.toString();
            }
        }
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update Today's Activity card
                    const todayRequestsElement = document.querySelector('.today-requests');
                    const todayRevenueElement = document.querySelector('.today-revenue');
                    
                    if (todayRequestsElement) {
                        todayRequestsElement.textContent = data.today_stats.today_requests || 0;
                    }
                    if (todayRevenueElement) {
                        todayRevenueElement.textContent = 'K' + (parseFloat(data.today_stats.today_revenue || 0).toFixed(2));
                    }
                    
                    // Update This Week card
                    const weekRequestsElement = document.querySelector('.week-requests');
                    const weekRevenueElement = document.querySelector('.week-revenue');
                    
                    if (weekRequestsElement) {
                        weekRequestsElement.textContent = data.week_stats.week_requests || 0;
                    }
                    if (weekRevenueElement) {
                        weekRevenueElement.textContent = 'K' + (parseFloat(data.week_stats.week_revenue || 0).toFixed(2));
                    }
                    
                    // Update overall statistics
                    const totalRequestsElement = document.querySelector('.total-requests');
                    const totalRevenueElement = document.querySelector('.total-revenue');
                    const totalPeopleElement = document.querySelector('.total-people');
                    const approvalRateElement = document.querySelector('.approval-rate');
                    
                    if (totalRequestsElement) {
                        totalRequestsElement.textContent = data.overall_stats.total_requests || 0;
                    }
                    if (totalRevenueElement) {
                        totalRevenueElement.textContent = 'K' + (parseFloat(data.overall_stats.total_revenue || 0).toFixed(2));
                    }
                    if (totalPeopleElement) {
                        totalPeopleElement.textContent = data.overall_stats.total_people || 0;
                    }
                    if (approvalRateElement) {
                        const approvalRate = data.overall_stats.total_requests > 0 ? 
                            Math.round((data.overall_stats.approved_count / data.overall_stats.total_requests) * 100 * 10) / 10 : 0;
                        approvalRateElement.textContent = approvalRate + '%';
                    }
                    
                    // Update date range info if filtering is applied
                    if (useDateFilter && (data.from_date || data.to_date)) {
                        dateRangeText.textContent = data.date_range_info;
                        dateRangeInfo.style.display = 'block';
                    } else if (useDateFilter) {
                        dateRangeInfo.style.display = 'none';
                    }
                    
                    // Update charts
                    updateStatsCharts();
                }
            })
            .catch(error => {
                console.log('Error updating statistics:', error);
            });
    }
    
    // Event listeners for date range filtering
    generateBtn.addEventListener('click', function() {
        const fromDate = fromDateInput.value;
        const toDate = toDateInput.value;
        
        // Validate date range
        if (fromDate && toDate && new Date(fromDate) > new Date(toDate)) {
            alert('From date cannot be later than To date.');
            return;
        }
        
        updateStatistics(true);
    });
    
    resetBtn.addEventListener('click', function() {
        fromDateInput.value = '';
        toDateInput.value = '';
        dateRangeInfo.style.display = 'none';
        updateStatistics(false);
    });
    
    // Update statistics every 30 seconds (without date filter)
    setInterval(() => updateStatistics(false), 30000);
    
    // Also update when the page becomes visible (user switches back to tab)
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateStatistics(false);
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>


