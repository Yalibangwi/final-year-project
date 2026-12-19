<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('venueadmin')) {
    redirect('index.html');
}

$full_name = $_SESSION['full_name'];
$user_id = $_SESSION['user_id'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_venue':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $hourly_rate = (float)$_POST['hourly_rate'];
                
                if (empty($name) || $capacity <= 0 || $hourly_rate <= 0) {
                    $error_message = "Please fill all fields correctly. Capacity and hourly rate must be positive numbers.";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO venues (name, description, capacity, hourly_rate) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $capacity, $hourly_rate]);
                        $success_message = "Venue added successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error adding venue: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_venue':
                $venue_id = (int)$_POST['venue_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $hourly_rate = (float)$_POST['hourly_rate'];
                
                if (empty($name) || $capacity <= 0 || $hourly_rate <= 0) {
                    $error_message = "Please fill all fields correctly. Capacity and hourly rate must be positive numbers.";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE venues SET name = ?, description = ?, capacity = ?, hourly_rate = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $capacity, $hourly_rate, $venue_id]);
                        $success_message = "Venue updated successfully!";
                    } catch (Exception $e) {
                        $error_message = "Error updating venue: " . $e->getMessage();
                    }
                }
                break;
                
            case 'toggle_availability':
                $venue_id = (int)$_POST['venue_id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status ? 0 : 1;
                
                try {
                    $stmt = $pdo->prepare("UPDATE venues SET is_available = ? WHERE id = ?");
                    $stmt->execute([$new_status, $venue_id]);
                    $success_message = "Venue availability updated successfully!";
                } catch (Exception $e) {
                    $error_message = "Error updating venue availability: " . $e->getMessage();
                }
                break;
                
            case 'toggle_maintenance':
                $venue_id = (int)$_POST['venue_id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status ? 0 : 1;
                
                try {
                    $stmt = $pdo->prepare("UPDATE venues SET is_maintenance = ? WHERE id = ?");
                    $stmt->execute([$new_status, $venue_id]);
                    $success_message = "Venue maintenance status updated successfully!";
                } catch (Exception $e) {
                    $error_message = "Error updating venue maintenance status: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all venues
try {
    $stmt = $pdo->query("SELECT * FROM venues ORDER BY name");
    $venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading venues: " . $e->getMessage();
    $venues = [];
}

require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Venue Settings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Manage venue configuration, availability, and maintenance status</p>
        </div>

        <!-- Messages -->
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

        <!-- Add New Venue Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Add New Venue</h2>
            </div>
            
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <input type="hidden" name="action" value="add_venue">
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Venue Name *</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., Conference Room A">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Capacity *</label>
                    <input type="number" name="capacity" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., 50">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Hourly Rate (K) *</label>
                    <input type="number" name="hourly_rate" required min="0.01" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;" placeholder="e.g., 25.00">
                </div>
                
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                    <textarea name="description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;" placeholder="Describe the venue features, equipment, etc."></textarea>
                </div>
                
                <div style="grid-column: 1 / -1;">
                    <button type="submit" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                        <i class="fas fa-plus"></i> Add Venue
                    </button>
                </div>
            </form>
        </div>

        <!-- Venues List Section -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Manage Venues</h2>
            </div>
            
            <?php if (empty($venues)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-building" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No venues found. Add your first venue above.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Venue</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Capacity</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Rate/Hour</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Status</th>
                                <th style="padding: 15px; border-bottom: 2px solid #e9ecef; text-align: left; font-weight: 600; color: #333;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($venues as $venue): ?>
                            <tr style="border-bottom: 1px solid #f0f0f0;">
                                <td style="padding: 15px;">
                                    <strong style="color: #333;"><?= htmlspecialchars($venue['name']) ?></strong><br>
                                    <small style="color: #666;"><?= htmlspecialchars($venue['description'] ?: 'No description') ?></small>
                                </td>
                                <td style="padding: 15px; color: #333;"><?= number_format($venue['capacity']) ?> people</td>
                                <td style="padding: 15px; color: #333;">K<?= number_format($venue['hourly_rate'], 2) ?></td>
                                <td style="padding: 15px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <?php if ($venue['is_available']): ?>
                                            <span style="background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Available</span>
                                        <?php else: ?>
                                            <span style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Disabled</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($venue['is_maintenance']): ?>
                                            <span style="background: #ffc107; color: #212529; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Maintenance</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="padding: 15px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <button class="btn btn-info" onclick="editVenue(<?= htmlspecialchars(json_encode($venue)) ?>)" style="background: #17a2b8; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="venue_id" value="<?= $venue['id'] ?>">
                                            <input type="hidden" name="current_status" value="<?= $venue['is_available'] ?>">
                                            <button type="submit" style="background: <?= $venue['is_available'] ? '#dc3545' : '#28a745' ?>; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                                <i class="fas fa-<?= $venue['is_available'] ? 'ban' : 'check' ?>"></i> 
                                                <?= $venue['is_available'] ? 'Disable' : 'Enable' ?>
                                            </button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_maintenance">
                                            <input type="hidden" name="venue_id" value="<?= $venue['id'] ?>">
                                            <input type="hidden" name="current_status" value="<?= $venue['is_maintenance'] ?>">
                                            <button type="submit" style="background: <?= $venue['is_maintenance'] ? '#6c757d' : '#ffc107' ?>; color: <?= $venue['is_maintenance'] ? 'white' : '#212529' ?>; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; cursor: pointer;">
                                                <i class="fas fa-<?= $venue['is_maintenance'] ? 'check' : 'tools' ?>"></i> 
                                                <?= $venue['is_maintenance'] ? 'End Maintenance' : 'Start Maintenance' ?>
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

<!-- Edit Venue Modal -->
<div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeEditModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Edit Venue</h2>
        
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_venue">
            <input type="hidden" name="venue_id" id="edit_venue_id">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Venue Name *</label>
                    <input type="text" name="name" id="edit_name" required style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Capacity *</label>
                    <input type="number" name="capacity" id="edit_capacity" required min="1" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Hourly Rate (K) *</label>
                <input type="number" name="hourly_rate" id="edit_hourly_rate" required min="0.01" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Description</label>
                <textarea name="description" id="edit_description" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button type="submit" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Update Venue
                </button>
                <button type="button" onclick="closeEditModal()" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editVenue(venue) {
    document.getElementById('edit_venue_id').value = venue.id;
    document.getElementById('edit_name').value = venue.name;
    document.getElementById('edit_description').value = venue.description || '';
    document.getElementById('edit_capacity').value = venue.capacity;
    document.getElementById('edit_hourly_rate').value = venue.hourly_rate;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(e) {
    if (e.target === document.getElementById('editModal')) {
        closeEditModal();
    }
}
</script>

<?php require_once 'footer.php'; ?>


