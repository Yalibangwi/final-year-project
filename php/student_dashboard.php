<?php
session_start();
require_once 'db.php';
require_once 'PaymentService.php';

// Check if user is logged in and has the correct role
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'student') {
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
            case 'venue_booking':
                handleVenueBooking($conn, $userId);
                break;
            case 'event_booking':
                handleEventBooking($conn, $userId);
                break;
            case 'printing_request':
                handlePrintingRequest($conn, $userId);
                break;
        }
    }
}

function handleVenueBooking($conn, $userId) {
    $venueId = $_POST['venue_id'];
    $date = $_POST['date'];
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    $purpose = $_POST['purpose'];
    $paymentMethod = $_POST['payment_method'];
    
    // Check for booking conflicts
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM venue_bookings 
        WHERE venueId = ? AND date = ? AND status != 'declined'
        AND ((startTime <= ? AND endTime > ?) OR (startTime < ? AND endTime >= ?) OR (startTime >= ? AND endTime <= ?))
    ");
    $stmt->execute([$venueId, $date, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
    
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Venue is not available for the selected time slot.";
        return;
    }
    
    // Calculate amount (example pricing)
    $amount = 50.00; // Base venue booking fee
    
    // Insert booking
    $stmt = $conn->prepare("
        INSERT INTO venue_bookings (venueId, userId, date, startTime, endTime, purpose, amount)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$venueId, $userId, $date, $startTime, $endTime, $purpose, $amount])) {
        $bookingId = $conn->lastInsertId();
        
        // Process payment
        $paymentService = new PaymentService($conn);
        $reference = 'VB_' . $bookingId . '_' . time();
        
        switch ($paymentMethod) {
            case 'bsp_pay':
                $result = $paymentService->processBSPPay($amount, $reference, 'payment-confirmation.php');
                break;
            case 'kinabank':
                $result = $paymentService->processKinaBank($amount, $reference, 'payment-confirmation.php');
                break;
            case 'cellmoni':
                $phoneNumber = $_POST['phone_number'];
                $result = $paymentService->processCellMoni($amount, $reference, $phoneNumber);
                break;
            case 'mpaisa':
                $phoneNumber = $_POST['phone_number'];
                $result = $paymentService->processMPaisa($amount, $reference, $phoneNumber);
                break;
        }
        
        if ($result->success) {
            $paymentService->savePayment('venue_booking', $amount, $userId, $paymentMethod, $result->transactionId, $bookingId);
            $_SESSION['success'] = "Venue booking submitted successfully. Payment initiated.";
        } else {
            $_SESSION['error'] = "Payment failed: " . $result->message;
        }
    } else {
        $_SESSION['error'] = "Failed to create venue booking.";
    }
}

function handleEventBooking($conn, $userId) {
    $title = $_POST['event_title'];
    $description = $_POST['description'];
    $date = $_POST['date'];
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    $venueId = $_POST['venue_id'];
    
    // Check venue availability
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM venue_bookings 
        WHERE venueId = ? AND date = ? AND status != 'declined'
        AND ((startTime <= ? AND endTime > ?) OR (startTime < ? AND endTime >= ?) OR (startTime >= ? AND endTime <= ?))
    ");
    $stmt->execute([$venueId, $date, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
    
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Venue is not available for the selected time slot.";
        return;
    }
    
    // Insert event
    $stmt = $conn->prepare("
        INSERT INTO events (title, description, date, startTime, endTime, venueId, createdByUserId)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$title, $description, $date, $startTime, $endTime, $venueId, $userId])) {
        $_SESSION['success'] = "Event booking submitted successfully.";
    } else {
        $_SESSION['error'] = "Failed to create event booking.";
    }
}

function handlePrintingRequest($conn, $userId) {
    $type = $_POST['print_type'];
    $quantity = $_POST['quantity'];
    $pickupTime = $_POST['pickup_time'];
    $paymentMethod = $_POST['payment_method'];
    
    // Handle file upload
    $uploadDir = '../uploads/';
    $fileName = time() . '_' . $_FILES['document']['name'];
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['document']['tmp_name'], $filePath)) {
        // Calculate amount
        $amount = ($type == 'color' ? 2.00 : 0.50) * $quantity;
        
        // Insert printing request
        $stmt = $conn->prepare("
            INSERT INTO printing_requests (documentPath, type, quantity, pickupTime, requestedByUserId, amount)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$filePath, $type, $quantity, $pickupTime, $userId, $amount])) {
            $requestId = $conn->lastInsertId();
            
            // Process payment
            $paymentService = new PaymentService($conn);
            $reference = 'PR_' . $requestId . '_' . time();
            
            switch ($paymentMethod) {
                case 'bsp_pay':
                    $result = $paymentService->processBSPPay($amount, $reference, 'payment-confirmation.php');
                    break;
                case 'kinabank':
                    $result = $paymentService->processKinaBank($amount, $reference, 'payment-confirmation.php');
                    break;
                case 'cellmoni':
                    $phoneNumber = $_POST['phone_number'];
                    $result = $paymentService->processCellMoni($amount, $reference, $phoneNumber);
                    break;
                case 'mpaisa':
                    $phoneNumber = $_POST['phone_number'];
                    $result = $paymentService->processMPaisa($amount, $reference, $phoneNumber);
                    break;
            }
            
            if ($result->success) {
                $paymentService->savePayment('printing', $amount, $userId, $paymentMethod, $result->transactionId, $requestId);
                $_SESSION['success'] = "Printing request submitted successfully. Payment initiated.";
            } else {
                $_SESSION['error'] = "Payment failed: " . $result->message;
            }
        } else {
            $_SESSION['error'] = "Failed to create printing request.";
        }
    } else {
        $_SESSION['error'] = "Failed to upload document.";
    }
}

// Get available venues
$stmt = $conn->prepare("SELECT * FROM venues WHERE availabilityStatus = 'available'");
$stmt->execute();
$venues = $stmt->fetchAll();

// Get user's bookings
$stmt = $conn->prepare("
    SELECT vb.*, v.name as venue_name 
    FROM venue_bookings vb 
    JOIN venues v ON vb.venueId = v.id 
    WHERE vb.userId = ? 
    ORDER BY vb.date DESC
");
$stmt->execute([$userId]);
$userBookings = $stmt->fetchAll();

$pageTitle = "Student Dashboard";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Student Dashboard</h1>
            <p class="lead">Welcome to the DWU E-Integrated Services Management System</p>
        </div>
    </div>

    <!-- Success/Error Messages -->
    ' . (isset($_SESSION['success']) ? '<div class="alert alert-success">' . $_SESSION['success'] . '</div>' : '') . '
    ' . (isset($_SESSION['error']) ? '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>' : '') . '

    <div class="row">
        <!-- Venue Booking -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Venue Booking</h5>
                    <p class="card-text">Book study rooms and facilities.</p>
                    <a href="?page=venue-booking" class="btn btn-primary">
                        <i class="fas fa-building me-1"></i>Book Venue
                    </a>
                </div>
            </div>
        </div>

        <!-- Printing Services -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Printing Services</h5>
                    <p class="card-text">Request printing for assignments.</p>
                    <a href="?page=printing-request" class="btn btn-success">
                        <i class="fas fa-print me-1"></i>Print Request
                    </a>
                </div>
            </div>
        </div>

        <!-- Catering Services -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Catering Services</h5>
                    <p class="card-text">Order catering for events.</p>
                    <a href="?page=catering-request" class="btn btn-warning">
                        <i class="fas fa-utensils me-1"></i>Catering Request
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- My Bookings -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">My Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Venue</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($userBookings) > 0 ? 
                                    implode('', array_map(function($booking) {
                                        return '<tr>
                                            <td>' . htmlspecialchars($booking['venue_name']) . '</td>
                                            <td>' . htmlspecialchars($booking['date']) . '</td>
                                            <td>' . htmlspecialchars($booking['startTime']) . ' - ' . htmlspecialchars($booking['endTime']) . '</td>
                                            <td>' . htmlspecialchars($booking['purpose']) . '</td>
                                            <td><span class="badge bg-' . ($booking['status'] == 'approved' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger')) . '">' . ucfirst($booking['status']) . '</span></td>
                                            <td><span class="badge bg-' . ($booking['paymentStatus'] == 'paid' ? 'success' : 'warning') . '">' . ucfirst($booking['paymentStatus']) . '</span></td>
                                        </tr>';
                                    }, $userBookings)) : '<tr><td colspan="6" class="text-center">No bookings found</td></tr>'
                                ) . '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Venue Booking Modal -->
<div class="modal fade" id="venueBookingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Book Venue</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="venue_booking">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Venue</label>
                                <select name="venue_id" class="form-select" required>
                                    <option value="">Select Venue</option>
                                    ' . implode('', array_map(function($venue) {
                                        return '<option value="' . $venue['id'] . '">' . htmlspecialchars($venue['name']) . ' (' . htmlspecialchars($venue['location']) . ')</option>';
                                    }, $venues)) . '
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Start Time</label>
                                        <input type="time" name="start_time" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">End Time</label>
                                        <input type="time" name="end_time" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Purpose</label>
                                <textarea name="purpose" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="bsp_pay">BSP Pay</option>
                                    <option value="kinabank">Kina Bank</option>
                                    <option value="cellmoni">CellMoni</option>
                                    <option value="mpaisa">M-PAiSA</option>
                                </select>
                            </div>
                            <div class="mb-3" id="phoneNumberField" style="display: none;">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone_number" class="form-control" placeholder="Enter phone number">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Book Venue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Event Booking Modal -->
<div class="modal fade" id="eventBookingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Book Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="event_booking">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Event Title</label>
                                <input type="text" name="event_title" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Venue</label>
                                <select name="venue_id" class="form-select" required>
                                    <option value="">Select Venue</option>
                                    ' . implode('', array_map(function($venue) {
                                        return '<option value="' . $venue['id'] . '">' . htmlspecialchars($venue['name']) . ' (' . htmlspecialchars($venue['location']) . ')</option>';
                                    }, $venues)) . '
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Start Time</label>
                                        <input type="time" name="start_time" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">End Time</label>
                                        <input type="time" name="end_time" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4" required></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Book Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Printing Request Modal -->
<div class="modal fade" id="printingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Printing Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="printing_request">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Document</label>
                                <input type="file" name="document" class="form-control" accept=".pdf,.doc,.docx" required>
                                <small class="text-muted">Accepted formats: PDF, DOC, DOCX</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Print Type</label>
                                <select name="print_type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="black_white">Black & White</option>
                                    <option value="color">Color</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Pickup Time</label>
                                <input type="datetime-local" name="pickup_time" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="bsp_pay">BSP Pay</option>
                                    <option value="kinabank">Kina Bank</option>
                                    <option value="cellmoni">CellMoni</option>
                                    <option value="mpaisa">M-PAiSA</option>
                                </select>
                            </div>
                            <div class="mb-3" id="phoneNumberFieldPrint" style="display: none;">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone_number" class="form-control" placeholder="Enter phone number">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
';

$additionalJs = '
<script>
// Show/hide phone number field based on payment method
document.querySelectorAll("select[name=\'payment_method\']").forEach(function(select) {
    select.addEventListener("change", function() {
        const phoneField = this.closest(".modal").querySelector("[id*=\'phoneNumberField\']");
        if (this.value === "cellmoni" || this.value === "mpaisa") {
            phoneField.style.display = "block";
            phoneField.querySelector("input").required = true;
        } else {
            phoneField.style.display = "none";
            phoneField.querySelector("input").required = false;
        }
    });
});
</script>
';

// Clear session messages
unset($_SESSION['success'], $_SESSION['error']);

include '_layout.php';
?>
