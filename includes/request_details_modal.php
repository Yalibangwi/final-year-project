<?php
/**
 * Reusable Request Details Modal Component
 * This modal displays detailed information about requests including user info, 
 * document/event details, financial information, and file attachments
 */

// This file should be included in admin dashboard pages
// The modal will be populated via JavaScript AJAX calls
?>

<style>
/* Ensure modal is perfectly centered and non-draggable */
#requestDetailsModal {
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
}

#requestDetailsModal .modal-content {
    -webkit-user-drag: none;
    -khtml-user-drag: none;
    -moz-user-drag: none;
    -o-user-drag: none;
    user-drag: none;
    pointer-events: auto;
}

/* Prevent any accidental dragging */
#requestDetailsModal * {
    -webkit-user-drag: none;
    -khtml-user-drag: none;
    -moz-user-drag: none;
    -o-user-drag: none;
    user-drag: none;
}
</style>

<!-- Enhanced Request Details Modal -->
<div id="requestDetailsModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(2px);">
    <div class="modal-content" style="background-color: #ffffff; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); padding: 0; border: none; width: 90%; max-width: 1000px; max-height: 90vh; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); overflow: hidden; overflow-y: auto;">
        <!-- Modal Header -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px 30px; color: white; position: relative; cursor: default; user-select: none;">
            <h2 style="margin: 0; font-size: 1.5em; font-weight: 600; display: flex; align-items: center; pointer-events: none;">
                <i class="fas fa-info-circle" style="margin-right: 10px; font-size: 1.2em;"></i>
                Request Details
            </h2>
            <span class="close" onclick="closeRequestDetailsModal()" style="position: absolute; top: 15px; right: 20px; color: white; font-size: 28px; font-weight: bold; cursor: pointer; opacity: 0.8; transition: opacity 0.3s; pointer-events: auto;">&times;</span>
        </div>
        
        <!-- Modal Body -->
        <div style="padding: 30px;">
            <div id="requestDetailsContent">
                <!-- Content will be loaded here via JavaScript -->
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2em; margin-bottom: 15px;"></i>
                    <p>Loading request details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Enhanced Modal Styles */
.modal {
    animation: fadeIn 0.3s ease-out;
}

.modal-content {
    animation: slideIn 0.3s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideIn {
    from { 
        opacity: 0;
        transform: translateY(-50px) scale(0.95);
    }
    to { 
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.close:hover {
    opacity: 1 !important;
}

/* Request Details Grid Layout */
.request-details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.request-details-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    border-left: 4px solid #007bff;
}

.request-details-section h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 1.1em;
    font-weight: 600;
    display: flex;
    align-items: center;
}

.request-details-section h3 i {
    margin-right: 8px;
    color: #007bff;
}

.request-details-section .detail-item {
    margin-bottom: 12px;
    display: flex;
    flex-direction: column;
}

.request-details-section .detail-label {
    font-weight: 600;
    color: #555;
    font-size: 0.9em;
    margin-bottom: 4px;
}

.request-details-section .detail-value {
    color: #333;
    font-size: 1em;
    word-break: break-word;
}

/* Status Badge */
.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending { background: #ffc107; color: #212529; }
.status-approved { background: #28a745; color: white; }
.status-declined { background: #dc3545; color: white; }
.status-completed { background: #20c997; color: white; }
.status-cancelled { background: #6c757d; color: white; }
.status-in_progress { background: #17a2b8; color: white; }

/* File Preview Section */
.file-preview-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    border-left: 4px solid #28a745;
    margin-top: 20px;
}

.file-preview-section h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 1.1em;
    font-weight: 600;
    display: flex;
    align-items: center;
}

.file-preview-section h3 i {
    margin-right: 8px;
    color: #28a745;
}

.document-preview {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.view-document-btn {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 0.9em;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.view-document-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,123,255,0.3);
    color: white;
    text-decoration: none;
}

.payment-screenshot {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border: 2px solid #e9ecef;
}

.payment-screenshot:hover {
    transform: scale(1.02);
    transition: transform 0.3s ease;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modal-content {
        width: 95% !important;
        margin: 10% auto !important;
    }
    
    .request-details-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .request-details-section {
        padding: 15px;
    }
    
    .document-preview {
        flex-direction: column;
        align-items: flex-start;
    }
}

/* Loading Animation */
.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
// Enhanced Modal Functions
function showRequestDetailsModal() {
    document.getElementById('requestDetailsModal').style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeRequestDetailsModal() {
    document.getElementById('requestDetailsModal').style.display = 'none';
    document.body.style.overflow = 'auto'; // Restore scrolling
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('requestDetailsModal');
    if (event.target === modal) {
        closeRequestDetailsModal();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeRequestDetailsModal();
    }
});

// Function to populate modal content (to be called by specific dashboard scripts)
function populateRequestDetails(data, type) {
    const content = document.getElementById('requestDetailsContent');
    
    if (!data) {
        content.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #dc3545;">
                <i class="fas fa-exclamation-triangle" style="font-size: 2em; margin-bottom: 15px;"></i>
                <p>Error loading request details</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    
    if (type === 'printing') {
        html = generatePrintingRequestHTML(data);
    } else if (type === 'catering') {
        html = generateCateringRequestHTML(data);
    } else if (type === 'venue') {
        html = generateVenueRequestHTML(data);
    }
    
    content.innerHTML = html;
}

// Generate HTML for Printing Request Details
function generatePrintingRequestHTML(data) {
    return `
        <div class="request-details-grid">
            <!-- User Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-user"></i>User Information</h3>
                <div class="detail-item">
                    <div class="detail-label">Name</div>
                    <div class="detail-value">${data.user_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Email</div>
                    <div class="detail-value">${data.user_email || 'N/A'}</div>
                </div>
            </div>
            
            <!-- Document Details -->
            <div class="request-details-section">
                <h3><i class="fas fa-file-alt"></i>Document Details</h3>
                <div class="detail-item">
                    <div class="detail-label">Document</div>
                    <div class="detail-value">${data.document_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Description</div>
                    <div class="detail-value">${data.description || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Copies</div>
                    <div class="detail-value">${data.copies || '1'}</div>
                </div>
            </div>
            
            <!-- Financial Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-dollar-sign"></i>Financial</h3>
                <div class="detail-item">
                    <div class="detail-label">Amount</div>
                    <div class="detail-value" style="font-size: 1.2em; font-weight: 600; color: #28a745;">K${parseFloat(data.total_amount || 0).toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-${data.status || 'pending'}">${(data.status || 'pending').replace('_', ' ')}</span>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Date</div>
                    <div class="detail-value">${formatDateTime(data.created_at)}</div>
                </div>
            </div>
            
            <!-- Files Section -->
            <div class="request-details-section">
                <h3><i class="fas fa-paperclip"></i>Files</h3>
                <div class="document-preview">
                    <a href="uploads/documents/${data.document_file}" target="_blank" class="view-document-btn">
                        <i class="fas fa-file-pdf"></i>
                        View Document
                    </a>
                </div>
                ${data.payment_screenshot ? `
                    <div style="margin-top: 15px;">
                        <div class="detail-label">Payment Screenshot</div>
                        <img src="uploads/payment_screenshots/${data.payment_screenshot}" 
                             alt="Payment Screenshot" 
                             class="payment-screenshot"
                             style="max-width: 200px; cursor: pointer;"
                             onclick="openImageModal('uploads/payment_screenshots/${data.payment_screenshot}')">
                    </div>
                ` : ''}
            </div>
        </div>
        
        ${data.admin_notes ? `
            <div class="request-details-section">
                <h3><i class="fas fa-sticky-note"></i>Admin Notes</h3>
                <div class="detail-value">${data.admin_notes}</div>
            </div>
        ` : ''}
    `;
}

// Generate HTML for Catering Request Details
function generateCateringRequestHTML(data) {
    return `
        <div class="request-details-grid">
            <!-- User Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-user"></i>User Information</h3>
                <div class="detail-item">
                    <div class="detail-label">Name</div>
                    <div class="detail-value">${data.user_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Email</div>
                    <div class="detail-value">${data.user_email || 'N/A'}</div>
                </div>
            </div>
            
            <!-- Event Details -->
            <div class="request-details-section">
                <h3><i class="fas fa-calendar-alt"></i>Event Details</h3>
                <div class="detail-item">
                    <div class="detail-label">Event Name</div>
                    <div class="detail-value">${data.event_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Date & Time</div>
                    <div class="detail-value">${formatDate(data.event_date)} at ${data.start_time || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Number of Guests</div>
                    <div class="detail-value">${data.number_of_guests || 'N/A'} people</div>
                </div>
            </div>
            
            <!-- Financial Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-dollar-sign"></i>Financial</h3>
                <div class="detail-item">
                    <div class="detail-label">Amount</div>
                    <div class="detail-value" style="font-size: 1.2em; font-weight: 600; color: #28a745;">K${parseFloat(data.total_amount || 0).toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-${data.status || 'pending'}">${(data.status || 'pending').replace('_', ' ')}</span>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Date</div>
                    <div class="detail-value">${formatDateTime(data.created_at)}</div>
                </div>
            </div>
            
            <!-- Menu Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-utensils"></i>Menu Details</h3>
                <div class="detail-item">
                    <div class="detail-label">Menu Selection</div>
                    <div class="detail-value" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef;">
                        ${data.menu_type ? `
                            <div style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                <i class="fas fa-utensils" style="margin-right: 8px; color: #e67e22;"></i>
                                ${data.menu_type}
                            </div>
                        ` : '<span style="color: #6c757d; font-style: italic;">No menu selected</span>'}
                    </div>
                </div>
                ${data.special_requirements ? `
                    <div class="detail-item">
                        <div class="detail-label">Special Requirements</div>
                        <div class="detail-value" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef;">
                            <div style="color: #495057; line-height: 1.5; white-space: pre-wrap;">${data.special_requirements}</div>
                        </div>
                    </div>
                ` : ''}
            </div>
        </div>
        
        <!-- Payment Screenshot -->
        ${data.payment_screenshot ? `
            <div class="file-preview-section">
                <h3><i class="fas fa-credit-card"></i>Payment Screenshot</h3>
                <img src="uploads/payment_screenshots/${data.payment_screenshot}" 
                     alt="Payment Screenshot" 
                     class="payment-screenshot"
                     style="max-width: 300px; cursor: pointer;"
                     onclick="openImageModal('uploads/payment_screenshots/${data.payment_screenshot}')">
            </div>
        ` : ''}
        
        ${data.admin_notes ? `
            <div class="request-details-section">
                <h3><i class="fas fa-sticky-note"></i>Admin Notes</h3>
                <div class="detail-value">${data.admin_notes}</div>
            </div>
        ` : ''}
    `;
}

// Generate HTML for Venue Request Details
function generateVenueRequestHTML(data) {
    return `
        <div class="request-details-grid">
            <!-- User Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-user"></i>User Information</h3>
                <div class="detail-item">
                    <div class="detail-label">Name</div>
                    <div class="detail-value">${data.user_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Email</div>
                    <div class="detail-value">${data.user_email || 'N/A'}</div>
                </div>
            </div>
            
            <!-- Venue Details -->
            <div class="request-details-section">
                <h3><i class="fas fa-building"></i>Venue Details</h3>
                <div class="detail-item">
                    <div class="detail-label">Venue</div>
                    <div class="detail-value">${data.venue_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Event Name</div>
                    <div class="detail-value">${data.event_name || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Event Date</div>
                    <div class="detail-value">${formatDate(data.event_date)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Time</div>
                    <div class="detail-value">${data.start_time || 'N/A'} - ${data.end_time || 'N/A'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Total Hours</div>
                    <div class="detail-value">${data.total_hours || 'N/A'} hour${data.total_hours != 1 ? 's' : ''}</div>
                </div>
            </div>
            
            <!-- Financial Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-dollar-sign"></i>Financial</h3>
                <div class="detail-item">
                    <div class="detail-label">Amount</div>
                    <div class="detail-value" style="font-size: 1.2em; font-weight: 600; color: #28a745;">K${parseFloat(data.total_amount || 0).toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-${data.status || 'pending'}">${(data.status || 'pending').replace('_', ' ')}</span>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Date</div>
                    <div class="detail-value">${formatDateTime(data.created_at)}</div>
                </div>
            </div>
            
            <!-- Additional Information -->
            <div class="request-details-section">
                <h3><i class="fas fa-info-circle"></i>Additional Information</h3>
                ${data.reason ? `
                    <div class="detail-item">
                        <div class="detail-label">Purpose</div>
                        <div class="detail-value">${data.reason}</div>
                    </div>
                ` : ''}
                ${data.admin_notes ? `
                    <div class="detail-item">
                        <div class="detail-label">Admin Notes</div>
                        <div class="detail-value" style="background: #e8f5e8; padding: 12px; border-radius: 8px; border-left: 3px solid #28a745; font-style: italic;">${data.admin_notes}</div>
                    </div>
                ` : ''}
                ${data.event_description ? `
                    <div class="detail-item">
                        <div class="detail-label">Event Description</div>
                        <div class="detail-value">${data.event_description}</div>
                    </div>
                ` : ''}
                ${data.special_requirements ? `
                    <div class="detail-item">
                        <div class="detail-label">Special Requirements</div>
                        <div class="detail-value">${data.special_requirements}</div>
                    </div>
                ` : ''}
            </div>
        </div>
        
        <!-- Payment Screenshot -->
        ${data.payment_screenshot ? `
            <div class="file-preview-section">
                <h3><i class="fas fa-credit-card"></i>Payment Screenshot</h3>
                <img src="uploads/payment_screenshots/${data.payment_screenshot}" 
                     alt="Payment Screenshot" 
                     class="payment-screenshot"
                     style="max-width: 300px; cursor: pointer;"
                     onclick="openImageModal('uploads/payment_screenshots/${data.payment_screenshot}')">
            </div>
        ` : ''}
    `;
}

// Utility Functions
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Image Modal for Payment Screenshots
function openImageModal(imageSrc) {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed;
        z-index: 2000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    `;
    
    const img = document.createElement('img');
    img.src = imageSrc;
    img.style.cssText = `
        max-width: 90%;
        max-height: 90%;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    `;
    
    modal.appendChild(img);
    document.body.appendChild(modal);
    
    modal.onclick = function() {
        document.body.removeChild(modal);
    };
}
</script>
