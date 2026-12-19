<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('printingadmin')) {
    redirect('index.html');
}

$full_name = $_SESSION['full_name'];
$user_id = $_SESSION['user_id'];

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_prices':
                $bw_price = floatval($_POST['bw_price']);
                $color_price = floatval($_POST['color_price']);
                
                // Update prices in database (assuming a settings table exists)
                $stmt = $pdo->prepare("INSERT INTO printing_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                
                if ($stmt->execute(['bw_price', $bw_price, $bw_price]) && 
                    $stmt->execute(['color_price', $color_price, $color_price])) {
                    $message = "Printing prices updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating printing prices.";
                    $message_type = 'error';
                }
                break;
                
            case 'add_location':
                $location_name = sanitizeInput($_POST['location_name']);
                $location_address = sanitizeInput($_POST['location_address']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("INSERT INTO printing_locations (name, address, is_active, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
                if ($stmt->execute([$location_name, $location_address, $is_active])) {
                    $message = "Printing location added successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error adding printing location.";
                    $message_type = 'error';
                }
                break;
                
            case 'toggle_location_status':
                $location_id = intval($_POST['location_id']);
                $new_status = intval($_POST['new_status']);
                
                $stmt = $pdo->prepare("UPDATE printing_locations SET is_active = ? WHERE id = ?");
                if ($stmt->execute([$new_status, $location_id])) {
                    $status_text = $new_status ? 'enabled' : 'disabled';
                    $message = "Location {$status_text} successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating location status.";
                    $message_type = 'error';
                }
                break;
                
            case 'update_location':
                $location_id = intval($_POST['location_id']);
                $location_name = sanitizeInput($_POST['location_name']);
                $location_address = sanitizeInput($_POST['location_address']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE printing_locations SET name = ?, address = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$location_name, $location_address, $is_active, $location_id])) {
                    $message = "Location updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating location.";
                    $message_type = 'error';
                }
                break;
                
            case 'update_document_types':
                $allowed_types = $_POST['allowed_types'];
                $max_file_size = intval($_POST['max_file_size']);
                
                $stmt = $pdo->prepare("INSERT INTO printing_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                
                if ($stmt->execute(['allowed_document_types', json_encode($allowed_types), json_encode($allowed_types)]) &&
                    $stmt->execute(['max_file_size_mb', $max_file_size, $max_file_size])) {
                    $message = "Document type settings updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating document type settings.";
                    $message_type = 'error';
                }
                break;
                
            case 'update_limits':
                $daily_limit = intval($_POST['daily_limit']);
                $monthly_limit = intval($_POST['monthly_limit']);
                $max_pages_per_job = intval($_POST['max_pages_per_job']);
                
                $stmt = $pdo->prepare("INSERT INTO printing_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                
                if ($stmt->execute(['daily_print_limit', $daily_limit, $daily_limit]) &&
                    $stmt->execute(['monthly_print_limit', $monthly_limit, $monthly_limit]) &&
                    $stmt->execute(['max_pages_per_job', $max_pages_per_job, $max_pages_per_job])) {
                    $message = "Print limits updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating print limits.";
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get current settings
$current_settings = [];
try {
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM printing_settings");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Table doesn't exist yet, use default values
    $current_settings = [];
}

// Get printing locations
$locations = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM printing_locations ORDER BY created_at DESC");
    $stmt->execute();
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet, use empty array
    $locations = [];
}

// Default values
$bw_price = $current_settings['bw_price'] ?? 2.00;
$color_price = $current_settings['color_price'] ?? 3.00;
$allowed_types = json_decode($current_settings['allowed_document_types'] ?? '["pdf", "doc", "docx", "txt"]', true);
$max_file_size = $current_settings['max_file_size_mb'] ?? 10;
$daily_limit = $current_settings['daily_print_limit'] ?? 100;
$monthly_limit = $current_settings['monthly_print_limit'] ?? 1000;
$max_pages_per_job = $current_settings['max_pages_per_job'] ?? 50;

require_once 'header_printing_admin_dashboard.php';
?>

<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Header Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Printing Settings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Configure printing system options and preferences</p>
        </div>

        <?php if ($message): ?>
            <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background: <?= $message_type === 'success' ? '#d4edda' : '#f8d7da' ?>; color: <?= $message_type === 'success' ? '#155724' : '#721c24' ?>; border: 1px solid <?= $message_type === 'success' ? '#c3e6cb' : '#f5c6cb' ?>;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($current_settings) && empty($locations)): ?>
            <div style="padding: 20px; margin-bottom: 20px; border-radius: 8px; background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; text-align: center;">
                <h4 style="margin: 0 0 10px 0;">⚠️ Database Tables Not Set Up</h4>
                <p style="margin: 0 0 15px 0;">The printing system database tables haven't been created yet. Please run the setup script first.</p>
                <a href="setup_printing_database.php" style="display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 6px; font-weight: 600;">Setup Database Tables</a>
            </div>
        <?php endif; ?>

        <!-- Settings Grid -->
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 25px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            
            <!-- Pricing Settings -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-dollar-sign" style="font-size: 1.5em; color: white;"></i>
                    </div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Pricing Configuration</h3>
                </div>
                
                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="update_prices">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Black & White (per page)</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #666;">K</span>
                            <input type="number" name="bw_price" value="<?= $bw_price ?>" step="0.01" min="0" style="width: 100%; padding: 12px 12px 12px 30px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Color (per page)</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #666;">K</span>
                            <input type="number" name="color_price" value="<?= $color_price ?>" step="0.01" min="0" style="width: 100%; padding: 12px 12px 12px 30px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                        </div>
                    </div>
                    
                    <button type="submit" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        Update Pricing
                    </button>
                </form>
            </div>

            <!-- Document Type Settings -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-file-alt" style="font-size: 1.5em; color: white;"></i>
                    </div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Document Types</h3>
                </div>
                
                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="update_document_types">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Allowed File Types</label>
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                            <?php
                            $file_types = ['pdf', 'doc', 'docx', 'txt', 'rtf', 'odt', 'pages', 'key', 'ppt', 'pptx'];
                            foreach ($file_types as $type):
                            ?>
                                <label style="display: flex; align-items: center; cursor: pointer;">
                                    <input type="checkbox" name="allowed_types[]" value="<?= $type ?>" <?= in_array($type, $allowed_types) ? 'checked' : '' ?> style="margin-right: 8px;">
                                    <span style="font-weight: 500; color: #333;"><?= strtoupper($type) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Maximum File Size (MB)</label>
                        <input type="number" name="max_file_size" value="<?= $max_file_size ?>" min="1" max="100" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                    </div>
                    
                    <button type="submit" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        Update Document Settings
                    </button>
                </form>
            </div>

            <!-- Print Limits -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-line" style="font-size: 1.5em; color: white;"></i>
                    </div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Print Limits</h3>
                </div>
                
                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="update_limits">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Daily Print Limit (pages)</label>
                        <input type="number" name="daily_limit" value="<?= $daily_limit ?>" min="1" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Monthly Print Limit (pages)</label>
                        <input type="number" name="monthly_limit" value="<?= $monthly_limit ?>" min="1" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Max Pages Per Job</label>
                        <input type="number" name="max_pages_per_job" value="<?= $max_pages_per_job ?>" min="1" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                    </div>
                    
                    <button type="submit" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        Update Print Limits
                    </button>
                </form>
            </div>

            <!-- Location Management -->
            <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-map-marker-alt" style="font-size: 1.5em; color: white;"></i>
                    </div>
                    <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">Printing Locations</h3>
                </div>
                
                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="add_location">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Location Name</label>
                        <input type="text" name="location_name" placeholder="e.g., Main Library, Computer Lab" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Address/Description</label>
                        <textarea name="location_address" placeholder="Location details or address" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease; resize: vertical; min-height: 80px;" required></textarea>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: flex; align-items: center; cursor: pointer;">
                            <input type="checkbox" name="is_active" checked style="margin-right: 8px;">
                            <span style="font-weight: 500; color: #333;">Active Location</span>
                        </label>
                    </div>
                    
                    <button type="submit" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        Add Location
                    </button>
                </form>
            </div>
        </div>

        <!-- Current Locations Table -->
        <?php if (!empty($locations)): ?>
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <h3 style="margin: 0 0 20px 0; color: #333; font-size: 1.3em; font-weight: 600;">Current Printing Locations</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 10px; overflow: hidden;">
                    <thead>
                        <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <th style="padding: 15px; text-align: left; font-weight: 600;">Location Name</th>
                            <th style="padding: 15px; text-align: left; font-weight: 600;">Address/Description</th>
                            <th style="padding: 15px; text-align: center; font-weight: 600;">Status</th>
                            <th style="padding: 15px; text-align: center; font-weight: 600;">Created</th>
                            <th style="padding: 15px; text-align: center; font-weight: 600;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($locations as $location): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 15px; font-weight: 600; color: #333;"><?= htmlspecialchars($location['name']) ?></td>
                            <td style="padding: 15px; color: #666;"><?= htmlspecialchars($location['address']) ?></td>
                            <td style="padding: 15px; text-align: center;">
                                <span style="padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: <?= $location['is_active'] ? '#d4edda' : '#f8d7da' ?>; color: <?= $location['is_active'] ? '#155724' : '#721c24' ?>;">
                                    <?= $location['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td style="padding: 15px; text-align: center; color: #666; font-size: 14px;">
                                <?= date('M j, Y', strtotime($location['created_at'])) ?>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <div style="display: flex; gap: 8px; justify-content: center;">
                                    <!-- Edit Button -->
                                    <button onclick="openEditModal(<?= $location['id'] ?>, '<?= htmlspecialchars($location['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($location['address'], ENT_QUOTES) ?>', <?= $location['is_active'] ?>)" style="padding: 6px 12px; background: #17a2b8; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    
                                    <!-- Toggle Status Button -->
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="toggle_location_status">
                                        <input type="hidden" name="location_id" value="<?= $location['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $location['is_active'] ? '0' : '1' ?>">
                                        <button type="submit" style="padding: 6px 12px; background: <?= $location['is_active'] ? '#dc3545' : '#28a745' ?>; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                                            <i class="fas fa-<?= $location['is_active'] ? 'ban' : 'check' ?>"></i> <?= $location['is_active'] ? 'Disable' : 'Enable' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- System Information -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                    <i class="fas fa-info-circle" style="font-size: 1.5em; color: white;"></i>
                </div>
                <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;">System Information</h3>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background:rgb(242, 243, 243); border-radius: 10px;">
                    <div style="font-size: 2em; font-weight: bold; color: #667eea; margin-bottom: 5px;"><?= count($locations) ?></div>
                    <div style="color: #666; font-weight: 500;">Printing Locations</div>
                </div>
                
                <div style="text-align: center; padding: 20px; background:rgb(242, 243, 243); border-radius: 10px;">
                    <div style="font-size: 2em; font-weight: bold; color: #28a745; margin-bottom: 5px;">K<?= number_format($bw_price, 2) ?></div>
                    <div style="color: #666; font-weight: 500;">B&W Price/Page</div>
                </div>
                
                <div style="text-align: center; padding: 20px; background:rgb(242, 243, 243); border-radius: 10px;">
                    <div style="font-size: 2em; font-weight: bold; color: #e74c3c; margin-bottom: 5px;">K<?= number_format($color_price, 2) ?></div>
                    <div style="color: #666; font-weight: 500;">Color Price/Page</div>
                </div>
                
                <div style="text-align: center; padding: 20px; background:rgb(242, 243, 243); border-radius: 10px;">
                    <div style="font-size: 2em; font-weight: bold; color: #17a2b8; margin-bottom: 5px;"><?= $max_file_size ?>MB</div>
                    <div style="color: #666; font-weight: 500;">Max File Size</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Location Modal -->
<div id="editLocationModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h3 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Edit Printing Location</h3>
            <button onclick="closeEditModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
        </div>
        
        <form method="POST" id="editLocationForm">
            <input type="hidden" name="action" value="update_location">
            <input type="hidden" name="location_id" id="edit_location_id">
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Location Name</label>
                <input type="text" name="location_name" id="edit_location_name" placeholder="e.g., Main Library, Computer Lab" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" required>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Address/Description</label>
                <textarea name="location_address" id="edit_location_address" placeholder="Location details or address" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease; resize: vertical; min-height: 80px;" required></textarea>
            </div>
            
            <div style="margin-bottom: 25px;">
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="edit_is_active" style="margin-right: 8px;">
                    <span style="font-weight: 500; color: #333;">Active Location</span>
                </label>
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button type="submit" style="flex: 1; padding: 12px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    Update Location
                </button>
                <button type="button" onclick="closeEditModal()" style="flex: 1; padding: 12px; background: #6c757d; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(locationId, locationName, locationAddress, isActive) {
    document.getElementById('edit_location_id').value = locationId;
    document.getElementById('edit_location_name').value = locationName;
    document.getElementById('edit_location_address').value = locationAddress;
    document.getElementById('edit_is_active').checked = isActive == 1;
    document.getElementById('editLocationModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editLocationModal').style.display = 'none';
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    var modal = document.getElementById('editLocationModal');
    if (event.target == modal) {
        closeEditModal();
    }
}
</script>

<?php require_once 'footer.php'; ?>


