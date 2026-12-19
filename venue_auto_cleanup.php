<?php
/**
 * Venue Auto Cleanup Script
 * This script should be run by a cron job daily at midnight
 * Example cron job: 0 0 * * * /usr/bin/php /path/to/venue_auto_cleanup.php
 */

require_once 'db.php';

try {
    // Get all cleanup settings from admins
    $stmt = $pdo->prepare("
        SELECT admin_id, cleanup_days, cleanup_statuses, auto_cleanup 
        FROM venue_cleanup_settings 
        WHERE auto_cleanup = 1
    ");
    $stmt->execute();
    $cleanup_settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_hidden = 0;
    
    foreach ($cleanup_settings as $setting) {
        if (empty($setting['cleanup_statuses'])) {
            continue;
        }
        
        $cleanup_statuses = json_decode($setting['cleanup_statuses'], true);
        if (empty($cleanup_statuses)) {
            continue;
        }
        
        $cleanup_days = (int)$setting['cleanup_days'];
        if ($cleanup_days <= 0) {
            continue;
        }
        
        // Build the status placeholders for the query
        $status_placeholders = str_repeat('?,', count($cleanup_statuses) - 1) . '?';
        
        // Hide old records based on settings
        $stmt = $pdo->prepare("
            UPDATE venue_bookings 
            SET is_hidden = 1, hidden_at = NOW(), hidden_by = ? 
            WHERE status IN ($status_placeholders) 
            AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            AND is_hidden = 0
        ");
        
        $params = array_merge([$setting['admin_id']], $cleanup_statuses, [$cleanup_days]);
        $stmt->execute($params);
        
        $affected_rows = $stmt->rowCount();
        $total_hidden += $affected_rows;
        
        // Log the cleanup action
        if ($affected_rows > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO venue_cleanup_logs (admin_id, cleanup_days, cleanup_statuses, records_hidden, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $setting['admin_id'], 
                $cleanup_days, 
                $setting['cleanup_statuses'], 
                $affected_rows
            ]);
        }
    }
    
    // Log the overall cleanup summary
    $log_message = "Auto cleanup completed at " . date('Y-m-d H:i:s') . ". Total records hidden: $total_hidden";
    error_log($log_message);
    
    // Output for cron job logging
    echo $log_message . "\n";
    
} catch (PDOException $e) {
    $error_message = "Error in venue auto cleanup: " . $e->getMessage();
    error_log($error_message);
    echo $error_message . "\n";
    exit(1);
} catch (Exception $e) {
    $error_message = "Unexpected error in venue auto cleanup: " . $e->getMessage();
    error_log($error_message);
    echo $error_message . "\n";
    exit(1);
}

echo "Venue auto cleanup completed successfully.\n";
?>
