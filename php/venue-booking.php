<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: signin.php");
    exit();
}

$pageTitle = "Venue Booking";
$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $venueId = $_POST['venue_id'];
    $date = $_POST['date'];
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    $purpose = trim($_POST['purpose']);
    $userId = $_SESSION['user_id'];
    
    // Validation
    if (empty($purpose)) {
        $error_message = "Please provide a purpose for the booking.";
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error_message = "Booking date cannot be in the past.";
    } elseif (strtotime($startTime) >= strtotime($endTime)) {
        $error_message = "End time must be after start time.";
    } else {
        // Check if venue is available for the selected time
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM venue_bookings 
            WHERE venueId = ? AND date = ? AND status != 'cancelled'
            AND (
                (startTime <= ? AND endTime > ?) OR
                (startTime < ? AND endTime >= ?) OR
                (startTime >= ? AND endTime <= ?)
            )
        ");
        $stmt->execute([$venueId, $date, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
        $conflict = $stmt->fetch();
        
        if ($conflict['count'] > 0) {
            $error_message = "Venue is already booked for the selected time period.";
        } else {
            // Insert booking
            $stmt = $conn->prepare("
                INSERT INTO venue_bookings (venueId, userId, date, startTime, endTime, purpose, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute([$venueId, $userId, $date, $startTime, $endTime, $purpose])) {
                $success_message = "Venue booking submitted successfully! Your request is pending approval.";
            } else {
                $error_message = "Error submitting booking. Please try again.";
            }
        }
    }
}

// Get available venues
$stmt = $conn->prepare("SELECT * FROM venues WHERE availabilityStatus = 'available' ORDER BY name");
$stmt->execute();
$venues = $stmt->fetchAll();

$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-building me-2"></i>Venue Booking</h2>
                <a href="?page=my-bookings" class="btn btn-outline-primary">
                    <i class="fas fa-list me-1"></i>View My Bookings
                </a>
            </div>
            
            ' . ($success_message ? '<div class="alert alert-success">' . htmlspecialchars($success_message) . '</div>' : '') . '
            ' . ($error_message ? '<div class="alert alert-danger">' . htmlspecialchars($error_message) . '</div>' : '') . '
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Book a Venue</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="bookingForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="venue_id" class="form-label">Select Venue *</label>
                                        <select class="form-select" name="venue_id" id="venue_id" required>
                                            <option value="">Choose a venue...</option>';
                                            
                                            foreach ($venues as $venue) {
                                                $pageContent .= '<option value="' . $venue['id'] . '">' . htmlspecialchars($venue['name']) . ' - ' . htmlspecialchars($venue['location']) . ' (Capacity: ' . $venue['capacity'] . ')</option>';
                                            }
                                            
                                            $pageContent .= '
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="date" class="form-label">Date *</label>
                                        <input type="date" class="form-control" name="date" id="date" required min="' . date('Y-m-d') . '">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="start_time" class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" name="start_time" id="start_time" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="end_time" class="form-label">End Time *</label>
                                        <input type="time" class="form-control" name="end_time" id="end_time" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="purpose" class="form-label">Purpose/Event Description *</label>
                                    <textarea class="form-control" name="purpose" id="purpose" rows="4" placeholder="Please describe the purpose of your booking..." required></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Booking Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Booking Information</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-clock text-primary me-2"></i>Bookings are subject to approval</li>
                                <li class="mb-2"><i class="fas fa-calendar text-success me-2"></i>Available during business hours</li>
                                <li class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Please book at least 24 hours in advance</li>
                                <li class="mb-2"><i class="fas fa-phone text-info me-2"></i>Contact admin for urgent bookings</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-list me-2"></i>Available Venues</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">';
                            
                            foreach ($venues as $venue) {
                                $pageContent .= '
                                <div class="col-12 mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>' . htmlspecialchars($venue['name']) . '</strong><br>
                                            <small class="text-muted">' . htmlspecialchars($venue['location']) . '</small>
                                        </div>
                                        <span class="badge bg-success">' . $venue['capacity'] . ' people</span>
                                    </div>
                                </div>';
                            }
                            
                            $pageContent .= '
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById("bookingForm");
    const startTime = document.getElementById("start_time");
    const endTime = document.getElementById("end_time");
    
    // Set default times
    startTime.value = "08:00";
    endTime.value = "09:00";
    
    // Validate end time is after start time
    function validateTimes() {
        if (startTime.value && endTime.value) {
            if (startTime.value >= endTime.value) {
                endTime.setCustomValidity("End time must be after start time");
            } else {
                endTime.setCustomValidity("");
            }
        }
    }
    
    startTime.addEventListener("change", validateTimes);
    endTime.addEventListener("change", validateTimes);
});
</script>
';
?> 