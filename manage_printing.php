<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('printingadmin')) {
    redirect('index.html');
}

$full_name = $_SESSION['full_name'];
$user_id = $_SESSION['user_id'];

// Filters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$visibility = $_GET['visibility'] ?? 'visible';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';

$where = [];
$params = [];
if ($status !== '') { $where[] = 'pr.status = ?'; $params[] = $status; }
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR pr.document_name LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($from !== '') { $where[] = 'pr.created_at >= ?'; $params[] = $from.' 00:00:00'; }
if ($to !== '') { $where[] = 'pr.created_at <= ?'; $params[] = $to.' 23:59:59'; }

// Handle visibility filter - check if is_hidden column exists
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() > 0) {
        if ($visibility === 'visible') {
            $where[]='pr.is_hidden = 0';
        } elseif ($visibility === 'hidden') {
            $where[]='pr.is_hidden = 1';
        }
        // If visibility is 'all', don't add any filter
    }
} catch (Exception $e) {
    // Column doesn't exist, skip visibility filtering
    $visibility = 'all';
}

$sql = "SELECT pr.*, u.full_name as user_name, u.email as user_email
        FROM printing_requests pr
        JOIN users u ON pr.user_id = u.id";
if ($where) { $sql .= ' WHERE '.implode(' AND ', $where); }
$sql .= ' ORDER BY pr.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_printing_admin_dashboard.php';
?>

<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Header Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Manage Printing Requests</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Review and manage all printing requests from users</p>
        </div>

        <!-- Filter Bar -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Status</label>
                    <select name="status" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                        <option value="in_progress" <?= $status==='in_progress'?'selected':'' ?>>In Progress</option>
                        <option value="completed" <?= $status==='completed'?'selected':'' ?>>Completed</option>
                        <option value="declined" <?= $status==='declined'?'selected':'' ?>>Declined</option>
                        <option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Visibility</label>
                    <select name="visibility" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                        <option value="visible" <?= ($_GET['visibility'] ?? 'visible')==='visible'?'selected':'' ?>>Visible Only</option>
                        <option value="hidden" <?= ($_GET['visibility'] ?? 'visible')==='hidden'?'selected':'' ?>>Hidden Only</option>
                        <option value="all" <?= ($_GET['visibility'] ?? 'visible')==='all'?'selected':'' ?>>All Records</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Search</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="User, email, document..." style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From Date</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To Date</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                </div>
                
                <div style="display: flex; gap: 15px; grid-column: 1 / -1; justify-content: flex-start;">
                    <button type="submit" style="padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; min-width: 140px;">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button type="button" onclick="resetFilters()" style="padding: 12px 24px; background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; min-width: 100px;">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Requests Table -->
        <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <h3 style="margin: 0 0 20px 0; color: #333; font-size: 1.3em; font-weight: 600;">Printing Requests</h3>
            
            <?php if (empty($rows)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-inbox" style="font-size: 3em; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p style="font-size: 1.1em; margin: 0;">No printing requests found matching your criteria.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <th style="padding: 15px; text-align: left; font-weight: 600;">User Information</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600;">Document Details</th>
                                <th style="padding: 15px; text-align: center; font-weight: 600;">Copies</th>
                                <th style="padding: 15px; text-align: center; font-weight: 600;">Amount</th>
                                <th style="padding: 15px; text-align: center; font-weight: 600;">Status</th>
                                <th style="padding: 15px; text-align: center; font-weight: 600;">Date</th>
                                <th style="padding: 15px; text-align: center; font-weight: 600;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                            <tr style="border-bottom: 1px solid #f0f0f0;">
                                <td style="padding: 15px;">
                                    <div style="font-weight: 600; color: #333; margin-bottom: 5px;"><?= htmlspecialchars($r['user_name']) ?></div>
                                    <div style="font-size: 14px; color: #666;"><?= htmlspecialchars($r['user_email']) ?></div>
                                </td>
                                <td style="padding: 15px;">
                                    <div style="font-weight: 600; color: #333; margin-bottom: 5px;"><?= htmlspecialchars($r['document_name']) ?></div>
                                    <div style="font-size: 14px; color: #666;"><?= htmlspecialchars($r['description']) ?></div>
                                </td>
                                <td style="padding: 15px; text-align: center; font-weight: 600; color: #333;">
                                    <?= (int)$r['copies'] ?>
                                </td>
                                <td style="padding: 15px; text-align: center; font-weight: 600; color: #28a745;">
                                    K<?= number_format($r['total_amount'], 2) ?>
                                </td>
                                <td style="padding: 15px; text-align: center;">
                                    <?php
                                    $status_colors = [
                                        'pending' => ['bg' => '#fff3cd', 'color' => '#856404'],
                                        'in_progress' => ['bg' => '#cce5ff', 'color' => '#004085'],
                                        'completed' => ['bg' => '#d4edda', 'color' => '#155724'],
                                        'declined' => ['bg' => '#f8d7da', 'color' => '#721c24'],
                                        'cancelled' => ['bg' => '#f8f9fa', 'color' => '#6c757d']
                                    ];
                                    $status_style = $status_colors[$r['status']] ?? ['bg' => '#f8f9fa', 'color' => '#6c757d'];
                                    ?>
                                    <span style="padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: <?= $status_style['bg'] ?>; color: <?= $status_style['color'] ?>;">
                                        <?= ucfirst(str_replace('_', ' ', $r['status'])) ?>
                                    </span>
                                </td>
                                <td style="padding: 15px; text-align: center; color: #666; font-size: 14px;">
                                    <?= date('M j, Y', strtotime($r['created_at'])) ?>
                                </td>
                                <td style="padding: 15px; text-align: center;">
                                    <div style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                        <button onclick="viewRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                        </button>
                                        <?php if (in_array($r['status'], ['pending', 'in_progress'])): ?>
                                            <button onclick="openStatus(<?= (int)$r['id'] ?>,'<?= $r['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                        <?php endif; ?>
                                        <?php if (isset($r['is_hidden']) && $r['is_hidden'] == 0): ?>
                                            <button onclick="hideRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        <?php elseif (isset($r['is_hidden']) && $r['is_hidden'] == 1): ?>
                                            <button onclick="restoreRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(40,167,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> Restore
                                            </button>
                                        <?php endif; ?>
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

<!-- Status Update Modal -->
<div id="statusModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h3 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Update Request Status</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
        </div>
        
        <form method="POST" action="printing_admin_dashboard.php">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="request_id" id="request_id">
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">New Status</label>
                <select name="new_status" id="new_status" required style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;">
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="declined">Declined</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            
            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" placeholder="Add any notes about this status update..." style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease; resize: vertical;"></textarea>
            </div>
            
            <div style="display: flex; gap: 15px;">
                <button type="submit" style="flex: 1; padding: 12px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Update Status
                </button>
                <button type="button" onclick="closeModal()" style="flex: 1; padding: 12px; background: #6c757d; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/request_details_modal.php'; ?>

<script>
function openStatus(id, currentStatus) {
    document.getElementById('request_id').value = id;
    document.getElementById('new_status').value = currentStatus;
    document.getElementById('statusModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function viewRequest(requestId) {
    // Show the modal with loading state
    showRequestDetailsModal();
    
    // Load request details via AJAX
    fetch('get_printing_request_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateRequestDetails(data.data, 'printing');
            } else {
                populateRequestDetails(null, 'printing');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            populateRequestDetails(null, 'printing');
        });
}

function resetFilters() {
    // Clear all filter form inputs and set visibility to show all items (including hidden)
    document.querySelector('select[name="status"]').value = '';
    document.querySelector('select[name="visibility"]').value = 'all';
    document.querySelector('input[name="q"]').value = '';
    document.querySelector('input[name="from"]').value = '';
    document.querySelector('input[name="to"]').value = '';
    
    // Redirect to the page with visibility=all to show all items including hidden ones
    window.location.href = 'manage_printing.php?visibility=all';
}

function hideRequest(requestId) {
    if (confirm('Are you sure you want to hide this printing request? It will be removed from the dashboard but remain in the database.')) {
        fetch('hide_printing_request.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('hide') + '&request_id=' + encodeURIComponent(requestId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Request hidden successfully!');
                location.reload(); // Refresh the page to show updated data
            } else {
                alert('Error hiding request: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error hiding request. Please try again.');
        });
    }
}

function restoreRequest(requestId) {
    if (confirm('Are you sure you want to restore this printing request? It will be visible on the dashboard again.')) {
        fetch('hide_printing_request.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('restore') + '&request_id=' + encodeURIComponent(requestId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Request restored successfully!');
                location.reload(); // Refresh the page to show updated data
            } else {
                alert('Error restoring request: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error restoring request. Please try again.');
        });
    }
}

// Close modals when clicking outside
window.onclick = function(event) {
    const statusModal = document.getElementById('statusModal');
    
    if (event.target === statusModal) {
        statusModal.style.display = 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>


