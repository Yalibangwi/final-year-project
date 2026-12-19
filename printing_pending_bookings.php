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

// Get pending printing requests
$stmt = $pdo->prepare("
    SELECT pr.*, u.full_name as user_name, u.email as user_email 
    FROM printing_requests pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.status = 'pending'
    ORDER BY pr.created_at DESC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Handle status updates
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
            $request_id = (int)$_POST['request_id'];
            $new_status = $_POST['new_status'];
            $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');
            
            $stmt = $pdo->prepare("
                UPDATE printing_requests 
                SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$new_status, $admin_notes, $request_id])) {
                // Get the request details to create notification
                $stmt = $pdo->prepare("SELECT pr.*, u.full_name as user_name FROM printing_requests pr JOIN users u ON pr.user_id = u.id WHERE pr.id = ?");
                $stmt->execute([$request_id]);
                $request = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($request) {
                    // Create notification for the user
                    $notification_title = "Printing Request Update";
                    $notification_message = "Your printing request for \"{$request['document_name']}\" has been {$new_status}";
                    
                    // Create notification using direct database insert
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, type, title, message, read_status) 
                        VALUES (?, ?, ?, ?, 'unread')
                    ");
                    $stmt->execute([
                        $request['user_id'],
                        'printing',
                        $notification_title,
                        $notification_message
                    ]);
                }
                
                $message = "Request status updated successfully!";
                $message_type = 'success';
                
                // Refresh the page to show updated data
                header("Location: printing_pending_bookings.php");
                exit();
            } else {
                $message = "Error updating request status.";
                $message_type = 'error';
            }
        }

// Include the header
require_once 'header_printing_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Pending Printing Requests</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review and manage pending printing requests from students and staff</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-clock" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Pending Requests</h3>
                <p style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;"><?= count($pending_requests) ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Awaiting Approval</div>
            </div>
        </div>

        <!-- Pending Requests Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Pending Requests</h2>
            </div>

            <?php if (empty($pending_requests)): ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-check-circle" style="font-size: 3em; color: #28a745; margin-bottom: 15px;"></i>
                    <h3 style="margin: 0 0 10px 0; color: #333;">No Pending Requests</h3>
                    <p style="margin: 0; font-size: 1.1em;">All printing requests have been processed.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">User</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Document</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Details</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Copies</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Submitted</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $index => $request): ?>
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
                                        <div style="font-size: 13px; color: #28a745; font-weight: 600;"><?= formatCurrency($request['total_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 12px; color: #6c757d;"><?= date('M j, Y', strtotime($request['created_at'])) ?></div>
                                        <div style="font-size: 11px; color: #999;"><?= date('g:i A', strtotime($request['created_at'])) ?></div>
                                    </td>
                                    <td style="padding: 14px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; gap: 8px; justify-content: center;">
                                            <button onclick="approveRequest(<?= $request['id'] ?>)" style="background: #28a745; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 500;">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button onclick="declineRequest(<?= $request['id'] ?>)" style="background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 500;">
                                                <i class="fas fa-times"></i> Decline
                                            </button>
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

<!-- Status Update Modal -->
<div id="statusModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 15px; min-width: 400px; max-width: 500px;">
        <h3 style="margin: 0 0 20px 0; color: #333;">Update Request Status</h3>
        <form id="statusForm" method="POST">
            <input type="hidden" id="requestId" name="request_id">
            <input type="hidden" id="newStatus" name="new_status">
            
            <div style="margin-bottom: 20px;">
                <label for="adminNotes" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Admin Notes (Optional)</label>
                <textarea id="adminNotes" name="admin_notes" rows="4" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Add any notes about this decision..."></textarea>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end;">
                <button type="button" onclick="closeModal()" style="background: #6c757d; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500;">
                    Cancel
                </button>
                <button type="submit" style="background: #007bff; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500;">
                    Update Status
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function approveRequest(requestId) {
    document.getElementById('requestId').value = requestId;
    document.getElementById('newStatus').value = 'approved';
    document.getElementById('statusModal').style.display = 'block';
}

function declineRequest(requestId) {
    document.getElementById('requestId').value = requestId;
    document.getElementById('newStatus').value = 'declined';
    document.getElementById('statusModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('statusModal').style.display = 'none';
    document.getElementById('adminNotes').value = '';
}

// Close modal when clicking outside
document.getElementById('statusModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>

<?php require_once 'footer.php'; ?>