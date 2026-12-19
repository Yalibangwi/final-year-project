<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has student or staff role
if (!isLoggedIn() || (!hasRole('student') && !hasRole('staff'))) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

$message = '';
$message_type = '';

// Get printing settings from database
$printing_settings = getPrintingSettings();
$allowed_document_types = $printing_settings['allowed_document_types'];
$max_file_size = $printing_settings['max_file_size_mb'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $document_name = sanitizeInput($_POST['document_name']);
    $print_type = sanitizeInput($_POST['print_type']);
    $pages = sanitizeInput($_POST['pages']);
    $printing_location = sanitizeInput($_POST['printing_location']);
    $document_file = $_FILES['document_file'];
    $payment_screenshot = $_FILES['payment_screenshot'];
    
    // Validation
    $errors = [];
    
    if (empty($document_name)) {
        $errors[] = "Document name is required";
    }
    
    if (empty($print_type)) {
        $errors[] = "Print type is required";
    }
    
    if (empty($pages)) {
        $errors[] = "Pages to print is required";
    }
    
    // Validate page format
    if (!empty($pages)) {
        if (!preg_match('/^(\d+(-\d+)?)(,\s*\d+(-\d+)?)*$/', $pages)) {
            $errors[] = "Invalid page format. Use format like: 1-5, 7, 9-12";
        }
    }
    
    if (empty($printing_location)) {
        $errors[] = "Printing location is required";
    }
    
    if ($document_file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Document file is required";
    }
    
    if ($payment_screenshot['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Payment screenshot is required";
    }
    
    // Validate file type
    if (empty($errors)) {
        $file_extension = strtolower(pathinfo($document_file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_document_types)) {
            $errors[] = "Document file type not allowed. Allowed types: " . strtoupper(implode(', ', $allowed_document_types));
        }
    }
    
    // Validate file size
    if (empty($errors)) {
        $file_size_mb = $document_file['size'] / (1024 * 1024);
        if ($file_size_mb > $max_file_size) {
            $errors[] = "Document file size exceeds maximum allowed size of {$max_file_size}MB";
        }
    }
    
    // Upload document file
    if (empty($errors)) {
        $upload_result = uploadFile($document_file, 'uploads/documents', $allowed_document_types, $max_file_size);
        if (!$upload_result['success']) {
            $errors[] = $upload_result['message'];
        }
    }
    
    // Upload payment screenshot
    if (empty($errors)) {
        $payment_result = uploadFile($payment_screenshot, 'uploads/payment_screenshots', ['jpg', 'jpeg', 'png', 'gif']);
        if (!$payment_result['success']) {
            $errors[] = $payment_result['message'];
        }
    }
    
    // Calculate total amount based on print type and pages
    if (empty($errors)) {
        // Get current prices from settings
        $bw_price = $printing_settings['bw_price'];
        $color_price = $printing_settings['color_price'];
        
        $price_per_page = ($print_type === 'color') ? $color_price : $bw_price;
        
        // Parse pages to calculate total pages
        $total_pages = 0;
        $page_ranges = explode(',', $pages);
        foreach ($page_ranges as $range) {
            $range = trim($range);
            if (strpos($range, '-') !== false) {
                // Handle page range (e.g., "1-5")
                list($start, $end) = explode('-', $range);
                $start = intval(trim($start));
                $end = intval(trim($end));
                if ($start > 0 && $end >= $start) {
                    $total_pages += ($end - $start + 1);
                }
            } else {
                // Handle single page (e.g., "7")
                $page_num = intval(trim($range));
                if ($page_num > 0) {
                    $total_pages += 1;
                }
            }
        }
        
        $total_amount = $total_pages * $price_per_page;
        
        // Insert printing request
        $stmt = $pdo->prepare("
            INSERT INTO printing_requests (user_id, document_name, document_file, description, copies, total_amount, payment_screenshot)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $description = "Print Type: " . ucfirst(str_replace('_', ' ', $print_type)) . ", Pages: $pages (Total: $total_pages), Location: $printing_location";
        
        if ($stmt->execute([$user_id, $document_name, $upload_result['filename'], $description, 1, $total_amount, $payment_result['filename']])) {
            $message = "Printing request submitted successfully! Your request is pending approval.";
            $message_type = 'success';
        } else {
            $message = "Error submitting request. Please try again.";
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}

// Include appropriate header based on user role
if (hasRole('student')) {
    require_once 'header_student_dashboard.php';
} elseif (hasRole('staff')) {
    require_once 'header_staff_dashboard.php';
}
?>

<!-- Main Content -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div class="dashboard-content">
        <?php if ($message): ?>
            <div class="message <?= $message_type ?>" style="padding: 15px; border-radius: 5px; margin-bottom: 20px; <?= $message_type === 'success' ? 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;' : 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="printing-form" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto;">
            <div class="form-header" style="text-align: center; margin-bottom: 30px;">
                <div class="form-icon" style="font-size: 3em; color: #007bff; margin-bottom: 15px;"><i class="fas fa-print"></i></div>
                <h2 class="form-title" style="font-size: 2em; color: #333; margin: 0 0 10px 0;">Print Document</h2>
                <p class="form-subtitle" style="color: #666; font-size: 1.1em; margin: 0;">Submit your document for printing.</p>
            </div>

            <!-- Current Pricing Information -->
            <div style="background: linear-gradient(135deg, #e7f3ff 0%, #f0f8ff 100%); padding: 20px; border-radius: 10px; margin-bottom: 25px; border-left: 4px solid #007bff;">
                <h4 style="margin: 0 0 15px 0; color: #007bff; font-size: 1.1em;">Current Printing Rates</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <div style="font-size: 1.5em; font-weight: bold; color: #333; margin-bottom: 5px;" id="bwPriceDisplay">K<?= number_format($printing_settings['bw_price'], 2) ?></div>
                        <div style="color: #666; font-size: 0.9em;">Black & White</div>
                        <div style="color: #999; font-size: 0.8em;">per page</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <div style="font-size: 1.5em; font-weight: bold; color: #333; margin-bottom: 5px;" id="colorPriceDisplay">K<?= number_format($printing_settings['color_price'], 2) ?></div>
                        <div style="color: #666; font-size: 0.9em;">Color</div>
                        <div style="color: #999; font-size: 0.8em;">per page</div>
                    </div>
                </div>
                
                <!-- Mobile Banking Account Details -->
                <div style="background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 4px solid #28a745;">
                    <h5 style="margin: 0 0 10px 0; color: #28a745; font-size: 1em; font-weight: 600;">
                        <i class="fas fa-mobile-alt" style="margin-right: 8px;"></i>Mobile Banking Payment Details
                    </h5>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">Account Name:</div>
                            <div style="color: #666; font-size: 0.9em;">DWU Printing Services</div>
                        </div>
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">Account Number:</div>
                            <div style="color: #666; font-size: 0.9em; font-family: monospace; background: #f8f9fa; padding: 5px; border-radius: 4px;">0000851703</div>
                        </div>
                    </div>
                    <div style="margin-top: 10px; padding: 8px; background: #fff3cd; border-radius: 4px; border-left: 3px solid #ffc107;">
                        <small style="color: #856404;">
                            <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
                            Please include your name as payment reference when making the mobile banking transfer.
                        </small>
                    </div>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="document_name" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Document Name <span class="required" style="color: #dc3545;">*</span></label>
                    <input type="text" id="document_name" name="document_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="print_type_selection" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Print Type <span class="required" style="color: #dc3545;">*</span></label>
                    <div id="printTypeContainer" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #f8f9fa; max-height: 200px; overflow-y: auto;">
                        <div id="printTypeLoading" style="text-align: center; color: #666; padding: 20px;">
                            <i class="fas fa-spinner fa-spin" style="font-size: 1.5em; margin-bottom: 10px;"></i>
                            <div>Loading print types...</div>
                        </div>
                        <div id="printTypeItems" style="display: none;">
                            <!-- Print types will be loaded here dynamically -->
                        </div>
                    </div>
                    <small style="color: #666; font-size: 0.8em; margin-top: 5px; display: block;">
                        Select the type of printing you need. Prices are per page.
                    </small>
                    
                    <!-- Selected Print Type Display -->
                    <div id="selectedPrintTypeDisplay" style="margin-top: 15px; padding: 10px; background: #e8f5e8; border: 1px solid #28a745; border-radius: 5px; display: none;">
                        <h5 style="margin: 0 0 8px 0; color: #28a745; font-size: 0.9em;">
                            <i class="fas fa-check-circle" style="margin-right: 5px;"></i>Selected Print Type:
                        </h5>
                        <div id="selectedPrintTypeInfo" style="color: #2c3e50; font-size: 0.85em;">
                            <!-- Selected print type will be displayed here -->
                        </div>
                    </div>
                </div>

                <!-- Hidden input for selected print type -->
                <div id="selectedPrintTypeInput">
                    <input type="hidden" id="print_type" name="print_type" value="">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="pages" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Pages to Print <span class="required" style="color: #dc3545;">*</span></label>
                    <input type="text" id="pages" name="pages" placeholder="e.g., 1-5, 7, 9-12" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                    <small style="color: #666; font-size: 0.8em; margin-top: 5px; display: block;">
                        Specify page ranges (1-5), individual pages (7), or combinations (1-3, 5, 7-9)
                    </small>
                    <div id="pageCount" style="margin-top: 5px; padding: 8px; background: #f8f9fa; border-radius: 4px; display: none;">
                        <small style="color: #28a745; font-weight: 600;">
                            <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
                            Total pages to print: <span id="pageCountNumber">0</span>
                        </small>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="printing_location_selection" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Printing Location <span class="required" style="color: #dc3545;">*</span></label>
                    <div id="locationContainer" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #f8f9fa; max-height: 300px; overflow-y: auto;">
                        <div id="locationLoading" style="text-align: center; color: #666; padding: 20px;">
                            <i class="fas fa-spinner fa-spin" style="font-size: 1.5em; margin-bottom: 10px;"></i>
                            <div>Loading locations...</div>
                        </div>
                        <div id="locationItems" style="display: none;">
                            <!-- Locations will be loaded here dynamically -->
                        </div>
                    </div>
                    <small style="color: #666; font-size: 0.8em; margin-top: 5px; display: block;">
                        Select a printing location for your document.
                    </small>
                    
                    <!-- Selected Location Display -->
                    <div id="selectedLocationDisplay" style="margin-top: 15px; padding: 10px; background: #e8f5e8; border: 1px solid #28a745; border-radius: 5px; display: none;">
                        <h5 style="margin: 0 0 8px 0; color: #28a745; font-size: 0.9em;">
                            <i class="fas fa-check-circle" style="margin-right: 5px;"></i>Selected Location:
                        </h5>
                        <div id="selectedLocationInfo" style="color: #2c3e50; font-size: 0.85em;">
                            <!-- Selected location will be displayed here -->
                        </div>
                    </div>
                </div>

                <!-- Hidden input for selected location -->
                <div id="selectedLocationInput">
                    <input type="hidden" id="printing_location" name="printing_location" value="">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="document_file" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Document File <span class="required" style="color: #dc3545;">*</span></label>
                    <div class="file-upload" style="border: 2px dashed #ddd; border-radius: 5px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s ease;">
                        <input type="file" id="document_file" name="document_file" accept="<?= '.'.implode(',.', $allowed_document_types) ?>" required style="display: none;">
                        <label for="document_file" class="file-upload-label" style="color: #666; cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 2em; margin-bottom: 10px; color: #007bff;"></i>
                            <div>Click to upload document</div>
                            <div style="font-size: 0.9em; margin-top: 5px;">(<?= strtoupper(implode(', ', $allowed_document_types)) ?>)</div>
                            <div style="font-size: 0.8em; margin-top: 5px; color: #999;">Max size: <?= $max_file_size ?>MB</div>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="payment_screenshot" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Payment Screenshot <span class="required" style="color: #dc3545;">*</span></label>
                    <div class="file-upload" style="border: 2px dashed #ddd; border-radius: 5px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s ease;">
                        <input type="file" id="payment_screenshot" name="payment_screenshot" accept="image/*" required style="display: none;">
                        <label for="payment_screenshot" class="file-upload-label" style="color: #666; cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 2em; margin-bottom: 10px; color: #007bff;"></i>
                            <div>Click to upload payment screenshot</div>
                            <div style="font-size: 0.9em; margin-top: 5px;">(JPG, PNG, GIF)</div>
                        </label>
                    </div>
                </div>

                <!-- Price Information Section - Hidden by default, shows when form is filled -->
                <div class="price-info" style="background: #e7f3ff; padding: 15px; border-radius: 5px; margin-top: 20px; border-left: 4px solid #007bff; display: none;" id="priceInfo">
                    <h4 style="margin: 0 0 10px 0; color: #007bff;">Price Information</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <small style="color: #666; font-size: 0.8em;">Price per Page:</small>
                            <div style="font-weight: 600; color: #007bff;" id="pricePerPage">K0.00</div>
                        </div>
                        <div>
                            <small style="color: #666; font-size: 0.8em;">Total Pages:</small>
                            <div style="font-weight: 600; color: #28a745;" id="totalPages">0</div>
                        </div>
                    </div>
                    <div style="padding-top: 10px; border-top: 1px solid #dee2e6;">
                        <small style="color: #666; font-size: 0.8em;">Total Amount:</small>
                        <div style="font-size: 1.3em; font-weight: bold; color: #333;" id="totalAmount">K0.00</div>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; transition: all 0.3s ease; background: #007bff; color: white;">
                        <i class="fas fa-print"></i> Submit Request
                    </button>
                    <a href="<?= $user_role ?>_dashboard.php" class="btn btn-secondary" style="padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; transition: all 0.3s ease; background: #6c757d; color: white; margin-left: 10px;">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Printing functionality with card-based selection
document.addEventListener('DOMContentLoaded', function() {
    const pages = document.getElementById('pages');
    const priceInfo = document.getElementById('priceInfo');
    const pricePerPage = document.getElementById('pricePerPage');
    const totalPages = document.getElementById('totalPages');
    const totalAmount = document.getElementById('totalAmount');
    const printTypeContainer = document.getElementById('printTypeContainer');
    const printTypeLoading = document.getElementById('printTypeLoading');
    const printTypeItemsDiv = document.getElementById('printTypeItems');
    const locationContainer = document.getElementById('locationContainer');
    const locationLoading = document.getElementById('locationLoading');
    const locationItemsDiv = document.getElementById('locationItems');

    // Store current data from server
    let currentPrices = { 
        black_white: <?= $printing_settings['bw_price'] ?>, 
        color: <?= $printing_settings['color_price'] ?> 
    };
    let currentLocations = [];
    let selectedPrintType = null;
    let selectedLocation = null;
    let maxFileSizeMB = <?= $printing_settings['max_file_size_mb'] ?>;
    let allowedDocumentTypes = <?= json_encode($printing_settings['allowed_document_types']) ?>;

    // Load data on page load
    loadPrintTypes();
    loadLocations();

    // Function to load print types
    function loadPrintTypes() {
        // Use server-side settings directly
        displayPrintTypes();
        updatePriceDisplay();
        printTypeLoading.style.display = 'none';
        printTypeItemsDiv.style.display = 'block';
    }

    // Function to update price display in the header
    function updatePriceDisplay() {
        const bwPriceDisplay = document.getElementById('bwPriceDisplay');
        const colorPriceDisplay = document.getElementById('colorPriceDisplay');
        
        if (bwPriceDisplay) {
            bwPriceDisplay.textContent = `K${currentPrices.black_white.toFixed(2)}`;
        }
        if (colorPriceDisplay) {
            colorPriceDisplay.textContent = `K${currentPrices.color.toFixed(2)}`;
        }
    }

    // Function to load locations
    function loadLocations() {
        fetch('get_printing_locations.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentLocations = data.locations;
                    displayLocations(data.locations);
                    locationLoading.style.display = 'none';
                    locationItemsDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.log('Error loading locations:', error);
                displayFallbackLocations();
            });
    }

    // Function to display print types in card format
    function displayPrintTypes() {
        const printTypes = [
            { id: 'black_white', name: 'Black & White', price: currentPrices.black_white, description: 'Standard black and white printing', icon: 'fas fa-print' },
            { id: 'color', name: 'Color', price: currentPrices.color, description: 'High-quality color printing', icon: 'fas fa-palette' }
        ];
        
        let printTypesHTML = '';
        
        printTypes.forEach(type => {
            printTypesHTML += `
                <div class="print-type-item" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; background: white; transition: all 0.3s ease; cursor: pointer; margin-bottom: 15px;" 
                     onclick="selectPrintType('${type.id}', '${type.name}', ${type.price}, '${type.description}')">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <div style="display: flex; align-items: center;">
                            <i class="${type.icon}" style="color: #007bff; font-size: 1.2em; margin-right: 10px;"></i>
                            <h5 style="margin: 0; color: #333; font-size: 1em; font-weight: 600;">${type.name}</h5>
                        </div>
                        <span style="background: #007bff; color: white; padding: 3px 6px; border-radius: 4px; font-weight: 600; font-size: 0.8em;">
                            K${parseFloat(type.price).toFixed(2)}/page
                        </span>
                    </div>
                    <p style="color: #666; margin: 8px 0; font-size: 0.85em; line-height: 1.3;">${type.description}</p>
                    <div class="selection-indicator" id="print-type-indicator-${type.id}" style="margin-top: 8px; text-align: center; display: none;">
                        <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.2em;"></i>
                    </div>
                </div>
            `;
        });
        
        printTypeItemsDiv.innerHTML = printTypesHTML;
    }

    // Function to display locations in card format
    function displayLocations(locations) {
        let locationsHTML = '';
        
        locations.forEach(location => {
            locationsHTML += `
                <div class="location-item" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; background: white; transition: all 0.3s ease; cursor: pointer; margin-bottom: 15px;" 
                     onclick="selectLocation(${location.id}, '${location.name}', '${location.address || ''}')">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <h5 style="margin: 0; color: #333; font-size: 1em; font-weight: 600;">
                            <i class="fas fa-map-marker-alt" style="color: #28a745; margin-right: 8px;"></i>${location.name}
                        </h5>
                    </div>
                    ${location.address ? `<p style="color: #666; margin: 8px 0; font-size: 0.85em; line-height: 1.3;">${location.address}</p>` : ''}
                    <div class="selection-indicator" id="location-indicator-${location.id}" style="margin-top: 8px; text-align: center; display: none;">
                        <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.2em;"></i>
                    </div>
                </div>
            `;
        });
        
        locationItemsDiv.innerHTML = locationsHTML;
    }

    // Function to display fallback print types
    function displayFallbackPrintTypes() {
        const fallbackPrintTypes = [
            { id: 'black_white', name: 'Black & White', price: currentPrices.black_white, description: 'Standard black and white printing', icon: 'fas fa-print' },
            { id: 'color', name: 'Color', price: currentPrices.color, description: 'High-quality color printing', icon: 'fas fa-palette' }
        ];
        
        let printTypesHTML = '';
        fallbackPrintTypes.forEach(type => {
            printTypesHTML += `
                <div class="print-type-item" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; background: white; transition: all 0.3s ease; cursor: pointer; margin-bottom: 15px;" 
                     onclick="selectPrintType('${type.id}', '${type.name}', ${type.price}, '${type.description}')">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <div style="display: flex; align-items: center;">
                            <i class="${type.icon}" style="color: #007bff; font-size: 1.2em; margin-right: 10px;"></i>
                            <h5 style="margin: 0; color: #333; font-size: 1em; font-weight: 600;">${type.name}</h5>
                        </div>
                        <span style="background: #007bff; color: white; padding: 3px 6px; border-radius: 4px; font-weight: 600; font-size: 0.8em;">
                            K${parseFloat(type.price).toFixed(2)}/page
                        </span>
                    </div>
                    <p style="color: #666; margin: 8px 0; font-size: 0.85em; line-height: 1.3;">${type.description}</p>
                    <div class="selection-indicator" id="print-type-indicator-${type.id}" style="margin-top: 8px; text-align: center; display: none;">
                        <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.2em;"></i>
                    </div>
                </div>
            `;
        });
        
        printTypeItemsDiv.innerHTML = printTypesHTML;
        updatePriceDisplay();
        printTypeLoading.style.display = 'none';
        printTypeItemsDiv.style.display = 'block';
    }

    // Function to display fallback locations
    function displayFallbackLocations() {
        const fallbackLocations = [
            { id: 1, name: 'Main Library', address: 'Ground Floor, Main Library Building' },
            { id: 2, name: 'Computer Lab A', address: 'First Floor, Computer Science Building' },
            { id: 3, name: 'Student Center', address: 'Student Center, Room 101' }
        ];
        
        displayLocations(fallbackLocations);
        locationLoading.style.display = 'none';
        locationItemsDiv.style.display = 'block';
    }

    // Function to select a print type
    window.selectPrintType = function(typeId, typeName, price, description) {
        // Remove previous selection
        if (selectedPrintType) {
            const prevIndicator = document.getElementById(`print-type-indicator-${selectedPrintType}`);
            const prevPrintTypeItem = prevIndicator.closest('.print-type-item');
            prevIndicator.style.display = 'none';
            prevPrintTypeItem.style.borderColor = '#e9ecef';
            prevPrintTypeItem.style.background = 'white';
        }
        
        // Select new print type
        selectedPrintType = typeId;
        const indicator = document.getElementById(`print-type-indicator-${typeId}`);
        const printTypeItem = indicator.closest('.print-type-item');
        indicator.style.display = 'block';
        printTypeItem.style.borderColor = '#28a745';
        printTypeItem.style.background = '#f8fff9';
        
        // Update hidden input
        document.getElementById('print_type').value = typeId;
        
        // Update selected print type display
        updateSelectedPrintTypeDisplay(typeName, price, description);
        
        // Calculate price
        calculatePrice();
    };

    // Function to select a location
    window.selectLocation = function(locationId, locationName, address) {
        // Remove previous selection
        if (selectedLocation) {
            const prevIndicator = document.getElementById(`location-indicator-${selectedLocation}`);
            const prevLocationItem = prevIndicator.closest('.location-item');
            prevIndicator.style.display = 'none';
            prevLocationItem.style.borderColor = '#e9ecef';
            prevLocationItem.style.background = 'white';
        }
        
        // Select new location
        selectedLocation = locationId;
        const indicator = document.getElementById(`location-indicator-${locationId}`);
        const locationItem = indicator.closest('.location-item');
        indicator.style.display = 'block';
        locationItem.style.borderColor = '#28a745';
        locationItem.style.background = '#f8fff9';
        
        // Update hidden input
        document.getElementById('printing_location').value = locationName;
        
        // Update selected location display
        updateSelectedLocationDisplay(locationName, address);
        
        // Calculate price
        calculatePrice();
    };

    // Function to update the selected print type display
    function updateSelectedPrintTypeDisplay(typeName, price, description) {
        const selectedPrintTypeDisplay = document.getElementById('selectedPrintTypeDisplay');
        const selectedPrintTypeInfo = document.getElementById('selectedPrintTypeInfo');
        
        let infoHTML = `
            <div style="margin-bottom: 5px;"><strong>${typeName}</strong></div>
            <div style="margin-bottom: 3px;">Price: K${price.toFixed(2)} per page</div>
        `;
        
        if (description) {
            infoHTML += `<div style="margin-bottom: 3px; font-style: italic;">${description}</div>`;
        }
        
        selectedPrintTypeInfo.innerHTML = infoHTML;
        selectedPrintTypeDisplay.style.display = 'block';
    }

    // Function to update the selected location display
    function updateSelectedLocationDisplay(locationName, address) {
        const selectedLocationDisplay = document.getElementById('selectedLocationDisplay');
        const selectedLocationInfo = document.getElementById('selectedLocationInfo');
        
        let infoHTML = `
            <div style="margin-bottom: 5px;"><strong>${locationName}</strong></div>
        `;
        
        if (address) {
            infoHTML += `<div style="margin-bottom: 3px; font-style: italic;">${address}</div>`;
        }
        
        selectedLocationInfo.innerHTML = infoHTML;
        selectedLocationDisplay.style.display = 'block';
    }

    // Function to parse page ranges and calculate total pages
    function parsePagesToPrint(pagesText) {
        if (!pagesText.trim()) return 0;
        
        const pageRanges = pagesText.split(',').map(range => range.trim());
        let totalPages = 0;
        
        for (const range of pageRanges) {
            if (range.includes('-')) {
                // Handle page range (e.g., "1-5")
                const [start, end] = range.split('-').map(num => parseInt(num.trim()));
                if (!isNaN(start) && !isNaN(end) && start <= end && start > 0) {
                    totalPages += (end - start + 1);
                }
            } else {
                // Handle single page (e.g., "7")
                const pageNum = parseInt(range.trim());
                if (!isNaN(pageNum) && pageNum > 0) {
                    totalPages += 1;
                }
            }
        }
        
        return totalPages;
    }

    // Function to update page count display
    function updatePageCount() {
        const pageCountDiv = document.getElementById('pageCount');
        const pageCountNumber = document.getElementById('pageCountNumber');
        const pagesText = pages.value.trim();
        
        if (pagesText) {
            const totalPages = parsePagesToPrint(pagesText);
            if (totalPages > 0) {
                pageCountNumber.textContent = totalPages;
                pageCountDiv.style.display = 'block';
            } else {
                pageCountDiv.style.display = 'none';
            }
        } else {
            pageCountDiv.style.display = 'none';
        }
        
        // Also update price information when page count changes
        calculatePrice();
    }

    // Function to calculate total price
    function calculatePrice() {
        const pagesText = pages.value;
        const documentName = document.getElementById('document_name').value.trim();
        const documentFile = document.getElementById('document_file').files.length > 0;
        const paymentScreenshot = document.getElementById('payment_screenshot').files.length > 0;
        
        const totalPages = parsePagesToPrint(pagesText);

        // Check if all required fields are filled
        const isFormComplete = selectedPrintType && totalPages > 0 && documentName && selectedLocation && documentFile && paymentScreenshot;

        if (isFormComplete) {
            const pricePerPageValue = currentPrices[selectedPrintType] || 0;
            const total = totalPages * pricePerPageValue;

            pricePerPage.textContent = `K${pricePerPageValue.toFixed(2)}`;
            totalPages.textContent = totalPages;
            totalAmount.textContent = `K${total.toFixed(2)}`;
            totalAmount.style.color = '#333';
            
            priceInfo.style.display = 'block';
        } else {
            priceInfo.style.display = 'none';
        }
    }

    // Function to validate document file
    function validateDocumentFile(fileInput) {
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const fileSizeMB = file.size / (1024 * 1024);
            const fileExtension = file.name.split('.').pop().toLowerCase();
            
            // Check file type
            if (!allowedDocumentTypes.includes(fileExtension)) {
                alert(`File type not allowed. Allowed types: ${allowedDocumentTypes.map(t => t.toUpperCase()).join(', ')}`);
                fileInput.value = '';
                return false;
            }
            
            // Check file size
            if (fileSizeMB > maxFileSizeMB) {
                alert(`File size too large. Maximum allowed size: ${maxFileSizeMB}MB`);
                fileInput.value = '';
                return false;
            }
            
            return true;
        }
        return false;
    }

    // Event listeners
    pages.addEventListener('input', function() {
        updatePageCount();
        calculatePrice();
    });
    
    // Add event listeners for all form fields to update price information
    document.getElementById('document_name').addEventListener('input', calculatePrice);
    
    // File upload event listeners
    document.getElementById('document_file').addEventListener('change', function(e) {
        validateDocumentFile(e.target);
        calculatePrice();
    });
    document.getElementById('payment_screenshot').addEventListener('change', calculatePrice);

    // Form submission event listener to ensure selections are made
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        if (!selectedPrintType) {
            e.preventDefault();
            alert('Please select a print type before submitting.');
            return false;
        }
        if (!selectedLocation) {
            e.preventDefault();
            alert('Please select a printing location before submitting.');
            return false;
        }
    });

    // Initialize
    updatePageCount();
    
    // Refresh data every 30 seconds to get real-time updates
    setInterval(loadPrintTypes, 30000);
    setInterval(loadLocations, 30000);

    // File upload preview
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const label = this.nextElementSibling;
            if (this.files.length > 0) {
                label.innerHTML = `
                    <i class="fas fa-check-circle" style="font-size: 2em; margin-bottom: 10px; color: #28a745;"></i>
                    <div>${this.files[0].name}</div>
                    <div style="font-size: 0.9em; margin-top: 5px;">File selected</div>
                `;
            }
        });
    });
});
</script>

<?php
// Include the footer
require_once 'footer.php';
?>
