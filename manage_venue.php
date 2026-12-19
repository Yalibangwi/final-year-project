<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';
if (!isLoggedIn() || !hasRole('venueadmin')) { redirect('index.html'); }
$full_name = $_SESSION['full_name'];

$status = $_GET['status'] ?? '';
$visibility = $_GET['visibility'] ?? 'visible';
$q = trim($_GET['q'] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$where=[];$params=[];
if ($status!=='') { $where[]='vb.status=?'; $params[]=$status; }
if ($q!=='') { $where[]='(u.full_name LIKE ? OR u.email LIKE ? OR v.name LIKE ? OR vb.event_name LIKE ?)'; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; }
if ($from!=='') { $where[]='vb.created_at>=?'; $params[]=$from.' 00:00:00'; }
if ($to!=='') { $where[]='vb.created_at<=?'; $params[]=$to.' 23:59:59'; }

// Handle visibility filter - check if is_hidden column exists
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'is_hidden'");
    if ($checkColumn->rowCount() > 0) {
        if ($visibility === 'visible') {
            $where[]='vb.is_hidden = 0';
        } elseif ($visibility === 'hidden') {
            $where[]='vb.is_hidden = 1';
        }
        // If visibility is 'all', don't add any filter
    }
} catch (Exception $e) {
    // Column doesn't exist, skip visibility filtering
    $visibility = 'all';
}

$sql = "SELECT vb.*, u.full_name user_name, u.email user_email, v.name venue_name FROM venue_bookings vb JOIN users u ON vb.user_id=u.id JOIN venues v ON vb.venue_id=v.id";
if ($where) $sql.=' WHERE '.implode(' AND ',$where);
$sql.=' ORDER BY vb.created_at DESC';
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_venue_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Manage Bookings</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">View and manage all venue booking requests</p>
        </div>

        <!-- Filter Bar -->
        <form class="filter-bar" method="GET" style="background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1; margin-bottom: 30px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end;">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Status</label>
                <select name="status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="">All</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                    <option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option>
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
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="User, email, venue, event..." style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">From</label>
                <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">To</label>
                <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
            </div>
            <div class="form-group">
                <button class="btn btn-secondary" type="submit" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; width: 100%;">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
            </div>
            <div class="form-group">
                <button type="button" onclick="resetFilters()" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; width: 100%;">
                    <i class="fas fa-undo"></i> Reset
                </button>
            </div>
        </form>

        <!-- Bookings Table -->
        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; border-top: 2px solid #4169e1;">
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); width: 80px; height: 80px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <i class="fas fa-calendar-alt" style="font-size: 2.5em; color: white;"></i>
                </div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Booking Requests</h2>
            </div>
            
            <?php if (empty($rows)): ?>
                <div style="text-align: center; padding: 50px 20px; color: #666;">
                    <i class="fas fa-calendar-times" style="font-size: 3em; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p style="font-size: 1.2em; margin: 0;">No venue booking requests found matching your criteria.</p>
                    <p style="color: #999; margin: 10px 0 0 0;">Try adjusting your filters.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: #ffffff;">
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Venue</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Time</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Hours</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $b): ?>
                            <tr style="border-bottom: 1px solid #f0f0f0;">
                                <td style="padding: 15px;">
                                    <div>
                                        <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($b['user_name']) ?></strong><br>
                                        <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($b['user_email']) ?></small>
                                    </div>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($b['venue_name']) ?></span>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="color: #1a202c; font-weight: 600; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($b['event_name']) ?></span>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="color: #1a202c; font-weight: 600;"><?= htmlspecialchars($b['event_date']) ?></span>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                        <i class="fas fa-clock" style="margin-right: 3px; font-size: 10px;"></i>
                                        <?= htmlspecialchars(substr($b['start_time'],0,5)) ?> - <?= htmlspecialchars(substr($b['end_time'],0,5)) ?>
                                    </span>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);">
                                        <?= htmlspecialchars($b['total_hours']) ?> hours
                                    </span>
                                </td>
                                <td style="padding: 15px;">
                                    <span style="color: #1a202c; font-weight: 600; font-size: 1.1em;"><?= formatCurrency($b['total_amount']) ?></span>
                                </td>
                                <td style="padding: 15px;"><?= getStatusBadge($b['status']) ?></td>
                                <td style="padding: 15px;">
                                    <span style="color: #1a202c; font-weight: 600;"><?= formatDateTime($b['created_at']) ?></span>
                                </td>
                                <td style="padding: 15px;">
                                    <div style="display: flex; flex-direction: column; gap: 4px;">
                                        <button onclick="viewBooking(<?= (int)$b['id'] ?>)" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                        </button> 
                                        <?php if (in_array($b['status'], ['pending', 'in_progress'])): ?>
                                            <button onclick="openStatus(<?= (int)$b['id'] ?>,'<?= $b['status'] ?>')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                            </button>
                                        <?php endif; ?>
                                        <?php if (isset($b['is_hidden']) && $b['is_hidden'] == 0): ?>
                                            <button onclick="hideBooking(<?= (int)$b['id'] ?>)" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                            </button>
                                        <?php elseif (isset($b['is_hidden']) && $b['is_hidden'] == 1): ?>
                                            <button onclick="restoreBooking(<?= (int)$b['id'] ?>)" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(40,167,69,0.3); display: flex; align-items: center; gap: 4px;">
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
        <h2 style="margin: 0 0 20px 0; color: #333;">Update Booking Status</h2>
        <form method="POST" action="venue_admin_dashboard.php">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="booking_id" id="booking_id">
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">New Status</label>
                <select name="new_status" id="new_status" style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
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

<!-- Include the enhanced request details modal -->
<?php require_once 'includes/request_details_modal.php'; ?>

<script>
function openStatus(id,cur){ 
    booking_id.value=id; 
    new_status.value=cur; 
    statusModal.style.display='block'; 
}

function closeModal(){ 
    statusModal.style.display='none'; 
}

function viewBooking(id){ 
    // Show the modal with loading state
    showRequestDetailsModal();
    
    // Load booking details via AJAX
    fetch('get_venue_booking.php?id='+id)
        .then(response => response.json())
        .then(data => {
            if (data) {
                populateRequestDetails(data, 'venue');
            } else {
                populateRequestDetails(null, 'venue');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            populateRequestDetails(null, 'venue');
        });
}

// closeView function removed - now handled by shared modal component

function hideBooking(id) {
    if (confirm('Are you sure you want to hide this booking? It will be removed from the dashboard but remain in the database.')) {
        fetch('hide_venue_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('hide') + '&booking_id=' + encodeURIComponent(id)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Booking hidden successfully!');
                location.reload(); // Refresh the page to show updated data
            } else {
                alert('Error hiding booking: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error hiding booking. Please try again.');
        });
    }
}

function restoreBooking(id) {
    if (confirm('Are you sure you want to restore this booking? It will be visible on the dashboard again.')) {
        fetch('hide_venue_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=' + encodeURIComponent('restore') + '&booking_id=' + encodeURIComponent(id)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Booking restored successfully!');
                location.reload(); // Refresh the page to show updated data
            } else {
                alert('Error restoring booking: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error restoring booking. Please try again.');
        });
    }
}

function resetFilters() {
    // Clear all form fields and set visibility to show all items (including hidden)
    document.querySelector('select[name="status"]').value = '';
    document.querySelector('select[name="visibility"]').value = 'all';
    document.querySelector('input[name="q"]').value = '';
    document.querySelector('input[name="from"]').value = '';
    document.querySelector('input[name="to"]').value = '';
    
    // Redirect to the page with visibility=all to show all items including hidden ones
    window.location.href = 'manage_venue.php?visibility=all';
}

window.onclick = function(e){ 
    if(e.target===statusModal) statusModal.style.display='none'; 
    // viewModal click handling now managed by shared modal component
}
</script>

<?php require_once 'footer.php'; ?>
