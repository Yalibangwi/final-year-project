<?php
// Helper functions for the booking system

// File upload function
function uploadFile($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'], $maxSizeMB = null) {
    $fileName = basename($file['name']);
    $targetFilePath = $targetDir . '/' . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    
    // Check if file type is allowed
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    // Use dynamic file size limit if provided, otherwise default to 5MB
    $maxSizeBytes = $maxSizeMB ? ($maxSizeMB * 1024 * 1024) : (5 * 1024 * 1024);
    if ($file['size'] > $maxSizeBytes) {
        $maxSizeDisplay = $maxSizeMB ? $maxSizeMB . 'MB' : '5MB';
        return ['success' => false, 'message' => "File size too large (max {$maxSizeDisplay})"];
    }
    
    // Generate unique filename
    $uniqueFileName = uniqid() . '_' . $fileName;
    $targetFilePath = $targetDir . '/' . $uniqueFileName;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
        return ['success' => true, 'filename' => $uniqueFileName];
    } else {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate date
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Validate time
function validateTime($time) {
    $t = DateTime::createFromFormat('H:i', $time);
    return $t && $t->format('H:i') === $time;
}

// Format currency
function formatCurrency($amount) {
    return 'K' . number_format($amount, 2);
}

// Get status badge HTML
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span style="background: #ffc107; color: #212529; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Pending</span>',
        'approved' => '<span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Approved</span>',
        'declined' => '<span style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Declined</span>',
        'cancelled' => '<span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Cancelled</span>',
        'in_progress' => '<span style="background: #17a2b8; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">In Progress</span>',
        'completed' => '<span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Completed</span>'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : '<span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">' . ucfirst($status) . '</span>';
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Get user role display name
function getRoleDisplayName($role) {
    $roles = [
        'student' => 'Student',
        'staff' => 'Staff',
        'admin' => 'Administrator',
        'superadmin' => 'Super Administrator',
        'printingadmin' => 'Printing Admin',
        'cateringadmin' => 'Catering Admin',
        'venueadmin' => 'Venue Admin'
    ];
    
    return isset($roles[$role]) ? $roles[$role] : ucfirst($role);
}

// Calculate total hours between two times
function calculateHours($startTime, $endTime) {
    $start = new DateTime($startTime);
    $end = new DateTime($endTime);
    $diff = $start->diff($end);
    return $diff->h + ($diff->days * 24);
}

// Generate random string
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}

// Format date for display
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

// Format datetime for display
function formatDateTime($datetime) {
    return date('d M Y H:i', strtotime($datetime));
}

// Check if venue is available for booking
function isVenueAvailable($venueId, $date, $startTime, $endTime, $excludeBookingId = null) {
    global $pdo;
    
    $sql = "SELECT COUNT(*) FROM venue_bookings 
            WHERE venue_id = ? AND event_date = ? 
            AND status IN ('pending', 'approved')
            AND ((start_time <= ? AND end_time > ?) 
                 OR (start_time < ? AND end_time >= ?) 
                 OR (start_time >= ? AND end_time <= ?))";
    
    if ($excludeBookingId) {
        $sql .= " AND id != ?";
    }
    
    $stmt = $pdo->prepare($sql);
    
    if ($excludeBookingId) {
        $stmt->execute([$venueId, $date, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime, $excludeBookingId]);
    } else {
        $stmt->execute([$venueId, $date, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
    }
    
    return $stmt->fetchColumn() == 0;
}

// Get venue details
function getVenueDetails($venueId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ?");
    $stmt->execute([$venueId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get user details
function getUserDetails($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get dashboard URL based on user role
function getDashboardUrl($role) {
    $dashboardUrls = [
        'student' => 'student_dashboard.php',
        'staff' => 'staff_dashboard.php',
        'admin' => 'admin_dashboard.php',
        'superadmin' => 'super_admin_dashboard.php',
        'printingadmin' => 'printing_admin_dashboard.php',
        'cateringadmin' => 'catering_admin_dashboard.php',
        'venueadmin' => 'venue_admin_dashboard.php'
    ];
    
    return isset($dashboardUrls[$role]) ? $dashboardUrls[$role] : 'index.html';
}

// Get printing settings from database
function getPrintingSettings() {
    global $pdo;
    
    $settings = [];
    try {
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM printing_settings");
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        error_log("Error fetching printing settings: " . $e->getMessage());
    }
    
    // Return settings with defaults
    return [
        'bw_price' => isset($settings['bw_price']) ? floatval($settings['bw_price']) : 2.00,
        'color_price' => isset($settings['color_price']) ? floatval($settings['color_price']) : 3.00,
        'allowed_document_types' => isset($settings['allowed_document_types']) ? 
            json_decode($settings['allowed_document_types'], true) : ['pdf', 'doc', 'docx', 'txt'],
        'max_file_size_mb' => isset($settings['max_file_size_mb']) ? intval($settings['max_file_size_mb']) : 10,
        'daily_print_limit' => isset($settings['daily_print_limit']) ? intval($settings['daily_print_limit']) : 100,
        'monthly_print_limit' => isset($settings['monthly_print_limit']) ? intval($settings['monthly_print_limit']) : 1000,
        'max_pages_per_job' => isset($settings['max_pages_per_job']) ? intval($settings['max_pages_per_job']) : 50
    ];
}
?>
