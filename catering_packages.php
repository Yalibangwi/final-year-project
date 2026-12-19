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
            case 'add_package':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price_per_person = (float)$_POST['price_per_person'];
                $min_guests = (int)$_POST['min_guests'];
                $max_guests = (int)$_POST['max_guests'];
                $includes = trim($_POST['includes']);
                
                if (empty($name) || $price_per_person <= 0 || $min_guests <= 0 || $max_guests <= 0) {
                    $error_message = "Please fill all required fields correctly. Prices and guest numbers must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO catering_packages (name, description, price_per_person, min_guests, max_guests, includes) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $price_per_person, $min_guests, $max_guests, $includes]);
                        $success_message = "Package added successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error adding package: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_package':
                $package_id = (int)$_POST['package_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $price_per_person = (float)$_POST['price_per_person'];
                $min_guests = (int)$_POST['min_guests'];
                $max_guests = (int)$_POST['max_guests'];
                $includes = trim($_POST['includes']);
                
                if (empty($name) || $price_per_person <= 0 || $min_guests <= 0 || $max_guests <= 0) {
                    $error_message = "Please fill all required fields correctly. Prices and guest numbers must be positive.";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE catering_packages SET name = ?, description = ?, price_per_person = ?, min_guests = ?, max_guests = ?, includes = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $price_per_person, $min_guests, $max_guests, $includes, $package_id]);
                        $success_message = "Package updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating package: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_package':
                $package_id = (int)$_POST['package_id'];
                try {
                    $stmt = $pdo->prepare("DELETE FROM catering_packages WHERE id = ?");
                    $stmt->execute([$package_id]);
                    $success_message = "Package deleted successfully!";
                } catch (Exception $e) {
                    $error_message = "Error deleting package: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all packages
try {
    $stmt = $pdo->query("SELECT * FROM catering_packages ORDER BY price_per_person");
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading packages: " . $e->getMessage();
    $packages = [];
}

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Package Management</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Create and manage catering packages for different event types</p>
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

        <!-- Add Package Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Add New Package</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <input type="hidden" name="action" value="add_package">
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Package Name *</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., Premium Buffet Package">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Price per Person (K) *</label>
                    <input type="number" name="price_per_person" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="0.00">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Minimum Guests *</label>
                    <input type="number" name="min_guests" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="10">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Maximum Guests *</label>
                    <input type="number" name="max_guests" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="100">
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                    <textarea name="description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Describe what this package includes and any special features"></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">What's Included</label>
                    <textarea name="includes" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="List all items, services, and amenities included in this package"></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <button type="submit" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-plus"></i> Add Package
                    </button>
                </div>
            </form>
        </div>

        <!-- Packages Display Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Available Packages</h2>
            </div>
            
            <?php if (empty($packages)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-box-open" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No packages found. Add your first catering package to get started.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
                    <?php foreach ($packages as $package): ?>
                        <div style="border: 1px solid #e9ecef; border-radius: 15px; padding: 25px; background: #f8f9fa; transition: all 0.3s ease; position: relative;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <h3 style="margin: 0; color: #333; font-size: 1.3em; font-weight: 600;"><?= htmlspecialchars($package['name']) ?></h3>
                                <span style="background: #e67e22; color: white; padding: 6px 12px; border-radius: 8px; font-weight: 600; font-size: 1.1em;">
                                    K<?= number_format($package['price_per_person'], 2) ?>/person
                                </span>
                            </div>
                            
                            <?php if (!empty($package['description'])): ?>
                                <p style="color: #666; margin: 15px 0; line-height: 1.5;">
                                    <?= htmlspecialchars($package['description']) ?>
                                </p>
                            <?php endif; ?>
                            
                            <div style="display: flex; gap: 15px; margin: 15px 0; font-size: 0.9em;">
                                <span style="background: #17a2b8; color: white; padding: 4px 8px; border-radius: 6px;">
                                    <i class="fas fa-users"></i> <?= $package['min_guests'] ?>-<?= $package['max_guests'] ?> guests
                                </span>
                            </div>
                            
                            <?php if (!empty($package['includes'])): ?>
                                <div style="margin: 15px 0;">
                                    <h4 style="color: #333; margin-bottom: 10px; font-size: 1em;">What's Included:</h4>
                                    <p style="color: #666; font-size: 0.9em; line-height: 1.4;">
                                        <?= nl2br(htmlspecialchars($package['includes'])) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <div style="display: flex; gap: 10px; margin-top: 20px;">
                                <button onclick="editPackage(<?= $package['id'] ?>, '<?= htmlspecialchars($package['name']) ?>', '<?= htmlspecialchars($package['description']) ?>', <?= $package['price_per_person'] ?>, <?= $package['min_guests'] ?>, <?= $package['max_guests'] ?>, '<?= htmlspecialchars($package['includes']) ?>')" style="background: #17a2b8; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this package?')">
                                    <input type="hidden" name="action" value="delete_package">
                                    <input type="hidden" name="package_id" value="<?= $package['id'] ?>">
                                    <button type="submit" style="background: #dc3545; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Package Modal -->
<div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeEditModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Edit Package</h2>
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_package">
            <input type="hidden" name="package_id" id="edit_package_id">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Package Name *</label>
                <input type="text" name="name" id="edit_name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Price per Person (K) *</label>
                <input type="number" name="price_per_person" id="edit_price_per_person" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Minimum Guests *</label>
                <input type="number" name="min_guests" id="edit_min_guests" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Maximum Guests *</label>
                <input type="number" name="max_guests" id="edit_max_guests" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                <textarea name="description" id="edit_description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">What's Included</label>
                <textarea name="includes" id="edit_includes" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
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
function editPackage(id, name, description, price_per_person, min_guests, max_guests, includes) {
    document.getElementById('edit_package_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_price_per_person').value = price_per_person;
    document.getElementById('edit_min_guests').value = min_guests;
    document.getElementById('edit_max_guests').value = max_guests;
    document.getElementById('edit_includes').value = includes;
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


