<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has the correct role
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'venueadmin') {
    header('Location: ../signin.php');
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve_booking':
                approveVenueBooking($conn, $_POST['booking_id']);
                break;
            case 'decline_booking':
                declineVenueBooking($conn, $_POST['booking_id']);
                break;
            case 'update_venue_status':
                updateVenueStatus($conn, $_POST['venue_id'], $_POST['status']);
                break;
            case 'add_venue':
                addVenue($conn);
                break;
        }
    }
}

function approveVenueBooking($conn, $bookingId) {
    $stmt = $conn->prepare("UPDATE venue_bookings SET status = 'approved' WHERE id = ?");
    if ($stmt->execute([$bookingId])) {
        $_SESSION['success'] = "Venue booking approved successfully.";
    } else {
        $_SESSION['error'] = "Failed to approve booking.";
    }
}

function declineVenueBooking($conn, $bookingId) {
    $stmt = $conn->prepare("UPDATE venue_bookings SET status = 'declined' WHERE id = ?");
    if ($stmt->execute([$bookingId])) {
        $_SESSION['success'] = "Venue booking declined successfully.";
    } else {
        $_SESSION['error'] = "Failed to decline booking.";
    }
}

function updateVenueStatus($conn, $venueId, $status) {
    $stmt = $conn->prepare("UPDATE venues SET availabilityStatus = ? WHERE id = ?");
    if ($stmt->execute([$status, $venueId])) {
        $_SESSION['success'] = "Venue status updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update venue status.";
    }
}

function addVenue($conn) {
    $name = $_POST['venue_name'];
    $location = $_POST['venue_location'];
    $capacity = $_POST['venue_capacity'];
    $description = $_POST['venue_description'];
    
    $stmt = $conn->prepare("INSERT INTO venues (name, location, capacity, description) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $location, $capacity, $description])) {
        $_SESSION['success'] = "Venue added successfully.";
    } else {
        $_SESSION['error'] = "Failed to add venue.";
    }
}

// Get all venue bookings
$stmt = $conn->prepare("
    SELECT vb.*, v.name as venue_name, v.location as venue_location, u.FullName as user_name, u.Email as user_email 
    FROM venue_bookings vb 
    JOIN venues v ON vb.venueId = v.id 
    JOIN users u ON vb.userId = u.UserID 
    ORDER BY vb.createdAt DESC
");
$stmt->execute();
$venueBookings = $stmt->fetchAll();

// Get all venues
$stmt = $conn->prepare("SELECT * FROM venues ORDER BY name");
$stmt->execute();
$venues = $stmt->fetchAll();

$pageTitle = "Venue Admin Dashboard";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Venue Admin Dashboard</h1>
            <p class="lead">Manage venues and venue bookings</p>
        </div>
    </div>

    <!-- Success/Error Messages -->
    ' . (isset($_SESSION['success']) ? '<div class="alert alert-success">' . $_SESSION['success'] . '</div>' : '') . '
    ' . (isset($_SESSION['error']) ? '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>' : '') . '

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Bookings</h5>
                    <h3 class="card-text">' . count($venueBookings) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Pending</h5>
                    <h3 class="card-text">' . count(array_filter($venueBookings, function($booking) { return $booking['status'] == 'pending'; })) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Approved</h5>
                    <h3 class="card-text">' . count(array_filter($venueBookings, function($booking) { return $booking['status'] == 'approved'; })) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Venues</h5>
                    <h3 class="card-text">' . count($venues) . '</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Venue Button -->
    <div class="row mb-4">
        <div class="col-12">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVenueModal">
                <i class="fas fa-plus"></i> Add New Venue
            </button>
        </div>
    </div>

    <!-- Venue Bookings Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Venue Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Venue</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($venueBookings) > 0 ? 
                                    implode('', array_map(function($booking) {
                                        return '<tr>
                                            <td>#' . $booking['id'] . '</td>
                                            <td>
                                                <strong>' . htmlspecialchars($booking['user_name']) . '</strong><br>
                                                <small>' . htmlspecialchars($booking['user_email']) . '</small>
                                            </td>
                                            <td>
                                                <strong>' . htmlspecialchars($booking['venue_name']) . '</strong><br>
                                                <small>' . htmlspecialchars($booking['venue_location']) . '</small>
                                            </td>
                                            <td>' . htmlspecialchars($booking['date']) . '</td>
                                            <td>' . htmlspecialchars($booking['startTime']) . ' - ' . htmlspecialchars($booking['endTime']) . '</td>
                                            <td>' . htmlspecialchars($booking['purpose']) . '</td>
                                            <td>
                                                <span class="badge bg-' . ($booking['status'] == 'approved' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger')) . '">
                                                    ' . ucfirst($booking['status']) . '
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-' . ($booking['paymentStatus'] == 'paid' ? 'success' : 'warning') . '">
                                                    ' . ucfirst($booking['paymentStatus']) . '
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bookingModal' . $booking['id'] . '">
                                                        View
                                                    </button>
                                                    ' . ($booking['status'] == 'pending' ? '
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="approve_booking">
                                                            <input type="hidden" name="booking_id" value="' . $booking['id'] . '">
                                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                                        </form>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="decline_booking">
                                                            <input type="hidden" name="booking_id" value="' . $booking['id'] . '">
                                                            <button type="submit" class="btn btn-sm btn-danger">Decline</button>
                                                        </form>
                                                    ' : '') . '
                                                </div>
                                            </td>
                                        </tr>';
                                    }, $venueBookings)) : '<tr><td colspan="9" class="text-center">No venue bookings found</td></tr>'
                                ) . '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Venues Management -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Venues Management</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Location</th>
                                    <th>Capacity</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($venues) > 0 ? 
                                    implode('', array_map(function($venue) {
                                        return '<tr>
                                            <td>#' . $venue['id'] . '</td>
                                            <td>' . htmlspecialchars($venue['name']) . '</td>
                                            <td>' . htmlspecialchars($venue['location']) . '</td>
                                            <td>' . htmlspecialchars($venue['capacity']) . '</td>
                                            <td>
                                                <span class="badge bg-' . ($venue['availabilityStatus'] == 'available' ? 'success' : ($venue['availabilityStatus'] == 'maintenance' ? 'warning' : 'danger')) . '">
                                                    ' . ucfirst($venue['availabilityStatus']) . '
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_venue_status">
                                                    <input type="hidden" name="venue_id" value="' . $venue['id'] . '">
                                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                                        <option value="available"' . ($venue['availabilityStatus'] == 'available' ? ' selected' : '') . '>Available</option>
                                                        <option value="maintenance"' . ($venue['availabilityStatus'] == 'maintenance' ? ' selected' : '') . '>Maintenance</option>
                                                        <option value="booked"' . ($venue['availabilityStatus'] == 'booked' ? ' selected' : '') . '>Booked</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                                </form>
                                            </td>
                                        </tr>';
                                    }, $venues)) : '<tr><td colspan="6" class="text-center">No venues found</td></tr>'
                                ) . '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Venue Modal -->
<div class="modal fade" id="addVenueModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Venue</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_venue">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Venue Name</label>
                        <input type="text" name="venue_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="venue_location" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="venue_capacity" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="venue_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Venue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Booking Detail Modals -->
' . implode('', array_map(function($booking) {
    return '
    <div class="modal fade" id="bookingModal' . $booking['id'] . '" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Venue Booking #' . $booking['id'] . '</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Booking Details</h6>
                            <table class="table table-sm">
                                <tr><td><strong>User:</strong></td><td>' . htmlspecialchars($booking['user_name']) . '</td></tr>
                                <tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($booking['user_email']) . '</td></tr>
                                <tr><td><strong>Venue:</strong></td><td>' . htmlspecialchars($booking['venue_name']) . '</td></tr>
                                <tr><td><strong>Location:</strong></td><td>' . htmlspecialchars($booking['venue_location']) . '</td></tr>
                                <tr><td><strong>Date:</strong></td><td>' . htmlspecialchars($booking['date']) . '</td></tr>
                                <tr><td><strong>Time:</strong></td><td>' . htmlspecialchars($booking['startTime']) . ' - ' . htmlspecialchars($booking['endTime']) . '</td></tr>
                                <tr><td><strong>Amount:</strong></td><td>K' . number_format($booking['amount'], 2) . '</td></tr>
                                <tr><td><strong>Created:</strong></td><td>' . htmlspecialchars($booking['createdAt']) . '</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Purpose</h6>
                            <p>' . htmlspecialchars($booking['purpose']) . '</p>
                            
                            <h6>Status</h6>
                            <p>
                                <span class="badge bg-' . ($booking['status'] == 'approved' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger')) . '">
                                    ' . ucfirst($booking['status']) . '
                                </span>
                            </p>
                            
                            <h6>Payment Status</h6>
                            <p>
                                <span class="badge bg-' . ($booking['paymentStatus'] == 'paid' ? 'success' : 'warning') . '">
                                    ' . ucfirst($booking['paymentStatus']) . '
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>';
}, $venueBookings)) . '
';

$additionalJs = '
<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll(".alert").forEach(function(alert) {
        alert.style.display = "none";
    });
}, 5000);
</script>
';

// Clear session messages
unset($_SESSION['success'], $_SESSION['error']);

include '_layout.php';
?> 