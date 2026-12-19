<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has super admin role
if (!isLoggedIn() || !hasRole('superadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Get all system statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_venue_bookings FROM venue_bookings");
$stmt->execute();
$total_venue_bookings = $stmt->fetch()['total_venue_bookings'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_printing_requests FROM printing_requests");
$stmt->execute();
$total_printing_requests = $stmt->fetch()['total_printing_requests'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_catering_requests FROM catering_requests");
$stmt->execute();
$total_catering_requests = $stmt->fetch()['total_catering_requests'];

// Get recent activities
$stmt = $pdo->prepare("
    SELECT 'venue_booking' as type, vb.event_name as title, vb.created_at, u.full_name as user_name
    FROM venue_bookings vb 
    JOIN users u ON vb.user_id = u.id 
    ORDER BY vb.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT 'printing_request' as type, pr.document_name as title, pr.created_at, u.full_name as user_name
    FROM printing_requests pr 
    JOIN users u ON pr.user_id = u.id 
    ORDER BY pr.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_activities = array_merge($recent_activities, $stmt->fetchAll(PDO::FETCH_ASSOC));

$stmt = $pdo->prepare("
    SELECT 'catering_request' as type, cr.event_name as title, cr.created_at, u.full_name as user_name
    FROM catering_requests cr 
    JOIN users u ON cr.user_id = u.id 
    ORDER BY cr.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_activities = array_merge($recent_activities, $stmt->fetchAll(PDO::FETCH_ASSOC));

// Sort by creation date
usort($recent_activities, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

$recent_activities = array_slice($recent_activities, 0, 10);

// Get pending counts
$stmt = $pdo->prepare("SELECT COUNT(*) as pending_venue FROM venue_bookings WHERE status = 'pending'");
$stmt->execute();
$pending_venue = $stmt->fetch()['pending_venue'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending_printing FROM printing_requests WHERE status = 'pending'");
$stmt->execute();
$pending_printing = $stmt->fetch()['pending_printing'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending_catering FROM catering_requests WHERE status = 'pending'");
$stmt->execute();
$pending_catering = $stmt->fetch()['pending_catering'];

// Include the header
require_once 'header_super_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Welcome, <?= htmlspecialchars($full_name) ?>!</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Super Admin Dashboard - Manage all system operations and user activities</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-users" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Users</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #007bff; margin: 0;"><?= $total_users ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">System Users</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-building" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Venue Bookings</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= $total_venue_bookings ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Total Bookings</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-print" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Printing Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #17a2b8; margin: 0;"><?= $total_printing_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Print Jobs</div>
            </div>
            
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-utensils" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Catering Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #e67e22; margin: 0;"><?= $total_catering_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Food Services</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <a href="admin_dashboard.php" style="display: flex; align-items: center; padding: 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); hover:transform: translateY(-2px);">
                    <div style="background: rgba(255,255,255,0.2); width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
                        <i class="fas fa-users" style="font-size: 1.4em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">User Management</div>
                        <div style="font-size: 0.95em; opacity: 0.9;">Manage all system users and roles</div>
                    </div>
                </a>
                
                <a href="venue_admin_dashboard.php" style="display: flex; align-items: center; padding: 25px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3); hover:transform: translateY(-2px);">
                    <div style="background: rgba(255,255,255,0.2); width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
                        <i class="fas fa-building" style="font-size: 1.4em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">Venue Management</div>
                        <div style="font-size: 0.95em; opacity: 0.9;">Manage venue bookings and approvals</div>
                    </div>
                </a>
                
                <a href="printing_admin_dashboard.php" style="display: flex; align-items: center; padding: 25px; background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; text-decoration: none; border-radius: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3); hover:transform: translateY(-2px);">
                    <div style="background: rgba(255,255,255,0.2); width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
                        <i class="fas fa-print" style="font-size: 1.4em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">Printing Management</div>
                        <div style="font-size: 0.95em; opacity: 0.9;">Manage print requests and processing</div>
                    </div>
                </a>
                
                <a href="catering_admin_dashboard.php" style="display: flex; align-items: center; padding: 25px; background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; text-decoration: none; border-radius: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3); hover:transform: translateY(-2px);">
                    <div style="background: rgba(255,255,255,0.2); width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
                        <i class="fas fa-utensils" style="font-size: 1.4em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">Catering Management</div>
                        <div style="font-size: 0.95em; opacity: 0.9;">Manage catering requests and services</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Recent System Activities -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Recent System Activities</h2>
            </div>
            <?php if (empty($recent_activities)): ?>
                <div style="color: #666; padding: 20px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-chart-line" style="font-size: 2em; color: #ccc; margin-bottom: 10px;"></i>
                    <p style="margin: 0;">No recent activities found.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Type</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Activity</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_activities as $index => $activity): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <?php 
                                        $type_icons = [
                                            'venue_booking' => '<i class="fas fa-building" style="color: #28a745;"></i>',
                                            'printing_request' => '<i class="fas fa-print" style="color: #17a2b8;"></i>',
                                            'catering_request' => '<i class="fas fa-utensils" style="color: #e67e22;"></i>'
                                        ];
                                        $type_labels = [
                                            'venue_booking' => 'Venue Booking',
                                            'printing_request' => 'Printing Request',
                                            'catering_request' => 'Catering Request'
                                        ];
                                        ?>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <?= $type_icons[$activity['type']] ?>
                                            <span style="font-weight: 600; color: #1a202c; font-size: 13px; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= $type_labels[$activity['type']] ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #007bff; font-size: 13px; text-shadow: 0 1px 1px rgba(0, 123, 255, 0.2);"><?= htmlspecialchars($activity['user_name']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="color: #1a202c; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($activity['title']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDate($activity['created_at']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($recent_activities) > 10): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="admin_dashboard.php" style="display: inline-flex; align-items: center; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                            <i class="fas fa-list" style="margin-right: 8px;"></i>
                            View All Activities
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<?php
// Include the footer
require_once 'footer.php';
?>
