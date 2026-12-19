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

// Get all venue bookings for statistics calculation
// Only show visible bookings (not hidden)
$stmt = $pdo->prepare("
    SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name 
    FROM venue_bookings vb 
    JOIN users u ON vb.user_id = u.id 
    JOIN venues v ON vb.venue_id = v.id 
    WHERE (vb.is_hidden = 0 OR vb.is_hidden IS NULL)
    ORDER BY vb.event_date DESC
");
$stmt->execute();
$all_venue_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent venue bookings for display (6-hour filtering logic)
// Show: All pending bookings + Approved/Declined bookings updated within last 6 hours
$stmt = $pdo->prepare("
    SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name 
    FROM venue_bookings vb 
    JOIN users u ON vb.user_id = u.id 
    JOIN venues v ON vb.venue_id = v.id 
    WHERE (vb.status = 'pending' 
       OR (vb.status IN ('approved', 'declined') AND vb.updated_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)))
       AND (vb.is_hidden = 0 OR vb.is_hidden IS NULL)
    ORDER BY vb.event_date DESC
");
$stmt->execute();
$venue_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id = (int)$_POST['booking_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare("UPDATE venue_bookings SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    if ($stmt->execute([$new_status, $admin_notes, $booking_id])) {
        // Get the booking details to create notification
        $stmt = $pdo->prepare("SELECT vb.*, u.full_name as user_name FROM venue_bookings vb JOIN users u ON vb.user_id = u.id WHERE vb.id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($booking) {
            // Create notification for the user
            $notification_title = "Venue Booking Update";
            $notification_message = "Your venue booking for \"{$booking['event_name']}\" has been {$new_status}";
            
            // Create notification using direct database insert
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, read_status) 
                VALUES (?, ?, ?, ?, 'unread')
            ");
            $stmt->execute([
                $booking['user_id'],
                'venue',
                $notification_title,
                $notification_message
            ]);
        }
        
        $message = "Booking status updated successfully!";
        $message_type = 'success';
    } else {
        $message = "Error updating booking status.";
        $message_type = 'error';
    }

    header("Location: venue_admin_dashboard.php");
    exit();
}

// Statistics - use all bookings for accurate counts
$total_bookings = count($all_venue_bookings);
$pending_bookings = count(array_filter($all_venue_bookings, function($r) { return $r['status'] === 'pending'; }));
$approved_bookings = count(array_filter($all_venue_bookings, function($r) { return $r['status'] === 'approved'; }));
$declined_bookings = count(array_filter($all_venue_bookings, function($r) { return $r['status'] === 'declined'; }));

// Include the header
require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Welcome, <?= htmlspecialchars($full_name) ?>!</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Venue Admin Dashboard - Manage venue bookings and system operations</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-building" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Bookings</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #007bff; margin: 0;"><?= $total_bookings ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">All Venue Bookings</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-clock" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Pending</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;"><?= $pending_bookings ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Awaiting Approval</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-check-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Approved</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= $approved_bookings ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Confirmed Bookings</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-times-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Declined</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #dc3545; margin: 0;"><?= $declined_bookings ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Rejected Requests</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <a href="manage_venue.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-list" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">View All Bookings</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Manage venue bookings</div>
                    </div>
                </a>
                
                <a href="venue_usage_report.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-bar" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Generate Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View analytics & reports</div>
                    </div>
                </a>
                
                <a href="venue_settings.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-cog" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">System Settings</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Configure system options</div>
                    </div>
                </a>
                
                <a href="venue_revenue.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-dollar-sign" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Revenue Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View financial insights</div>
                    </div>
                </a>
                
                <a href="venue_analytics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(155, 89, 182, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-line" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Analytics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Advanced insights</div>
                    </div>
                </a>
                
                <a href="venue_statistics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-pie" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Statistics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Performance metrics</div>
                    </div>
                </a>
                

            </div>
        </div>

        <!-- Recent Requests Table -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0; color: #333;">Recent Venue Bookings</h2>
                <div style="display: flex; gap: 10px;">
                    <button onclick="filterBookings('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: 1px solid #ddd; background: #667eea; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">All</button>
                    <button onclick="filterBookings('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Pending</button>
                    <button onclick="filterBookings('approved')" class="filter-btn" data-filter="approved" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Approved</button>
                    <button onclick="filterBookings('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Declined</button>
                </div>
            </div>
            <?php if (empty($venue_bookings)): ?>
                <p style="text-align: center; color: #666; font-style: italic;">No venue bookings found.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="requests-table" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden; border: 1px solid #e0e6ed; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff;">
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Venue</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Time</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Hours</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="venueBookingsTableBody">
                            <?php foreach (array_slice($venue_bookings, 0, 10) as $booking): ?>
                                <tr data-booking-id="<?= $booking['id'] ?>" data-status="<?= $booking['status'] ?>" style="border-bottom: 1px solid #e0e6ed;">
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['user_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($booking['user_email']) ?></small>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['venue_name']) ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['event_name']) ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="color: #1a202c; font-weight: 600; line-height: 1.2;">
                                            <?= date('Y-m-', strtotime($booking['event_date'])) ?><br>
                                            <span style="font-size: 14px; font-weight: 700;"><?= date('d', strtotime($booking['event_date'])) ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%); color: white; padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(74, 85, 104, 0.3);">
                                            <i class="fas fa-clock" style="margin-right: 4px; font-size: 10px;"></i>
                                            <?= substr($booking['start_time'],0,5) ?> - <?= substr($booking['end_time'],0,5) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);">
                                            <?= htmlspecialchars($booking['total_hours']) ?> hour<?= $booking['total_hours'] != 1 ? 's' : '' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 700; font-size: 14px;">K<?= number_format($booking['total_amount'], 2) ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?php
                                        $status_colors = [
                                            'pending' => 'background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white;',
                                            'approved' => 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;',
                                            'declined' => 'background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white;',
                                            'cancelled' => 'background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%); color: white;'
                                        ];
                                        $status_color = $status_colors[$booking['status']] ?? $status_colors['pending'];
                                        ?>
                                        <span style="<?= $status_color ?> padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(0,0,0,0.2); text-transform: uppercase;">
                                            <?= strtoupper($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="color: #1a202c; font-weight: 600; line-height: 1.2; font-size: 13px;">
                                            <?= date('d M Y', strtotime($booking['created_at'])) ?><br>
                                            <span style="font-size: 12px; color: #2d3748;"><?= date('H:i', strtotime($booking['created_at'])) ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewBooking(<?= $booking['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                            </button>
                                            <?php if (in_array($booking['status'], ['pending', 'in_progress'])): ?>
                                                <button onclick="updateBookingStatus(<?= $booking['id'] ?>, '<?= $booking['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                    <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="hideBooking(<?= $booking['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($venue_bookings) > 10): ?>
                    <p style="margin-top: 15px; text-align: center;">
                        <a href="manage_venue.php" class="btn btn-primary">View All Bookings</a>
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
        <h2>Update Booking Status</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="booking_id" id="booking_id">
            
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
                <textarea name="admin_notes" id="admin_notes" rows="4" placeholder="Add any notes about this booking..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical;"></textarea>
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
    let venueBookingsData = <?= json_encode($venue_bookings) ?>;

    function filterBookings(status) {
        console.log('=== Filtering venue bookings by status:', status);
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
            activeBtn.style.background = '#667eea';
            activeBtn.style.color = 'white';
        }
        
        // Filter table rows - only show/hide existing rows, don't replace innerHTML
        const tbody = document.getElementById('venueBookingsTableBody');
        const tableRows = tbody.querySelectorAll('tr[data-booking-id]'); // Only get actual data rows, not message rows
        let visibleCount = 0;
        
        // Remove any existing "no results" message rows
        const messageRows = tbody.querySelectorAll('tr:not([data-booking-id])');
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
                'No venue bookings found.' : 
                `No ${status} bookings found.`;
            const messageRow = document.createElement('tr');
            messageRow.innerHTML = `<td colspan="10" style="text-align: center; padding: 40px; color: #666; font-style: italic;">${message}</td>`;
            tbody.appendChild(messageRow);
        }
        
        console.log('✓ Filter applied successfully, visible rows:', visibleCount);
    }

    function updateBookingStatus(bookingId, currentStatus) {
        document.getElementById('booking_id').value = bookingId;
        document.getElementById('new_status').value = currentStatus;
        document.getElementById('statusModal').style.display = 'block';
    }

    function viewBooking(bookingId) {
        // Show the modal with loading state
        showRequestDetailsModal();
        
        // Load booking details via AJAX
        fetch('get_venue_booking_details.php?id=' + bookingId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    populateRequestDetails(data.data, 'venue');
                } else {
                    populateRequestDetails(null, 'venue');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                populateRequestDetails(null, 'venue');
            });
    }

    function closeModal() {
        document.getElementById('statusModal').style.display = 'none';
    }

    // Remove the old closeViewModal function as it's now handled by the modal component

    function hideBooking(bookingId) {
        if (confirm('Are you sure you want to hide this booking? It will be removed from the dashboard but remain in the database.')) {
            // Find the table row for this booking
            const row = document.querySelector(`tr[data-booking-id="${bookingId}"]`) || 
                       document.querySelector(`button[onclick*="${bookingId}"]`).closest('tr');
            
            // Add visual feedback - fade out the row
            if (row) {
                row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                row.style.opacity = '0.5';
                row.style.transform = 'scale(0.95)';
            }
            
            fetch('hide_venue_booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=' + encodeURIComponent('hide') + '&booking_id=' + encodeURIComponent(bookingId)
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
                            showNotification('Booking hidden successfully! You can restore it from Manage Bookings.', 'success');
                        }, 500);
                    } else {
                        showNotification('Booking hidden successfully!', 'success');
                    }
                } else {
                    // Restore row appearance on error
                    if (row) {
                        row.style.opacity = '1';
                        row.style.transform = 'scale(1)';
                    }
                    showNotification('Error hiding booking: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Restore row appearance on error
                if (row) {
                    row.style.opacity = '1';
                    row.style.transform = 'scale(1)';
                }
                showNotification('Error hiding booking. Please try again.', 'error');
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

    // Close status modal when clicking outside
    window.onclick = function(event) {
        const statusModal = document.getElementById('statusModal');
        if (event.target == statusModal) {
            statusModal.style.display = 'none';
        }
    }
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
        box-shadow: 0 4px 12px rgba(102,126,234,0.3) !important;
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
