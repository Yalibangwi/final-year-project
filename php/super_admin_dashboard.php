<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'superadmin') {
    header('Location: ../signin.php');
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_user_role':
                updateUserRole($conn, $_POST['user_id'], $_POST['role']);
                break;
            case 'update_user_status':
                updateUserStatus($conn, $_POST['user_id'], $_POST['status']);
                break;
        }
    }
}

function updateUserRole($conn, $userId, $role) {
    $stmt = $conn->prepare("UPDATE users SET Role = ? WHERE UserID = ?");
    if ($stmt->execute([$role, $userId])) {
        $_SESSION['success'] = "User role updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update user role.";
    }
}

function updateUserStatus($conn, $userId, $status) {
    $stmt = $conn->prepare("UPDATE users SET Status = ? WHERE UserID = ?");
    if ($stmt->execute([$status, $userId])) {
        $_SESSION['success'] = "User status updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update user status.";
    }
}

// Get all users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY createdAt DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// Get statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
$stmt->execute();
$totalUsers = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM venue_bookings");
$stmt->execute();
$totalBookings = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM printing_requests");
$stmt->execute();
$totalPrinting = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM catering_requests");
$stmt->execute();
$totalCatering = $stmt->fetchColumn();

$pageTitle = "Super Admin Dashboard";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Super Admin Dashboard</h1>
            <p class="lead">Manage users, roles, and all services</p>
        </div>
    </div>

    <!-- Success/Error Messages -->
    ' . (isset($_SESSION['success']) ? '<div class="alert alert-success">' . $_SESSION['success'] . '</div>' : '') . '
    ' . (isset($_SESSION['error']) ? '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>' : '') . '

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Users</h5>
                    <h3 class="card-text">' . $totalUsers . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Venue Bookings</h5>
                    <h3 class="card-text">' . $totalBookings . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Printing Requests</h5>
                    <h3 class="card-text">' . $totalPrinting . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Catering Requests</h5>
                    <h3 class="card-text">' . $totalCatering . '</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- User Management -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">User Management</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($users) > 0 ? 
                                    implode('', array_map(function($user) {
                                        return '<tr>
                                            <td>#' . $user['UserID'] . '</td>
                                            <td>' . htmlspecialchars($user['FullName']) . '</td>
                                            <td>' . htmlspecialchars($user['Email']) . '</td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_user_role">
                                                    <input type="hidden" name="user_id" value="' . $user['UserID'] . '">
                                                    <select name="role" class="form-select form-select-sm" style="width: auto;">
                                                        <option value="student"' . ($user['Role'] == 'student' ? ' selected' : '') . '>Student</option>
                                                        <option value="staff"' . ($user['Role'] == 'staff' ? ' selected' : '') . '>Staff</option>
                                                        <option value="printingadmin"' . ($user['Role'] == 'printingadmin' ? ' selected' : '') . '>Printing Admin</option>
                                                        <option value="cateringadmin"' . ($user['Role'] == 'cateringadmin' ? ' selected' : '') . '>Catering Admin</option>
                                                        <option value="venueadmin"' . ($user['Role'] == 'venueadmin' ? ' selected' : '') . '>Venue Admin</option>
                                                        <option value="superadmin"' . ($user['Role'] == 'superadmin' ? ' selected' : '') . '>Super Admin</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                                </form>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_user_status">
                                                    <input type="hidden" name="user_id" value="' . $user['UserID'] . '">
                                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                                        <option value="active"' . ($user['Status'] == 'active' ? ' selected' : '') . '>Active</option>
                                                        <option value="inactive"' . ($user['Status'] == 'inactive' ? ' selected' : '') . '>Inactive</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-warning">Update</button>
                                                </form>
                                            </td>
                                            <td>' . htmlspecialchars($user['createdAt']) . '</td>
                                            <td>
                                                <span class="badge bg-' . ($user['Status'] == 'active' ? 'success' : 'danger') . '">' . ucfirst($user['Status']) . '</span>
                                            </td>
                                        </tr>';
                                    }, $users)) : '<tr><td colspan="7" class="text-center">No users found</td></tr>'
                                ) . '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
';

$additionalJs = '
<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll(".alert").forEach(function(alert) {
        alert.style.display = "none";
    });
}, 5000);
</script>
';

// Clear session messages
unset($_SESSION['success'], $_SESSION['error']);

include '_layout.php';
?> 