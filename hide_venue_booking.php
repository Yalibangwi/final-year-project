<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has venue admin role
if (!isLoggedIn() || !hasRole('venueadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Check if action and booking_id are provided
if (!isset($_POST['action']) || !isset($_POST['booking_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$action = $_POST['action'];
$booking_id = (int)$_POST['booking_id'];

if ($action === 'hide') {
    try {
        // First check if the is_hidden column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'is_hidden'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE venue_bookings ADD COLUMN is_hidden TINYINT(1) DEFAULT 0");
        }
        
        // Check if hidden_at column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'hidden_at'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE venue_bookings ADD COLUMN hidden_at TIMESTAMP NULL");
        }
        
        // Check if hidden_by column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'hidden_by'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE venue_bookings ADD COLUMN hidden_by INT NULL");
        }
        
        // Check if the booking exists and is not already hidden
        $stmt = $pdo->prepare("
            SELECT id, status, is_hidden 
            FROM venue_bookings 
            WHERE id = ? AND (is_hidden = 0 OR is_hidden IS NULL)
        ");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            echo json_encode(['success' => false, 'message' => 'Booking not found or already hidden']);
            exit();
        }
        
        // Hide the booking by setting is_hidden = 1
        $stmt = $pdo->prepare("
            UPDATE venue_bookings 
            SET is_hidden = 1, hidden_at = NOW(), hidden_by = ? 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $booking_id]);
        
        if ($stmt->rowCount() > 0) {
            // Try to log the action if logs table exists
            try {
                $checkTable = $pdo->query("SHOW TABLES LIKE 'venue_booking_logs'");
                if ($checkTable->rowCount() == 0) {
                    // Create the logs table if it doesn't exist
                    $pdo->exec("
                        CREATE TABLE venue_booking_logs (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            booking_id INT NOT NULL,
                            action VARCHAR(50) NOT NULL,
                            admin_id INT NOT NULL,
                            details TEXT,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX (booking_id),
                            INDEX (admin_id)
                        )
                    ");
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO venue_booking_logs (booking_id, action, admin_id, details, created_at) 
                    VALUES (?, 'hidden', ?, ?, NOW())
                ");
                $details = "Booking hidden from dashboard by admin " . $_SESSION['full_name'];
                $stmt->execute([$booking_id, $_SESSION['user_id'], $details]);
            } catch (PDOException $logError) {
                // Log error but don't fail the main operation
                error_log("Error logging venue booking action: " . $logError->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Booking hidden successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to hide booking']);
        }
        
    } catch (PDOException $e) {
        error_log("Error hiding venue booking: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    }
    
} elseif ($action === 'restore') {
    try {
        // Restore the booking by setting is_hidden = 0
        $stmt = $pdo->prepare("
            UPDATE venue_bookings 
            SET is_hidden = 0, hidden_at = NULL, hidden_by = NULL 
            WHERE id = ?
        ");
        $stmt->execute([$booking_id]);
        
        if ($stmt->rowCount() > 0) {
            // Try to log the action if logs table exists
            try {
                $checkTable = $pdo->query("SHOW TABLES LIKE 'venue_booking_logs'");
                if ($checkTable->rowCount() > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO venue_booking_logs (booking_id, action, admin_id, details, created_at) 
                        VALUES (?, 'restored', ?, ?, NOW())
                    ");
                    $details = "Booking restored to dashboard by admin " . $_SESSION['full_name'];
                    $stmt->execute([$booking_id, $_SESSION['user_id'], $details]);
                }
            } catch (PDOException $logError) {
                // Log error but don't fail the main operation
                error_log("Error logging venue booking action: " . $logError->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Booking restored successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to restore booking']);
        }
        
    } catch (PDOException $e) {
        error_log("Error restoring venue booking: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    }
    
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
