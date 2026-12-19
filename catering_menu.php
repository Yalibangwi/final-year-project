<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('cateringadmin')) {
    redirect('index.html');
}

$full_name = $_SESSION['full_name'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_menu_item':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price = (float)$_POST['price'];
                $category = trim($_POST['category']);
                $dietary_info = trim($_POST['dietary_info']);
                
                if (empty($name) || $price <= 0 || empty($category)) {
                    $error_message = "Please fill all required fields correctly. Price must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO catering_menu (name, description, price, category, dietary_info) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $price, $category, $dietary_info]);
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
                $dietary_info = trim($_POST['dietary_info']);
                
                if (empty($name) || $price <= 0 || empty($category)) {
                    $error_message = "Please fill all required fields correctly. Price must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE catering_menu SET name = ?, description = ?, price = ?, category = ?, dietary_info = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $price, $category, $dietary_info, $item_id]);
                        $success_message = "Menu item updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating menu item: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_menu_item':
                $item_id = (int)$_POST['item_id'];
                try {
                    $stmt = $pdo->prepare("DELETE FROM catering_menu WHERE id = ?");
                    $stmt->execute([$item_id]);
                    $success_message = "Menu item deleted successfully!";
                } catch (Exception $e) {
                    $error_message = "Error deleting menu item: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all menu items grouped by category
try {
    $stmt = $pdo->query("SELECT * FROM catering_menu ORDER BY category, name");
    $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by category
    $grouped_menu = [];
    foreach ($menu_items as $item) {
        $category = $item['category'] ?: 'Uncategorized';
        if (!isset($grouped_menu[$category])) {
            $grouped_menu[$category] = [];
        }
        $grouped_menu[$category][] = $item;
    }
} catch (Exception $e) {
    $error_message = "Error loading menu items: " . $e->getMessage();
    $grouped_menu = [];
}

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Menu Management</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Create and manage your catering menu items</p>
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

        <!-- Add Menu Item Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Add New Menu Item</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <input type="hidden" name="action" value="add_menu_item">
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Name *</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., Grilled Chicken Breast">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Category *</label>
                    <select name="category" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="">Select Category</option>
                        <option value="Appetizers">Appetizers</option>
                        <option value="Main Course">Main Course</option>
                        <option value="Side Dishes">Side Dishes</option>
                        <option value="Desserts">Desserts</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Snacks">Snacks</option>
                        <option value="Specialty">Specialty</option>
                        <option value="Vegetarian">Vegetarian</option>
                        <option value="Vegan">Vegan</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Price (K) *</label>
                    <input type="number" name="price" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="0.00">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Dietary Information</label>
                    <input type="text" name="dietary_info" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., Gluten-free, Halal, etc.">
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                    <textarea name="description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Describe the dish, ingredients, and preparation method"></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <button type="submit" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-plus"></i> Add Menu Item
                    </button>
                </div>
            </form>
        </div>

        <!-- Menu Display Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Current Menu</h2>
            </div>
            
            <?php if (empty($grouped_menu)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-utensils" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No menu items found. Add your first menu item to get started.</p>
                </div>
            <?php else: ?>
                <?php foreach ($grouped_menu as $category => $items): ?>
                    <div style="margin-bottom: 30px;">
                        <h3 style="color: #333; font-size: 1.3em; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0;">
                            <i class="fas fa-tag" style="color: #e67e22; margin-right: 10px;"></i>
                            <?= htmlspecialchars($category) ?>
                        </h3>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                            <?php foreach ($items as $item): ?>
                                <div style="border: 1px solid #e9ecef; border-radius: 10px; padding: 20px; background: #f8f9fa; transition: all 0.3s ease;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                        <h4 style="margin: 0; color: #333; font-size: 1.1em; font-weight: 600;"><?= htmlspecialchars($item['name']) ?></h4>
                                        <span style="background: #e67e22; color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 0.9em;">
                                            <?= formatCurrency($item['price']) ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!empty($item['description'])): ?>
                                        <p style="color: #666; margin: 10px 0; font-size: 0.9em; line-height: 1.4;">
                                            <?= htmlspecialchars($item['description']) ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($item['dietary_info'])): ?>
                                        <div style="margin: 10px 0;">
                                            <span style="background: #17a2b8; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.8em;">
                                                <?= htmlspecialchars($item['dietary_info']) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div style="display: flex; gap: 8px; margin-top: 15px;">
                                        <button onclick="editMenuItem(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>', '<?= htmlspecialchars($item['description']) ?>', <?= $item['price'] ?>, '<?= htmlspecialchars($item['category']) ?>', '<?= htmlspecialchars($item['dietary_info']) ?>')" style="background: #17a2b8; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this menu item?')">
                                            <input type="hidden" name="action" value="delete_menu_item">
                                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                            <button type="submit" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Menu Item Modal -->
<div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeEditModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Edit Menu Item</h2>
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_menu_item">
            <input type="hidden" name="item_id" id="edit_item_id">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Name *</label>
                <input type="text" name="name" id="edit_name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                <textarea name="description" id="edit_description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Category *</label>
                <select name="category" id="edit_category" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="">Select Category</option>
                    <option value="Appetizers">Appetizers</option>
                    <option value="Main Course">Main Course</option>
                    <option value="Side Dishes">Side Dishes</option>
                    <option value="Desserts">Desserts</option>
                    <option value="Beverages">Beverages</option>
                    <option value="Snacks">Snacks</option>
                    <option value="Specialty">Specialty</option>
                    <option value="Vegetarian">Vegetarian</option>
                    <option value="Vegan">Vegan</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Price (K) *</label>
                <input type="number" name="price" id="edit_price" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Dietary Information</label>
                <input type="text" name="dietary_info" id="edit_dietary_info" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button type="submit" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Update
                </button> 
                <button type="button" onclick="closeEditModal()" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editMenuItem(id, name, description, price, category, dietary_info) {
    document.getElementById('edit_item_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_category').value = category;
    document.getElementById('edit_dietary_info').value = dietary_info;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>


