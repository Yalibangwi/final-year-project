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
            case 'add_rule':
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $rule_type = trim($_POST['rule_type']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($title) || empty($description) || empty($rule_type)) {
                    $error_message = "Please fill all required fields.";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO catering_rules (title, description, rule_type, is_active) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$title, $description, $rule_type, $is_active]);
                        $success_message = "Rule added successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error adding rule: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_rule':
                $rule_id = (int)$_POST['rule_id'];
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $rule_type = trim($_POST['rule_type']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($title) || empty($description) || empty($rule_type)) {
                    $error_message = "Please fill all required fields.";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE catering_rules SET title = ?, description = ?, rule_type = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$title, $description, $rule_type, $is_active, $rule_id]);
                        $success_message = "Rule updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating rule: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_rule':
                $rule_id = (int)$_POST['rule_id'];
                try {
                    $stmt = $pdo->prepare("DELETE FROM catering_rules WHERE id = ?");
                    $stmt->execute([$rule_id]);
                    $success_message = "Rule deleted successfully!";
                } catch (Exception $e) {
                    $error_message = "Error deleting rule: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all rules
try {
    $stmt = $pdo->query("SELECT * FROM catering_rules ORDER BY rule_type, title");
    $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by rule type
    $grouped_rules = [];
    foreach ($rules as $rule) {
        $type = $rule['rule_type'] ?: 'General';
        if (!isset($grouped_rules[$type])) {
            $grouped_rules[$type] = [];
        }
        $grouped_rules[$type][] = $rule;
    }
} catch (Exception $e) {
    $error_message = "Error loading rules: " . $e->getMessage();
    $grouped_rules = [];
}

require_once 'header_catering_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Ordering Rules</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Set and manage rules for catering service orders</p>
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

        <!-- Add Rule Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Add New Rule</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <input type="hidden" name="action" value="add_rule">
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Rule Title *</label>
                    <input type="text" name="title" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., Minimum Order Notice">
                </div>
                
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Rule Type *</label>
                    <select name="rule_type" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="">Select Rule Type</option>
                        <option value="Ordering">Ordering</option>
                        <option value="Payment">Payment</option>
                        <option value="Cancellation">Cancellation</option>
                        <option value="Delivery">Delivery</option>
                        <option value="Food Safety">Food Safety</option>
                        <option value="General">General</option>
                    </select>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description *</label>
                    <textarea name="description" rows="4" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Describe the rule in detail, including any conditions or exceptions"></textarea>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label style="display: flex; align-items: center; gap: 10px; font-weight: 600; color: #333;">
                        <input type="checkbox" name="is_active" checked style="width: 18px; height: 18px;">
                        Active Rule
                    </label>
                    <small style="color: #666; display: block; margin-top: 5px;">Inactive rules will not be displayed to customers</small>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <button type="submit" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-plus"></i> Add Rule
                    </button>
                </div>
            </form>
        </div>

        <!-- Rules Display Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Current Rules</h2>
            </div>
            
            <?php if (empty($grouped_rules)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-gavel" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No rules found. Add your first ordering rule to get started.</p>
                </div>
            <?php else: ?>
                <?php foreach ($grouped_rules as $rule_type => $type_rules): ?>
                    <div style="margin-bottom: 30px;">
                        <h3 style="color: #333; font-size: 1.3em; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0;">
                            <i class="fas fa-tag" style="color: #e67e22; margin-right: 10px;"></i>
                            <?= htmlspecialchars($rule_type) ?> Rules
                        </h3>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
                            <?php foreach ($type_rules as $rule): ?>
                                <div style="border: 1px solid #e9ecef; border-radius: 10px; padding: 20px; background: #f8f9fa; transition: all 0.3s ease;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                        <h4 style="margin: 0; color: #333; font-size: 1.1em; font-weight: 600;"><?= htmlspecialchars($rule['title']) ?></h4>
                                        <span style="background: <?= $rule['is_active'] ? '#28a745' : '#6c757d' ?>; color: white; padding: 4px 8px; border-radius: 6px; font-size: 0.8em;">
                                            <?= $rule['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </div>
                                    
                                    <p style="color: #666; margin: 15px 0; line-height: 1.5; font-size: 0.9em;">
                                        <?= nl2br(htmlspecialchars($rule['description'])) ?>
                                    </p>
                                    
                                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                                        <button onclick="editRule(<?= $rule['id'] ?>, '<?= htmlspecialchars($rule['title']) ?>', '<?= htmlspecialchars($rule['description']) ?>', '<?= htmlspecialchars($rule['rule_type']) ?>', <?= $rule['is_active'] ?>)" style="background: #17a2b8; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this rule?')">
                                            <input type="hidden" name="action" value="delete_rule">
                                            <input type="hidden" name="rule_id" value="<?= $rule['id'] ?>">
                                            <button type="submit" style="background: #dc3545; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-size: 12px; cursor: pointer;">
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

<!-- Edit Rule Modal -->
<div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeEditModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Edit Rule</h2>
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_rule">
            <input type="hidden" name="rule_id" id="edit_rule_id">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Rule Title *</label>
                <input type="text" name="title" id="edit_title" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Rule Type *</label>
                <select name="rule_type" id="edit_rule_type" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="">Select Rule Type</option>
                    <option value="Ordering">Ordering</option>
                    <option value="Payment">Payment</option>
                    <option value="Cancellation">Cancellation</option>
                    <option value="Delivery">Delivery</option>
                    <option value="Food Safety">Food Safety</option>
                    <option value="General">General</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description *</label>
                <textarea name="description" id="edit_description" rows="4" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 10px; font-weight: 600; color: #333;">
                    <input type="checkbox" name="is_active" id="edit_is_active" style="width: 18px; height: 18px;">
                    Active Rule
                </label>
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
function editRule(id, title, description, rule_type, is_active) {
    document.getElementById('edit_rule_id').value = id;
    document.getElementById('edit_title').value = title;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_rule_type').value = rule_type;
    document.getElementById('edit_is_active').checked = is_active == 1;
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


