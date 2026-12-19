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

// Venues will be loaded dynamically via JavaScript

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_name = sanitizeInput($_POST['event_name']);
    $reason = sanitizeInput($_POST['reason']);
    $venue_id = (int)$_POST['venue_id'];
    $event_date = $_POST['event_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $payment_screenshot = $_FILES['payment_screenshot'];
    
    // Validation
    $errors = [];
    
    if (empty($event_name)) {
        $errors[] = "Event name is required";
    }
    
    if (empty($reason)) {
        $errors[] = "Reason for booking is required";
    }
    
    if (empty($venue_id)) {
        $errors[] = "Please select a venue";
    }
    
    if (empty($event_date)) {
        $errors[] = "Event date is required";
    } elseif (!validateDate($event_date)) {
        $errors[] = "Invalid date format";
    } elseif (strtotime($event_date) < strtotime('today')) {
        $errors[] = "Event date cannot be in the past";
    }
    
    if (empty($start_time)) {
        $errors[] = "Start time is required";
    }
    
    if (empty($end_time)) {
        $errors[] = "End time is required";
    }
    
    if ($start_time >= $end_time) {
        $errors[] = "End time must be after start time";
    }
    
    if ($payment_screenshot['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Payment screenshot is required";
    }
    
    // Check venue availability
    if (empty($errors)) {
        $venue = getVenueDetails($venue_id);
        if (!$venue) {
            $errors[] = "Selected venue not found";
        } elseif (!isVenueAvailable($venue_id, $event_date, $start_time, $end_time)) {
            $errors[] = "Selected venue is not available for the specified date and time";
        }
    }
    
    // Upload payment screenshot
    if (empty($errors)) {
        $upload_result = uploadFile($payment_screenshot, 'uploads/payment_screenshots', ['jpg', 'jpeg', 'png', 'gif']);
        if (!$upload_result['success']) {
            $errors[] = $upload_result['message'];
        }
    }
    
    // Calculate total amount
    if (empty($errors)) {
        $total_hours = calculateHours($start_time, $end_time);
        $total_amount = $venue['hourly_rate'] * $total_hours;
        
        // Insert booking
        $stmt = $pdo->prepare("
            INSERT INTO venue_bookings (user_id, venue_id, event_name, reason, event_date, start_time, end_time, total_hours, total_amount, payment_screenshot)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$user_id, $venue_id, $event_name, $reason, $event_date, $start_time, $end_time, $total_hours, $total_amount, $upload_result['filename']])) {
            $message = "Venue booking submitted successfully! Your booking is pending approval.";
            $message_type = 'success';
        } else {
            $message = "Error submitting booking. Please try again.";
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

        <div class="booking-form" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto;">
            <div class="form-header" style="text-align: center; margin-bottom: 30px;">
                <div class="form-icon" style="font-size: 3em; color: #007bff; margin-bottom: 15px;"><i class="fas fa-calendar-plus"></i></div>
                <h2 class="form-title" style="font-size: 2em; color: #333; margin: 0 0 10px 0;">Book a Venue</h2>
                <p class="form-subtitle" style="color: #666; font-size: 1.1em; margin: 0;">Fill out the form below to book a venue for your event.</p>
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
                            <div style="color: #666; font-size: 0.9em;">DWU-Venue Booking</div>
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

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="reason" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Reason for Booking <span class="required" style="color: #dc3545;">*</span></label>
                    <textarea id="reason" name="reason" required rows="3" placeholder="Please provide a brief reason for booking this venue..." style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box; resize: vertical; font-family: inherit;"></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="venue_selection" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Select Venue <span class="required" style="color: #dc3545;">*</span></label>
                    <div id="venueContainer" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #f8f9fa; max-height: 400px; overflow-y: auto;">
                        <div id="venueLoading" style="text-align: center; color: #666; padding: 20px;">
                            <i class="fas fa-spinner fa-spin" style="font-size: 1.5em; margin-bottom: 10px;"></i>
                            <div>Loading venues...</div>
                        </div>
                        <div id="venueItems" style="display: none;">
                            <!-- Venues will be loaded here dynamically -->
                        </div>
                    </div>
                    <small style="color: #666; font-size: 0.8em; margin-top: 5px; display: block;">
                        Select a venue for your event. Prices are per hour.
                    </small>
                    
                    <!-- Selected Venue Display -->
                    <div id="selectedVenueDisplay" style="margin-top: 15px; padding: 10px; background: #e8f5e8; border: 1px solid #28a745; border-radius: 5px; display: none;">
                        <h5 style="margin: 0 0 8px 0; color: #28a745; font-size: 0.9em;">
                            <i class="fas fa-check-circle" style="margin-right: 5px;"></i>Selected Venue:
                        </h5>
                        <div id="selectedVenueInfo" style="color: #2c3e50; font-size: 0.85em;">
                            <!-- Selected venue will be displayed here -->
                        </div>
                    </div>
                </div>

                <!-- Hidden input for selected venue -->
                <div id="selectedVenueInput">
                    <input type="hidden" id="venue_id" name="venue_id" value="">
                </div>

                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="event_date" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Event Date <span class="required" style="color: #dc3545;">*</span></label>
                        <input type="date" id="event_date" name="event_date" required min="<?= date('Y-m-d') ?>" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="start_time" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Start Time <span class="required" style="color: #dc3545;">*</span></label>
                        <input type="time" id="start_time" name="start_time" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="end_time" style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">End Time <span class="required" style="color: #dc3545;">*</span></label>
                    <input type="time" id="end_time" name="end_time" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;">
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

                <div class="price-info" style="background: #e7f3ff; padding: 15px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff; display: none;" id="priceInfo">
                    <h4 style="margin: 0 0 10px 0; color: #007bff;">Price Information</h4>
                    <p style="margin: 5px 0; color: #333;">Hourly Rate: <span id="hourlyRate">K0.00</span></p>
                    <p style="margin: 5px 0; color: #333;">Total Hours: <span id="totalHours">0</span></p>
                    <p style="margin: 5px 0; color: #333; font-weight: bold;">Total Amount: <span id="totalAmount">K0.00</span></p>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; display: inline-block; transition: all 0.3s ease; background: #007bff; color: white;">
                        <i class="fas fa-calendar-plus"></i> Submit Booking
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
// Venue booking functionality with card-based venue selection
document.addEventListener('DOMContentLoaded', function() {
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const priceInfo = document.getElementById('priceInfo');
    const hourlyRateSpan = document.getElementById('hourlyRate');
    const totalHoursSpan = document.getElementById('totalHours');
    const totalAmountSpan = document.getElementById('totalAmount');
    const venueContainer = document.getElementById('venueContainer');
    const venueLoading = document.getElementById('venueLoading');
    const venueItemsDiv = document.getElementById('venueItems');

    // Store current venues from server
    let currentVenues = [];
    let selectedVenueId = null;

    // Load venues on page load
    loadVenues();

    // Function to load venues from server
    function loadVenues() {
        fetch('get_venues.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentVenues = data.venues;
                    displayVenues(data.venues);
                    venueLoading.style.display = 'none';
                    venueItemsDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.log('Error loading venues:', error);
                // Show fallback venues
                displayFallbackVenues();
            });
    }

    // Function to display venues in card format
    function displayVenues(venues) {
        let venuesHTML = '';
        
        venues.forEach(venue => {
            venuesHTML += `
                <div class="venue-item" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; background: white; transition: all 0.3s ease; cursor: pointer; margin-bottom: 15px;" 
                     onclick="selectVenue(${venue.id}, '${venue.name}', ${venue.hourly_rate}, ${venue.capacity}, '${venue.description || ''}')">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <h5 style="margin: 0; color: #333; font-size: 1em; font-weight: 600;">${venue.name}</h5>
                        <span style="background: #007bff; color: white; padding: 3px 6px; border-radius: 4px; font-weight: 600; font-size: 0.8em;">
                            K${parseFloat(venue.hourly_rate).toFixed(2)}/hour
                        </span>
                    </div>
                    ${venue.description ? `<p style="color: #666; margin: 8px 0; font-size: 0.85em; line-height: 1.3;">${venue.description}</p>` : ''}
                    <div style="display: flex; gap: 15px; margin-top: 8px;">
                        <span style="color: #28a745; font-weight: 500; font-size: 0.8em;">
                            <i class="fas fa-users" style="margin-right: 3px;"></i>Capacity: ${venue.capacity} people
                        </span>
                    </div>
                    <div class="selection-indicator" id="venue-indicator-${venue.id}" style="margin-top: 8px; text-align: center; display: none;">
                        <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.2em;"></i>
                    </div>
                </div>
            `;
        });
        
        venueItemsDiv.innerHTML = venuesHTML;
    }

    // Function to display fallback venues
    function displayFallbackVenues() {
        const fallbackVenues = [
            { id: 1, name: 'Main Auditorium', hourly_rate: 50.00, capacity: 200, description: 'Large auditorium for major events and conferences' },
            { id: 2, name: 'Conference Room A', hourly_rate: 25.00, capacity: 50, description: 'Medium conference room for meetings and presentations' },
            { id: 3, name: 'Seminar Room 1', hourly_rate: 15.00, capacity: 30, description: 'Small seminar room for workshops and small meetings' }
        ];
        
        displayVenues(fallbackVenues);
        venueLoading.style.display = 'none';
        venueItemsDiv.style.display = 'block';
    }

    // Function to select a venue
    window.selectVenue = function(venueId, venueName, hourlyRate, capacity, description) {
        // Remove previous selection
        if (selectedVenueId) {
            const prevIndicator = document.getElementById(`venue-indicator-${selectedVenueId}`);
            const prevVenueItem = prevIndicator.closest('.venue-item');
            prevIndicator.style.display = 'none';
            prevVenueItem.style.borderColor = '#e9ecef';
            prevVenueItem.style.background = 'white';
        }
        
        // Select new venue
        selectedVenueId = venueId;
        const indicator = document.getElementById(`venue-indicator-${venueId}`);
        const venueItem = indicator.closest('.venue-item');
        indicator.style.display = 'block';
        venueItem.style.borderColor = '#28a745';
        venueItem.style.background = '#f8fff9';
        
        // Update hidden input
        document.getElementById('venue_id').value = venueId;
        
        // Update selected venue display
        updateSelectedVenueDisplay(venueName, hourlyRate, capacity, description);
        
        // Calculate price
        calculatePrice();
    };

    // Function to update the selected venue display
    function updateSelectedVenueDisplay(venueName, hourlyRate, capacity, description) {
        const selectedVenueDisplay = document.getElementById('selectedVenueDisplay');
        const selectedVenueInfo = document.getElementById('selectedVenueInfo');
        
        let infoHTML = `
            <div style="margin-bottom: 5px;"><strong>${venueName}</strong></div>
            <div style="margin-bottom: 3px;">Hourly Rate: K${hourlyRate.toFixed(2)}</div>
            <div style="margin-bottom: 3px;">Capacity: ${capacity} people</div>
        `;
        
        if (description) {
            infoHTML += `<div style="margin-bottom: 3px; font-style: italic;">${description}</div>`;
        }
        
        selectedVenueInfo.innerHTML = infoHTML;
        selectedVenueDisplay.style.display = 'block';
    }

    // Function to calculate total price
    function calculatePrice() {
        const startTime = startTimeInput.value;
        const endTime = endTimeInput.value;

        if (selectedVenueId && startTime && endTime) {
            const venue = currentVenues.find(v => v.id == selectedVenueId);
            if (venue) {
                const start = new Date(`2000-01-01T${startTime}`);
                const end = new Date(`2000-01-01T${endTime}`);
                const hours = (end - start) / (1000 * 60 * 60);
                
                if (hours > 0) {
                    const totalAmount = venue.hourly_rate * hours;
                    
                    hourlyRateSpan.textContent = `K${venue.hourly_rate.toFixed(2)}`;
                    totalHoursSpan.textContent = hours.toFixed(1);
                    totalAmountSpan.textContent = `K${totalAmount.toFixed(2)}`;
                    priceInfo.style.display = 'block';
                } else {
                    priceInfo.style.display = 'none';
                }
            }
        } else {
            priceInfo.style.display = 'none';
        }
    }

    // Event listeners
    startTimeInput.addEventListener('change', calculatePrice);
    endTimeInput.addEventListener('change', calculatePrice);

    // Form submission event listener to ensure venue is selected
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        if (!selectedVenueId) {
            e.preventDefault();
            alert('Please select a venue before submitting.');
            return false;
        }
    });

    // File upload preview
    const fileInput = document.getElementById('payment_screenshot');
    const fileUpload = document.querySelector('.file-upload');
    const fileUploadLabel = document.querySelector('.file-upload-label');

    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const fileName = this.files[0].name;
            fileUploadLabel.innerHTML = `
                <i class="fas fa-check-circle" style="font-size: 2em; margin-bottom: 10px; color: #28a745;"></i>
                <div>File selected: ${fileName}</div>
            `;
            fileUpload.style.borderColor = '#28a745';
            fileUpload.style.background = '#f8fff9';
        }
    });

    // Refresh venues every 30 seconds to get real-time updates
    setInterval(loadVenues, 30000);
});
</script>

<?php
// Include the footer
require_once 'footer.php';
?>
