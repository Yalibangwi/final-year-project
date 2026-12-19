<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('cateringadmin')) {
    redirect('index.html');
}

$full_name = $_SESSION['full_name'];
$user_id = $_SESSION['user_id'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_menu_item':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price = (float)$_POST['price'];
                $category = trim($_POST['category']);
                
                if (empty($name) || $price <= 0 || empty($category)) {
                    $error_message = "Please fill all fields correctly. Price must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO catering_menu (name, description, price, category) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $price, $category]);
                        $item_id = $pdo->lastInsertId();
                        
                        // Trigger menu change notification
                        $notification_data = json_encode(['action' => 'add', 'item_id' => $item_id]);
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, 'notify_menu_changes.php');
                        curl_setopt($ch, CURLOPT_POST, 1);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $notification_data);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_exec($ch);
                        curl_close($ch);
                        
                        $success_message = "Menu item added successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error adding menu item: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_menu_item':
                $item_id = (int)$_POST['item_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price = (float)$_POST['price'];
                $category = trim($_POST['category']);
                
                if (empty($name) || $price <= 0 || empty($category)) {
                    $error_message = "Please fill all fields correctly. Price must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE catering_menu SET name = ?, description = ?, price = ?, category = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $price, $category, $item_id]);
                        
                        // Trigger menu change notification
                        $notification_data = json_encode(['action' => 'update', 'item_id' => $item_id]);
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, 'notify_menu_changes.php');
                        curl_setopt($ch, CURLOPT_POST, 1);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $notification_data);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_exec($ch);
                        curl_close($ch);
                        
                        $success_message = "Menu item updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating menu item: " . $e->getMessage();
                    }
                }
                break;
                
            case 'toggle_availability':
                $item_id = (int)$_POST['item_id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status ? 0 : 1;
                
                try {
                    $stmt = $pdo->prepare("UPDATE catering_menu SET is_available = ? WHERE id = ?");
                    $stmt->execute([$new_status, $item_id]);
                    
                    // Trigger menu change notification
                    $action = $new_status ? 'enable' : 'disable';
                    $notification_data = json_encode(['action' => $action, 'item_id' => $item_id]);
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, 'notify_menu_changes.php');
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $notification_data);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_exec($ch);
                    curl_close($ch);
                    
                    $success_message = "Menu item availability updated successfully!";
                } catch (Exception $e) {
                    $error_message = "Error updating menu item availability: " . $e->getMessage();
                }
                break;
                
            case 'update_catering_settings':
                $min_notice_hours = (int)$_POST['min_notice_hours'];
                $max_guests = (int)$_POST['max_guests'];
                $delivery_fee = (float)$_POST['delivery_fee'];
                $service_charge = (float)$_POST['service_charge'];
                
                if ($min_notice_hours < 0 || $max_guests <= 0 || $delivery_fee < 0 || $service_charge < 0) {
                    $error_message = "Please enter valid values. All fields must be positive numbers.";
                } else {
                    try {
                        // Update or insert catering settings
                        $stmt = $pdo->prepare("INSERT INTO catering_settings (min_notice_hours, max_guests, delivery_fee, service_charge) 
                                             VALUES (?, ?, ?, ?) 
                                             ON DUPLICATE KEY UPDATE 
                                             min_notice_hours = VALUES(min_notice_hours),
                                             max_guests = VALUES(max_guests),
                                             delivery_fee = VALUES(delivery_fee),
                                             service_charge = VALUES(service_charge)");
                        $stmt->execute([$min_notice_hours, $max_guests, $delivery_fee, $service_charge]);
                        $success_message = "Catering settings updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating catering settings: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Get all menu items
try {
    $stmt = $pdo->query("SELECT * FROM catering_menu ORDER BY category, name");
    $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading menu items: " . $e->getMessage();
    $menu_items = [];
}

// Get catering settings
try {
    $stmt = $pdo->query("SELECT * FROM catering_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $settings = [
        'min_notice_hours' => 24,
        'max_guests' => 200,
        'delivery_fee' => 0,
        'service_charge' => 10
    ];
}

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Catering Settings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Manage menu items and catering service configurations</p>
        </div>

        <!-- Messages -->
        <?php if (isset($success_message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <!-- Catering Settings Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Service Configuration</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <input type="hidden" name="action" value="update_catering_settings">
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Minimum Notice (Hours)</label>
                    <input type="number" name="min_notice_hours" value="<?= htmlspecialchars($settings['min_notice_hours']) ?>" min="1" max="168" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <small style="color: #666;">Minimum hours before event to place order</small>
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Maximum Guests</label>
                    <input type="number" name="max_guests" value="<?= htmlspecialchars($settings['max_guests']) ?>" min="1" max="1000" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <small style="color: #666;">Maximum number of guests per order</small>
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Delivery Fee (K)</label>
                    <input type="number" name="delivery_fee" value="<?= htmlspecialchars($settings['delivery_fee']) ?>" min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <small style="color: #666;">Additional delivery charge</small>
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Service Charge (%)</label>
                    <input type="number" name="service_charge" value="<?= htmlspecialchars($settings['service_charge']) ?>" min="0" max="50" step="0.1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <small style="color: #666;">Percentage added to total bill</small>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <button type="submit" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-save"></i> Update Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Menu Management Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <div style="display: flex; align-items: center;">
                    <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                    <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Menu Management</h2>
                </div>
                <button onclick="openAddModal()" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-plus"></i> Add Menu Item
                </button>
            </div>
            
            <?php if (empty($menu_items)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-utensils" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No menu items found. Add your first menu item to get started.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Name</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Description</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Category</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Price (K)</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Status</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menu_items as $item): ?>
                            <tr style="border-bottom: 1px solid #f0f0f0;">
                                <td style="padding: 15px; color: #333; font-weight: 600;"><?= htmlspecialchars($item['name']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($item['description']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($item['category']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= formatCurrency($item['price']) ?></td>
                                <td style="padding: 15px;">
                                    <?php if (isset($item['is_available']) && $item['is_available']): ?>
                                        <span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Available</span>
                                    <?php else: ?>
                                        <span style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Unavailable</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 15px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <button onclick="editMenuItem(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>', '<?= htmlspecialchars($item['description']) ?>', <?= $item['price'] ?>, '<?= htmlspecialchars($item['category']) ?>')" style="background: #17a2b8; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="current_status" value="<?= $item['is_available'] ?? 1 ?>">
                                            <button type="submit" style="background: <?= ($item['is_available'] ?? 1) ? '#dc3545' : '#28a745' ?>; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                                <i class="fas fa-<?= ($item['is_available'] ?? 1) ? 'times' : 'check' ?>"></i> <?= ($item['is_available'] ?? 1) ? 'Disable' : 'Enable' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add/Edit Menu Item Modal -->
<div id="menuModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 id="modalTitle" style="margin: 0 0 20px 0; color: #333;">Add Menu Item</h2>
        <form method="POST" id="menuForm">
            <input type="hidden" name="action" id="formAction" value="add_menu_item">
            <input type="hidden" name="item_id" id="item_id">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Name</label>
                <input type="text" name="name" id="item_name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                <textarea name="description" id="item_description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Category</label>
                <select name="category" id="item_category" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="">Select Category</option>
                    <option value="Appetizers">Appetizers</option>
                    <option value="Main Course">Main Course</option>
                    <option value="Desserts">Desserts</option>
                    <option value="Beverages">Beverages</option>
                    <option value="Snacks">Snacks</option>
                    <option value="Specialty">Specialty</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Price (K)</label>
                <input type="number" name="price" id="item_price" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button type="submit" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Save
                </button> 
                <button type="button" onclick="closeModal()" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Menu Item';
    document.getElementById('formAction').value = 'add_menu_item';
    document.getElementById('item_id').value = '';
    document.getElementById('item_name').value = '';
    document.getElementById('item_description').value = '';
    document.getElementById('item_category').value = '';
    document.getElementById('item_price').value = '';
    document.getElementById('menuModal').style.display = 'block';
}

function editMenuItem(id, name, description, price, category) {
    document.getElementById('modalTitle').textContent = 'Edit Menu Item';
    document.getElementById('formAction').value = 'update_menu_item';
    document.getElementById('item_id').value = id;
    document.getElementById('item_name').value = name;
    document.getElementById('item_description').value = description;
    document.getElementById('item_category').value = category;
    document.getElementById('item_price').value = price;
    document.getElementById('menuModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('menuModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Real-time updates are now running invisibly in the background

// Function to show admin notification when changes are made
function showAdminNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? 'linear-gradient(135deg, #28a745 0%, #20c997 100%)' : 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)'};
        color: white;
        padding: 15px 20px;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        z-index: 1000;
        font-weight: 600;
        max-width: 350px;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}" style="font-size: 1.2em;"></i>
            <div>
                <div style="font-size: 0.9em; margin-bottom: 2px;">Menu Update</div>
                <div style="font-size: 0.8em; opacity: 0.9;">${message}</div>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '1';
        notification.style.transform = 'translateX(0)';
    }, 100);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (notification.parentNode) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 4000);
}

// Show notification when form is submitted successfully
<?php if (isset($success_message)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        showAdminNotification('<?= addslashes($success_message) ?> Staff forms will update automatically.', 'success');
    });
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>


