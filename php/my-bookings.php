<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: signin.php");
    exit();
}

$pageTitle = "My Bookings";
$userId = $_SESSION['user_id'];

// Get booking statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM venue_bookings WHERE userId = ?");
$stmt->execute([$userId]);
$venueBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM printing_requests WHERE requestedByUserId = ?");
$stmt->execute([$userId]);
$printingRequests = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM catering_requests WHERE requestedByUserId = ?");
$stmt->execute([$userId]);
$cateringRequests = $stmt->fetch()['total'];

$totalBookings = $venueBookings + $printingRequests + $cateringRequests;

// Get pending bookings
$stmt = $conn->prepare("
    SELECT COUNT(*) as pending FROM (
        SELECT 'venue' as type, status FROM venue_bookings WHERE userId = ?
        UNION ALL
        SELECT 'printing' as type, status FROM printing_requests WHERE requestedByUserId = ?
        UNION ALL
        SELECT 'catering' as type, status FROM catering_requests WHERE requestedByUserId = ?
    ) as all_bookings WHERE status = 'pending'
");
$stmt->execute([$userId, $userId, $userId]);
$pendingBookings = $stmt->fetch()['pending'];

// Get approved bookings
$stmt = $conn->prepare("
    SELECT COUNT(*) as approved FROM (
        SELECT 'venue' as type, status FROM venue_bookings WHERE userId = ?
        UNION ALL
        SELECT 'printing' as type, status FROM printing_requests WHERE requestedByUserId = ?
        UNION ALL
        SELECT 'catering' as type, status FROM catering_requests WHERE requestedByUserId = ?
    ) as all_bookings WHERE status = 'approved'
");
$stmt->execute([$userId, $userId, $userId]);
$approvedBookings = $stmt->fetch()['approved'];

// Get cancelled bookings
$stmt = $conn->prepare("
    SELECT COUNT(*) as cancelled FROM (
        SELECT 'venue' as type, status FROM venue_bookings WHERE userId = ?
        UNION ALL
        SELECT 'printing' as type, status FROM printing_requests WHERE requestedByUserId = ?
        UNION ALL
        SELECT 'catering' as type, status FROM catering_requests WHERE requestedByUserId = ?
    ) as all_bookings WHERE status = 'cancelled'
");
$stmt->execute([$userId, $userId, $userId]);
$cancelledBookings = $stmt->fetch()['cancelled'];

$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0"><i class="fas fa-calendar-check me-2"></i>My Bookings</h1>
                <div>
                    <a href="?page=venue-booking" class="btn btn-primary me-2">
                        <i class="fas fa-building me-1"></i>Book Venue
                    </a>
                    <a href="?page=printing-request" class="btn btn-success me-2">
                        <i class="fas fa-print me-1"></i>Print Request
                    </a>
                    <a href="?page=catering-request" class="btn btn-warning">
                        <i class="fas fa-utensils me-1"></i>Catering Request
                    </a>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>' . $totalBookings . '</h3>
                            <p class="mb-0">Total Bookings</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>' . $approvedBookings . '</h3>
                            <p class="mb-0">Approved</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>' . $pendingBookings . '</h3>
                            <p class="mb-0">Pending Approval</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>' . $cancelledBookings . '</h3>
                            <p class="mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Booking History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Service Type</th>
                                    <th>Details</th>
                                    <th>Date & Time</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>';
                            
                            // Get venue bookings
                            $stmt = $conn->prepare("
                                SELECT vb.*, v.name as venue_name, v.location 
                                FROM venue_bookings vb 
                                JOIN venues v ON vb.venueId = v.id 
                                WHERE vb.userId = ? 
                                ORDER BY vb.createdAt DESC
                            ");
                            $stmt->execute([$userId]);
                            $venueBookings = $stmt->fetchAll();
                            
                            foreach ($venueBookings as $booking) {
                                $statusClass = '';
                                switch ($booking['status']) {
                                    case 'approved': $statusClass = 'bg-success'; break;
                                    case 'pending': $statusClass = 'bg-warning'; break;
                                    case 'declined': $statusClass = 'bg-danger'; break;
                                    case 'cancelled': $statusClass = 'bg-secondary'; break;
                                }
                                
                                $pageContent .= '
                                <tr>
                                    <td>#VB' . str_pad($booking['id'], 4, '0', STR_PAD_LEFT) . '</td>
                                    <td><i class="fas fa-building text-warning me-2"></i>Venue</td>
                                    <td>' . htmlspecialchars($booking['venue_name']) . ' - ' . htmlspecialchars($booking['purpose']) . '</td>
                                    <td>' . $booking['date'] . ' ' . $booking['startTime'] . '-' . $booking['endTime'] . '</td>
                                    <td>$' . number_format($booking['amount'], 2) . '</td>
                                    <td><span class="badge ' . $statusClass . '">' . ucfirst($booking['status']) . '</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewBooking(\'venue\', ' . $booking['id'] . ')">View</button>';
                                        
                                        if ($booking['status'] == 'pending') {
                                            $pageContent .= '<button class="btn btn-sm btn-danger" onclick="cancelBooking(\'venue\', ' . $booking['id'] . ')">Cancel</button>';
                                        }
                                        
                                        $pageContent .= '
                                    </td>
                                </tr>';
                            }
                            
                            // Get printing requests
                            $stmt = $conn->prepare("
                                SELECT * FROM printing_requests 
                                WHERE requestedByUserId = ? 
                                ORDER BY createdAt DESC
                            ");
                            $stmt->execute([$userId]);
                            $printingRequests = $stmt->fetchAll();
                            
                            foreach ($printingRequests as $request) {
                                $statusClass = '';
                                switch ($request['status']) {
                                    case 'approved': $statusClass = 'bg-success'; break;
                                    case 'pending': $statusClass = 'bg-warning'; break;
                                    case 'declined': $statusClass = 'bg-danger'; break;
                                    case 'completed': $statusClass = 'bg-info'; break;
                                }
                                
                                $pageContent .= '
                                <tr>
                                    <td>#PR' . str_pad($request['id'], 4, '0', STR_PAD_LEFT) . '</td>
                                    <td><i class="fas fa-print text-primary me-2"></i>Printing</td>
                                    <td>' . ucfirst($request['type']) . ' - ' . $request['quantity'] . ' copies</td>
                                    <td>' . $request['pickupTime'] . '</td>
                                    <td>$' . number_format($request['amount'], 2) . '</td>
                                    <td><span class="badge ' . $statusClass . '">' . ucfirst($request['status']) . '</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewBooking(\'printing\', ' . $request['id'] . ')">View</button>';
                                        
                                        if ($request['status'] == 'pending') {
                                            $pageContent .= '<button class="btn btn-sm btn-danger" onclick="cancelBooking(\'printing\', ' . $request['id'] . ')">Cancel</button>';
                                        }
                                        
                                        $pageContent .= '
                                    </td>
                                </tr>';
                            }
                            
                            // Get catering requests
                            $stmt = $conn->prepare("
                                SELECT * FROM catering_requests 
                                WHERE requestedByUserId = ? 
                                ORDER BY createdAt DESC
                            ");
                            $stmt->execute([$userId]);
                            $cateringRequests = $stmt->fetchAll();
                            
                            foreach ($cateringRequests as $request) {
                                $statusClass = '';
                                switch ($request['status']) {
                                    case 'approved': $statusClass = 'bg-success'; break;
                                    case 'pending': $statusClass = 'bg-warning'; break;
                                    case 'declined': $statusClass = 'bg-danger'; break;
                                    case 'completed': $statusClass = 'bg-info'; break;
                                }
                                
                                $pageContent .= '
                                <tr>
                                    <td>#CR' . str_pad($request['id'], 4, '0', STR_PAD_LEFT) . '</td>
                                    <td><i class="fas fa-utensils text-success me-2"></i>Catering</td>
                                    <td>' . ucfirst($request['menuType']) . ' - ' . $request['guestCount'] . ' guests</td>
                                    <td>' . $request['date'] . '</td>
                                    <td>$' . number_format($request['estimatedCost'], 2) . '</td>
                                    <td><span class="badge ' . $statusClass . '">' . ucfirst($request['status']) . '</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewBooking(\'catering\', ' . $request['id'] . ')">View</button>';
                                        
                                        if ($request['status'] == 'pending') {
                                            $pageContent .= '<button class="btn btn-sm btn-danger" onclick="cancelBooking(\'catering\', ' . $request['id'] . ')">Cancel</button>';
                                        }
                                        
                                        $pageContent .= '
                                    </td>
                                </tr>';
                            }
                            
                            if (empty($venueBookings) && empty($printingRequests) && empty($cateringRequests)) {
                                $pageContent .= '
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No bookings found. Start by making a new booking!</p>
                                    </td>
                                </tr>';
                            }
                            
                            $pageContent .= '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <script>
            function viewBooking(type, id) {
                // Implement view booking details modal
                alert("View booking details for " + type + " ID: " + id);
            }
            
            function cancelBooking(type, id) {
                if (confirm("Are you sure you want to cancel this booking?")) {
                    // Implement cancel booking functionality
                    alert("Cancel booking for " + type + " ID: " + id);
                }
            }
            </script>
                                    <td>#BKG004</td>
                                    <td><i class="fas fa-print text-primary me-2"></i>Printing</td>
                                    <td>Presentation Slides - 20 pages, B&W</td>
                                    <td>2025-01-19 15:30</td>
                                    <td>$10.00</td>
                                    <td><span class="badge bg-secondary">Cancelled</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary">View</button>
                                        <button class="btn btn-sm btn-success">Re-book</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Quick Booking</h5>
                        </div>
                        <div class="card-body">
                            <form>
                                <div class="mb-3">
                                    <label class="form-label">Service Type</label>
                                    <select class="form-select">
                                        <option>Select Service</option>
                                        <option>Printing</option>
                                        <option>Catering</option>
                                        <option>Venue Booking</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Time</label>
                                    <input type="time" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" rows="3" placeholder="Brief description of your request"></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-success">Submit Booking</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Booking Statistics</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Service Distribution</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Printing</span>
                                    <span class="text-primary">50%</span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-primary" style="width: 50%"></div>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Catering</span>
                                    <span class="text-success">30%</span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-success" style="width: 30%"></div>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Venue Booking</span>
                                    <span class="text-warning">20%</span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-warning" style="width: 20%"></div>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <h6>Monthly Summary</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-arrow-up text-success me-2"></i>
                                        <strong>January 2025:</strong> 12 bookings
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-arrow-up text-success me-2"></i>
                                        <strong>December 2024:</strong> 8 bookings
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-arrow-down text-danger me-2"></i>
                                        <strong>November 2024:</strong> 15 bookings
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
';
?> 