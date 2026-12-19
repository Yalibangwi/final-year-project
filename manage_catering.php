<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';
if (!isLoggedIn() || !hasRole('cateringadmin')) { redirect('index.html'); }
$full_name = $_SESSION['full_name'];

$status = $_GET['status'] ?? '';
$visibility = $_GET['visibility'] ?? 'visible';
$q = trim($_GET['q'] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$where=[];$params=[];
if ($status!=='') { $where[]='cr.status=?'; $params[]=$status; }
if ($q!=='') { $where[]='(u.full_name LIKE ? OR u.email LIKE ? OR cr.event_name LIKE ? OR cr.menu_type LIKE ? OR cr.special_requirements LIKE ?)'; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; }
if ($from!=='') { $where[]='cr.created_at>=?'; $params[]=$from.' 00:00:00'; }
if ($to!=='') { $where[]='cr.created_at<=?'; $params[]=$to.' 23:59:59'; }

// Handle visibility filter - check if is_hidden column exists
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM catering_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() > 0) {
        if ($visibility === 'visible') {
            $where[]='cr.is_hidden = 0';
        } elseif ($visibility === 'hidden') {
            $where[]='cr.is_hidden = 1';
        }
        // If visibility is 'all', don't add any filter
    }
} catch (Exception $e) {
    // Column doesn't exist, skip visibility filtering
    $visibility = 'all';
}

$sql = "SELECT cr.*, u.full_name user_name, u.email user_email FROM catering_requests cr JOIN users u ON cr.user_id=u.id";
if ($where) $sql.=' WHERE '.implode(' AND ',$where);
$sql.=' ORDER BY cr.created_at DESC';
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if this is an AJAX request
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    // Return only the table content for AJAX requests
    if (empty($rows)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-utensils" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
            <p>No catering requests found matching your criteria.</p>
        </div>
    <?php else: ?>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr style="border-bottom: 1px solid #f0f0f0;">
                <td style="padding: 15px;">
                    <strong style="color: #333;"><?= htmlspecialchars($r['user_name']) ?></strong><br>
                    <small style="color: #666;"><?= htmlspecialchars($r['user_email']) ?></small>
                </td>
                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['event_name']) ?></td>
                <td style="padding: 15px; color: #333; max-width: 300px;">
                    <div class="menu-type-scrollable" style="color: #495057; font-size: 13px; line-height: 1.4; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-line; text-align: left; padding: 10px; background: white; border: 1px solid #e9ecef; border-radius: 4px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-height: 100px; overflow-y: auto;">
                        <?php 
                        $menu_display = '';
                        if (!empty($r['menu_type'])) {
                            $menu_display .= "Menu: " . $r['menu_type'];
                        }
                        if (!empty($r['special_requirements'])) {
                            if (!empty($menu_display)) $menu_display .= "\n\n";
                            $menu_display .= "Special Requirements:\n" . $r['special_requirements'];
                        }
                        echo htmlspecialchars($menu_display);
                        ?>
                    </div>
                </td>
                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['event_date']) ?></td>
                <td style="padding: 15px; color: #333;"><?= htmlspecialchars(substr($r['start_time'],0,5)) ?> - <?= htmlspecialchars(substr($r['end_time'],0,5)) ?></td>
                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['number_of_guests']) ?></td>
                <td style="padding: 15px; color: #333;"><?= formatCurrency($r['total_amount']) ?></td>
                <td style="padding: 15px;"><?= getStatusBadge($r['status']) ?></td>
                <td style="padding: 15px; color: #333;"><?= formatDateTime($r['created_at']) ?></td>
                                <td style="padding: 15px;">
                                    <div style="display: flex; flex-direction: column; gap: 4px;">
                                        <button class="action-button" onclick="viewRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                        </button> 
                                        <?php if (in_array($r['status'], ['pending', 'in_progress'])): ?>
                                            <button class="action-button" onclick="openStatus(<?= (int)$r['id'] ?>,'<?= $r['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                        <?php endif; ?>
                                        <?php if (isset($r['is_hidden']) && $r['is_hidden'] == 0): ?>
                                            <button class="action-button" onclick="hideRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        <?php elseif (isset($r['is_hidden']) && $r['is_hidden'] == 1): ?>
                                            <button class="action-button" onclick="restoreRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(40,167,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye" style="font-size: 10px;"></i> Restore
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    <?php endif;
    exit; // Stop execution for AJAX requests
}

require_once 'header_catering_admin_dashboard.php';

// Add custom styles to match Recent Catering Requests table button style
echo '<style>
.action-button {
    transition: all 0.2s ease !important;
}
.action-button:hover {
    opacity: 0.9 !important;
    transform: translateY(-1px) !important;
}
.action-button:active {
    transform: translateY(0) !important;
    opacity: 1 !important;
}
</style>';
?>

<!-- Main Content -->
<style>
    @media (max-width: 768px) {
        .menu-type-container {
            flex-direction: column !important;
        }
        .menu-type-content {
            margin-right: 0 !important;
            margin-bottom: 10px !important;
        }
        .menu-type-scrollable {
            max-height: 80px !important;
            font-size: 12px !important;
        }
    }
    tbody {
        transition: opacity 0.3s ease-in-out;
    }
    tbody tr {
        transition: all 0.2s ease-in-out;
    }
    .menu-type-scrollable::-webkit-scrollbar {
        width: 8px;
    }
    .menu-type-scrollable::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
        border: 1px solid #ddd;
    }
    .menu-type-scrollable::-webkit-scrollbar-thumb {
        background: #007bff;
        border-radius: 4px;
        border: 1px solid #f1f1f1;
    }
    .menu-type-scrollable::-webkit-scrollbar-thumb:hover {
        background: #0056b3;
    }
    .menu-type-scrollable::-webkit-scrollbar-corner {
        background: #f1f1f1;
    }
    /* Firefox scrollbar */
    .menu-type-scrollable {
        scrollbar-width: thin;
        scrollbar-color: #007bff #f1f1f1;
    }
</style>
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Manage Catering Orders</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">View and manage all catering service requests</p>
        </div>

        <!-- Filter Bar -->
        <form class="filter-bar" method="GET" style="background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; margin-bottom: 30px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end; border-top: 2px solid #4169e1;">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Status</label>
                <select name="status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="">All</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                    <option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option>
                    <option value="in_progress" <?= $status==='in_progress'?'selected':'' ?>>In Progress</option>
                    <option value="completed" <?= $status==='completed'?'selected':'' ?>>Completed</option>
                    <option value="declined" <?= $status==='declined'?'selected':'' ?>>Declined</option>
                    <option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Visibility</label>
                <select name="visibility" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="visible" <?= ($_GET['visibility'] ?? 'visible')==='visible'?'selected':'' ?>>Visible Only</option>
                    <option value="hidden" <?= ($_GET['visibility'] ?? 'visible')==='hidden'?'selected':'' ?>>Hidden Only</option>
                    <option value="all" <?= ($_GET['visibility'] ?? 'visible')==='all'?'selected':'' ?>>All Records</option>
                </select>
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Search</label>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="User, email, event, menu type..." style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From</label>
                <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To</label>
                <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group" style="display: flex; gap: 10px;">
                <button class="btn btn-secondary" type="submit" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; flex: 1;">
                    Apply Filters
                </button>
                <button class="btn btn-outline-secondary" type="button" onclick="resetFilters()" style="background: transparent; color: #6c757d; border: 2px solid #6c757d; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; flex: 1;">
                    Reset
                </button>
            </div>
        </form>

        <!-- Catering Requests Table -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Catering Requests</h2>
            </div>
            
            <?php if (empty($rows)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-utensils" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                    <p>No catering requests found matching your criteria.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; border: 1px solid #e0e6ed; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">User</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Event</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Menu Type</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Date</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Time</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Guests</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Amount</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Status</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Submitted</th>
                                <th style="padding: 15px; text-align: left; font-weight: 600; color: #333;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                            <tr style="border-bottom: 1px solid #e0e6ed;">
                                <td style="padding: 15px;"
                                    <strong style="color: #333;"><?= htmlspecialchars($r['user_name']) ?></strong><br>
                                    <small style="color: #666;"><?= htmlspecialchars($r['user_email']) ?></small>
                                </td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['event_name']) ?></td>
                                <td style="padding: 15px; color: #333; max-width: 300px;">
                                    <div class="menu-type-scrollable" style="color: #495057; font-size: 13px; line-height: 1.4; font-weight: normal; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-line; text-align: left; padding: 10px; background: white; border: 1px solid #e9ecef; border-radius: 4px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-height: 100px; overflow-y: auto;">
                        <?php 
                        $menu_display = '';
                        if (!empty($r['menu_type'])) {
                            $menu_display .= "Menu: " . $r['menu_type'];
                        }
                        if (!empty($r['special_requirements'])) {
                            if (!empty($menu_display)) $menu_display .= "\n\n";
                            $menu_display .= "Special Requirements:\n" . $r['special_requirements'];
                        }
                        echo htmlspecialchars($menu_display);
                        ?>
                    </div>
                                </td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['event_date']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars(substr($r['start_time'],0,5)) ?> - <?= htmlspecialchars(substr($r['end_time'],0,5)) ?></td>
                                <td style="padding: 15px; color: #333;"><?= htmlspecialchars($r['number_of_guests']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= formatCurrency($r['total_amount']) ?></td>
                                <td style="padding: 15px;"<?= getStatusBadge($r['status']) ?></td>
                                <td style="padding: 15px; color: #333;"><?= formatDateTime($r['created_at']) ?></td>
                                <td style="padding: 15px;"
                                    <div style="display: flex; flex-direction: column; gap: 4px;">
                                        <button class="action-button" onclick="viewRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                        </button> 
                                        <?php if (in_array($r['status'], ['pending', 'in_progress'])): ?>
                                            <button class="action-button" onclick="openStatus(<?= (int)$r['id'] ?>,'<?= $r['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                        <?php endif; ?>
                                        <?php if (isset($r['is_hidden']) && $r['is_hidden'] == 0): ?>
                                            <button class="action-button" onclick="hideRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        <?php elseif (isset($r['is_hidden']) && $r['is_hidden'] == 1): ?>
                                            <button class="action-button" onclick="restoreRequest(<?= (int)$r['id'] ?>)" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(40,167,69,0.3); display: flex; align-items: center; gap: 4px;">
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

<!-- Modals -->
<div id="statusModal" class="modal" style="display: none; position: fixed; z-index: 1000; inset: 0; background: rgba(0,0,0,.5);">
    <div class="modal-content" style="background: #fff; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <span class="close" onclick="closeModal()" style="float: right; font-size: 28px; cursor: pointer; color: #aaa;">&times;</span>
        <h2 style="margin: 0 0 20px 0; color: #333;">Update Catering Request Status</h2>
        <form method="POST" action="catering_admin_dashboard.php">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="request_id" id="request_id">
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">New Status</label>
                <select name="new_status" id="new_status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="declined">Declined</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            <div style="display: flex; gap: 15px;">
                <button class="btn btn-primary" type="submit" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-save"></i> Update
                </button> 
                <button class="btn btn-secondary" type="button" onclick="closeModal()" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/request_details_modal.php'; ?>

<script>
function openStatus(requestId, currentStatus) {
    document.getElementById('request_id').value = requestId;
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
    fetch('get_catering_request_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateRequestDetails(data.data, 'catering');
            } else {
                populateRequestDetails(null, 'catering');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            populateRequestDetails(null, 'catering');
        });
}

function hideRequest(requestId) {
    if (confirm('Are you sure you want to hide this catering request?')) {
        fetch('hide_catering_request.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: requestId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error hiding request: ' + data.error);
            }
        });
    }
}

function restoreRequest(requestId) {
    if (confirm('Are you sure you want to restore this catering request?')) {
        fetch('restore_catering_request.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: requestId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error restoring request: ' + data.error);
            }
        });
    }
}

// Reset filters function
function resetFilters() {
    // Clear all form inputs and set visibility to show all items (including hidden)
    document.querySelector('select[name="status"]').value = '';
    document.querySelector('select[name="visibility"]').value = 'all';
    document.querySelector('input[name="q"]').value = '';
    document.querySelector('input[name="from"]').value = '';
    document.querySelector('input[name="to"]').value = '';
    
    // Redirect to the page with visibility=all to show all items including hidden ones
    window.location.href = 'manage_catering.php?visibility=all';
}

// Real-time updates for the catering requests table
function updateTableData() {
    // Get current filter values
    const status = document.querySelector('select[name="status"]').value;
    const visibility = document.querySelector('select[name="visibility"]').value;
    const search = document.querySelector('input[name="q"]').value;
    const from = document.querySelector('input[name="from"]').value;
    const to = document.querySelector('input[name="to"]').value;
    
    // Build query parameters
    const params = new URLSearchParams();
    if (status) params.append('status', status);
    if (visibility) params.append('visibility', visibility);
    if (search) params.append('q', search);
    if (from) params.append('from', from);
    if (to) params.append('to', to);
    
    // Add AJAX parameter to indicate this is an AJAX request
    params.append('ajax', '1');
    
    // Add subtle visual feedback
    const tableContainer = document.querySelector('table').parentElement;
    const existingIndicator = document.getElementById('loadingIndicator');
    if (!existingIndicator) {
        const loadingIndicator = document.createElement('div');
        loadingIndicator.id = 'loadingIndicator';
        loadingIndicator.style.cssText = 'position: absolute; top: 10px; right: 10px; background: rgba(0, 123, 255, 0.8); color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; z-index: 1000; opacity: 0.8;';
        loadingIndicator.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Updating...';
        tableContainer.style.position = 'relative';
        tableContainer.appendChild(loadingIndicator);
    }
    
    // Fetch updated data
    fetch('manage_catering.php?' + params.toString())
        .then(response => response.text())
        .then(html => {
            // Extract the table content from the response
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newTableBody = doc.querySelector('tbody');
            const currentTableBody = document.querySelector('tbody');
            
            if (newTableBody && currentTableBody) {
                // Use smooth transition for updates
                currentTableBody.style.opacity = '0.7';
                setTimeout(() => {
                    currentTableBody.innerHTML = newTableBody.innerHTML;
                    currentTableBody.style.opacity = '1';
                }, 100);
            }
            
            // Remove loading indicator
            const indicator = document.getElementById('loadingIndicator');
            if (indicator) {
                indicator.remove();
            }
        })
        .catch(error => {
            console.log('Error updating table:', error);
            // Remove loading indicator on error
            const indicator = document.getElementById('loadingIndicator');
            if (indicator) {
                indicator.remove();
            }
        });
}

// Disabled automatic updates to prevent data disappearing
// Users can manually refresh using the refresh button if needed
// setInterval(updateTableData, 120000);

// Also disabled tab visibility updates to prevent disruption
// document.addEventListener('visibilitychange', function() {
//     if (!document.hidden) {
//         setTimeout(updateTableData, 1000);
//     }
// });

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>


