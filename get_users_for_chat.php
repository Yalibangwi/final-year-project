<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['user_role'] ?? 'student';

try {
    // Get all users except the current user, organized by role
    $stmt = $pdo->prepare("
        SELECT 
            id,
            full_name,
            email,
            role,
            profile_image,
            COALESCE(os.is_online, FALSE) as is_online,
            os.last_seen
        FROM users u
        LEFT JOIN user_online_status os ON u.id = os.user_id
        WHERE u.id != ?
        ORDER BY 
            CASE role 
                WHEN 'superadmin' THEN 1
                WHEN 'printingadmin' THEN 2
                WHEN 'cateringadmin' THEN 3
                WHEN 'venueadmin' THEN 4
                WHEN 'staff' THEN 5
                WHEN 'student' THEN 6
                ELSE 7
            END,
            u.full_name ASC
    ");
    
    $stmt->execute([$current_user_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group users by role
    $grouped_users = [];
    $role_labels = [
        'superadmin' => 'Super Administrators',
        'printingadmin' => 'Printing Administrators',
        'cateringadmin' => 'Catering Administrators', 
        'venueadmin' => 'Venue Administrators',
        'staff' => 'Staff Members',
        'student' => 'Students'
    ];
    
    foreach ($users as $user) {
        $role = $user['role'];
        if (!isset($grouped_users[$role])) {
            $grouped_users[$role] = [
                'label' => $role_labels[$role] ?? ucfirst($role),
                'users' => []
            ];
        }
        
        // Format user data
        $grouped_users[$role]['users'][] = [
            'id' => $user['id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['profile_image'] ? './uploads/profile_images/' . $user['profile_image'] : './uploads/profile_images/default-avatar.png',
            'is_online' => (bool)$user['is_online'],
            'last_seen' => $user['last_seen']
        ];
    }
    
    // Get recent conversations for quick access
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id
                ELSE m.sender_id
            END as user_id,
            u.full_name,
            u.email,
            u.role,
            u.profile_image,
            COALESCE(os.is_online, FALSE) as is_online,
            MAX(m.created_at) as last_message_time,
            COUNT(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 END) as unread_count
        FROM messages m
        JOIN users u ON (
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id = u.id
                ELSE m.sender_id = u.id
            END
        )
        LEFT JOIN user_online_status os ON u.id = os.user_id
        WHERE m.sender_id = ? OR m.receiver_id = ?
        GROUP BY user_id, u.full_name, u.email, u.role, u.profile_image, os.is_online
        ORDER BY last_message_time DESC
        LIMIT 10
    ");
    
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $recent_conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format recent conversations
    $formatted_recent = [];
    foreach ($recent_conversations as $conv) {
        $formatted_recent[] = [
            'id' => $conv['user_id'],
            'name' => $conv['full_name'],
            'email' => $conv['email'],
            'role' => $conv['role'],
            'avatar' => $conv['profile_image'] ? './uploads/profile_images/' . $conv['profile_image'] : './uploads/profile_images/default-avatar.png',
            'is_online' => (bool)$conv['is_online'],
            'last_message_time' => $conv['last_message_time'],
            'unread_count' => (int)$conv['unread_count']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'grouped_users' => $grouped_users,
        'recent_conversations' => $formatted_recent,
        'current_user' => [
            'id' => $current_user_id,
            'role' => $current_user_role
        ]
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
