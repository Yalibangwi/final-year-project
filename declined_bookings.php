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

// Get declined venue bookings (only visible ones)
$stmt = $pdo->prepare("
    SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name
    FROM venue_bookings vb
    JOIN users u ON vb.user_id = u.id
    JOIN venues v ON vb.venue_id = v.id
    WHERE vb.status = 'declined' AND (vb.is_hidden = 0 OR vb.is_hidden IS NULL)
    ORDER BY vb.updated_at DESC
");
$stmt->execute();
$declined_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include the header
require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Declined Venue Bookings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review declined venue booking requests and reasons</p>
        </div>

        <!-- Declined Bookings Table -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);">
                    <i class="fas fa-times-circle" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Declined Requests (<?= count($declined_bookings) ?>)</h2>
            </div>

            <?php if (empty($declined_bookings)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-calendar-times" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No declined venue booking requests at the moment.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">No declined requests found.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white;">
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Venue</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date & Time</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Duration</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Purpose</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Admin Notes</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Declined Date</th>
                                <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($declined_bookings as $index => $booking): ?>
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
                                        <span style="color: #1a202c; font-weight: 600; font-style: italic;"><?= htmlspecialchars($booking['admin_notes'] ?? 'No notes provided') ?></span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span style="color: #1a202c; font-weight: 600;"><?= date('M j, Y', strtotime($booking['updated_at'])) ?></span><br>
                                        <small style="color: #2d3748; font-weight: 600;"><?= date('g:i A', strtotime($booking['updated_at'])) ?></small>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <button onclick="viewBooking(<?= (int)$booking['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> View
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

<!-- Include the enhanced request details modal -->
<?php require_once 'includes/request_details_modal.php'; ?>

<script>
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
</script>

<?php require_once 'footer.php'; ?>


