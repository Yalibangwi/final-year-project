<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_role'] ?? 'staff';

try {
    // Fetch notifications based on user type
    $notifications = [];
    
    if ($user_type === 'staff' || $user_type === 'student') {
        // For staff/students - get notifications from the notifications table
        $stmt = $pdo->prepare("
            SELECT 
                id,
                type,
                title,
                message,
                read_status,
                created_at
            FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'printingadmin') {
        // For printing admin - get notifications about new printing requests
        $stmt = $pdo->prepare("
            SELECT 
                'printing' as type,
                'New Printing Request' as title,
                CONCAT('New printing request from ', u.full_name, ' for \"', pr.document_name, '\"') as message,
                pr.created_at,
                'unread' as read_status
            FROM printing_requests pr
            JOIN users u ON pr.user_id = u.id
            WHERE pr.status = 'pending'
            AND pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY pr.created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'cateringadmin') {
        // For catering admin - get notifications about new catering requests
        $seen_requests = isset($_SESSION['seen_catering_requests']) && !empty($_SESSION['seen_catering_requests']) 
            ? implode(',', array_map('intval', $_SESSION['seen_catering_requests'])) 
            : '0';
            
        $stmt = $pdo->prepare("
            SELECT 
                cr.id as request_id,
                'catering' as type,
                'New Catering Request' as title,
                CONCAT('New catering request from ', u.full_name, ' for \"', cr.event_name, '\"') as message,
                cr.created_at,
                CASE 
                    WHEN cr.id IN ($seen_requests) 
                    THEN 'read' 
                    ELSE 'unread' 
                END as read_status
            FROM catering_requests cr
            JOIN users u ON cr.user_id = u.id
            WHERE cr.status = 'pending'
            AND cr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY cr.created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'venueadmin') {
        // For venue admin - get notifications about new venue booking requests
        $stmt = $pdo->prepare("
            SELECT 
                'venue' as type,
                'New Venue Booking' as title,
                CONCAT('New venue booking from ', u.full_name, ' for \"', vb.event_name, '\"') as message,
                vb.created_at,
                'unread' as read_status
            FROM venue_bookings vb
            JOIN users u ON vb.user_id = u.id
            WHERE vb.status = 'pending'
            AND vb.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY vb.created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif (in_array($user_type, ['staffadmin', 'superadmin'])) {
        // For staff_admin and super_admin - get notifications about all new requests
        $stmt = $pdo->prepare("
            SELECT 
                'printing' as type,
                'New Printing Request' as title,
                CONCAT('New printing request from ', u.full_name, ' for \"', pr.document_name, '\"') as message,
                pr.created_at,
                'unread' as read_status
            FROM printing_requests pr
            JOIN users u ON pr.user_id = u.id
            WHERE pr.status = 'pending'
            AND pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            UNION ALL
            
            SELECT 
                'catering' as type,
                'New Catering Request' as title,
                CONCAT('New catering request from ', u.full_name, ' for \"', cr.event_name, '\"') as message,
                cr.created_at,
                'unread' as read_status
            FROM catering_requests cr
            JOIN users u ON cr.user_id = u.id
            WHERE cr.status = 'pending'
            AND cr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            UNION ALL
            
            SELECT 
                'venue' as type,
                'New Venue Booking' as title,
                CONCAT('New venue booking from ', u.full_name, ' for \"', vb.event_name, '\"') as message,
                vb.created_at,
                'unread' as read_status
            FROM venue_bookings vb
            JOIN users u ON vb.user_id = u.id
            WHERE vb.status = 'pending'
            AND vb.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            ORDER BY created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Format the notifications for display
    $formatted_notifications = [];
    foreach ($notifications as $notification) {
        $time_ago = timeAgo($notification['created_at']);
        $read_status = $notification['read_status'] ?? 'unread';
        
        $formatted_notifications[] = [
            'id' => $notification['id'] ?? null,
            'request_id' => $notification['request_id'] ?? null,
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'time_ago' => $time_ago,
            'created_at' => $notification['created_at'],
            'read_status' => $read_status
        ];
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $formatted_notifications,
        'count' => count($formatted_notifications)
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

// Helper function to format time ago with natural language
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    // Handle negative time differences (future dates or timezone issues)
    if ($diff < 0) {
        return 'Just now';
    }
    
    if ($diff < 60) {
        return $diff . ' second' . ($diff > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 3600) { // 60 minutes = 3600 seconds
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) { // 24 hours = 86400 seconds
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) { // 7 days = 604800 seconds
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2419200) { // 4 weeks = 2419200 seconds
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) { // 12 months = 31536000 seconds
        $months = floor($diff / 2592000); // 30 days = 2592000 seconds
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}
?>
