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

// Get pending catering requests (only visible ones)
$stmt = $pdo->prepare("
    SELECT cr.*, u.full_name as user_name, u.email as user_email
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE cr.status = 'pending' AND (cr.is_hidden = 0 OR cr.is_hidden IS NULL)
    ORDER BY cr.created_at DESC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark all pending requests as seen when admin visits this page
if (!empty($pending_requests)) {
    if (!isset($_SESSION['seen_catering_requests'])) {
        $_SESSION['seen_catering_requests'] = [];
    }
    
    foreach ($pending_requests as $request) {
        if (!in_array($request['id'], $_SESSION['seen_catering_requests'])) {
            $_SESSION['seen_catering_requests'][] = $request['id'];
        }
    }
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE catering_requests
        SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");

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

        // Refresh the page to show updated data
        header("Location: pending_catering.php");
        exit();
    } else {
        $message = "Error updating request status.";
        $message_type = 'error';
    }
}

// Include the header
require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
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
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Pending Catering Orders</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review and manage pending catering order requests</p>
        </div>



        <!-- Message Display -->
        <?php if (isset($message)): ?>
            <div style="background: <?= $message_type === 'success' ? '#d4edda' : '#f8d7da' ?>; color: <?= $message_type === 'success' ? '#155724' : '#721c24' ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid <?= $message_type === 'success' ? '#c3e6cb' : '#f5c6cb' ?>;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Pending Requests Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);">
                    <i class="fas fa-clock" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Pending Requests (<?= count($pending_requests) ?>)</h2>
            </div>

            <?php if (empty($pending_requests)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-utensils" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No pending catering requests at the moment.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">All requests have been processed.</p>
                </div>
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
                        <tbody>
                            <?php foreach ($pending_requests as $request): ?>
                                <tr style="border-bottom: 1px solid #e0e6ed;">
                                    <td style="padding: 15px;"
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
                                        <span style="color: #1a202c; font-weight: 600; font-size: 1.1em;">K<?= number_format($request['total_amount'], 2) ?></span>
                                    </td>
                                    <td style="padding: 15px;"><?= getStatusBadge($request['status']) ?></td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewRequest(<?= $request['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                            </button>
                                            <button onclick="updateStatus(<?= $request['id'] ?>)" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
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
            <input type="hidden" name="request_id" id="request_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="new_status" style="display: block; margin-bottom: 5px; font-weight: 600;">New Status</label>
                <select name="new_status" id="new_status" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                    <option value="approved">Approved</option>
                    <option value="declined">Declined</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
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

<?php require_once 'includes/request_details_modal.php'; ?>

<script>
    function updateStatus(requestId) {
        document.getElementById('request_id').value = requestId;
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
    
    window.onclick = function(e) {
        const s = document.getElementById('statusModal');
        if (e.target === s) s.style.display = 'none';
    }
</script>

<?php
// Include the footer
require_once 'footer.php';
?>


