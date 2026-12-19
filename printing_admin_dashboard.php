<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Get ALL printing requests for the dashboard table (not filtered by 6-hour rule)
// The 6-hour filtering is only used for the AJAX endpoint, not the main dashboard display
// Only show visible requests (not hidden) - check if is_hidden column exists first
$where_clause = "";
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM printing_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() > 0) {
        $where_clause = "WHERE (pr.is_hidden = 0 OR pr.is_hidden IS NULL)";
    }
} catch (Exception $e) {
    // Column doesn't exist, skip visibility filtering
}

$stmt = $pdo->prepare("
    SELECT pr.*, u.full_name as user_name, u.email as user_email 
    FROM printing_requests pr 
    JOIN users u ON pr.user_id = u.id 
    $where_clause
    ORDER BY pr.created_at DESC
    LIMIT 50
");
$stmt->execute();
$printing_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');
    
    $stmt = $pdo->prepare("
        UPDATE printing_requests 
        SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$new_status, $admin_notes, $request_id])) {
        // Get the request details to create notification
        $stmt = $pdo->prepare("SELECT pr.*, u.full_name as user_name FROM printing_requests pr JOIN users u ON pr.user_id = u.id WHERE pr.id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($request) {
            // Create notification for the user
            $notification_title = "Printing Request Update";
            $notification_message = "Your printing request for \"{$request['document_name']}\" has been {$new_status}";
            
            // Create notification using direct database insert
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, read_status) 
                VALUES (?, ?, ?, ?, 'unread')
            ");
            $stmt->execute([
                $request['user_id'],
                'printing',
                $notification_title,
                $notification_message
            ]);
        }
        
        $message = "Request status updated successfully!";
        $message_type = 'success';
    } else {
        $message = "Error updating request status.";
        $message_type = 'error';
    }
    
    // Refresh the page to show updated data
    header("Location: printing_admin_dashboard.php");
    exit();
}

// Get statistics from ALL requests (not just filtered ones)
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
        COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_requests,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_requests
    FROM printing_requests
");
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

$total_requests = $stats['total_requests'];
$pending_requests = $stats['pending_requests'];
$in_progress_requests = $stats['in_progress_requests'];
$completed_requests = $stats['completed_requests'];

// Include the header
require_once 'header_printing_admin_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh; box-sizing: border-box;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Welcome, <?= htmlspecialchars($full_name) ?>!</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Printing Admin Dashboard - Manage printing requests and system operations</p>
        </div>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div class="stat-card" data-stat="total" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-print" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Total Requests</h3>
                <p class="stat-number" style="font-size: 2.2em; font-weight: bold; color: #007bff; margin: 0;"><?= $total_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">All Print Jobs</div>
            </div>
            
            <div class="stat-card" data-stat="pending" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-clock" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Pending</h3>
                <p class="stat-number" style="font-size: 2.2em; font-weight: bold; color: #ffc107; margin: 0;"><?= $pending_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Awaiting Processing</div>
            </div>
            
            <div class="stat-card" data-stat="in_progress" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-cogs" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">In Progress</h3>
                <p class="stat-number" style="font-size: 2.2em; font-weight: bold; color: #17a2b8; margin: 0;"><?= $in_progress_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Currently Processing</div>
            </div>
            
            <div class="stat-card" data-stat="completed" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center; transition: all 0.3s ease; border-top: 2px solid #4169e1;">
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-check-circle" style="font-size: 1.8em; color: white;"></i>
                </div>
                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 1.1em; font-weight: 600;">Completed</h3>
                <p class="stat-number" style="font-size: 2.2em; font-weight: bold; color: #28a745; margin: 0;"><?= $completed_requests ?></p>
                <div style="margin-top: 10px; font-size: 0.9em; color: #6c757d;">Finished Jobs</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <a href="manage_printing.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-list" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">View All Requests</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Manage print requests</div>
                    </div>
                </a>
                
                <a href="printing_reports.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-bar" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Generate Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View analytics & reports</div>
                    </div>
                </a>
                
                <a href="printing_settings.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-cog" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">System Settings</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Configure system options</div>
                    </div>
                </a>
                
                <a href="printing_revenue.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-dollar-sign" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Revenue Reports</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">View financial insights</div>
                    </div>
                </a>
                
                <a href="printing_analytics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(155, 89, 182, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-line" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Analytics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Advanced insights</div>
                    </div>
                </a>
                
                <a href="printing_statistics.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-chart-pie" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Statistics</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Performance metrics</div>
                    </div>
                </a>
                

            </div>
        </div>

                <!-- Recent Requests Table -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0; color: #333;">Recent Printing Requests</h2>
                <div style="display: flex; gap: 10px;">
                    <button onclick="filterRequests('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: 1px solid #ddd; background: #007bff; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">All</button>
                    <button onclick="filterRequests('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Pending</button>
                    <button onclick="filterRequests('in_progress')" class="filter-btn" data-filter="in_progress" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">In Progress</button>
                    <button onclick="filterRequests('completed')" class="filter-btn" data-filter="completed" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Completed</button>
                    <button onclick="filterRequests('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; border-bottom: 2px solid #4169e1;">Declined</button>
                </div>
            </div>
            <div style="overflow-x: auto;">
                <table class="requests-table" id="requestsTable" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden; border: 1px solid #e0e6ed; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <thead>
                        <tr style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #ffffff;">
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">User</th>
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Document</th>
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Copies</th>
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date & Time</th>
                            <th style="padding: 15px; text-align: left; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="requestsTableBody">
                        <!-- Table content will be populated by JavaScript -->
                    </tbody>
                </table>
            </div>
            <?php if (count($printing_requests) > 10): ?>
                <p style="margin-top: 15px; text-align: center;">
                    <a href="manage_printing.php" class="btn btn-primary">View All Requests</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
    <div class="modal-content" style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 500px; border-radius: 10px;">
        <span class="close" onclick="closeModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <h2>Update Request Status</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="request_id" id="request_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="new_status" style="display: block; margin-bottom: 5px; font-weight: 600;">New Status</label>
                <select name="new_status" id="new_status" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="declined">Declined</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="admin_notes" style="display: block; margin-bottom: 5px; font-weight: 600;">Admin Notes</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" placeholder="Add any notes about this request..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical;"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; background: #007bff; color: white;">
                <i class="fas fa-save"></i> Update Status
            </button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()" style="padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; background: #6c757d; color: white; margin-left: 10px;">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
</div>

<!-- Include the enhanced request details modal -->
<?php require_once 'includes/request_details_modal.php'; ?>

<script>
    let currentFilter = 'all';
    let requestsData = <?= json_encode($printing_requests) ?>;
    
    // Initialize the table with the initial data
    console.log('Initial requests data:', requestsData);
    console.log('Initial requests count:', requestsData.length);

    function updateStatus(requestId, currentStatus) {
        document.getElementById('request_id').value = requestId;
        document.getElementById('new_status').value = currentStatus;
        document.getElementById('statusModal').style.display = 'block';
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

    function filterRequests(status) {
        console.log('=== Filtering requests by status:', status);
        currentFilter = status;
        
        // Update filter button styles
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
            btn.style.background = 'white';
            btn.style.color = '#333';
        });
        
        const activeBtn = document.querySelector(`[data-filter="${status}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
            activeBtn.style.background = '#007bff';
            activeBtn.style.color = 'white';
        }
        
        // Update the table with filtered data
        updateTableData();
        console.log('✓ Filter applied successfully');
    }

    function closeModal() {
        document.getElementById('statusModal').style.display = 'none';
    }

    // Remove the old closeViewModal function as it's now handled by the modal component

    // Close status modal when clicking outside
    window.onclick = function(event) {
        const statusModal = document.getElementById('statusModal');
        if (event.target == statusModal) {
            statusModal.style.display = 'none';
        }
    }

    // Real-time updates every 30 seconds
    setInterval(function() {
        console.log('=== Starting printing requests update ===');
        
        fetch('get_printing_requests.php')
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response ok:', response.ok);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('=== AJAX Response Analysis ===');
                console.log('Response success:', data.success);
                console.log('Requests count:', data.requests ? data.requests.length : 'No requests');
                console.log('Timestamp:', data.timestamp);
                
                if (data.success) {
                    requestsData = data.requests;
                    updateTableData();
                    
                    // Update statistics if provided
                    if (data.statistics) {
                        updateStatistics(data.statistics);
                        console.log('✓ Statistics updated successfully');
                    }
                    
                    console.log('✓ Table updated successfully');
                } else {
                    console.error('✗ API returned error:', data.error);
                }
            })
            .catch(error => {
                console.error('=== AJAX Error ===');
                console.error('Error details:', error);
                console.error('Error message:', error.message);
            });
    }, 30000);

    // Also update when the page becomes visible (user switches back to tab)
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            console.log('Page became visible, updating table...');
            updateTableData();
        }
    });

    // Initialize the table when page loads
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Page loaded, initializing table...');
        console.log('Initial requests data:', requestsData);
        
        // Initialize the table with the initial data
        updateTableData();
    });

    function updateTableData() {
        console.log('=== Starting table update ===');
        
        const tbody = document.getElementById('requestsTableBody');
        if (!tbody) {
            console.error('✗ Table body not found');
            return;
        }
        
        // Add visual feedback - show a subtle loading indicator
        const tableContainer = document.querySelector('.requests-table').parentElement;
        const loadingIndicator = document.createElement('div');
        loadingIndicator.id = 'loadingIndicator';
        loadingIndicator.style.cssText = 'position: absolute; top: 10px; right: 10px; background: #007bff; color: white; padding: 5px 10px; border-radius: 15px; font-size: 12px; z-index: 1000;';
        loadingIndicator.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Updating...';
        tableContainer.style.position = 'relative';
        tableContainer.appendChild(loadingIndicator);
        
        // Store current content for comparison
        const currentContent = tbody.innerHTML;
        console.log('Current content length:', currentContent.length);
        
        // Update the table with new data
        let html = '';
        const filteredRequests = currentFilter === 'all' ? 
            requestsData.slice(0, 10) : 
            requestsData.filter(r => r.status === currentFilter).slice(0, 10);
        
        console.log('Filtered requests count:', filteredRequests.length);
        console.log('Current filter:', currentFilter);
        console.log('Available statuses:', [...new Set(requestsData.map(r => r.status))]);
        
        if (filteredRequests.length === 0) {
            const message = requestsData.length === 0 ? 
                'No printing requests found.' : 
                `No ${currentFilter} requests found.`;
            html = `<tr><td colspan="6" style="text-align: center; padding: 40px; color: #666; font-style: italic;">${message}</td></tr>`;
        } else {
            filteredRequests.forEach(request => {
                html += `
                    <tr data-request-id="${request.id}" style="border-bottom: 1px solid #f0f0f0;" data-status="${request.status}">
                        <td style="padding: 15px;">
                            <div>
                                <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);">${request.user_name}</strong><br>
                                <small style="color: #2d3748; font-weight: 600;">${request.user_email}</small>
                            </div>
                        </td>
                        <td style="padding: 15px;">
                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);">${request.document_name}</strong><br>
                            <small style="color: #2d3748; font-weight: 600;">${request.description}</small>
                        </td>
                        <td style="padding: 15px;">
                            <span style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);">
                                <i class="fas fa-copy" style="margin-right: 3px; font-size: 10px;"></i>
                                ${request.copies} copy${request.copies != 1 ? 'ies' : ''}
                            </span>
                        </td>
                        <td style="padding: 15px;">${getStatusBadge(request.status)}</td>
                        <td style="padding: 15px;">
                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;">${formatDate(request.created_at)}</div>
                            <div style="font-size: 11px; color: #667eea; font-weight: 500; margin-top: 2px;">
                                <i class="fas fa-clock" style="margin-right: 3px; font-size: 10px;"></i>
                                ${new Date(request.created_at).toLocaleTimeString('en-US', {hour: '2-digit', minute:'2-digit'})}
                            </div>
                        </td>
                        <td style="padding: 15px;">
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <button onclick="viewRequest(${request.id})" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(0,123,255,0.3); display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-eye" style="font-size: 10px;"></i> View
                                </button>
                                ${['pending', 'in_progress'].includes(request.status) ? `
                                    <button onclick="updateStatus(${request.id}, '${request.status}')" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(23,162,184,0.3); display: flex; align-items: center; gap: 4px;">
                                        <i class="fas fa-edit" style="font-size: 10px;"></i> Update
                                    </button>
                                ` : ''}
                                <button onclick="hideRequest(${request.id})" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 4px rgba(220,53,69,0.3); display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-eye-slash" style="font-size: 10px;"></i> Hide
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }
        
        // Check if content is actually different
        if (html === currentContent) {
            console.log('⚠ Content is identical, no update needed');
        } else {
            console.log('✓ Content is different, updating table');
            tbody.innerHTML = html;
            console.log('✓ Table updated successfully');
        }
        
        // Remove loading indicator
        const indicator = document.getElementById('loadingIndicator');
        if (indicator) {
            indicator.remove();
        }
        
        console.log('=== Update process completed ===');
    }

    function updateStatistics(stats) {
        console.log('=== Updating statistics ===');
        console.log('New statistics:', stats);
        
        // Add visual feedback - briefly highlight the cards being updated
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.style.transform = 'scale(1.02)';
            card.style.boxShadow = '0 6px 25px rgba(0,0,0,0.15)';
        });
        
        // Update the statistics cards using better selectors
        const totalElement = document.querySelector('[data-stat="total"] .stat-number');
        const pendingElement = document.querySelector('[data-stat="pending"] .stat-number');
        const inProgressElement = document.querySelector('[data-stat="in_progress"] .stat-number');
        const completedElement = document.querySelector('[data-stat="completed"] .stat-number');
        
        if (totalElement) totalElement.textContent = stats.total_requests || 0;
        if (pendingElement) pendingElement.textContent = stats.pending_requests || 0;
        if (inProgressElement) inProgressElement.textContent = stats.in_progress_requests || 0;
        if (completedElement) completedElement.textContent = stats.completed_requests || 0;
        
        // Remove visual feedback after a short delay
        setTimeout(() => {
            statCards.forEach(card => {
                card.style.transform = 'scale(1)';
                card.style.boxShadow = '0 4px 20px rgba(0,0,0,0.08)';
            });
        }, 500);
        
        console.log('✓ Statistics cards updated');
    }

    // Helper functions for status badge and date formatting
    function getStatusBadge(status) {
        const statusColors = {
            'pending': '#ffc107',
            'approved': '#28a745',
            'completed': '#20c997',
            'declined': '#dc3545',
            'cancelled': '#6c757d'
        };
        
        const statusText = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
        return `<span style="background: ${statusColors[status] || '#6c757d'}; color: white; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">${statusText}</span>`;
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
    }

    function hideRequest(requestId) {
        if (confirm('Are you sure you want to hide this printing request? It will be removed from the dashboard but remain in the database.')) {
            // Find the table row for this request
            const row = document.querySelector(`tr[data-request-id="${requestId}"]`) || 
                       document.querySelector(`button[onclick*="${requestId}"]`).closest('tr');
            
            // Add visual feedback - fade out the row
            if (row) {
                row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                row.style.opacity = '0.5';
                row.style.transform = 'scale(0.95)';
            }
            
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
                    // Smoothly remove the row from the table
                    if (row) {
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.9) translateX(-20px)';
                        setTimeout(() => {
                            row.style.display = 'none';
                            // Show success message
                            showNotification('Printing request hidden successfully! You can restore it from Manage Printing.', 'success');
                        }, 500);
                    } else {
                        showNotification('Printing request hidden successfully!', 'success');
                    }
                } else {
                    // Restore row appearance on error
                    if (row) {
                        row.style.opacity = '1';
                        row.style.transform = 'scale(1)';
                    }
                    showNotification('Error hiding request: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Restore row appearance on error
                if (row) {
                    row.style.opacity = '1';
                    row.style.transform = 'scale(1)';
                }
                showNotification('Error hiding request. Please try again.', 'error');
            });
        }
    }

    // Function to show notifications
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? 'linear-gradient(135deg, #28a745 0%, #20c997 100%)' : 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 1000;
            font-weight: 600;
            max-width: 300px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}" style="margin-right: 8px;"></i>
            ${message}
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.opacity = '1';
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after 4 seconds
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
</script>

<style>
    /* Mobile Responsive Styles for Dashboard */
    @media (max-width: 720px) {
        .container {
            max-width: 100% !important;
            padding: 15px !important;
            margin: 0 !important;
        }
        
        .dashboard-content {
            width: 100%;
        }
        
        /* Ensure statistics grid is properly aligned on mobile */
        .dashboard-content > div:nth-child(2) {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        /* Adjust welcome section for mobile */
        .dashboard-content > div:first-child {
            padding: 20px !important;
            margin-bottom: 20px !important;
        }
        
        .dashboard-content > div:first-child h1 {
            font-size: 2em !important;
        }
        
        .dashboard-content > div:first-child p {
            font-size: 1em !important;
        }
        
        /* Adjust quick actions grid for mobile */
        .dashboard-content > div:nth-child(3) {
            padding: 20px !important;
            margin-bottom: 20px !important;
        }
        
        .dashboard-content > div:nth-child(3) > div:last-child {
            grid-template-columns: 1fr !important;
            gap: 15px !important;
        }
        
        /* Adjust table container for mobile */
        .dashboard-content > div:last-child {
            padding: 15px !important;
            overflow-x: auto;
        }
        
        /* Ensure filter buttons are properly spaced on mobile */
        .dashboard-content > div:last-child > div:first-child {
            flex-direction: column;
            gap: 10px;
            align-items: stretch;
        }
        
        .dashboard-content > div:last-child > div:first-child > div:last-child {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }
    }
    
    @media (max-width: 480px) {
        .container {
            padding: 10px !important;
        }
        
        .dashboard-content > div:first-child {
            padding: 15px !important;
        }
        
        .dashboard-content > div:first-child h1 {
            font-size: 1.8em !important;
        }
        
        .dashboard-content > div:nth-child(3) {
            padding: 15px !important;
        }
        
        .dashboard-content > div:last-child {
            padding: 10px !important;
        }
    }
    
    /* Filter button hover effects */
    .filter-btn {
        transition: all 0.3s ease !important;
    }
    
    .filter-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
    }
    
    .filter-btn.active {
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(0,123,255,0.3) !important;
    }
    
    /* Responsive filter buttons */
    @media (max-width: 768px) {
        .dashboard-content > div:last-child > div:first-child > div:last-child {
            flex-wrap: wrap !important;
            gap: 8px !important;
        }
        
        .filter-btn {
            flex: 1 !important;
            min-width: 80px !important;
            font-size: 11px !important;
            padding: 6px 12px !important;
        }
    }
</style>

<?php
// Include the footer
require_once 'footer.php';
?>
