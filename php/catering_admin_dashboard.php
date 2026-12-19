<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has the correct role
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'cateringadmin') {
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
            case 'approve_request':
                approveCateringRequest($conn, $_POST['request_id']);
                break;
            case 'decline_request':
                declineCateringRequest($conn, $_POST['request_id']);
                break;
            case 'update_status':
                updateCateringStatus($conn, $_POST['request_id'], $_POST['status']);
                break;
            case 'update_payment':
                updatePaymentStatus($conn, $_POST['request_id'], $_POST['payment_status']);
                break;
        }
    }
}

function approveCateringRequest($conn, $requestId) {
    $stmt = $conn->prepare("UPDATE catering_requests SET status = 'approved' WHERE id = ?");
    if ($stmt->execute([$requestId])) {
        $_SESSION['success'] = "Catering request approved successfully.";
    } else {
        $_SESSION['error'] = "Failed to approve request.";
    }
}

function declineCateringRequest($conn, $requestId) {
    $stmt = $conn->prepare("UPDATE catering_requests SET status = 'declined' WHERE id = ?");
    if ($stmt->execute([$requestId])) {
        $_SESSION['success'] = "Catering request declined successfully.";
    } else {
        $_SESSION['error'] = "Failed to decline request.";
    }
}

function updateCateringStatus($conn, $requestId, $status) {
    $stmt = $conn->prepare("UPDATE catering_requests SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $requestId])) {
        $_SESSION['success'] = "Status updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update status.";
    }
}

function updatePaymentStatus($conn, $requestId, $paymentStatus) {
    $stmt = $conn->prepare("UPDATE catering_requests SET paymentStatus = ? WHERE id = ?");
    if ($stmt->execute([$paymentStatus, $requestId])) {
        $_SESSION['success'] = "Payment status updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update payment status.";
    }
}

// Get all catering requests
$stmt = $conn->prepare("
    SELECT cr.*, u.FullName as user_name, u.Email as user_email 
    FROM catering_requests cr 
    JOIN users u ON cr.requestedByUserId = u.UserID 
    ORDER BY cr.createdAt DESC
");
$stmt->execute();
$cateringRequests = $stmt->fetchAll();

$pageTitle = "Catering Admin Dashboard";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Catering Admin Dashboard</h1>
            <p class="lead">Manage catering requests and monitor payment status</p>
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
                    <h5 class="card-title">Total Requests</h5>
                    <h3 class="card-text">' . count($cateringRequests) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Pending</h5>
                    <h3 class="card-text">' . count(array_filter($cateringRequests, function($req) { return $req['status'] == 'pending'; })) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Completed</h5>
                    <h3 class="card-text">' . count(array_filter($cateringRequests, function($req) { return $req['status'] == 'completed'; })) . '</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Paid</h5>
                    <h3 class="card-text">' . count(array_filter($cateringRequests, function($req) { return $req['paymentStatus'] == 'paid'; })) . '</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Catering Requests Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Catering Requests</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Menu Type</th>
                                    <th>Date</th>
                                    <th>Guest Count</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . (count($cateringRequests) > 0 ? 
                                    implode('', array_map(function($request) {
                                        return '<tr>
                                            <td>#' . $request['id'] . '</td>
                                            <td>
                                                <strong>' . htmlspecialchars($request['user_name']) . '</strong><br>
                                                <small>' . htmlspecialchars($request['user_email']) . '</small>
                                            </td>
                                            <td>' . ucfirst(str_replace('_', ' ', $request['menuType'])) . '</td>
                                            <td>' . htmlspecialchars($request['date']) . '</td>
                                            <td>' . htmlspecialchars($request['guestCount']) . '</td>
                                            <td>K' . number_format($request['estimatedCost'], 2) . '</td>
                                            <td>
                                                <span class="badge bg-' . ($request['status'] == 'completed' ? 'success' : ($request['status'] == 'approved' ? 'primary' : ($request['status'] == 'pending' ? 'warning' : 'danger'))) . '">
                                                    ' . ucfirst($request['status']) . '
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-' . ($request['paymentStatus'] == 'paid' ? 'success' : 'warning') . '">
                                                    ' . ucfirst($request['paymentStatus']) . '
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestModal' . $request['id'] . '">
                                                        View
                                                    </button>
                                                    ' . ($request['status'] == 'pending' ? '
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="approve_request">
                                                            <input type="hidden" name="request_id" value="' . $request['id'] . '">
                                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                                        </form>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="decline_request">
                                                            <input type="hidden" name="request_id" value="' . $request['id'] . '">
                                                            <button type="submit" class="btn btn-sm btn-danger">Decline</button>
                                                        </form>
                                                    ' : '') . '
                                                </div>
                                            </td>
                                        </tr>';
                                    }, $cateringRequests)) : '<tr><td colspan="9" class="text-center">No catering requests found</td></tr>'
                                ) . '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Request Detail Modals -->
' . implode('', array_map(function($request) {
    return '
    <div class="modal fade" id="requestModal' . $request['id'] . '" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Catering Request #' . $request['id'] . '</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Request Details</h6>
                            <table class="table table-sm">
                                <tr><td><strong>User:</strong></td><td>' . htmlspecialchars($request['user_name']) . '</td></tr>
                                <tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($request['user_email']) . '</td></tr>
                                <tr><td><strong>Menu Type:</strong></td><td>' . ucfirst(str_replace('_', ' ', $request['menuType'])) . '</td></tr>
                                <tr><td><strong>Date:</strong></td><td>' . htmlspecialchars($request['date']) . '</td></tr>
                                <tr><td><strong>Guest Count:</strong></td><td>' . htmlspecialchars($request['guestCount']) . '</td></tr>
                                <tr><td><strong>Amount:</strong></td><td>K' . number_format($request['estimatedCost'], 2) . '</td></tr>
                                <tr><td><strong>Created:</strong></td><td>' . htmlspecialchars($request['createdAt']) . '</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Special Requirements</h6>
                            <p>' . htmlspecialchars($request['specialRequirements'] ?: 'None specified') . '</p>
                            
                            <h6>Update Status</h6>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="request_id" value="' . $request['id'] . '">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="pending"' . ($request['status'] == 'pending' ? ' selected' : '') . '>Pending</option>
                                        <option value="approved"' . ($request['status'] == 'approved' ? ' selected' : '') . '>Approved</option>
                                        <option value="completed"' . ($request['status'] == 'completed' ? ' selected' : '') . '>Completed</option>
                                        <option value="declined"' . ($request['status'] == 'declined' ? ' selected' : '') . '>Declined</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Payment Status</label>
                                    <select name="payment_status" class="form-select">
                                        <option value="pending"' . ($request['paymentStatus'] == 'pending' ? ' selected' : '') . '>Pending</option>
                                        <option value="paid"' . ($request['paymentStatus'] == 'paid' ? ' selected' : '') . '>Paid</option>
                                        <option value="refunded"' . ($request['paymentStatus'] == 'refunded' ? ' selected' : '') . '>Refunded</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">Update</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>';
}, $cateringRequests)) . '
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