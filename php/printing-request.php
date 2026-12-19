<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: signin.php");
    exit();
}

$pageTitle = "Printing Request";
$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $quantity = (int)$_POST['quantity'];
    $pickupTime = $_POST['pickup_time'];
    $userId = $_SESSION['user_id'];
    
    // File upload handling
    $documentPath = "";
    if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
        $allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'rtf'];
        $fileExtension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, $allowedTypes)) {
            $error_message = "Only PDF, DOC, DOCX, TXT, and RTF files are allowed.";
        } elseif ($_FILES['document']['size'] > 10 * 1024 * 1024) { // 10MB limit
            $error_message = "File size must be less than 10MB.";
        } else {
            $uploadDir = "../uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = time() . '_' . $_FILES['document']['name'];
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['document']['tmp_name'], $filePath)) {
                $documentPath = $fileName;
            } else {
                $error_message = "Error uploading file. Please try again.";
            }
        }
    } else {
        $error_message = "Please select a document to print.";
    }
    
    // Validation
    if (empty($error_message)) {
        if ($quantity < 1 || $quantity > 100) {
            $error_message = "Quantity must be between 1 and 100.";
        } elseif (strtotime($pickupTime) < strtotime('+1 hour')) {
            $error_message = "Pickup time must be at least 1 hour from now.";
        } else {
            // Calculate amount based on type and quantity
            $basePrice = ($type == 'color') ? 2.00 : 0.50; // Color: $2, B&W: $0.50
            $amount = $basePrice * $quantity;
            
            // Insert printing request
            $stmt = $conn->prepare("
                INSERT INTO printing_requests (documentPath, type, quantity, pickupTime, requestedByUserId, status, amount)
                VALUES (?, ?, ?, ?, ?, 'pending', ?)
            ");
            
            if ($stmt->execute([$documentPath, $type, $quantity, $pickupTime, $userId, $amount])) {
                $success_message = "Printing request submitted successfully! Your request is pending approval.";
            } else {
                $error_message = "Error submitting request. Please try again.";
            }
        }
    }
}

$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-print me-2"></i>Printing Request</h2>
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
                            <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Submit Print Job</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="printingForm">
                                <div class="mb-3">
                                    <label for="document" class="form-label">Upload Document *</label>
                                    <input type="file" class="form-control" name="document" id="document" accept=".pdf,.doc,.docx,.txt,.rtf" required>
                                    <div class="form-text">Accepted formats: PDF, DOC, DOCX, TXT, RTF (Max 10MB)</div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="type" class="form-label">Print Type *</label>
                                        <select class="form-select" name="type" id="type" required>
                                            <option value="">Select print type...</option>
                                            <option value="black_white">Black & White ($0.50/page)</option>
                                            <option value="color">Color ($2.00/page)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="quantity" class="form-label">Quantity (Copies) *</label>
                                        <input type="number" class="form-control" name="quantity" id="quantity" min="1" max="100" value="1" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="pickup_time" class="form-label">Preferred Pickup Time *</label>
                                    <input type="datetime-local" class="form-control" name="pickup_time" id="pickup_time" required>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Print Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Printing Information</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-clock text-primary me-2"></i>Requests are processed within 24 hours</li>
                                <li class="mb-2"><i class="fas fa-money-bill text-success me-2"></i>Black & White: $0.50/page</li>
                                <li class="mb-2"><i class="fas fa-palette text-warning me-2"></i>Color: $2.00/page</li>
                                <li class="mb-2"><i class="fas fa-exclamation-triangle text-info me-2"></i>Payment required upon pickup</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-file-alt me-2"></i>Accepted File Types</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-file-pdf text-danger me-2"></i>
                                        <span>PDF</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-file-word text-primary me-2"></i>
                                        <span>DOC</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-file-word text-primary me-2"></i>
                                        <span>DOCX</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-file-alt text-secondary me-2"></i>
                                        <span>TXT</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Price Calculator</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label">Print Type:</label>
                                <select class="form-select form-select-sm" id="calcType">
                                    <option value="0.50">Black & White ($0.50)</option>
                                    <option value="2.00">Color ($2.00)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Quantity:</label>
                                <input type="number" class="form-control form-control-sm" id="calcQuantity" min="1" max="100" value="1">
                            </div>
                            <div class="alert alert-info mb-0">
                                <strong>Total: $<span id="totalPrice">0.50</span></strong>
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
    const typeSelect = document.getElementById("type");
    const quantityInput = document.getElementById("quantity");
    const pickupTimeInput = document.getElementById("pickup_time");
    const calcType = document.getElementById("calcType");
    const calcQuantity = document.getElementById("calcQuantity");
    const totalPrice = document.getElementById("totalPrice");
    
    // Set default pickup time (1 hour from now)
    const now = new Date();
    now.setHours(now.getHours() + 1);
    pickupTimeInput.value = now.toISOString().slice(0, 16);
    
    // Price calculator
    function updatePrice() {
        const price = parseFloat(calcType.value);
        const quantity = parseInt(calcQuantity.value);
        const total = (price * quantity).toFixed(2);
        totalPrice.textContent = total;
    }
    
    calcType.addEventListener("change", updatePrice);
    calcQuantity.addEventListener("change", updatePrice);
    
    // Sync calculator with form
    typeSelect.addEventListener("change", function() {
        if (typeSelect.value === "black_white") {
            calcType.value = "0.50";
        } else if (typeSelect.value === "color") {
            calcType.value = "2.00";
        }
        updatePrice();
    });
    
    quantityInput.addEventListener("change", function() {
        calcQuantity.value = quantityInput.value;
        updatePrice();
    });
    
    // Initialize price
    updatePrice();
});
</script>
';
?> 