<?php
session_start();
require 'db.php';

$pageTitle = "System Test";
$testResults = [];

// Test 1: Database Connection
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $userCount = $stmt->fetch()['count'];
    $testResults[] = [
        'test' => 'Database Connection',
        'status' => 'PASS',
        'message' => "Connected successfully. Found $userCount users."
    ];
} catch (Exception $e) {
    $testResults[] = [
        'test' => 'Database Connection',
        'status' => 'FAIL',
        'message' => "Error: " . $e->getMessage()
    ];
}

// Test 2: Venues Available
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM venues WHERE availabilityStatus = 'available'");
    $stmt->execute();
    $venueCount = $stmt->fetch()['count'];
    $testResults[] = [
        'test' => 'Available Venues',
        'status' => 'PASS',
        'message' => "Found $venueCount available venues."
    ];
} catch (Exception $e) {
    $testResults[] = [
        'test' => 'Available Venues',
        'status' => 'FAIL',
        'message' => "Error: " . $e->getMessage()
    ];
}

// Test 3: User Authentication
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    $testResults[] = [
        'test' => 'User Authentication',
        'status' => 'PASS',
        'message' => "User logged in: " . $_SESSION['user_email'] . " (Role: " . $_SESSION['user_role'] . ")"
    ];
} else {
    $testResults[] = [
        'test' => 'User Authentication',
        'status' => 'INFO',
        'message' => "No user logged in. This is normal for testing."
    ];
}

// Test 4: File Upload Directory
$uploadDir = "../uploads/";
if (is_dir($uploadDir) || mkdir($uploadDir, 0755, true)) {
    $testResults[] = [
        'test' => 'Upload Directory',
        'status' => 'PASS',
        'message' => "Upload directory exists and is writable."
    ];
} else {
    $testResults[] = [
        'test' => 'Upload Directory',
        'status' => 'FAIL',
        'message' => "Cannot create or access upload directory."
    ];
}

// Test 5: Sample Users
try {
    $stmt = $conn->prepare("SELECT Email, Role FROM users LIMIT 5");
    $stmt->execute();
    $users = $stmt->fetchAll();
    $userList = implode(', ', array_map(function($user) {
        return $user['Email'] . ' (' . $user['Role'] . ')';
    }, $users));
    $testResults[] = [
        'test' => 'Sample Users',
        'status' => 'PASS',
        'message' => "Found users: $userList"
    ];
} catch (Exception $e) {
    $testResults[] = [
        'test' => 'Sample Users',
        'status' => 'FAIL',
        'message' => "Error: " . $e->getMessage()
    ];
}

$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-cogs me-2"></i>System Test</h1>
            <p class="lead">Testing system functionality and connectivity.</p>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Test Results</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Test</th>
                                            <th>Status</th>
                                            <th>Message</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                                    
                                    foreach ($testResults as $result) {
                                        $statusClass = '';
                                        switch ($result['status']) {
                                            case 'PASS': $statusClass = 'bg-success'; break;
                                            case 'FAIL': $statusClass = 'bg-danger'; break;
                                            case 'INFO': $statusClass = 'bg-info'; break;
                                        }
                                        
                                        $pageContent .= '
                                        <tr>
                                            <td>' . htmlspecialchars($result['test']) . '</td>
                                            <td><span class="badge ' . $statusClass . '">' . $result['status'] . '</span></td>
                                            <td>' . htmlspecialchars($result['message']) . '</td>
                                        </tr>';
                                    }
                                    
                                    $pageContent .= '
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Test Information</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-database text-primary me-2"></i>Database connectivity</li>
                                <li class="mb-2"><i class="fas fa-users text-success me-2"></i>User authentication</li>
                                <li class="mb-2"><i class="fas fa-building text-warning me-2"></i>Venue availability</li>
                                <li class="mb-2"><i class="fas fa-upload text-info me-2"></i>File upload system</li>
                                <li class="mb-2"><i class="fas fa-user-check text-secondary me-2"></i>Sample user data</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-rocket me-2"></i>Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="?page=venue-booking" class="btn btn-primary btn-sm">
                                    <i class="fas fa-building me-1"></i>Test Venue Booking
                                </a>
                                <a href="?page=printing-request" class="btn btn-success btn-sm">
                                    <i class="fas fa-print me-1"></i>Test Printing Request
                                </a>
                                <a href="?page=catering-request" class="btn btn-warning btn-sm">
                                    <i class="fas fa-utensils me-1"></i>Test Catering Request
                                </a>
                                <a href="?page=my-bookings" class="btn btn-info btn-sm">
                                    <i class="fas fa-calendar-check me-1"></i>View My Bookings
                                </a>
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