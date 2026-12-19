<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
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

// Check if action and request_id are provided
if (!isset($_POST['action']) || !isset($_POST['request_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$action = $_POST['action'];
$request_id = (int)$_POST['request_id'];

if ($action === 'hide') {
    try {
        // First check if the is_hidden column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'is_hidden'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE printing_requests ADD COLUMN is_hidden TINYINT(1) DEFAULT 0");
        }
        
        // Check if hidden_at column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'hidden_at'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE printing_requests ADD COLUMN hidden_at TIMESTAMP NULL");
        }
        
        // Check if hidden_by column exists, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'hidden_by'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE printing_requests ADD COLUMN hidden_by INT NULL");
        }
        
        // Check if the request exists and is not already hidden
        $stmt = $pdo->prepare("
            SELECT id, status, is_hidden 
            FROM printing_requests 
            WHERE id = ? AND (is_hidden = 0 OR is_hidden IS NULL)
        ");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$request) {
            echo json_encode(['success' => false, 'message' => 'Request not found or already hidden']);
            exit();
        }
        
        // Hide the request by setting is_hidden = 1
        $stmt = $pdo->prepare("
            UPDATE printing_requests 
            SET is_hidden = 1, hidden_at = NOW(), hidden_by = ? 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $request_id]);
        
        if ($stmt->rowCount() > 0) {
            // Try to log the action if logs table exists
            try {
                $checkTable = $pdo->query("SHOW TABLES LIKE 'printing_request_logs'");
                if ($checkTable->rowCount() == 0) {
                    // Create the logs table if it doesn't exist
                    $pdo->exec("
                        CREATE TABLE printing_request_logs (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            request_id INT NOT NULL,
                            action VARCHAR(50) NOT NULL,
                            admin_id INT NOT NULL,
                            details TEXT,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX (request_id),
                            INDEX (admin_id)
                        )
                    ");
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO printing_request_logs (request_id, action, admin_id, details, created_at) 
                    VALUES (?, 'hidden', ?, ?, NOW())
                ");
                $details = "Request hidden from dashboard by admin " . $_SESSION['full_name'];
                $stmt->execute([$request_id, $_SESSION['user_id'], $details]);
            } catch (PDOException $logError) {
                // Log error but don't fail the main operation
                error_log("Error logging printing request action: " . $logError->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Request hidden successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to hide request']);
        }
        
    } catch (PDOException $e) {
        error_log("Error hiding printing request: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    }
    
} elseif ($action === 'restore') {
    try {
        // Restore the request by setting is_hidden = 0
        $stmt = $pdo->prepare("
            UPDATE printing_requests 
            SET is_hidden = 0, hidden_at = NULL, hidden_by = NULL 
            WHERE id = ?
        ");
        $stmt->execute([$request_id]);
        
        if ($stmt->rowCount() > 0) {
            // Try to log the action if logs table exists
            try {
                $checkTable = $pdo->query("SHOW TABLES LIKE 'printing_request_logs'");
                if ($checkTable->rowCount() > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO printing_request_logs (request_id, action, admin_id, details, created_at) 
                        VALUES (?, 'restored', ?, ?, NOW())
                    ");
                    $details = "Request restored to dashboard by admin " . $_SESSION['full_name'];
                    $stmt->execute([$request_id, $_SESSION['user_id'], $details]);
                }
            } catch (PDOException $logError) {
                // Log error but don't fail the main operation
                error_log("Error logging printing request action: " . $logError->getMessage());
            }
            
            echo json_encode(['success' => true, 'message' => 'Request restored successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to restore request']);
        }
        
    } catch (PDOException $e) {
        error_log("Error restoring printing request: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    }
    
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
