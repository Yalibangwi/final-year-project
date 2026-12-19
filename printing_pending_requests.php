<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printing_admin') && !hasRole('printingadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

$message = '';
$message_type = '';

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
        header("Location: printing_pending_requests.php");
        exit();
    } else {
        $message = "Error updating request status.";
        $message_type = 'error';
    }
}

// Get pending printing requests (only visible ones if column exists)
$where_clause = "WHERE pr.status = 'pending'";
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() > 0) {
        $where_clause = "WHERE pr.status = 'pending' AND (pr.is_hidden = 0 OR pr.is_hidden IS NULL)";
    }
} catch (Exception $e) {
    // Column doesn't exist, skip visibility filtering
}

$stmt = $pdo->prepare("
    SELECT pr.*, u.full_name as user_name, u.email as user_email
    FROM printing_requests pr
    JOIN users u ON pr.user_id = u.id
    $where_clause
    ORDER BY pr.created_at DESC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include the header
require_once 'header_printing_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Pending Printing Requests</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review and manage pending printing requests</p>
        </div>

        <!-- Message Display -->
        <?php if (isset($message) && !empty(trim($message))): ?>
            <div style="background: <?= $message_type === 'success' ? '#d4edda' : '#f8d7da' ?>; color: <?= $message_type === 'success' ? '#155724' : '#721c24' ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid <?= $message_type === 'success' ? '#c3e6cb' : '#f5c6cb' ?>; max-width: 1200px; margin-left: auto; margin-right: auto;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Pending Requests Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);">
                    <i class="fas fa-print" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Pending Requests (<?= count($pending_requests) ?>)</h2>
            </div>

            <?php if (empty($pending_requests)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-print" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No pending printing requests at the moment.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">All requests have been processed.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white;">
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Document</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Description</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Copies</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $index => $request): ?>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['document_name']) ?></strong>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['user_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($request['user_email']) ?></small>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="font-size: 12px; color: #2d3748; line-height: 1.3; font-weight: 600;"><?= htmlspecialchars($request['description']) ?></div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-copy" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= (int)$request['copies'] ?> copy<?= $request['copies'] != 1 ? 'ies' : '' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="font-weight: 700; color: #28a745; font-size: 13px;">K<?= number_format($request['total_amount'], 2) ?></div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= date('M j, Y', strtotime($request['created_at'])) ?></div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewRequest(<?= (int)$request['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                            </button>
                                            <button onclick="updateRequestStatus(<?= (int)$request['id'] ?>, 'pending')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                            <button onclick="hideRequest(<?= (int)$request['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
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
<div id="statusModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Update Request Status</h2>
        <form method="POST">
            <input type="hidden" name="request_id" id="request_id">
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">New Status</label>
                <select name="new_status" id="new_status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="completed">Completed</option>
                    <option value="declined">Declined</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Add any notes about this request..."></textarea>
            </div>
            <div style="display: flex; gap: 15px;">
                <button class="btn btn-primary" type="submit" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Update
                </button> 
                <button class="btn btn-secondary" type="button" onclick="closeModal()" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Include the enhanced request details modal -->
<?php require_once 'includes/request_details_modal.php'; ?>

<script>
function updateRequestStatus(requestId, currentStatus) {
    document.getElementById('request_id').value = requestId;
    document.getElementById('new_status').value = 'completed';
    document.getElementById('statusModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function viewRequest(requestId) {
    // Show the modal with loading state
    showRequestDetailsModal();
    
    // Load request details via AJAX
    fetch('get_printing_request_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateRequestDetails(data.data, 'printing');
            } else {
                populateRequestDetails(null, 'printing');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            populateRequestDetails(null, 'printing');
        });
}

function hideRequest(requestId) {
    if (confirm('Are you sure you want to hide this printing request? It will be removed from the dashboard but remain in the database.')) {
        // Find the table row for this request
        const row = document.querySelector(`tr[data-request-id="${requestId}"]`) || 
                   document.querySelector(`button[onclick*="${requestId}"]`).closest('tr');
        
        // Add visual feedback - fade out the row
        if (row) {
            row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            row.style.opacity = '0.5';
            row.style.transform = 'scale(0.95)';
        }
        
        fetch('hide_printing_request.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('hide') + '&request_id=' + encodeURIComponent(requestId)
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
                        showNotification('Printing request hidden successfully! You can restore it from Manage Printing.', 'success');
                    }, 500);
                } else {
                    showNotification('Printing request hidden successfully!', 'success');
                }
            } else {
                // Restore row appearance on error
                if (row) {
                    row.style.opacity = '1';
                    row.style.transform = 'scale(1)';
                }
                showNotification('Error hiding request: ' + data.message, 'error');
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

// Close modal when clicking outside
window.onclick = function(e) {
    if (e.target === document.getElementById('statusModal')) {
        document.getElementById('statusModal').style.display = 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>
