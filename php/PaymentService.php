<?php
require_once 'db.php';

class PaymentService {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Process BSP Pay payment (Mock implementation for testing)
     */
    public function processBSPPay($amount, $reference, $returnUrl) {
        try {
            // Mock response for testing - in production, this would call real BSP API
            $transactionId = 'BSP_' . time() . '_' . rand(1000, 9999);
            
            // Simulate API delay
            sleep(1);
            
            // Mock success response
            return new PaymentResult(true, $transactionId, 'Payment initiated successfully');
        } catch (Exception $e) {
            return new PaymentResult(false, null, 'BSP Pay error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process Kina Bank payment (Mock implementation for testing)
     */
    public function processKinaBank($amount, $reference, $returnUrl) {
        try {
            // Mock response for testing - in production, this would call real Kina Bank API
            $transactionId = 'KINA_' . time() . '_' . rand(1000, 9999);
            
            // Simulate API delay
            sleep(1);
            
            // Mock success response
            return new PaymentResult(true, $transactionId, 'Payment initiated successfully');
        } catch (Exception $e) {
            return new PaymentResult(false, null, 'Kina Bank error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process Digicel CellMoni payment (Mock implementation for testing)
     */
    public function processCellMoni($amount, $reference, $phoneNumber) {
        try {
            // Mock response for testing - in production, this would call real CellMoni API
            $transactionId = 'CELL_' . time() . '_' . rand(1000, 9999);
            
            // Simulate API delay
            sleep(1);
            
            // Mock success response
            return new PaymentResult(true, $transactionId, 'Payment request sent to phone');
        } catch (Exception $e) {
            return new PaymentResult(false, null, 'CellMoni error: ' . $e->getMessage());
        }
    }
    
    /**
     * Process Vodafone M-PAiSA payment (Mock implementation for testing)
     */
    public function processMPaisa($amount, $reference, $phoneNumber) {
        try {
            // Mock response for testing - in production, this would call real M-PAiSA API
            $transactionId = 'MPAI_' . time() . '_' . rand(1000, 9999);
            
            // Simulate API delay
            sleep(1);
            
            // Mock success response
            return new PaymentResult(true, $transactionId, 'Payment request sent to phone');
        } catch (Exception $e) {
            return new PaymentResult(false, null, 'M-PAiSA error: ' . $e->getMessage());
        }
    }
    
    /**
     * Make HTTP request to payment providers (Mock implementation)
     */
    private function makeHttpRequest($url, $data) {
        // Mock HTTP response for testing
        // In production, this would make real HTTP requests
        
        // Simulate network delay
        usleep(500000); // 0.5 seconds
        
        // Return mock success response
        return [
            'success' => true,
            'transactionId' => 'MOCK_' . time() . '_' . rand(1000, 9999),
            'message' => 'Payment processed successfully'
        ];
    }
    
    /**
     * Save payment record to database
     */
    public function savePayment($serviceType, $amount, $userId, $paymentProvider, $transactionReference, $requestId = null) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO payments (serviceType, amount, userId, paymentProvider, transactionReference, requestId, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            $stmt->execute([$serviceType, $amount, $userId, $paymentProvider, $transactionReference, $requestId]);
            
            return $this->conn->lastInsertId();
        } catch (Exception $e) {
            error_log("Payment save error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($paymentId, $status, $transactionReference = null) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE payments 
                SET status = ?, transactionReference = ?, updatedAt = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            
            return $stmt->execute([$status, $transactionReference, $paymentId]);
        } catch (Exception $e) {
            error_log("Payment status update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verify payment transaction (Mock implementation)
     */
    public function verifyPayment($transactionReference, $paymentProvider) {
        try {
            // Mock verification - in production, this would verify with payment providers
            switch ($paymentProvider) {
                case 'bsp_pay':
                    return $this->verifyBSPPayment($transactionReference);
                case 'kinabank':
                    return $this->verifyKinaBankPayment($transactionReference);
                case 'cellmoni':
                    return $this->verifyCellMoniPayment($transactionReference);
                case 'mpaisa':
                    return $this->verifyMPaisaPayment($transactionReference);
                default:
                    return false;
            }
        } catch (Exception $e) {
            error_log("Payment verification error: " . $e->getMessage());
            return false;
        }
    }
    
    private function verifyBSPPayment($transactionReference) {
        // Mock verification for BSP payments
        return true; // Always return true for testing
    }
    
    private function verifyKinaBankPayment($transactionReference) {
        // Mock verification for Kina Bank payments
        return true; // Always return true for testing
    }
    
    private function verifyCellMoniPayment($transactionReference) {
        // Mock verification for CellMoni payments
        return true; // Always return true for testing
    }
    
    private function verifyMPaisaPayment($transactionReference) {
        // Mock verification for M-PAiSA payments
        return true; // Always return true for testing
    }
}

/**
 * Payment Result Model
 */
class PaymentResult {
    public $success;
    public $transactionId;
    public $message;
    
    public function __construct($success, $transactionId, $message) {
        $this->success = $success;
        $this->transactionId = $transactionId;
        $this->message = $message;
    }
}
?> 