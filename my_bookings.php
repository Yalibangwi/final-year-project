<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Only students and staff can access
if (!isLoggedIn() || !(hasRole('student') || hasRole('staff'))) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Fetch user's venue bookings
$stmt = $pdo->prepare("SELECT vb.*, v.name AS venue_name FROM venue_bookings vb JOIN venues v ON vb.venue_id = v.id WHERE vb.user_id = ? ORDER BY vb.created_at DESC");
$stmt->execute([$user_id]);
$venue_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's printing requests
$stmt = $pdo->prepare("SELECT * FROM printing_requests WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$printing_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For staff, also fetch catering requests
$catering_requests = [];
if (hasRole('staff')) {
    $stmt = $pdo->prepare("SELECT * FROM catering_requests WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $catering_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Include appropriate header based on user role
if (hasRole('student')) {
    require_once 'header_student_dashboard.php';
} elseif (hasRole('staff')) {
    require_once 'header_staff_dashboard.php';
}
?>

<!-- Main Content -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">My Bookings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">View and manage all your bookings and requests</p>
        </div>

        <!-- Venue Bookings Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Venue Bookings</h2>
            </div>

            <?php if (empty($venue_bookings)): ?>
                <div style="color: #666; padding: 20px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-calendar-times" style="font-size: 2em; color: #ccc; margin-bottom: 10px;"></i>
                    <p style="margin: 0;">You have no venue bookings yet.</p>
                    <a href="book_venue.php" style="color: #007bff; text-decoration: none; margin-top: 10px; display: inline-block;">Book your first venue</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Venue</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Event</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Date</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Time</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Hours</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Status</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($venue_bookings as $index => $b): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; align-items: center;">
                                            <div style="width: 6px; height: 6px; background: #28a745; border-radius: 50%; margin-right: 10px;"></div>
                                            <span style="color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($b['venue_name']) ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($b['event_name']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d;"><?= formatDate($b['event_date']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;">
                                            <i class="fas fa-clock" style="margin-right: 4px; font-size: 11px;"></i>
                                            <?= htmlspecialchars(substr($b['start_time'],0,5)) ?> - <?= htmlspecialchars(substr($b['end_time'],0,5)) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);">
                                            <i class="fas fa-hourglass-half" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= htmlspecialchars($b['total_hours']) ?> hour<?= $b['total_hours'] != 1 ? 's' : '' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #28a745; font-size: 13px;"><?= formatCurrency($b['total_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <?= getStatusBadge($b['status']) ?>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDateTime($b['created_at']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Printing Requests Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Printing Requests</h2>
            </div>
            
            <?php if (empty($printing_requests)): ?>
                <div style="color: #666; padding: 20px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-print" style="font-size: 2em; color: #ccc; margin-bottom: 10px;"></i>
                    <p style="margin: 0;">You have no printing requests yet.</p>
                    <a href="print_document.php" style="color: #007bff; text-decoration: none; margin-top: 10px; display: inline-block;">Submit your first request</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Document</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Description</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Copies</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Status</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($printing_requests as $index => $r): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #1a202c; font-size: 13px; text-shadow: 0 1px 1px rgba(0,0,0,0.1);">
                                            <i class="fas fa-file-alt" style="margin-right: 6px; color: #28a745;"></i>
                                            <?= htmlspecialchars($r['document_name']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #2d3748; line-height: 1.3; font-weight: 600;"><?= htmlspecialchars($r['description']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-copy" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= (int)$r['copies'] ?> copy<?= (int)$r['copies'] != 1 ? 'ies' : '' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #28a745; font-size: 13px;"><?= formatCurrency($r['total_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <?= getStatusBadge($r['status']) ?>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDateTime($r['created_at']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if (hasRole('staff')): ?>
        <!-- Catering Requests Section (Staff only) -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Catering Requests</h2>
            </div>
            
            <?php if (empty($catering_requests)): ?>
                <div style="color: #666; padding: 20px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-utensils" style="font-size: 2em; color: #ccc; margin-bottom: 10px;"></i>
                    <p style="margin: 0;">You have no catering requests yet.</p>
                    <a href="request_catering.php" style="color: #007bff; text-decoration: none; margin-top: 10px; display: inline-block;">Submit your first request</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Event</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Date</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Time</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">People</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Additional Preferences</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Selected Menu</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Status</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($catering_requests as $index => $c): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px;">
                                            <i class="fas fa-calendar-alt" style="margin-right: 6px; color: #e67e22;"></i>
                                            <?= htmlspecialchars($c['event_name']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d;"><?= htmlspecialchars($c['event_date']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #e67e22; font-weight: 600; background: rgba(230, 126, 34, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;">
                                            <i class="fas fa-clock" style="margin-right: 4px; font-size: 11px;"></i>
                                            <?= htmlspecialchars($c['start_time']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-users" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= (int)$c['number_of_guests'] ?> people
                                        </span>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d; line-height: 1.3;">
                                            <?= !empty($c['additional_preferences']) ? htmlspecialchars($c['additional_preferences']) : '<em style="color: #adb5bd;">No preferences</em>' ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #2d3748; font-weight: 600;">
                                            <?php if (!empty($c['menu_selection'])): ?>
                                                <?= htmlspecialchars($c['menu_selection']) ?>
                                            <?php else: ?>
                                                <em style="color: #adb5bd;">No menu selected</em>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #e67e22; font-size: 13px;"><?= formatCurrency($c['total_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <?= getStatusBadge($c['status']) ?>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d;"><?= formatDateTime($c['created_at']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Back to Dashboard Button -->
        <div style="text-align: center; margin-top: 30px; padding: 20px;">
            <a href="<?= $user_role ?>_dashboard.php" style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                <i class="fas fa-arrow-left" style="margin-right: 8px;"></i>
                Back to Dashboard
            </a>
        </div>
    </div>
</div>


<?php
// Include the footer
require_once 'footer.php';
?>


