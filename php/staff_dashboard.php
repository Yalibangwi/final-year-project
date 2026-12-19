<?php
session_start();
require_once 'db.php';
require_once 'PaymentService.php';

// Check if user is logged in and has the correct role
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'staff') {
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
            case 'catering_request':
                handleCateringRequest($conn, $userId);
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
    
    // Calculate amount (staff pricing)
    $amount = 75.00; // Staff venue booking fee
    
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
        // Calculate amount (staff pricing)
        $amount = ($type == 'color' ? 1.50 : 0.30) * $quantity;
        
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

function handleCateringRequest($conn, $userId) {
    $menuType = $_POST['menu_type'];
    $date = $_POST['date'];
    $guestCount = $_POST['guest_count'];
    $specialRequirements = $_POST['special_requirements'];
    $paymentMethod = $_POST['payment_method'];
    
    // Calculate estimated cost based on menu type and guest count
    $menuPrices = [
        'breakfast' => 15.00,
        'lunch' => 25.00,
        'dinner' => 30.00,
        'snacks' => 10.00,
        'custom' => 35.00
    ];
    
    $estimatedCost = $menuPrices[$menuType] * $guestCount;
    
    // Insert catering request
    $stmt = $conn->prepare("
        INSERT INTO catering_requests (menuType, date, guestCount, estimatedCost, requestedByUserId, specialRequirements)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$menuType, $date, $guestCount, $estimatedCost, $userId, $specialRequirements])) {
        $requestId = $conn->lastInsertId();
        
        // Process payment
        $paymentService = new PaymentService($conn);
        $reference = 'CR_' . $requestId . '_' . time();
        
        switch ($paymentMethod) {
            case 'bsp_pay':
                $result = $paymentService->processBSPPay($estimatedCost, $reference, 'payment-confirmation.php');
                break;
            case 'kinabank':
                $result = $paymentService->processKinaBank($estimatedCost, $reference, 'payment-confirmation.php');
                break;
            case 'cellmoni':
                $phoneNumber = $_POST['phone_number'];
                $result = $paymentService->processCellMoni($estimatedCost, $reference, $phoneNumber);
                break;
            case 'mpaisa':
                $phoneNumber = $_POST['phone_number'];
                $result = $paymentService->processMPaisa($estimatedCost, $reference, $phoneNumber);
                break;
        }
        
        if ($result->success) {
            $paymentService->savePayment('catering', $estimatedCost, $userId, $paymentMethod, $result->transactionId, $requestId);
            $_SESSION['success'] = "Catering request submitted successfully. Payment initiated.";
        } else {
            $_SESSION['error'] = "Payment failed: " . $result->message;
        }
    } else {
        $_SESSION['error'] = "Failed to create catering request.";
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

// Get user's catering requests
$stmt = $conn->prepare("
    SELECT * FROM catering_requests 
    WHERE requestedByUserId = ? 
    ORDER BY date DESC
");
$stmt->execute([$userId]);
$cateringRequests = $stmt->fetchAll();

$pageTitle = "Staff Dashboard";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Staff Dashboard</h1>
            <p class="lead">Welcome to the DWU E-Integrated Services Management System</p>
        </div>
    </div>

    <!-- Success/Error Messages -->
    ' . (isset($_SESSION['success']) ? '<div class="alert alert-success">' . $_SESSION['success'] . '</div>' : '') . '
    ' . (isset($_SESSION['error']) ? '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>' : '') . '

    <div class="row">
        <!-- Venue Booking -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Venue Booking</h5>
                    <p class="card-text">Book and manage venue reservations.</p>
                    <a href="?page=venue-booking" class="btn btn-primary">
                        <i class="fas fa-building me-1"></i>Book Venue
                    </a>
                </div>
            </div>
        </div>

        <!-- Printing Services -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Printing Services</h5>
                    <p class="card-text">Request printing services.</p>
                    <a href="?page=printing-request" class="btn btn-success">
                        <i class="fas fa-print me-1"></i>Print Request
                    </a>
                </div>
            </div>
        </div>

        <!-- Catering Services -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Catering Services</h5>
                    <p class="card-text">Request catering for events.</p>
                    <a href="?page=catering-request" class="btn btn-warning">
                        <i class="fas fa-utensils me-1"></i>Catering Request
                    </a>
                </div>
            </div>
        </div>

        <!-- My Bookings -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">My Bookings</h5>
                    <p class="card-text">View all your bookings and requests.</p>
                    <a href="?page=my-bookings" class="btn btn-info">
                        <i class="fas fa-calendar-check me-1"></i>View Bookings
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
                    <h5 class="mb-0">My Venue Bookings</h5>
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

    <!-- My Catering Requests -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">My Catering Requests</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Menu Type</th>
                                    <th>Date</th>
                                    <th>Guest Count</th>
                                    <th>Estimated Cost</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($cateringRequests) > 0 ? 
                                    implode('', array_map(function($request) {
                                        return '<tr>
                                            <td>' . ucfirst(str_replace('_', ' ', $request['menuType'])) . '</td>
                                            <td>' . htmlspecialchars($request['date']) . '</td>
                                            <td>' . htmlspecialchars($request['guestCount']) . '</td>
                                            <td>K' . number_format($request['estimatedCost'], 2) . '</td>
                                            <td><span class="badge bg-' . ($request['status'] == 'approved' ? 'success' : ($request['status'] == 'pending' ? 'warning' : 'danger')) . '">' . ucfirst($request['status']) . '</span></td>
                                            <td><span class="badge bg-' . ($request['paymentStatus'] == 'paid' ? 'success' : 'warning') . '">' . ucfirst($request['paymentStatus']) . '</span></td>
                                        </tr>';
                                    }, $cateringRequests)) : '<tr><td colspan="6" class="text-center">No catering requests found</td></tr>'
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

<!-- Catering Request Modal -->
<div class="modal fade" id="cateringModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catering Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="catering_request">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Available Menu Items</label>
                                <div id="menuContainerModal" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #f8f9fa; max-height: 200px; overflow-y: auto;">
                                    <div id="menuLoadingModal" style="text-align: center; color: #666; padding: 20px;">
                                        <i class="fas fa-spinner fa-spin" style="font-size: 1.5em; margin-bottom: 10px;"></i>
                                        <div>Loading menu items...</div>
                                    </div>
                                    <div id="menuItemsModal" style="display: none;">
                                        <!-- Menu items will be loaded here dynamically -->
                                    </div>
                                </div>
                                <small class="text-muted">Select menu items based on your guest count</small>
                                <input type="hidden" name="menu_type" id="selectedMenuType" value="">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Guest Count</label>
                                <input type="number" name="guest_count" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Special Requirements</label>
                                <textarea name="special_requirements" class="form-control" rows="3" placeholder="Any special dietary requirements or preferences"></textarea>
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
                            <div class="mb-3" id="phoneNumberFieldCatering" style="display: none;">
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

// Catering Modal Menu Loading with Real-time Updates
let modalMenuItems = [];
let modalSelectedMenuIds = new Set();
let modalLastMenuUpdate = null;
let modalMenuUpdateInterval = null;

// Load menu items when catering modal is opened
document.getElementById("cateringModal").addEventListener("shown.bs.modal", function() {
    loadModalMenuItems();
    startModalMenuUpdateChecking();
});

// Stop checking when modal is closed
document.getElementById("cateringModal").addEventListener("hidden.bs.modal", function() {
    if (modalMenuUpdateInterval) {
        clearInterval(modalMenuUpdateInterval);
        modalMenuUpdateInterval = null;
    }
    // Reset selections
    modalSelectedMenuIds.clear();
    document.getElementById("selectedMenuType").value = "";
});

function loadModalMenuItems() {
    const currentSelections = new Set(modalSelectedMenuIds);
    
    fetch("../get_catering_menu.php")
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalMenuItems = data.menu_items;
                
                // Check if menu was updated
                if (modalLastMenuUpdate && data.last_menu_update && modalLastMenuUpdate !== data.last_menu_update) {
                    showModalMenuUpdateNotification("Menu items have been updated by the catering admin!");
                }
                
                modalLastMenuUpdate = data.last_menu_update;
                displayModalMenuItems(data.grouped_menu);
                document.getElementById("menuLoadingModal").style.display = "none";
                document.getElementById("menuItemsModal").style.display = "block";
                
                // Restore selections
                setTimeout(() => restoreModalSelections(currentSelections), 100);
            }
        })
        .catch(error => {
            console.log("Error loading menu items:", error);
            displayModalFallbackMenu();
            setTimeout(() => restoreModalSelections(currentSelections), 100);
        });
}

function displayModalMenuItems(groupedMenu) {
    const menuItemsDiv = document.getElementById("menuItemsModal");
    let menuHTML = "";
    
    for (const [category, items] of Object.entries(groupedMenu)) {
        menuHTML += `
            <div class="menu-category mb-3">
                <h6 class="fw-bold text-primary mb-2">${category}</h6>
                <div class="row">
        `;
        
        items.forEach(item => {
            menuHTML += `
                <div class="col-12 mb-2">
                    <div class="menu-item-card p-2 border rounded" style="cursor: pointer; transition: all 0.2s ease;" onclick="toggleModalMenuItem(${item.id}, this)">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${item.name}</strong>
                                <div class="small text-muted">${item.description || ""}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold">K${parseFloat(item.price).toFixed(2)}</div>
                                <div class="small text-success">${item.dietary_info || ""}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        menuHTML += `
                </div>
            </div>
        `;
    }
    
    menuItemsDiv.innerHTML = menuHTML;
}

function displayModalFallbackMenu() {
    const fallbackMenu = {
        "Main Course": [
            {id: 1, name: "Grilled Chicken", description: "Fresh grilled chicken", price: 25.00, dietary_info: "High Protein"},
            {id: 2, name: "Beef Steak", description: "Premium beef steak", price: 30.00, dietary_info: "High Protein"}
        ],
        "Appetizers": [
            {id: 3, name: "Caesar Salad", description: "Fresh greens with dressing", price: 15.00, dietary_info: "Vegetarian"}
        ]
    };
    
    displayModalMenuItems(fallbackMenu);
    document.getElementById("menuLoadingModal").style.display = "none";
    document.getElementById("menuItemsModal").style.display = "block";
}

function toggleModalMenuItem(itemId, element) {
    if (modalSelectedMenuIds.has(itemId)) {
        modalSelectedMenuIds.delete(itemId);
        element.classList.remove("border-success", "bg-light");
        element.style.backgroundColor = "";
    } else {
        modalSelectedMenuIds.add(itemId);
        element.classList.add("border-success", "bg-light");
        element.style.backgroundColor = "#f8f9fa";
    }
    
    // Update hidden field with selected menu items
    const selectedItems = modalMenuItems.filter(item => modalSelectedMenuIds.has(item.id));
    const menuTypeValue = selectedItems.map(item => item.name).join(", ");
    document.getElementById("selectedMenuType").value = menuTypeValue;
}

function restoreModalSelections(selectionsToRestore) {
    selectionsToRestore.forEach(itemId => {
        const element = document.querySelector(`[onclick*="toggleModalMenuItem(${itemId}"]`);
        if (element) {
            modalSelectedMenuIds.add(itemId);
            element.classList.add("border-success", "bg-light");
            element.style.backgroundColor = "#f8f9fa";
        }
    });
    
    // Update hidden field
    const selectedItems = modalMenuItems.filter(item => modalSelectedMenuIds.has(item.id));
    const menuTypeValue = selectedItems.map(item => item.name).join(", ");
    document.getElementById("selectedMenuType").value = menuTypeValue;
}

function startModalMenuUpdateChecking() {
    modalMenuUpdateInterval = setInterval(loadModalMenuItems, 15000); // Check every 15 seconds
}

function showModalMenuUpdateNotification(message) {
    const notification = document.createElement("div");
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%);
        color: white;
        padding: 15px 20px;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        z-index: 1100;
        font-weight: 600;
        max-width: 350px;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-utensils" style="font-size: 1.2em;"></i>
            <div>
                <div style="font-size: 0.9em; margin-bottom: 2px;">Menu Update</div>
                <div style="font-size: 0.8em; opacity: 0.9;">${message}</div>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = "1";
        notification.style.transform = "translateX(0)";
    }, 100);
    
    setTimeout(() => {
        notification.style.opacity = "0";
        notification.style.transform = "translateX(100%)";
        setTimeout(() => {
            if (notification.parentNode) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 5000);
}
</script>
';

// Clear session messages
unset($_SESSION['success'], $_SESSION['error']);

include '_layout.php';
?>
