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

// Get declined printing requests
$stmt = $pdo->prepare("
    SELECT pr.*, u.full_name as user_name, u.email as user_email 
    FROM printing_requests pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.status = 'declined'
    ORDER BY pr.updated_at DESC
");
$stmt->execute();
$declined_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include the header
require_once 'header_printing_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Declined Printing Requests</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review declined printing requests and their reasons</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-times-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Declined Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #dc3545; margin: 0;"><?= count($declined_requests) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Not Approved</div>
            </div>
        </div>

        <!-- Declined Requests Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Declined Requests</h2>
            </div>

            <?php if (empty($declined_requests)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-check-circle" style="font-size: 3em; color: #28a745; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Declined Requests</h3>
                    <p style="margin: 0; font-size: 1.1em;">All printing requests have been approved or are pending.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Document</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Details</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Copies</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Declined On</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($declined_requests as $index => $request): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; flex-direction: column;">
                                            <div style="font-weight: 700; color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($request['user_name']) ?></div>
                                            <div style="font-size: 12px; color: #6c757d;"><?= htmlspecialchars($request['user_email']) ?></div>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($request['document_name']) ?></div>
                                        <a href="uploads/documents/<?= htmlspecialchars($request['document_file']) ?>" target="_blank" style="color: #007bff; font-size: 12px; text-decoration: none;">
                                            <i class="fas fa-download"></i> View Document
                                        </a>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d; max-width: 200px;"><?= htmlspecialchars($request['description']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                            <?= htmlspecialchars($request['copies']) ?> copies
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 13px; color: #dc3545; font-weight: 600;"><?= formatCurrency($request['total_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d;"><?= date('M j, Y', strtotime($request['updated_at'])) ?></div>
                                        <div style="font-size: 11px; color: #999;"><?= date('g:i A', strtotime($request['updated_at'])) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #dc3545; max-width: 200px; font-weight: 500;">
                                            <?= !empty($request['admin_notes']) ? htmlspecialchars($request['admin_notes']) : '<em style="color: #999;">No reason provided</em>' ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
