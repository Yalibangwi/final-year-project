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

// Check if this is an AJAX request for real-time updates
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    // Ensure functions are available for AJAX requests
    require_once 'includes/functions.php';
    
    // Fallback functions in case the included functions don't work
    if (!function_exists('formatDate')) {
        function formatDate($date) {
            return date('d M Y', strtotime($date));
        }
    }
    if (!function_exists('formatCurrency')) {
        function formatCurrency($amount) {
            return 'K' . number_format($amount, 2);
        }
    }
    if (!function_exists('getStatusBadge')) {
        function getStatusBadge($status) {
            $badges = [
                'pending' => '<span style="background: #ffc107; color: #212529; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Pending</span>',
                'approved' => '<span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Approved</span>',
                'declined' => '<span style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Declined</span>',
                'cancelled' => '<span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Cancelled</span>',
                'in_progress' => '<span style="background: #17a2b8; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">In Progress</span>',
                'completed' => '<span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Completed</span>'
            ];
            return isset($badges[$status]) ? $badges[$status] : '<span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">' . ucfirst($status) . '</span>';
        }
    }
    
    // Get catering requests with 6-hour filtering logic
    // Show: All pending requests + Approved/Declined requests updated within last 6 hours
    // Only show visible requests (not hidden)
    $stmt = $pdo->prepare("
        SELECT cr.*, u.full_name as user_name, u.email as user_email 
        FROM catering_requests cr 
        JOIN users u ON cr.user_id = u.id 
        WHERE (cr.status = 'pending' 
           OR (cr.status IN ('approved', 'declined') AND cr.updated_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)))
           AND (cr.is_hidden = 0 OR cr.is_hidden IS NULL)
        ORDER BY cr.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $catering_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log the number of requests found
    error_log("AJAX: Found " . count($catering_requests) . " catering requests");
    
    // Test if functions are available
    if (function_exists('formatDate') && function_exists('formatCurrency') && function_exists('getStatusBadge')) {
        error_log("AJAX: All required functions are available");
    } else {
        error_log("AJAX: Some functions are missing - formatDate: " . (function_exists('formatDate') ? 'Yes' : 'No') . 
                 ", formatCurrency: " . (function_exists('formatCurrency') ? 'Yes' : 'No') . 
                 ", getStatusBadge: " . (function_exists('getStatusBadge') ? 'Yes' : 'No'));
    }
    
    // Return only the table content for AJAX requests
    if (empty($catering_requests)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-utensils" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
            <p>No catering requests found.</p>
        </div>
    <?php else: ?>
        <tbody>
            <?php foreach ($catering_requests as $request): ?>
                <!-- Debug: Check if request data is available -->
                <?php if (empty($request['event_name']) || empty($request['event_date'])): ?>
                    <!-- Debug row for empty data -->
                    <tr style="border-bottom: 1px solid #e0e6ed; background: #fff3cd;">
                        <td colspan="8" style="padding: 15px; color: #856404; text-align: center;">
                            <strong>Debug:</strong> Request ID <?= $request['id'] ?> has missing data - 
                            Event: <?= $request['event_name'] ?: 'EMPTY' ?>, 
                            Date: <?= $request['event_date'] ?: 'EMPTY' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr style="border-bottom: 1px solid #e0e6ed;">
                    <td style="padding: 15px;">
                        <div>
                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['user_name']) ?></strong><br>
                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($request['user_email']) ?></small>
                        </div>
                    </td>
                    <td style="padding: 15px;">
                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['event_name']) ?></span>
                    </td>
                    <td style="padding: 15px;">
                        <span style="color: #1a202c; font-weight: 600;"><?= formatDate($request['event_date']) ?></span><br>
                        <small style="color: #2d3748; font-weight: 600;"><?= $request['start_time'] ?></small>
                    </td>
                    <td style="padding: 15px;">
                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                            <i class="fas fa-users" style="margin-right: 3px; font-size: 10px;"></i>
                            <?= (int)$request['number_of_guests'] ?> people
                        </span>
                    </td>
                    <td style="padding: 15px; color: #333; max-width: 300px;">
                        <div style="color: #495057; font-size: 13px; line-height: 1.4; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-line; text-align: left; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-height: 100px; overflow-y: auto;">
                            <?php 
                            $menu_display = '';
                            if (!empty($request['menu_type'])) {
                                $menu_display .= "Menu: " . $request['menu_type'];
                            }
                            if (!empty($request['special_requirements'])) {
                                if (!empty($menu_display)) $menu_display .= "\n\n";
                                $menu_display .= "Special Requirements:\n" . $request['special_requirements'];
                            }
                            echo htmlspecialchars($menu_display);
                            ?>
                        </div>
                    </td>
                    <td style="padding: 15px;">
                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= formatCurrency($request['total_amount']) ?></span>
                    </td>
                    <td style="padding: 15px;"><?= getStatusBadge($request['status']) ?></td>
                    <td style="padding: 15px;">
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <button onclick="viewRequest(<?= $request['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                            </button>
                            <?php if (in_array($request['status'], ['pending', 'in_progress'])): ?>
                                <button onclick="updateStatus(<?= $request['id'] ?>, '<?= $request['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    <?php endif;
    exit; // Stop execution for AJAX requests
}

// Get catering requests for normal page load with 6-hour filtering logic
// Show: All pending requests + Approved/Declined requests updated within last 6 hours
// Only show visible requests (not hidden)
$stmt = $pdo->prepare("
    SELECT cr.*, u.full_name as user_name, u.email as user_email 
    FROM catering_requests cr 
    JOIN users u ON cr.user_id = u.id 
    WHERE (cr.status = 'pending' 
       OR (cr.status IN ('approved', 'declined') AND cr.updated_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)))
       AND (cr.is_hidden = 0 OR cr.is_hidden IS NULL)
    ORDER BY cr.created_at DESC
");
$stmt->execute();
$catering_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Note: We don't auto-mark pending requests as seen here
// They will only be marked as seen when the admin clicks on them or visits the pending requests page

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare("UPDATE catering_requests SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    if ($stmt->execute([$new_status, $admin_notes, $request_id])) {
        // Remove the request from seen notifications since it's no longer pending
        if (isset($_SESSION['seen_catering_requests'])) {
            $_SESSION['seen_catering_requests'] = array_filter($_SESSION['seen_catering_requests'], function($id) use ($request_id) {
                return $id != $request_id;
            });
        }
        
        // Get the request details to create notification
        $stmt = $pdo->prepare("SELECT cr.*, u.full_name as user_name FROM catering_requests cr JOIN users u ON cr.user_id = u.id WHERE cr.id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($request) {
            // Create notification for the user
            $notification_title = "Catering Request Update";
            $notification_message = "Your catering request for \"{$request['event_name']}\" has been {$new_status}";
            
            // Call create_notification.php to create the notification
            $notification_data = [
                'user_id' => $request['user_id'],
                'type' => 'catering',
                'title' => $notification_title,
                'message' => $notification_message
            ];
            
            // Create notification using direct database insert
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, read_status) 
                VALUES (?, ?, ?, ?, 'unread')
            ");
            $stmt->execute([
                $request['user_id'],
                'catering',
                $notification_title,
                $notification_message
            ]);
        }
        
        $message = "Request status updated successfully!";
        $message_type = 'success';
    } else {
        $message = "Error updating request status.";
        $message_type = 'error';
    }

    header("Location: catering_admin_dashboard.php");
    exit();
}

// Statistics
$total_requests = count($catering_requests);
$pending_requests = count(array_filter($catering_requests, function($r) { return $r['status'] === 'pending'; }));
$approved_requests = count(array_filter($catering_requests, function($r) { return $r['status'] === 'approved'; }));
$declined_requests = count(array_filter($catering_requests, function($r) { return $r['status'] === 'declined'; }));

// Include the header
require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<style>
    #cateringRequestsTableBody {
        transition: opacity 0.3s ease-in-out;
    }
    .requests-table tbody tr {
        transition: all 0.2s ease-in-out;
    }
</style>
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Welcome, <?= htmlspecialchars($full_name) ?>!</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Catering Admin Dashboard - Manage catering requests and system operations</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-utensils" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #e67e22; margin: 0;"><?= $total_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">All Catering Orders</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-clock" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Pending</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;"><?= $pending_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Awaiting Approval</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-check-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Approved</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= $approved_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Confirmed Orders</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-times-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Declined</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #dc3545; margin: 0;"><?= $declined_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Rejected Requests</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px;">
                <a href="manage_catering.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-list" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">View All Requests</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Manage catering requests</div>
                    </div>
                </a>
                
                <a href="catering_reports.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-bar" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Usage Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View usage analytics</div>
                    </div>
                </a>
                
                <a href="catering_revenue.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-dollar-sign" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Revenue Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View financial insights</div>
                    </div>
                </a>
                
                <a href="catering_analytics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(155, 89, 182, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-line" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Analytics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Advanced insights</div>
                    </div>
                </a>
                
                <a href="catering_statistics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-pie" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Statistics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Performance metrics</div>
                    </div>
                </a>
                
                <a href="catering_settings.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-cog" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">System Settings</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Configure system options</div>
                    </div>
                </a>
                

            </div>
        </div>

        <!-- Recent Requests Table -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0; color: #333;">Recent Catering Requests</h2>
                <div style="display: flex; gap: 10px;">
                    <button onclick="filterRequests('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: 1px solid #ddd; background: #e67e22; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">All</button>
                    <button onclick="filterRequests('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Pending</button>
                    <button onclick="filterRequests('approved')" class="filter-btn" data-filter="approved" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Approved</button>
                    <button onclick="filterRequests('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Declined</button>
                </div>
            </div>
            <?php if (empty($catering_requests)): ?>
                <p style="text-align: center; color: #666; font-style: italic;">No catering requests found.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="requests-table" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden; border: 1px solid #e0e6ed; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: #ffffff;">
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date/Time</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">People</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Menu Type</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="cateringRequestsTableBody">
                            <?php foreach (array_slice($catering_requests, 0, 10) as $request): ?>
                                <tr data-request-id="<?= $request['id'] ?>" data-status="<?= $request['status'] ?>" style="border-bottom: 1px solid #e0e6ed;">
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['user_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($request['user_email']) ?></small>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['event_name']) ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600;"><?= formatDate($request['event_date']) ?></span><br>
                                        <small style="color: #2d3748; font-weight: 600;"><?= $request['start_time'] ?></small>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-users" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= (int)$request['number_of_guests'] ?> people
                                        </span>
                                    </td>
                                    <td style="padding: 15px; color: #333; max-width: 300px;">
                                        <div style="color: #495057; font-size: 13px; line-height: 1.4; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-line; text-align: left; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-height: 100px; overflow-y: auto;">
                                            <?php 
                                            $menu_display = '';
                                            if (!empty($request['menu_type'])) {
                                                $menu_display .= "Menu: " . $request['menu_type'];
                                            }
                                            if (!empty($request['special_requirements'])) {
                                                if (!empty($menu_display)) $menu_display .= "\n\n";
                                                $menu_display .= "Special Requirements:\n" . $request['special_requirements'];
                                            }
                                            echo htmlspecialchars($menu_display);
                                            ?>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= formatCurrency($request['total_amount']) ?></span>
                                    </td>
                                    <td style="padding: 15px;"><?= getStatusBadge($request['status']) ?></td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewRequest(<?= $request['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                            </button>
                                            <?php if (in_array($request['status'], ['pending', 'in_progress'])): ?>
                                                <button onclick="updateStatus(<?= $request['id'] ?>, '<?= $request['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                    <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="hideRequest(<?= $request['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($catering_requests) > 10): ?>
                    <p style="margin-top: 15px; text-align: center;">
                        <a href="manage_catering.php" class="btn btn-primary">View All Requests</a>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 500px; border-radius: 10px;">
        <span class="close" onclick="closeModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <h2>Update Request Status</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="request_id" id="request_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="new_status" style="display: block; margin-bottom: 5px; font-weight: 600;">New Status</label>
                <select name="new_status" id="new_status" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="declined">Declined</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="admin_notes" style="display: block; margin-bottom: 5px; font-weight: 600;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" placeholder="Add any notes about this request..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; background: #007bff; color: white;">
                <i class="fas fa-save"></i> Update Status
            </button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()" style="padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; background: #6c757d; color: white; margin-left: 10px;">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
</div>

<!-- Include the enhanced request details modal -->
<?php require_once 'includes/request_details_modal.php'; ?>

<script>
    let currentFilter = 'all';
    let cateringRequestsData = <?= json_encode($catering_requests) ?>;

    function filterRequests(status) {
        console.log('=== Filtering catering requests by status:', status);
        currentFilter = status;
        
        // Update filter button styles
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
            btn.style.background = 'white';
            btn.style.color = '#333';
        });
        
        const activeBtn = document.querySelector(`[data-filter="${status}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
            activeBtn.style.background = '#e67e22';
            activeBtn.style.color = 'white';
        }
        
        // Filter table rows - only show/hide existing rows, don't replace innerHTML
        const tbody = document.getElementById('cateringRequestsTableBody');
        const tableRows = tbody.querySelectorAll('tr[data-request-id]'); // Only get actual data rows, not message rows
        let visibleCount = 0;
        
        // Remove any existing "no results" message rows
        const messageRows = tbody.querySelectorAll('tr:not([data-request-id])');
        messageRows.forEach(row => row.remove());
        
        // Show/hide data rows based on filter
        tableRows.forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            if (status === 'all' || rowStatus === status) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        // Add message row if no rows are visible (without replacing existing content)
        if (visibleCount === 0 && tableRows.length > 0) {
            const message = status === 'all' ? 
                'No catering requests found.' : 
                `No ${status} requests found.`;
            const messageRow = document.createElement('tr');
            messageRow.innerHTML = `<td colspan="8" style="text-align: center; padding: 40px; color: #666; font-style: italic;">${message}</td>`;
            tbody.appendChild(messageRow);
        }
        
        console.log('✓ Filter applied successfully, visible rows:', visibleCount);
    }

    function updateStatus(requestId, currentStatus) {
        document.getElementById('request_id').value = requestId;
        document.getElementById('new_status').value = currentStatus;
        document.getElementById('statusModal').style.display = 'block';
    }

    function viewRequest(requestId) {
        // Show the modal with loading state
        showRequestDetailsModal();
        
        // Load request details via AJAX
        fetch('get_catering_request_details.php?id=' + requestId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    populateRequestDetails(data.data, 'catering');
                } else {
                    populateRequestDetails(null, 'catering');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                populateRequestDetails(null, 'catering');
            });
    }

    function closeModal() {
        document.getElementById('statusModal').style.display = 'none';
    }
    
    // Remove the old closeViewModal function as it's now handled by the modal component
    
    // Close status modal when clicking outside
    window.onclick = function(e) {
        const s = document.getElementById('statusModal');
        if (e.target === s) s.style.display = 'none';
    }

    // Real-time updates for the catering requests table
    function updateTableData() {
        console.log('=== Starting table update ===');
        
        // Add visual feedback - show a subtle loading indicator
        const tableContainer = document.querySelector('.requests-table').parentElement;
        const loadingIndicator = document.createElement('div');
        loadingIndicator.id = 'loadingIndicator';
        loadingIndicator.style.cssText = 'position: absolute; top: 10px; right: 10px; background: #007bff; color: white; padding: 5px 10px; border-radius: 15px; font-size: 12px; z-index: 1000;';
        loadingIndicator.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Updating...';
        tableContainer.style.position = 'relative';
        tableContainer.appendChild(loadingIndicator);
        
        // Store current content for comparison
        const currentTableBody = document.querySelector('#cateringRequestsTableBody');
        const currentContent = currentTableBody ? currentTableBody.innerHTML : '';
        console.log('Current content length:', currentContent.length);
        
        // Fetch updated data
        fetch('catering_admin_dashboard.php?ajax=1')
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response ok:', response.ok);
                return response.text();
            })
            .then(html => {
                console.log('=== AJAX Response Analysis ===');
                console.log('Response length:', html.length);
                console.log('Response starts with:', html.substring(0, 100));
                console.log('Response ends with:', html.substring(html.length - 100));
                
                // Check if response contains expected content
                if (html.includes('<tbody>')) {
                    console.log('✓ Response contains <tbody>');
                } else {
                    console.log('✗ Response missing <tbody>');
                }
                
                if (html.includes('Mary Johnson')) {
                    console.log('✓ Response contains user data');
                } else {
                    console.log('✗ Response missing user data');
                }
                
                // Extract the table content from the response
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTableBody = doc.querySelector('tbody');
                
                console.log('=== DOM Parsing Results ===');
                console.log('Found newTableBody:', newTableBody ? 'Yes' : 'No');
                console.log('Found currentTableBody:', currentTableBody ? 'Yes' : 'No');
                
                if (newTableBody) {
                    console.log('New table body innerHTML length:', newTableBody.innerHTML.length);
                    console.log('New table body preview:', newTableBody.innerHTML.substring(0, 200));
                }
                
                if (newTableBody && currentTableBody) {
                    // Check if content is actually different
                    if (newTableBody.innerHTML === currentContent) {
                        console.log('⚠ Content is identical, no update needed');
                    } else {
                        console.log('✓ Content is different, updating table');
                        // Update the table body with new data
                        currentTableBody.innerHTML = newTableBody.innerHTML;
                        console.log('✓ Table updated successfully');
                    }
                    
                } else if (!newTableBody && currentTableBody) {
                    console.log('⚠ No new table body found, checking for no-data message');
                    // Handle case where no data is returned
                    const noDataDiv = doc.querySelector('div');
                    if (noDataDiv) {
                        console.log('Found no-data div:', noDataDiv.innerHTML);
                        currentTableBody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 40px; color: #666;">' + noDataDiv.innerHTML + '</td></tr>';
                    } else {
                        console.log('✗ No table body and no no-data div found');
                    }
                } else {
                    console.log('✗ Missing required elements for update');
                }
                
                // Remove loading indicator
                const indicator = document.getElementById('loadingIndicator');
                if (indicator) {
                    indicator.remove();
                }
                
                console.log('=== Update process completed ===');
            })
            .catch(error => {
                console.error('=== AJAX Error ===');
                console.error('Error details:', error);
                console.error('Error message:', error.message);
                
                // Remove loading indicator on error
                const indicator = document.getElementById('loadingIndicator');
                if (indicator) {
                    indicator.remove();
                }
            });
    }

    // Disabled automatic updates to prevent data disappearing
    // Users can manually refresh using the refresh button if needed
    // setInterval(updateTableData, 30000);

    // Also disabled tab visibility updates to prevent disruption
    // document.addEventListener('visibilitychange', function() {
    //     if (!document.hidden) {
    //         updateTableData();
    //     }
    // });


    // Hide Request Function with instant visual feedback
    function hideRequest(requestId) {
        if (confirm('Are you sure you want to hide this catering request? It will be removed from the dashboard but remain in the database.')) {
            // Find the table row for this request
            const row = document.querySelector(`tr[data-request-id="${requestId}"]`) || 
                       document.querySelector(`button[onclick*="${requestId}"]`).closest('tr');
            
            // Add visual feedback - fade out the row
            if (row) {
                row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                row.style.opacity = '0.5';
                row.style.transform = 'scale(0.95)';
            }
            
            fetch('hide_catering_request.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Smoothly remove the row from the table
                    if (row) {
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.9) translateX(-20px)';
                        setTimeout(() => {
                            row.style.display = 'none';
                            // Show success message
                            showNotification('Catering request hidden successfully! You can restore it from Manage Catering.', 'success');
                        }, 500);
                    } else {
                        showNotification('Catering request hidden successfully!', 'success');
                    }
                } else {
                    // Restore row appearance on error
                    if (row) {
                        row.style.opacity = '1';
                        row.style.transform = 'scale(1)';
                    }
                    showNotification('Error hiding request: ' + data.error, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Restore row appearance on error
                if (row) {
                    row.style.opacity = '1';
                    row.style.transform = 'scale(1)';
                }
                showNotification('Error hiding request. Please try again.', 'error');
            });
        }
    }

    // Function to show notifications
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? 'linear-gradient(135deg, #28a745 0%, #20c997 100%)' : 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 1000;
            font-weight: 600;
            max-width: 300px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}" style="margin-right: 8px;"></i>
            ${message}
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.opacity = '1';
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after 4 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    document.body.removeChild(notification);
                }
            }, 300);
        }, 4000);
    }

    // Test the update function immediately when page loads (for debugging)
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Page loaded, testing update function...');
        
        // Uncomment the line below to test immediately on page load
        // updateTableData();
    });
</script>

<style>
    /* Filter button hover effects */
    .filter-btn {
        transition: all 0.3s ease !important;
    }
    
    .filter-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
    }
    
    .filter-btn.active {
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(230,126,34,0.3) !important;
    }
    
    /* Responsive filter buttons */
    @media (max-width: 768px) {
        .dashboard-content > div:last-child > div:first-child > div:last-child {
            flex-wrap: wrap !important;
            gap: 8px !important;
        }
        
        .filter-btn {
            flex: 1 !important;
            min-width: 80px !important;
            font-size: 11px !important;
            padding: 6px 12px !important;
        }
    }
</style>

<?php
// Include the footer
require_once 'footer.php';
?>
