<?php
session_start();
require_once 'db.php';
require_once 'PaymentService.php';

if (!isset($_SESSION['logged_in'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];

// Get payment details from URL parameters or session
$transactionId = $_GET['transaction_id'] ?? $_SESSION['last_transaction_id'] ?? null;
$paymentProvider = $_GET['provider'] ?? $_SESSION['last_payment_provider'] ?? null;

$paymentDetails = null;
if ($transactionId && $paymentProvider) {
    // Get payment details from database
    $stmt = $conn->prepare("
        SELECT p.*, u.FullName as user_name, u.Email as user_email 
        FROM payments p 
        JOIN users u ON p.userId = u.UserID 
        WHERE p.transactionReference = ? AND p.paymentProvider = ?
    ");
    $stmt->execute([$transactionId, $paymentProvider]);
    $paymentDetails = $stmt->fetch();
}

$pageTitle = "Payment Confirmation";
$pageContent = '
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Payment Confirmation</h4>
                </div>
                <div class="card-body">
                    ' . ($paymentDetails ? '
                        <div class="text-center mb-4">
                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                            <h3 class="text-success mt-3">Payment Successful!</h3>
                            <p class="text-muted">Your payment has been processed successfully.</p>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Transaction Details</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Transaction ID:</strong></td>
                                        <td>' . htmlspecialchars($paymentDetails['transactionReference']) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Amount:</strong></td>
                                        <td>K' . number_format($paymentDetails['amount'], 2) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Service Type:</strong></td>
                                        <td>' . ucfirst(str_replace('_', ' ', $paymentDetails['serviceType'])) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment Provider:</strong></td>
                                        <td>' . ucfirst(str_replace('_', ' ', $paymentDetails['paymentProvider'])) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Date:</strong></td>
                                        <td>' . htmlspecialchars($paymentDetails['date']) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td><span class="badge bg-success">' . ucfirst($paymentDetails['status']) . '</span></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>User Information</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Name:</strong></td>
                                        <td>' . htmlspecialchars($paymentDetails['user_name']) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>' . htmlspecialchars($paymentDetails['user_email']) . '</td>
                                    </tr>
                                    <tr>
                                        <td><strong>User ID:</strong></td>
                                        <td>' . htmlspecialchars($paymentDetails['userId']) . '</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h6>What happens next?</h6>
                            <ul>
                                <li>Your request has been submitted and is pending approval.</li>
                                <li>You will receive an email notification once your request is approved or declined.</li>
                                <li>You can track the status of your request from your dashboard.</li>
                                <li>For printing requests, you will be notified when your documents are ready for pickup.</li>
                                <li>For venue bookings, you will receive confirmation details once approved.</li>
                            </ul>
                        </div>
                        
                        <div class="mt-4 text-center">
                            <a href="' . ($userRole === 'student' ? 'student_dashboard.php' : ($userRole === 'staff' ? 'staff_dashboard.php' : 'super_admin_dashboard.php')) . '" class="btn btn-primary">
                                <i class="fas fa-home"></i> Go to Dashboard
                            </a>
                            <a href="my-bookings.php" class="btn btn-outline-primary">
                                <i class="fas fa-list"></i> View My Bookings
                            </a>
                        </div>
                    ' : '
                        <div class="text-center">
                            <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                            <h3 class="text-warning mt-3">Payment Information Not Found</h3>
                            <p class="text-muted">We could not retrieve the payment details. Please contact support if you believe this is an error.</p>
                            <a href="' . ($userRole === 'student' ? 'student_dashboard.php' : ($userRole === 'staff' ? 'staff_dashboard.php' : 'super_admin_dashboard.php')) . '" class="btn btn-primary">
                                <i class="fas fa-home"></i> Go to Dashboard
                            </a>
                        </div>
                    ') . '
                </div>
            </div>
        </div>
    </div>
</div>
';

include '_layout.php';
?> 