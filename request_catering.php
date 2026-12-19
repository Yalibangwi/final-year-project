<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has staff role
if (!isLoggedIn() || !hasRole('staff')) {
    redirect('index.html');
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_name = sanitizeInput($_POST['event_name']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $number_of_guests = (int)$_POST['number_of_guests'];
    // Debug: Log the entire POST array
    error_log("POST data received: " . print_r($_POST, true));
    
    $menu_selection = isset($_POST['menu_selection']) ? $_POST['menu_selection'] : [];
    $additional_preferences = sanitizeInput($_POST['additional_preferences'] ?? '');
    $payment_screenshot = $_FILES['payment_screenshot'];
    
    // Validation
    $errors = [];
    
    if (empty($event_name)) {
        $errors[] = "Event name is required";
    }
    
    if (empty($event_date)) {
        $errors[] = "Event date is required";
    } elseif (!validateDate($event_date)) {
        $errors[] = "Invalid date format";
    } elseif (strtotime($event_date) < strtotime('today')) {
        $errors[] = "Event date cannot be in the past";
    }
    
    if (empty($event_time)) {
        $errors[] = "Event time is required";
    }
    
    if ($number_of_guests < 1 || $number_of_guests > 200) {
        $errors[] = "Number of guests must be between 1 and 200";
    }
    
    // Debug: Log what's being received
    error_log("Menu selection received: " . print_r($menu_selection, true));
    error_log("Menu selection type: " . gettype($menu_selection));
    error_log("Menu selection empty check: " . (empty($menu_selection) ? 'true' : 'false'));
    
    if (empty($menu_selection)) {
        $errors[] = "Please select at least one menu item";
    } elseif (count($menu_selection) != $number_of_guests) {
        $errors[] = "Number of selected menu items must equal the number of guests. You selected " . count($menu_selection) . " items for " . $number_of_guests . " guests.";
    }
    
    // Additional preferences is optional, no validation needed
    
    if ($payment_screenshot['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Payment screenshot is required";
    }
    
    // Upload payment screenshot
    if (empty($errors)) {
        $upload_result = uploadFile($payment_screenshot, 'uploads/payment_screenshots', ['jpg', 'jpeg', 'png', 'gif']);
        if (!$upload_result['success']) {
            $errors[] = $upload_result['message'];
        }
    }
    
    // Calculate total amount based on selected menu items
    if (empty($errors)) {
        // Get menu item prices and calculate total
        $total_amount = 0;
        $selected_menu_details = [];
        
        if (!empty($menu_selection)) {
            try {
                // Remove duplicates from menu selection to prevent double counting
                $unique_menu_selection = array_unique($menu_selection);
                
                $placeholders = str_repeat('?,', count($unique_menu_selection) - 1) . '?';
                $stmt = $pdo->prepare("SELECT id, name, price FROM catering_menu WHERE id IN ($placeholders)");
                $stmt->execute($unique_menu_selection);
                $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($menu_items as $item) {
                    // Each menu item is priced per person, but each person gets only one item
                    // So total = sum of all selected menu item prices (not multiplied by number of guests)
                    $total_amount += $item['price'];
                    $selected_menu_details[] = $item['name'] . ' (K' . number_format($item['price'], 2) . '/person)';
                }
            } catch (Exception $e) {
                $errors[] = "Error calculating menu prices. Please try again.";
            }
        }
        
        if (empty($errors)) {
            // Format menu selection for storage
            $menu_selection_formatted = "";
            $menu_type_label = '';
            
            foreach ($selected_menu_details as $index => $item) {
                $menu_selection_formatted .= ($index + 1) . ". " . $item . "\n";
            }
            // Create a concise menu_type label (comma-separated item names, max 100 chars)
            $selected_names = [];
            foreach ($menu_items ?? [] as $item) {
                $selected_names[] = $item['name'];
            }
            if (!empty($selected_names)) {
                $menu_type_label = implode(', ', $selected_names);
                if (strlen($menu_type_label) > 100) {
                    $menu_type_label = substr($menu_type_label, 0, 97) . '...';
                }
            } else {
                $menu_type_label = 'Custom Selection';
            }
            // Combine additional preferences with the detailed selection for special_requirements
            $special_requirements_combined = trim(($additional_preferences ? ($additional_preferences . "\n\n") : '') . $menu_selection_formatted);
        }
        
        // Insert catering request with new fields
        $stmt = $pdo->prepare("
            INSERT INTO catering_requests (user_id, event_name, event_date, start_time, end_time, number_of_guests, menu_type, special_requirements, total_amount, payment_screenshot)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        // Set end_time to 2 hours after start_time if not specified
        $end_time = date('H:i:s', strtotime($event_time) + 7200); // Add 2 hours
        
        if ($stmt->execute([$user_id, $event_name, $event_date, $event_time, $end_time, $number_of_guests, $menu_type_label, $special_requirements_combined, $total_amount, $upload_result['filename']])) {
            $message = "Catering request submitted successfully! Your request is pending approval.";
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
if (hasRole('staff')) {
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

        <div class="catering-form" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto;">
            <div class="form-header" style="text-align: center; margin-bottom: 30px;">
                <div class="form-icon" style="font-size: 3em; color: #e67e22; margin-bottom: 15px;"><i class="fas fa-utensils"></i></div>
                <h2 class="form-title" style="font-size: 2em; color: #333; margin: 0 0 10px 0;">Request Catering</h2>
                <p class="form-subtitle" style="color: #666; font-size: 1.1em; margin: 0;">Submit your catering request for events.</p>
            </div>

            <!-- Mobile Banking Account Details -->
            <div style="background: linear-gradient(135deg, #e7f3ff 0%, #f0f8ff 100%); padding: 20px; border-radius: 10px; margin-bottom: 25px; border-left: 4px solid #007bff;">
                <h4 style="margin: 0 0 15px 0; color: #007bff; font-size: 1.1em;">Payment Information</h4>
                <div style="background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 4px solid #28a745;">
                    <h5 style="margin: 0 0 10px 0; color: #28a745; font-size: 1em; font-weight: 600;">
                        <i class="fas fa-mobile-alt" style="margin-right: 8px;"></i>Mobile Banking Payment Details
                    </h5>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">Account Name:</div>
                            <div style="color: #666; font-size: 0.9em;">DWU-Catering</div>
                        </div>
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">Account Number:</div>
                            <div style="color: #666; font-size: 0.9em; font-family: monospace; background: #f8f9fa; padding: 5px; border-radius: 4px;">0000851703</div>
                        </div>
                    </div>
                    <div style="margin-top: 10px; padding: 8px; background: #fff3cd; border-radius: 4px; border-left: 3px solid #ffc107;">
                        <small style="color: #856404;">
                            <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
                            Please include your name and event details as payment reference when making the mobile banking transfer.
                        </small>
                    </div>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="event_name" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Event Name <span class="required" style="color: #dc3545;">*</span></label>
                    <input type="text" id="event_name" name="event_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                </div>

                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="event_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Event Date <span class="required" style="color: #dc3545;">*</span></label>
                        <input type="date" id="event_date" name="event_date" required min="<?= date('Y-m-d') ?>" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="event_time" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Event Time <span class="required" style="color: #dc3545;">*</span></label>
                        <input type="time" id="event_time" name="event_time" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="number_of_guests" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Number of Guests <span class="required" style="color: #dc3545;">*</span></label>
                    <input type="number" id="number_of_guests" name="number_of_guests" min="1" max="200" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="menu_selection" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Select Menu Items <span class="required" style="color: #dc3545;">*</span></label>
                    
                    <!-- Selection Info Bar -->
                    <div id="selectionInfoBar" style="background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%); padding: 12px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #2196f3; display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; align-items: center;">
                                <i class="fas fa-info-circle" style="color: #2196f3; margin-right: 8px; font-size: 1.1em;"></i>
                                <span style="color: #1976d2; font-weight: 600;">
                                    <span id="selectedCount">0</span> item(s) selected
                                </span>
                            </div>
                            <button type="button" id="clearAllBtn" onclick="clearAllSelections()" style="background: #ff5722; color: white; border: none; padding: 6px 12px; border-radius: 4px; font-size: 0.8em; cursor: pointer; transition: all 0.3s ease;" onmouseover="this.style.background='#d32f2f'" onmouseout="this.style.background='#ff5722'">
                                <i class="fas fa-times"></i> Clear All
                            </button>
                        </div>
                    </div>
                    
                    <div id="menuContainer" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #f8f9fa; max-height: 300px; overflow-y: auto;">
                        <div id="menuLoading" style="text-align: center; color: #666; padding: 20px;">
                            <i class="fas fa-spinner fa-spin" style="font-size: 1.5em; margin-bottom: 10px;"></i>
                            <div>Loading menu items...</div>
                        </div>
                        <div id="menuItems" style="display: none;">
                            <!-- Menu items will be loaded here dynamically -->
                        </div>
                    </div>
                    <small style="color: #666; font-size: 0.8em; margin-top: 5px; display: block;">
                        <i class="fas fa-mouse-pointer" style="margin-right: 5px; color: #e67e22;"></i>
                        <strong>Select one menu item per guest.</strong> If you have 2 guests, select exactly 2 different menu items. Each guest will get one specific item they choose.
                    </small>
                    
                    <!-- Selected Menu Items Display -->
                    <div id="selectedMenuDisplay" style="margin-top: 15px; padding: 10px; background: #e8f5e8; border: 1px solid #28a745; border-radius: 5px; display: none;">
                        <h5 style="margin: 0 0 8px 0; color: #28a745; font-size: 0.9em;">
                            <i class="fas fa-check-circle" style="margin-right: 5px;"></i>Selected Items:
                        </h5>
                        <div id="selectedItemsList" style="color: #2c3e50; font-size: 0.85em;">
                            <!-- Selected items will be displayed here -->
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="additional_preferences" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Additional Preferences</label>
                    <textarea id="additional_preferences" name="additional_preferences" rows="4" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;" placeholder="Please specify any additional dietary requirements, special requests, or preferences (optional)..."></textarea>
                </div>

                <!-- Hidden inputs for selected menu items -->
                <div id="selectedMenuInputs">
                    <!-- Selected menu items will be added here as hidden inputs -->
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="payment_screenshot" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Payment Screenshot <span class="required" style="color: #dc3545;">*</span></label>
                    <div class="file-upload" style="border: 2px dashed #ddd; border-radius: 5px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s ease;">
                        <input type="file" id="payment_screenshot" name="payment_screenshot" accept="image/*" required style="display: none;">
                        <label for="payment_screenshot" class="file-upload-label" style="color: #666; cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 2em; margin-bottom: 10px; color: #e67e22;"></i>
                            <div>Click to upload payment screenshot</div>
                            <div style="font-size: 0.9em; margin-top: 5px;">(JPG, PNG, GIF)</div>
                        </label>
                    </div>
                </div>

                <div class="price-info" style="background: #e7f3ff; padding: 15px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff; display: none;" id="priceInfo">
                    <h4 style="margin: 0 0 10px 0; color: #007bff;">Price Information</h4>
                    <div id="selectedMenuInfo" style="margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 3px solid #28a745;">
                        <h5 style="margin: 0 0 8px 0; color: #28a745; font-size: 1em;">Selected Menu Items:</h5>
                        <div id="selectedMenuItems" style="color: #666; font-size: 0.9em;">
                            <!-- Selected menu items will be displayed here -->
                        </div>
                    </div>
                    <p style="margin: 5px 0; color: #333;">Number of People: <span id="totalPeople">0</span></p>
                    <p style="margin: 5px 0; color: #333; font-weight: bold;">Total Amount: <span id="totalAmount">K0.00</span></p>
                </div>

                <div class="menu-info" style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #ffc107;">
                    <h4 style="margin: 0 0 10px 0; color: #856404;">Catering Information</h4>
                    <p style="margin: 5px 0; color: #333;"><strong>Pricing:</strong> Each guest selects one menu item. Total = sum of selected item prices</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Selection Rule:</strong> Number of menu items must equal number of guests</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Minimum Order:</strong> 1 person</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Maximum Order:</strong> 200 people</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Processing Time:</strong> 2-3 business days</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Payment:</strong> Mobile banking only</p>
                    <p style="margin: 5px 0; color: #333;"><strong>Example:</strong> 2 guests = select 2 different menu items</p>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; transition: all 0.3s ease; background: #e67e22; color: white;">
                        <i class="fas fa-utensils"></i> Submit Request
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
// Catering request functionality with real-time updates
document.addEventListener('DOMContentLoaded', function() {
            const numberOfGuests = document.getElementById('number_of_guests');
    const priceInfo = document.getElementById('priceInfo');
    const totalPeople = document.getElementById('totalPeople');
    const totalAmount = document.getElementById('totalAmount');
    const selectedMenuItems = document.getElementById('selectedMenuItems');
    const menuContainer = document.getElementById('menuContainer');
    const menuLoading = document.getElementById('menuLoading');
    const menuItemsDiv = document.getElementById('menuItems');

    // Store current menu items from server
    let currentMenuItems = [];
    let selectedMenuIds = new Set();
    let lastMenuUpdate = null;
    let menuUpdateCheckInterval = null;

    // Load menu items on page load
    loadMenuItems();
    
    // Start checking for menu updates every 10 seconds
    startMenuUpdateChecking();

    // Function to load menu items from server
    function loadMenuItems() {
        // Store current selections before refreshing
        const currentSelections = new Set(selectedMenuIds);
        
        fetch('get_catering_menu.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentMenuItems = data.menu_items;
                    
                    // Check if menu was updated
                    if (lastMenuUpdate && data.last_menu_update && lastMenuUpdate !== data.last_menu_update) {
                        showMenuUpdateNotification('Menu items have been updated by the catering admin!');
                    }
                    
                    lastMenuUpdate = data.last_menu_update;
                    displayMenuItems(data.grouped_menu);
                    menuLoading.style.display = 'none';
                    menuItemsDiv.style.display = 'block';
                    
                    // Restore selections after menu is rebuilt (with small delay to ensure DOM is ready)
                    setTimeout(() => restoreSelections(currentSelections), 100);
                }
            })
            .catch(error => {
                console.log('Error loading menu items:', error);
                // Show fallback menu
                displayFallbackMenu();
                // Restore selections even for fallback menu (with small delay to ensure DOM is ready)
                setTimeout(() => restoreSelections(currentSelections), 100);
            });
    }

    // Function to display menu items grouped by category
    function displayMenuItems(groupedMenu) {
        let menuHTML = '';
        
        for (const [category, items] of Object.entries(groupedMenu)) {
            menuHTML += `
                <div style="margin-bottom: 20px;">
                    <h4 style="color: #333; font-size: 1.1em; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px solid #ddd;">
                        <i class="fas fa-tag" style="color: #e67e22; margin-right: 8px;"></i>
                        ${category}
                    </h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
            `;
            
            items.forEach(item => {
                menuHTML += `
                    <div class="menu-item" id="menu-item-${item.id}" style="border: 2px solid #e9ecef; border-radius: 8px; padding: 15px; background: white; transition: all 0.3s ease; cursor: pointer; position: relative; overflow: hidden;" 
                         onclick="toggleMenuSelection(${item.id}, '${item.name}', ${item.price})"
                         onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)'"
                         onmouseout="if(!selectedMenuIds.has(${item.id})) { this.style.transform='translateY(0)'; this.style.boxShadow='none'; }">
                        <!-- Selection overlay -->
                        <div class="selection-overlay" id="overlay-${item.id}" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%); opacity: 0; transition: opacity 0.3s ease; pointer-events: none;"></div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; position: relative; z-index: 1;">
                            <h5 style="margin: 0; color: #333; font-size: 1em; font-weight: 600;">${item.name}</h5>
                            <span style="background: #e67e22; color: white; padding: 3px 6px; border-radius: 4px; font-weight: 600; font-size: 0.8em;">
                                K${parseFloat(item.price).toFixed(2)}
                            </span>
                        </div>
                        ${item.description ? `<p style="color: #666; margin: 8px 0; font-size: 0.85em; line-height: 1.3; position: relative; z-index: 1;">${item.description}</p>` : ''}
                        ${item.dietary_info ? `<small style="color: #28a745; font-weight: 500; position: relative; z-index: 1;">${item.dietary_info}</small>` : ''}
                        
                        <!-- Selection indicator -->
                        <div class="selection-indicator" id="indicator-${item.id}" style="margin-top: 8px; text-align: center; display: none; position: relative; z-index: 1;">
                            <div style="display: inline-flex; align-items: center; background: #28a745; color: white; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">
                                <i class="fas fa-check-circle" style="margin-right: 4px;"></i>
                                Selected
                            </div>
                        </div>
                        
                        <!-- Click hint -->
                        <div class="click-hint" style="position: absolute; top: 8px; right: 8px; color: #ccc; font-size: 0.7em; opacity: 0.7; transition: opacity 0.3s ease;">
                            <i class="fas fa-hand-pointer"></i>
                        </div>
                    </div>
                `;
            });
            
            menuHTML += `
                    </div>
                </div>
            `;
        }
        
        menuItemsDiv.innerHTML = menuHTML;
    }

    // Function to display fallback menu
    function displayFallbackMenu() {
        const fallbackMenu = {
            'Main Course': [
                { id: 1, name: 'Grilled Chicken Breast', description: 'Fresh grilled chicken with herbs', price: 25.00, dietary_info: 'High Protein' },
                { id: 2, name: 'Beef Steak', description: 'Premium beef steak with sauce', price: 30.00, dietary_info: 'High Protein' }
            ],
            'Appetizers': [
                { id: 3, name: 'Caesar Salad', description: 'Fresh greens with Caesar dressing', price: 15.00, dietary_info: 'Vegetarian' }
            ],
            'Desserts': [
                { id: 4, name: 'Chocolate Cake', description: 'Rich chocolate cake with frosting', price: 12.00, dietary_info: 'Contains Dairy' }
            ]
        };
        
        displayMenuItems(fallbackMenu);
        menuLoading.style.display = 'none';
        menuItemsDiv.style.display = 'block';
    }
    
    // Function to restore selections after menu refresh
    function restoreSelections(selectionsToRestore) {
        // Restore the selectedMenuIds set
        selectedMenuIds = new Set(selectionsToRestore);
        
        // Apply visual state to each selected item
        selectionsToRestore.forEach(itemId => {
            const indicator = document.getElementById(`indicator-${itemId}`);
            const menuItem = document.getElementById(`menu-item-${itemId}`);
            const overlay = document.getElementById(`overlay-${itemId}`);
            const clickHint = menuItem ? menuItem.querySelector('.click-hint') : null;
            
            if (indicator && menuItem && overlay) {
                indicator.style.display = 'block';
                overlay.style.opacity = '1';
                menuItem.style.borderColor = '#28a745';
                menuItem.style.background = '#f8fff9';
                menuItem.style.transform = 'translateY(-2px)';
                menuItem.style.boxShadow = '0 4px 12px rgba(40, 167, 69, 0.3)';
                
                if (clickHint) {
                    clickHint.style.opacity = '0';
                }
            }
        });
        
        // Update UI elements
        updateSelectionInfo();
        calculatePrice();
        updateHiddenInputs();
        updateSelectedItemsDisplay();
        
        console.log('Restored selections:', selectionsToRestore.size, 'items');
    }

    // Function to toggle menu item selection
    window.toggleMenuSelection = function(itemId, itemName, itemPrice) {
        const indicator = document.getElementById(`indicator-${itemId}`);
        const menuItem = document.getElementById(`menu-item-${itemId}`);
        const overlay = document.getElementById(`overlay-${itemId}`);
        const clickHint = menuItem.querySelector('.click-hint');
        const numberOfGuests = parseInt(document.getElementById('number_of_guests').value) || 0;
        
        if (selectedMenuIds.has(itemId)) {
            // Deselect item
            selectedMenuIds.delete(itemId);
            indicator.style.display = 'none';
            overlay.style.opacity = '0';
            menuItem.style.borderColor = '#e9ecef';
            menuItem.style.background = 'white';
            menuItem.style.transform = 'translateY(0)';
            menuItem.style.boxShadow = 'none';
            clickHint.style.opacity = '0.7';
            console.log('Removed menu item:', itemId, 'Total selected:', selectedMenuIds.size);
        } else {
            // Check if we can select more items
            if (selectedMenuIds.size >= numberOfGuests && numberOfGuests > 0) {
                alert(`You can only select ${numberOfGuests} menu items for ${numberOfGuests} guests. Please deselect an item first.`);
                return;
            }
            
            // Select item
            selectedMenuIds.add(itemId);
            indicator.style.display = 'block';
            overlay.style.opacity = '1';
            menuItem.style.borderColor = '#28a745';
            menuItem.style.background = '#f8fff9';
            menuItem.style.transform = 'translateY(-2px)';
            menuItem.style.boxShadow = '0 4px 12px rgba(40, 167, 69, 0.3)';
            clickHint.style.opacity = '0';
            console.log('Added menu item:', itemId, 'Total selected:', selectedMenuIds.size);
        }
        
        updateSelectionInfo();
        calculatePrice();
        updateHiddenInputs();
    };

    // Function to update hidden inputs for form submission
    function updateHiddenInputs() {
        const selectedMenuInputs = document.getElementById('selectedMenuInputs');
        selectedMenuInputs.innerHTML = '';
        
        console.log('Selected menu IDs:', Array.from(selectedMenuIds));
        
        selectedMenuIds.forEach(itemId => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'menu_selection[]';
            input.value = itemId;
            selectedMenuInputs.appendChild(input);
            console.log('Created hidden input:', input.name, input.value);
        });
        
        console.log('Total hidden inputs created:', selectedMenuInputs.children.length);
        
        // Update the selected items display
        updateSelectedItemsDisplay();
    }
    
    // Function to update selection info bar
    function updateSelectionInfo() {
        const selectionInfoBar = document.getElementById('selectionInfoBar');
        const selectedCount = document.getElementById('selectedCount');
        
        if (selectedMenuIds.size > 0) {
            selectedCount.textContent = selectedMenuIds.size;
            selectionInfoBar.style.display = 'block';
        } else {
            selectionInfoBar.style.display = 'none';
        }
    }
    
    // Function to clear all selections
    window.clearAllSelections = function() {
        console.log('Clearing all selections, current count:', selectedMenuIds.size);
        
        // Create a copy of the set to avoid modification during iteration
        const itemsToClear = Array.from(selectedMenuIds);
        
        itemsToClear.forEach(itemId => {
            const indicator = document.getElementById(`indicator-${itemId}`);
            const menuItem = document.getElementById(`menu-item-${itemId}`);
            const overlay = document.getElementById(`overlay-${itemId}`);
            
            if (indicator) {
                indicator.style.display = 'none';
            }
            
            if (overlay) {
                overlay.style.opacity = '0';
            }
            
            if (menuItem) {
                menuItem.style.borderColor = '#e9ecef';
                menuItem.style.background = 'white';
                menuItem.style.transform = 'translateY(0)';
                menuItem.style.boxShadow = 'none';
                
                // Find and reset click hint
                const clickHint = menuItem.querySelector('.click-hint');
                if (clickHint) {
                    clickHint.style.opacity = '0.7';
                }
            }
        });
        
        // Clear the set
        selectedMenuIds.clear();
        console.log('Cleared all selections, new count:', selectedMenuIds.size);
        
        // Update UI
        updateSelectionInfo();
        calculatePrice();
        updateHiddenInputs();
        updateSelectedItemsDisplay();
    }
    
    // Function to update the selected items display
    function updateSelectedItemsDisplay() {
        const selectedMenuDisplay = document.getElementById('selectedMenuDisplay');
        const selectedItemsList = document.getElementById('selectedItemsList');
        
        if (selectedMenuIds.size > 0) {
            let itemsHTML = '';
            selectedMenuIds.forEach(itemId => {
                const menuItem = currentMenuItems.find(item => item.id == itemId);
                if (menuItem) {
                    itemsHTML += `<div style="margin-bottom: 3px;">• ${menuItem.name} (K${menuItem.price.toFixed(2)})</div>`;
                }
            });
            selectedItemsList.innerHTML = itemsHTML;
            selectedMenuDisplay.style.display = 'block';
        } else {
            selectedMenuDisplay.style.display = 'none';
        }
    }

    // Function to calculate total price
    function calculatePrice() {
        const peopleValue = parseInt(numberOfGuests.value) || 0;
        
        if (peopleValue >= 1 && selectedMenuIds.size > 0) {
            let total = 0;
            let selectedItems = [];
            
            // Calculate total based on selected menu items
            // Each person gets one menu item, so total = sum of selected menu item prices
            currentMenuItems.forEach(item => {
                if (selectedMenuIds.has(item.id)) {
                    total += item.price; // Don't multiply by peopleValue
                    selectedItems.push(`${item.name} (K${item.price.toFixed(2)}/person)`);
                }
            });
            
            // Display selected menu items
            selectedMenuItems.innerHTML = selectedItems.map(item => 
                `<div style="margin-bottom: 5px;">• ${item}</div>`
            ).join('');
            
            totalPeople.textContent = peopleValue;
            totalAmount.textContent = `K${total.toFixed(2)}`;
            priceInfo.style.display = 'block';
        } else {
            priceInfo.style.display = 'none';
        }
    }

    // Event listeners
    numberOfGuests.addEventListener('input', calculatePrice);
    
    // Clear all button event listener
    const clearAllBtn = document.getElementById('clearAllBtn');
    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', clearAllSelections);
    }

    // Form submission event listener to ensure hidden inputs are created
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        // Ensure hidden inputs are created before form submission
        updateHiddenInputs();
        
        // Validate menu selection
        const numberOfGuests = parseInt(document.getElementById('number_of_guests').value) || 0;
        if (selectedMenuIds.size === 0) {
            e.preventDefault();
            alert('Please select at least one menu item before submitting.');
            return false;
        }
        if (selectedMenuIds.size !== numberOfGuests) {
            e.preventDefault();
            alert(`You must select exactly ${numberOfGuests} menu items for ${numberOfGuests} guests. Currently selected: ${selectedMenuIds.size} items.`);
            return false;
        }
    });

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

    // Function to start checking for menu updates
    function startMenuUpdateChecking() {
        // Check for menu updates every 10 seconds
        menuUpdateCheckInterval = setInterval(loadMenuItems, 10000);
        
        // Also check when the page becomes visible
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                loadMenuItems();
            }
        });
    }
    
    // Function to show menu update notification
    function showMenuUpdateNotification(message) {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            z-index: 1000;
            font-weight: 600;
            max-width: 350px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-utensils" style="font-size: 1.2em;"></i>
                <div>
                    <div style="font-size: 0.9em; margin-bottom: 2px;">Menu Update</div>
                    <div style="font-size: 0.8em; opacity: 0.9;">${message}</div>
                </div>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.opacity = '1';
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after 5 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    document.body.removeChild(notification);
                }
            }, 300);
        }, 5000);
    }
    
    // Clean up interval when page unloads
    window.addEventListener('beforeunload', function() {
        if (menuUpdateCheckInterval) {
            clearInterval(menuUpdateCheckInterval);
        }
    });
});
</script>

<?php
// Include the footer
require_once 'footer.php';
?>
