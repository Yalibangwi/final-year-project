<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: signin.php");
    exit();
}

$pageTitle = "Catering Request";
$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $menuType = $_POST['menu_type'];
    $date = $_POST['date'];
    $guestCount = (int)$_POST['guest_count'];
    $specialRequirements = trim($_POST['special_requirements']);
    $userId = $_SESSION['user_id'];
    
    // Validation
    if ($guestCount < 5 || $guestCount > 200) {
        $error_message = "Guest count must be between 5 and 200.";
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error_message = "Event date cannot be in the past.";
    } elseif (strtotime($date) < strtotime('+3 days')) {
        $error_message = "Catering requests must be made at least 3 days in advance.";
    } else {
        // Calculate estimated cost based on menu type and guest count
        $baseCosts = [
            'breakfast' => 15.00,
            'lunch' => 25.00,
            'dinner' => 30.00,
            'snacks' => 10.00,
            'custom' => 35.00
        ];
        
        $estimatedCost = $baseCosts[$menuType] * $guestCount;
        
        // Insert catering request
        $stmt = $conn->prepare("
            INSERT INTO catering_requests (menuType, date, guestCount, estimatedCost, requestedByUserId, status, specialRequirements)
            VALUES (?, ?, ?, ?, ?, 'pending', ?)
        ");
        
        if ($stmt->execute([$menuType, $date, $guestCount, $estimatedCost, $userId, $specialRequirements])) {
            $success_message = "Catering request submitted successfully! Your request is pending approval.";
        } else {
            $error_message = "Error submitting request. Please try again.";
        }
    }
}

$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-utensils me-2"></i>Catering Request</h2>
                <a href="?page=my-bookings" class="btn btn-outline-primary">
                    <i class="fas fa-list me-1"></i>View My Requests
                </a>
            </div>
            
            ' . ($success_message ? '<div class="alert alert-success">' . htmlspecialchars($success_message) . '</div>' : '') . '
            ' . ($error_message ? '<div class="alert alert-danger">' . htmlspecialchars($error_message) . '</div>' : '') . '
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Order Catering</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="cateringForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="menu_type" class="form-label">Menu Type *</label>
                                        <select class="form-select" name="menu_type" id="menu_type" required>
                                            <option value="">Select menu type...</option>
                                            <option value="breakfast">Breakfast ($15/person)</option>
                                            <option value="lunch">Lunch ($25/person)</option>
                                            <option value="dinner">Dinner ($30/person)</option>
                                            <option value="snacks">Snacks ($10/person)</option>
                                            <option value="custom">Custom Menu ($35/person)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="date" class="form-label">Event Date *</label>
                                        <input type="date" class="form-control" name="date" id="date" required min="' . date('Y-m-d', strtotime('+3 days')) . '">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="guest_count" class="form-label">Number of Guests *</label>
                                        <input type="number" class="form-control" name="guest_count" id="guest_count" min="5" max="200" value="10" required>
                                        <div class="form-text">Minimum 5, Maximum 200 guests</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="event_time" class="form-label">Preferred Time</label>
                                        <select class="form-select" name="event_time" id="event_time">
                                            <option value="">Select time...</option>
                                            <option value="morning">Morning (7:00 AM - 11:00 AM)</option>
                                            <option value="afternoon">Afternoon (12:00 PM - 4:00 PM)</option>
                                            <option value="evening">Evening (5:00 PM - 9:00 PM)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="special_requirements" class="form-label">Special Requirements</label>
                                    <textarea class="form-control" name="special_requirements" id="special_requirements" rows="4" placeholder="Any dietary restrictions, allergies, or special requests..."></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Catering Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Catering Information</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-clock text-primary me-2"></i>3 days advance notice required</li>
                                <li class="mb-2"><i class="fas fa-users text-success me-2"></i>Minimum 5 guests</li>
                                <li class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Special dietary needs accommodated</li>
                                <li class="mb-2"><i class="fas fa-phone text-info me-2"></i>Contact for large events</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-utensils me-2"></i>Menu Options</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6 class="text-primary">Breakfast ($15/person)</h6>
                                <small class="text-muted">Continental breakfast with coffee, tea, pastries, and fruits</small>
                            </div>
                            <div class="mb-3">
                                <h6 class="text-success">Lunch ($25/person)</h6>
                                <small class="text-muted">Buffet-style lunch with main course, sides, and beverages</small>
                            </div>
                            <div class="mb-3">
                                <h6 class="text-warning">Dinner ($30/person)</h6>
                                <small class="text-muted">Full dinner service with appetizers, main course, and dessert</small>
                            </div>
                            <div class="mb-3">
                                <h6 class="text-info">Snacks ($10/person)</h6>
                                <small class="text-muted">Light refreshments and finger foods</small>
                            </div>
                            <div class="mb-0">
                                <h6 class="text-secondary">Custom Menu ($35/person)</h6>
                                <small class="text-muted">Tailored menu based on your specific requirements</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Cost Calculator</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">Menu Type:</label>
                                <select class="form-select form-select-sm" id="calcMenu">
                                    <option value="15">Breakfast ($15)</option>
                                    <option value="25">Lunch ($25)</option>
                                    <option value="30">Dinner ($30)</option>
                                    <option value="10">Snacks ($10)</option>
                                    <option value="35">Custom ($35)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Guest Count:</label>
                                <input type="number" class="form-control form-control-sm" id="calcGuests" min="5" max="200" value="10">
                            </div>
                            <div class="alert alert-info mb-0">
                                <strong>Estimated Total: $<span id="totalCost">150.00</span></strong>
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
    const menuSelect = document.getElementById("menu_type");
    const guestCountInput = document.getElementById("guest_count");
    const calcMenu = document.getElementById("calcMenu");
    const calcGuests = document.getElementById("calcGuests");
    const totalCost = document.getElementById("totalCost");
    
    // Cost calculator
    function updateCost() {
        const price = parseFloat(calcMenu.value);
        const guests = parseInt(calcGuests.value);
        const total = (price * guests).toFixed(2);
        totalCost.textContent = total;
    }
    
    calcMenu.addEventListener("change", updateCost);
    calcGuests.addEventListener("change", updateCost);
    
    // Sync calculator with form
    menuSelect.addEventListener("change", function() {
        const prices = {
            "breakfast": "15",
            "lunch": "25",
            "dinner": "30",
            "snacks": "10",
            "custom": "35"
        };
        if (prices[menuSelect.value]) {
            calcMenu.value = prices[menuSelect.value];
            updateCost();
        }
    });
    
    guestCountInput.addEventListener("change", function() {
        calcGuests.value = guestCountInput.value;
        updateCost();
    });
    
    // Initialize cost
    updateCost();
});
</script>
';
?> 