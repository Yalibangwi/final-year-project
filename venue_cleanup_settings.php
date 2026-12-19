<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has venue admin role
if (!isLoggedIn() || !hasRole('venueadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_cleanup_settings':
                if (!$tableExists) {
                    $error_message = "Cleanup settings table does not exist. Please run the database setup script first.";
                    break;
                }
                
                $cleanup_days = (int)$_POST['cleanup_days'];
                $cleanup_statuses = $_POST['cleanup_statuses'] ?? [];
                $auto_cleanup = isset($_POST['auto_cleanup']) ? 1 : 0;
                
                // Update settings in database
                $stmt = $pdo->prepare("
                    INSERT INTO venue_cleanup_settings (admin_id, cleanup_days, cleanup_statuses, auto_cleanup, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                    cleanup_days = VALUES(cleanup_days),
                    cleanup_statuses = VALUES(cleanup_statuses),
                    auto_cleanup = VALUES(auto_cleanup),
                    updated_at = NOW()
                ");
                
                $cleanup_statuses_json = json_encode($cleanup_statuses);
                $stmt->execute([$user_id, $cleanup_days, $cleanup_statuses_json, $auto_cleanup]);
                
                $success_message = "Cleanup settings updated successfully!";
                break;
                
            case 'run_cleanup_now':
                if (!$tableExists || !$columnExists) {
                    $error_message = "Required database structure not found. Please run the database setup script first.";
                    break;
                }
                
                // Run cleanup immediately
                $cleanup_days = (int)$_POST['cleanup_days'];
                $cleanup_statuses = $_POST['cleanup_statuses'] ?? [];
                
                if (!empty($cleanup_statuses)) {
                    $status_placeholders = str_repeat('?,', count($cleanup_statuses) - 1) . '?';
                    $stmt = $pdo->prepare("
                        UPDATE venue_bookings 
                        SET is_hidden = 1 
                        WHERE status IN ($status_placeholders) 
                        AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
                        AND is_hidden = 0
                    ");
                    
                    $params = array_merge($cleanup_statuses, [$cleanup_days]);
                    $stmt->execute($params);
                    
                    $affected_rows = $stmt->rowCount();
                    $success_message = "Cleanup completed! Hidden $affected_rows old records.";
                }
                break;
        }
    }
}

// Check if venue_cleanup_settings table exists
$tableExists = false;
try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'venue_cleanup_settings'");
    $tableExists = $checkTable->rowCount() > 0;
} catch (Exception $e) {
    $tableExists = false;
}

// Get current cleanup settings
$current_settings = ['cleanup_days' => 14, 'cleanup_statuses' => '["completed", "cancelled", "declined"]', 'auto_cleanup' => true];
if ($tableExists) {
    $stmt = $pdo->prepare("
        SELECT cleanup_days, cleanup_statuses, auto_cleanup 
        FROM venue_cleanup_settings 
        WHERE admin_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        $current_settings = $result;
    }
}

// Check if is_hidden column exists in venue_bookings
$columnExists = false;
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'is_hidden'");
    $columnExists = $checkColumn->rowCount() > 0;
} catch (Exception $e) {
    $columnExists = false;
}

// Get statistics
if ($columnExists) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_bookings,
            COUNT(CASE WHEN is_hidden = 1 THEN 1 END) as hidden_bookings,
            COUNT(CASE WHEN is_hidden = 0 THEN 1 END) as visible_bookings
        FROM venue_bookings
    ");
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get hidden records by status
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) as count
        FROM venue_bookings 
        WHERE is_hidden = 1 
        GROUP BY status
    ");
    $stmt->execute();
    $hidden_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fallback statistics without is_hidden column
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_bookings FROM venue_bookings");
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['hidden_bookings'] = 0;
    $stats['visible_bookings'] = $stats['total_bookings'];
    $hidden_by_status = [];
}

require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Cleanup Settings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Configure automatic cleanup and manage hidden records</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; text-align: center;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-calendar" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Total Bookings</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #007bff; margin: 0;"><?= number_format($stats['total_bookings']) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; text-align: center;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-eye" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Visible Records</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #28a745; margin: 0;"><?= number_format($stats['visible_bookings']) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; text-align: center;">
                <div style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-eye-slash" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 1em; font-weight: 600;">Hidden Records</h3>
                <p style="font-size: 1.8em; font-weight: bold; color: #6c757d; margin: 0;"><?= number_format($stats['hidden_bookings']) ?></p>
            </div>
        </div>

        <!-- Cleanup Settings Form -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Automatic Cleanup Configuration</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <input type="hidden" name="action" value="update_cleanup_settings">
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Cleanup After (Days)</label>
                    <select name="cleanup_days" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="7" <?= ($current_settings['cleanup_days'] ?? 14) == 7 ? 'selected' : '' ?>>7 Days</option>
                        <option value="14" <?= ($current_settings['cleanup_days'] ?? 14) == 14 ? 'selected' : '' ?>>14 Days</option>
                        <option value="30" <?= ($current_settings['cleanup_days'] ?? 14) == 30 ? 'selected' : '' ?>>30 Days</option>
                        <option value="60" <?= ($current_settings['cleanup_days'] ?? 14) == 60 ? 'selected' : '' ?>>60 Days</option>
                        <option value="90" <?= ($current_settings['cleanup_days'] ?? 14) == 90 ? 'selected' : '' ?>>90 Days</option>
                    </select>
                    <small style="color: #6c757d; font-size: 12px;">Records older than this will be automatically hidden</small>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Statuses to Cleanup</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                            <input type="checkbox" name="cleanup_statuses[]" value="completed" <?= in_array('completed', json_decode($current_settings['cleanup_statuses'] ?? '[]', true)) ? 'checked' : '' ?>>
                            Completed
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                            <input type="checkbox" name="cleanup_statuses[]" value="declined" <?= in_array('declined', json_decode($current_settings['cleanup_statuses'] ?? '[]', true)) ? 'checked' : '' ?>>
                            Declined
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                            <input type="checkbox" name="cleanup_statuses[]" value="cancelled" <?= in_array('cancelled', json_decode($current_settings['cleanup_statuses'] ?? '[]', true)) ? 'checked' : '' ?>>
                            Cancelled
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                            <input type="checkbox" name="cleanup_statuses[]" value="approved" <?= in_array('approved', json_decode($current_settings['cleanup_statuses'] ?? '[]', true)) ? 'checked' : '' ?>>
                            Approved (Old)
                        </label>
                    </div>
                </div>
                
                <div style="grid-column: 1 / -1;">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; color: #333;">
                        <input type="checkbox" name="auto_cleanup" <?= ($current_settings['auto_cleanup'] ?? 0) ? 'checked' : '' ?>>
                        Enable Automatic Cleanup
                    </label>
                    <small style="color: #6c757d; font-size: 12px; margin-left: 24px;">System will automatically hide old records based on your settings</small>
                </div>
                
                <div style="grid-column: 1 / -1; display: flex; gap: 15px;">
                    <button type="submit" style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-save" style="margin-right: 8px;"></i>Save Settings
                    </button>
                    
                    <button type="submit" name="action" value="run_cleanup_now" style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-broom" style="margin-right: 8px;"></i>Run Cleanup Now
                    </button>
                </div>
            </form>
        </div>

        <!-- Hidden Records Summary -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Hidden Records Summary</h2>
            </div>
            
            <?php if (!empty($hidden_by_status)): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <?php foreach ($hidden_by_status as $status): ?>
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center;">
                            <div style="font-size: 2em; font-weight: bold; color: #6c757d;"><?= number_format($status['count']) ?></div>
                            <div style="font-size: 14px; color: #6c757d; text-transform: capitalize;"><?= htmlspecialchars($status['status']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-eye" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No hidden records found.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Information Panel -->
        <div style="background: #e7f3ff; padding: 25px; border-radius: 15px; border: 1px solid #b3d9ff;">
            <div style="display: flex; align-items: flex-start; gap: 15px;">
                <i class="fas fa-info-circle" style="font-size: 1.5em; color: #0066cc; margin-top: 2px;"></i>
                <div>
                    <h3 style="margin: 0 0 15px 0; color: #0066cc; font-size: 1.2em;">How Cleanup Works</h3>
                    <ul style="margin: 0; padding-left: 20px; color: #0066cc;">
                        <li><strong>Hidden vs Deleted:</strong> Records are hidden from the dashboard but remain in the database</li>
                        <li><strong>Automatic Cleanup:</strong> Runs daily at midnight to hide old records based on your settings</li>
                        <li><strong>Manual Cleanup:</strong> Use "Run Cleanup Now" to immediately hide old records</li>
                        <li><strong>Data Recovery:</strong> Hidden records can be restored by changing their status or using the restore function</li>
                        <li><strong>Performance:</strong> Hidden records improve dashboard performance by reducing displayed data</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
