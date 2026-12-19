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

// Get scheduled catering requests
$stmt = $pdo->prepare("
    SELECT cr.*, u.full_name as user_name, u.email as user_email
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE cr.status IN ('approved', 'in_progress', 'completed')
    ORDER BY cr.event_date ASC, cr.start_time ASC
");
$stmt->execute();
$scheduled_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        header("Location: catering_schedule.php");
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
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Catering Order Schedule</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">View and manage the catering order schedule</p>
        </div>



        <!-- Message Display -->
        <?php if (isset($message)): ?>
            <div style="background: <?= $message_type === 'success' ? '#d4edda' : '#f8d7da' ?>; color: <?= $message_type === 'success' ? '#155724' : '#721c24' ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid <?= $message_type === 'success' ? '#c3e6cb' : '#f5c6cb' ?>;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- all Requests Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <i class="fas fa-calendar-alt" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Scheduled Orders (<?= count($scheduled_orders) ?>)</h2>
            </div>

            <?php if (empty($scheduled_orders)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-utensils" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No scheduled catering orders at the moment.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">All requests have been processed.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="requests-table" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: #ffffff;">
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date/Time</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Guests</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Menu Type</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scheduled_orders as $request): ?>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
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
                                        <small style="color: #2d3748; font-weight: 600;"><?= $request['start_time'] ?> - <?= $request['end_time'] ?></small>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-users" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= (int)$request['number_of_guests'] ?> guests
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="color: #495057; font-size: 12px; line-height: 1.4; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-line; text-align: left; padding: 8px; background: white; border: 1px solid #e9ecef; border-radius: 4px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-height: 100px; overflow-y: auto;">
                                            <?php 
                                            $menu_display = '';
                                            if (!empty($request['menu_selection'])) {
                                                $menu_display .= $request['menu_selection'];
                                            }
                                            if (!empty($request['additional_preferences'])) {
                                                if (!empty($menu_display)) $menu_display .= "\n\n";
                                                $menu_display .= "Additional Preferences:\n" . $request['additional_preferences'];
                                            }
                                            echo htmlspecialchars($menu_display);
                                            ?>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600; font-size: 1.1em;">K<?= number_format($request['total_amount'], 2) ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; gap: 5px;">
                                            <button onclick="viewRequest(<?= $request['id'] ?>)" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button onclick="updateStatus(<?= $request['id'] ?>)" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-edit"></i> Update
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

<!-- View Request Modal -->
<div id="viewModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 10px;">
        <span class="close" onclick="closeViewModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <div id="requestDetails"></div>
    </div>
</div>

<script>
    function updateStatus(requestId) {
        document.getElementById('request_id').value = requestId;
        document.getElementById('statusModal').style.display = 'block';
    }

    function viewRequest(requestId) {
        fetch('get_catering_request.php?id=' + requestId)
            .then(response => response.json())
            .then(data => {
                document.getElementById('requestDetails').innerHTML = `
                    <h2>Request Details</h2>
                    <p><strong>User:</strong> ${data.user_name} (${data.user_email})</p>
                    <p><strong>Event:</strong> ${data.event_name}</p>
                    <p><strong>Date:</strong> ${data.event_date}</p>
                    <p><strong>Time:</strong> ${data.start_time} - ${data.end_time}</p>
                    <p><strong>Guests:</strong> ${data.number_of_guests}</p>
                    <p><strong>Menu Type:</strong> ${data.menu_type}</p>
                    <p><strong>Special Requirements:</strong> ${data.special_requirements || 'None'}</p>
                    <p><strong>Amount:</strong> K${Number(data.total_amount).toFixed(2)}</p>
                    <p><strong>Status:</strong> ${data.status}</p>
                    <p><strong>Submitted:</strong> ${data.created_at}</p>
                    <p><strong>Admin Notes:</strong> ${data.admin_notes || 'None'}</p>
                    <h3>Payment Screenshot</h3>
                    <img class="file-preview" src="uploads/payment_screenshots/${data.payment_screenshot}" alt="Payment Screenshot" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 5px; margin: 10px 0;"/>
                `;
                document.getElementById('viewModal').style.display = 'block';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading request details');
            });
    }

    function closeModal() {
        document.getElementById('statusModal').style.display = 'none';
    }
    
    function closeViewModal() {
        document.getElementById('viewModal').style.display = 'none';
    }
    
    window.onclick = function(e) {
        const s = document.getElementById('statusModal');
        const v = document.getElementById('viewModal');
        if (e.target === s) s.style.display = 'none';
        if (e.target === v) v.style.display = 'none';
    }
</script>

<?php
// Include the footer
require_once 'footer.php';
?>


