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

// Get pending venue bookings (only visible ones)
$stmt = $pdo->prepare("
    SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    JOIN venues v ON vb.venue_id = v.id
    WHERE vb.status = 'pending' AND (vb.is_hidden = 0 OR vb.is_hidden IS NULL)
    ORDER BY vb.created_at DESC
");
$stmt->execute();
$pending_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE venue_bookings
        SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");

    if ($stmt->execute([$new_status, $admin_notes, $booking_id])) {
        // Get the booking details to create notification
        $stmt = $pdo->prepare("SELECT vb.*, u.full_name as user_name, v.name as venue_name FROM venue_bookings vb JOIN users u ON vb.user_id = u.id JOIN venues v ON vb.venue_id = v.id WHERE vb.id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($booking) {
            // Create notification for the user
            $notification_title = "Venue Booking Update";
            $notification_message = "Your venue booking for \"{$booking['venue_name']}\" has been {$new_status}";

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

        // Refresh the page to show updated data
        header("Location: pending_bookings.php");
        exit();
    } else {
        $message = "Error updating booking status.";
        $message_type = 'error';
    }
}

// Include the header
require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Pending Venue Bookings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review and manage pending venue booking requests</p>
        </div>

        <!-- Message Display -->
        <?php if (isset($message)): ?>
            <div style="background: <?= $message_type === 'success' ? '#d4edda' : '#f8d7da' ?>; color: <?= $message_type === 'success' ? '#155724' : '#721c24' ?>; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid <?= $message_type === 'success' ? '#c3e6cb' : '#f5c6cb' ?>;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Pending Bookings Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);">
                    <i class="fas fa-clock" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Pending Requests (<?= count($pending_bookings) ?>)</h2>
            </div>

            <?php if (empty($pending_bookings)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-calendar-check" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No pending venue booking requests at the moment.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">All requests have been processed.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white;">
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Venue</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date & Time</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Duration</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Purpose</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_bookings as $index => $booking): ?>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['venue_name']) ?></strong>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div>
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['user_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($booking['user_email']) ?></small>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600;"><?= date('M j, Y', strtotime($booking['event_date'])) ?></span><br>
                                        <small style="color: #2d3748; font-weight: 600;"><?= date('g:i A', strtotime($booking['start_time'])) ?></small>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                            <i class="fas fa-clock" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= $booking['total_hours'] ?> hours
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);">
                                            <?= htmlspecialchars($booking['reason']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewBooking(<?= (int)$booking['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                            </button>
                                            <button onclick="updateBookingStatus(<?= (int)$booking['id'] ?>, 'pending')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                            <button onclick="hideBooking(<?= (int)$booking['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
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
        <h2 style="margin: 0 0 20px 0; color: #333;">Update Booking Status</h2>
        <form method="POST">
            <input type="hidden" name="booking_id" id="booking_id">
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">New Status</label>
                <select name="new_status" id="new_status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="approved">Approved</option>
                    <option value="declined">Declined</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Add any notes about this booking..."></textarea>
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
function updateBookingStatus(bookingId, currentStatus) {
    document.getElementById('booking_id').value = bookingId;
    document.getElementById('new_status').value = 'approved';
    document.getElementById('statusModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function viewBooking(bookingId) {
    // Show the modal with loading state
    showRequestDetailsModal();
    
    // Load booking details via AJAX
    fetch('get_venue_booking.php?id=' + bookingId)
        .then(response => response.json())
        .then(data => {
            if (data) {
                populateRequestDetails(data, 'venue');
            } else {
                populateRequestDetails(null, 'venue');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            populateRequestDetails(null, 'venue');
        });
}

// closeView function removed - now handled by shared modal component

function hideBooking(id) {
    if (confirm('Are you sure you want to hide this booking? It will be removed from the dashboard but remain in the database.')) {
        fetch('hide_venue_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('hide') + '&booking_id=' + encodeURIComponent(id)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Booking hidden successfully!');
                location.reload(); // Refresh the page to show updated data
            } else {
                alert('Error hiding booking: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error hiding booking. Please try again.');
        });
    }
}

// Close modal when clicking outside
window.onclick = function(e) {
    if (e.target === document.getElementById('statusModal')) {
        document.getElementById('statusModal').style.display = 'none';
    }
    // viewModal click handling now managed by shared modal component
}
</script>

<?php require_once 'footer.php'; ?>