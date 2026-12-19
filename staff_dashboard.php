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

// Get user's venue bookings (for stats and personal bookings)
$stmt = $pdo->prepare("
    SELECT vb.*, v.name as venue_name, v.hourly_rate 
    FROM venue_bookings vb 
    JOIN venues v ON vb.venue_id = v.id 
    WHERE vb.user_id = ? 
    ORDER BY vb.created_at DESC
");
$stmt->execute([$user_id]);
$user_venue_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get ALL approved booked venues - simple query to debug the issue
$stmt = $pdo->prepare("
    SELECT vb.id, vb.venue_id, vb.user_id, vb.event_name, vb.reason, vb.event_date, vb.start_time, vb.end_time, vb.total_hours, vb.total_amount, vb.payment_screenshot, vb.status, vb.admin_notes, vb.created_at, vb.updated_at, v.name as venue_name, v.hourly_rate, u.full_name as booker_name, u.role as booker_role
    FROM venue_bookings vb 
    JOIN venues v ON vb.venue_id = v.id 
    JOIN users u ON vb.user_id = u.id
    WHERE vb.status = 'approved'
    ORDER BY vb.id ASC
");
$stmt->execute();
$all_booked_venues_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);



// Use the raw data directly since we have legitimate different bookings
$all_booked_venues = $all_booked_venues_raw;



// Set default status to 'pending' for new bookings if not set
foreach ($all_booked_venues as $key => $booking) {
    if (empty($booking['status'])) {
        $all_booked_venues[$key]['status'] = 'pending';
    }
}

// Get user's printing requests
$stmt = $pdo->prepare("
    SELECT * FROM printing_requests 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$printing_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's catering requests
$stmt = $pdo->prepare("
    SELECT * FROM catering_requests 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$catering_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available venues
$stmt = $pdo->prepare("SELECT * FROM venues WHERE is_available = 1 AND is_maintenance = 0");
$stmt->execute();
$venues = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include the header
require_once 'header_staff_dashboard.php';
?>

<!-- Main Content -->
<div class="container" style="width: 100%; padding: 20px; background-color: rgb(235, 241, 247); min-height: 100vh;">
    <div class="dashboard-content">
        <!-- Welcome Section -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1200px; margin-left: auto; margin-right: auto;">
            <h1 style="margin: 0 0 10px 0; font-size: 2.5em; font-weight: 600;">Welcome, <?= htmlspecialchars($full_name) ?>!</h1>
            <p style="margin: 0; font-size: 1.1em; opacity: 0.9;">Staff Dashboard - Manage your venue bookings, printing requests, and catering services</p>
        </div>

        <!-- Quick Stats -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; border-top: 2px solid #4169e1;">
                <i class="fas fa-calendar-check" style="font-size: 2.5em; color: #28a745; margin-bottom: 15px;"></i>
                <h3 style="margin: 0 0 10px 0; color: #333;">Total Bookings</h3>
                <p style="font-size: 2em; font-weight: bold; color: #28a745; margin: 0;"><?= count($user_venue_bookings) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; border-top: 2px solid #4169e1;">
                <i class="fas fa-print" style="font-size: 2.5em; color: #007bff; margin-bottom: 15px;"></i>
                <h3 style="margin: 0 0 10px 0; color: #333;">Printing Requests</h3>
                <p style="font-size: 2em; font-weight: bold; color: #007bff; margin: 0;"><?= count($printing_requests) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; border-top: 2px solid #4169e1;">
                <i class="fas fa-utensils" style="font-size: 2.5em; color: #e67e22; margin-bottom: 15px;"></i>
                <h3 style="margin: 0 0 10px 0; color: #333;">Catering Requests</h3>
                <p style="font-size: 2em; font-weight: bold; color: #e67e22; margin: 0;"><?= count($catering_requests) ?></p>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; border-top: 2px solid #4169e1;">
                <i class="fas fa-building" style="font-size: 2.5em; color: #ffc107; margin-bottom: 15px;"></i>
                <h3 style="margin: 0 0 10px 0; color: #333;">Available Venues</h3>
                <p style="font-size: 2em; font-weight: bold; color: #ffc107; margin: 0;"><?= count($venues) ?></p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <a href="book_venue.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-plus" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Book a Venue</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Reserve event spaces</div>
                    </div>
                </a>
                
                <a href="print_document.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-print" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Print Document</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Submit print requests</div>
                    </div>
                </a>
                
                <a href="request_catering.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-utensils" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">Request Catering</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Order food services</div>
                    </div>
                </a>
                
                <a href="my_bookings.php" style="display: flex; align-items: center; padding: 20px; background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); color: white; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);">
                    <div style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-list" style="font-size: 1.2em;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 1.1em; margin-bottom: 2px;">View All Bookings</div>
                        <div style="font-size: 0.9em; opacity: 0.9;">Manage your reservations</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Booked Venues Section -->
        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; border: 1px solid #f0f0f0; max-width: 1200px; margin-left: auto; margin-right: auto; border-top: 2px solid #4169e1;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Booked Venues</h2>
            </div>
            
            <!-- Temporary Debug Info -->

            

            

            
            <?php if (empty($all_booked_venues)): ?>
                <div style="color: #666; padding: 20px; text-align: center; background: #f8f9fa; border-radius: 8px;">
                    <i class="fas fa-calendar-times" style="font-size: 2em; color: #ccc; margin-bottom: 10px;"></i>
                    <p style="margin: 0;">No venues are currently booked.</p>
                    <a href="book_venue.php" style="color: #007bff; text-decoration: none; margin-top: 10px; display: inline-block;">Book a venue now</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e9ecef;">
                        <thead>
                            <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Venue</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Event Details</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Reason</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Date & Time</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Duration</th>
                                <th style="padding: 16px 14px; text-align: left; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Booked By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($all_booked_venues, 0, 20) as $index => $booking): ?>
                                <tr style="background: <?= $index % 2 == 0 ? '#ffffff' : '#f8f9fa' ?>; transition: all 0.3s ease;">
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; align-items: center;">
                                            <div style="width: 6px; height: 6px; background: #28a745; border-radius: 50%; margin-right: 10px;"></div>
                                            <strong style="color: #2c3e50; font-size: 13px;"><?= htmlspecialchars($booking['venue_name']) ?></strong>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 13px; margin-bottom: 4px;"><?= htmlspecialchars($booking['event_name']) ?></div>
                                        <?php if (!empty($booking['description'])): ?>
                                            <div style="font-size: 11px; color: #6c757d; line-height: 1.3;"><?= htmlspecialchars($booking['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-size: 11px; color: #6c757d; line-height: 1.3;">
                                            <?= !empty($booking['reason']) ? htmlspecialchars($booking['reason']) : '<em style="color: #adb5bd;">No reason provided</em>' ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="font-weight: 700; color: #2c3e50; font-size: 12px; margin-bottom: 4px;">
                                            <?= date('l, F j, Y', strtotime($booking['event_date'])) ?>
                                        </div>
                                        <div style="font-size: 13px; color: #007bff; font-weight: 600; background: rgba(0, 123, 255, 0.1); padding: 3px 6px; border-radius: 4px; display: inline-block;">
                                            <i class="fas fa-clock" style="margin-right: 4px; font-size: 11px;"></i>
                                            <?= date('g:i A', strtotime($booking['start_time'])) ?> - <?= date('g:i A', strtotime($booking['end_time'])) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3);">
                                            <i class="fas fa-hourglass-half" style="margin-right: 3px; font-size: 10px;"></i>
                                            <?= htmlspecialchars($booking['total_hours']) ?> hour<?= $booking['total_hours'] != 1 ? 's' : '' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px; text-align: left; border-bottom: 1px solid #e9ecef; vertical-align: top;">
                                        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                                            <div style="background: <?= $booking['booker_role'] == 'staff' ? 'linear-gradient(135deg, #e67e22 0%, #f39c12 100%)' : 'linear-gradient(135deg, #007bff 0%, #0056b3 100%)' ?>; color: white; padding: 6px 10px; border-radius: 6px; font-weight: 600; font-size: 11px; box-shadow: 0 2px 6px rgba(0, 123, 255, 0.3);">
                                                <i class="fas <?= $booking['booker_role'] == 'staff' ? 'fa-user-tie' : 'fa-user-graduate' ?>" style="margin-right: 4px; font-size: 10px;"></i>
                                                <?= htmlspecialchars($booking['booker_name']) ?>
                                            </div>
                                            <span style="padding: 3px 6px; background: <?= $booking['booker_role'] == 'staff' ? '#e67e22' : '#007bff' ?>; color: white; border-radius: 4px; font-size: 9px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">
                                                <?= $booking['booker_role'] ?>
                                            </span>
                                        </div>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($all_booked_venues) > 20): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="my_bookings.php" style="display: inline-flex; align-items: center; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                            <i class="fas fa-list" style="margin-right: 8px;"></i>
                            View All Bookings
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Recent Activities -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-top: 2px solid #4169e1; max-width: 1200px; margin-left: auto; margin-right: auto;">
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 4px; height: 30px; border-radius: 2px; margin-right: 15px;"></div>
                <h2 style="margin: 0; color: #333; font-size: 1.5em; font-weight: 600;">Recent Activities</h2>
            </div>
            <div style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
                <button class="tab active" onclick="showTab('bookings', this)" style="padding: 10px 20px; border: none; background: #007bff; color: white; border-radius: 5px; cursor: pointer; transition: all 0.3s ease;">Venue Bookings</button>
                <button class="tab" onclick="showTab('printing', this)" style="padding: 10px 20px; border: none; background: #6c757d; color: white; border-radius: 5px; cursor: pointer; transition: all 0.3s ease;">Printing Requests</button>
                <button class="tab" onclick="showTab('catering', this)" style="padding: 10px 20px; border: none; background: #6c757d; color: white; border-radius: 5px; cursor: pointer; transition: all 0.3s ease;">Catering Requests</button>
            </div>

            <!-- Venue Bookings Tab -->
            <div id="bookings-tab" class="tab-content active">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0; color: #333; font-size: 1.2em; font-weight: 600;">Recent Venue Bookings</h3>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="filterVenueBookings('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: none; background: #007bff; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">All</button>
                        <button onclick="filterVenueBookings('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Pending</button>
                        <button onclick="filterVenueBookings('approved')" class="filter-btn" data-filter="approved" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Approved</button>
                        <button onclick="filterVenueBookings('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Declined</button>
                    </div>
                </div>
                <?php if (empty($user_venue_bookings)): ?>
                    <div style="color: #5a6c7d; padding: 25px; text-align: center; background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%); border-radius: 12px; border: 2px dashed #cbd5e0;">
                        <i class="fas fa-calendar-times" style="font-size: 2.5em; color: #667eea; margin-bottom: 15px; opacity: 0.6;"></i>
                        <p style="margin: 0; font-size: 16px; font-weight: 500;">No bookings found.</p>
                        <a href="book_venue.php" style="color: #667eea; text-decoration: none; margin-top: 15px; display: inline-block; font-weight: 600; padding: 8px 16px; border: 2px solid #667eea; border-radius: 6px; transition: all 0.3s ease;">Book your first venue</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="requests-table" id="venueBookingsTable" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #ffffff;">
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Venue</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date & Time</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                </tr>
                            </thead>
                            <tbody id="venueBookingsTableBody">
                                <?php foreach (array_slice($user_venue_bookings, 0, 10) as $booking): ?>
                                    <tr style="border-bottom: 1px solid #f0f0f0;" data-status="<?= $booking['status'] ?>">
                                        <td style="padding: 15px;">
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($booking['event_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($booking['reason'] ?? 'No reason provided') ?></small>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="display: flex; align-items: center;">
                                                <div style="width: 8px; height: 8px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 50%; margin-right: 12px; box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);"></div>
                                                <span style="color: #1a202c; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($booking['venue_name']) ?></span>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDate($booking['event_date']) ?></div>
                                            <div style="font-size: 11px; color: #667eea; font-weight: 500; margin-top: 2px;">
                                                <i class="fas fa-clock" style="margin-right: 3px; font-size: 10px;"></i>
                                                <?= $booking['start_time'] ?> - <?= $booking['end_time'] ?>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;"><?= getStatusBadge($booking['status']) ?></td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDateTime($booking['created_at']) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($user_venue_bookings) > 5): ?>
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="my_bookings.php" style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                                <i class="fas fa-list" style="margin-right: 8px;"></i>
                                View All Bookings
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Printing Requests Tab -->
            <div id="printing-tab" class="tab-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0; color: #333; font-size: 1.2em; font-weight: 600;">Recent Printing Requests</h3>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="filterPrintingRequests('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: none; background: #007bff; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">All</button>
                        <button onclick="filterPrintingRequests('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Pending</button>
                        <button onclick="filterPrintingRequests('approved')" class="filter-btn" data-filter="approved" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Approved</button>
                        <button onclick="filterPrintingRequests('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Declined</button>
                    </div>
                </div>
                <?php if (empty($printing_requests)): ?>
                    <div style="color: #5a6c7d; padding: 25px; text-align: center; background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%); border-radius: 12px; border: 2px dashed #cbd5e0;">
                        <i class="fas fa-print" style="font-size: 2.5em; color: #667eea; margin-bottom: 15px; opacity: 0.6;"></i>
                        <p style="margin: 0; font-size: 16px; font-weight: 500;">No printing requests found.</p>
                        <a href="print_document.php" style="color: #667eea; text-decoration: none; margin-top: 15px; display: inline-block; font-weight: 600; padding: 8px 16px; border: 2px solid #667eea; border-radius: 6px; transition: all 0.3s ease;">Submit your first request</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="requests-table" id="printingRequestsTable" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #ffffff;">
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Document</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Description</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Copies</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Amount</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                </tr>
                            </thead>
                            <tbody id="printingRequestsTableBody">
                                <?php foreach (array_slice($printing_requests, 0, 10) as $request): ?>
                                    <tr style="border-bottom: 1px solid #f0f0f0;" data-status="<?= $request['status'] ?>">
                                        <td style="padding: 15px;">
                                            <div style="display: flex; align-items: center;">
                                                <i class="fas fa-file-alt" style="color: #28a745; margin-right: 8px; font-size: 1.1em;"></i>
                                                <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['document_name']) ?></strong>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; line-height: 1.3; font-weight: 600;"><?= htmlspecialchars($request['description'] ?? 'No description') ?></div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <span style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 11px; display: inline-block; box-shadow: 0 2px 6px rgba(0, 123, 255, 0.3);">
                                                <i class="fas fa-thumbs-up" style="margin-right: 3px; font-size: 10px;"></i>
                                                <?= (int)$request['copies'] ?> copy<?= (int)$request['copies'] != 1 ? 'ies' : '' ?>
                                            </span>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-weight: 700; color: #28a745; font-size: 13px;"><?= formatCurrency($request['total_amount']) ?></div>
                                        </td>
                                        <td style="padding: 15px;"><?= getStatusBadge($request['status']) ?></td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDateTime($request['created_at']) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($printing_requests) > 5): ?>
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="my_printing.php" style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                                <i class="fas fa-list" style="margin-right: 8px;"></i>
                                View All Requests
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Catering Requests Tab -->
            <div id="catering-tab" class="tab-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0; color: #333; font-size: 1.2em; font-weight: 600;">Recent Catering Requests</h3>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="filterCateringRequests('all')" class="filter-btn active" data-filter="all" style="padding: 8px 16px; border: none; background: #007bff; color: white; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">All</button>
                        <button onclick="filterCateringRequests('pending')" class="filter-btn" data-filter="pending" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Pending</button>
                        <button onclick="filterCateringRequests('approved')" class="filter-btn" data-filter="approved" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Approved</button>
                        <button onclick="filterCateringRequests('declined')" class="filter-btn" data-filter="declined" style="padding: 8px 16px; border: 1px solid #ddd; background: white; color: #333; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease;">Declined</button>
                    </div>
                </div>
                <?php if (empty($catering_requests)): ?>
                    <div style="color: #5a6c7d; padding: 25px; text-align: center; background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%); border-radius: 12px; border: 2px dashed #cbd5e0;">
                        <i class="fas fa-utensils" style="font-size: 2.5em; color: #667eea; margin-bottom: 15px; opacity: 0.6;"></i>
                        <p style="margin: 0; font-size: 16px; font-weight: 500;">No catering requests found.</p>
                        <a href="request_catering.php" style="color: #667eea; text-decoration: none; margin-top: 15px; display: inline-block; font-weight: 600; padding: 8px 16px; border: 2px solid #667eea; border-radius: 6px; transition: all 0.3s ease;">Submit your first request</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="requests-table" id="cateringRequestsTable" style="width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden;">
                            <thead>
                                <tr style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #ffffff;">
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Event</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Date & Time</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">People</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Additional Preferences</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Selected Menu</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Status</th>
                                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-shadow: 0 2px 4px rgba(0,0,0,0.4); color: #ffffff;">Submitted</th>
                                </tr>
                            </thead>
                            <tbody id="cateringRequestsTableBody">
                                <?php foreach (array_slice($catering_requests, 0, 10) as $request): ?>
                                    <tr style="border-bottom: 1px solid #f0f0f0;" data-status="<?= $request['status'] ?>">
                                        <td style="padding: 15px;">
                                            <strong style="color: #1a202c; font-weight: 700; text-shadow: 0 1px 1px rgba(0,0,0,0.1);"><?= htmlspecialchars($request['event_name']) ?></strong><br>
                                            <small style="color: #2d3748; font-weight: 600;"><?= htmlspecialchars($request['description'] ?? 'No description') ?></small>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDate($request['event_date']) ?></div>
                                            <div style="font-size: 11px; color: #667eea; font-weight: 500; margin-top: 2px;">
                                                <i class="fas fa-clock" style="margin-right: 3px; font-size: 10px;"></i>
                                                <?= $request['start_time'] ?>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="display: flex; align-items: center;">
                                                <div style="width: 8px; height: 8px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 50%; margin-right: 12px; box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);"></div>
                                                <span style="color: #1a202c; font-size: 13px; font-weight: 600;"><?= $request['number_of_guests'] ?> people</span>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #6c757d; line-height: 1.3;">
                                                <?= !empty($request['additional_preferences']) ? htmlspecialchars($request['additional_preferences']) : '<em style="color: #adb5bd;">No preferences</em>' ?>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;">
                                                <?php if (!empty($request['menu_selection'])): ?>
                                                    <?= htmlspecialchars($request['menu_selection']) ?>
                                                <?php else: ?>
                                                    <em style="color: #adb5bd;">No menu selected</em>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td style="padding: 15px;"><?= getStatusBadge($request['status']) ?></td>
                                        <td style="padding: 15px;">
                                            <div style="font-size: 12px; color: #2d3748; font-weight: 600;"><?= formatDateTime($request['created_at']) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($catering_requests) > 5): ?>
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="my_catering.php" style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                                <i class="fas fa-list" style="margin-right: 8px;"></i>
                                View All Requests
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
    }
    
    .tab {
        transition: all 0.3s ease;
    }
    
    .tab:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }
    
    .tab.active {
        background: #007bff !important;
        color: white !important;
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3) !important;
    }
    
    .tab:not(.active) {
        background: #6c757d !important;
        color: white !important;
    }
    
    .filter-btn {
        transition: all 0.3s ease;
    }
    
    .filter-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }
    
    .filter-btn.active {
        background: #007bff !important;
        color: white !important;
        border: none !important;
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3) !important;
    }
    
    .filter-btn:not(.active) {
        background: white !important;
        color: #333 !important;
        border: 1px solid #ddd !important;
    }
    
    .filter-btn:not(.active):hover {
        background: #f8f9fa !important;
        border-color: #007bff !important;
    }
</style>

<script>
    function showTab(tabName, clickedElement) {
        // Hide all tab contents
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => content.classList.remove('active'));
        
        // Remove active class from all tabs and reset their styles
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.classList.remove('active');
            tab.style.background = '#6c757d';
            tab.style.color = 'white';
        });
        
        // Show selected tab content
        document.getElementById(tabName + '-tab').classList.add('active');
        
        // Add active class to clicked tab and update its style
        clickedElement.classList.add('active');
        clickedElement.style.background = '#007bff';
        clickedElement.style.color = 'white';
    }

    // Filter functions for different tables
    function filterPrintingRequests(status) {
        filterTable('printingRequestsTableBody', status, 'printing');
    }

    function filterCateringRequests(status) {
        filterTable('cateringRequestsTableBody', status, 'catering');
    }

    function filterVenueBookings(status) {
        filterTable('venueBookingsTableBody', status, 'venue');
    }

    function filterTable(tableBodyId, status, type) {
        // Find the correct container for filter buttons
        let filterContainer;
        if (type === 'venue') {
            filterContainer = document.querySelector('#bookings-tab');
        } else if (type === 'printing') {
            filterContainer = document.querySelector('#printing-tab');
        } else if (type === 'catering') {
            filterContainer = document.querySelector('#catering-tab');
        }
        
        if (filterContainer) {
            // Update filter button styles
            const filterButtons = filterContainer.querySelectorAll('.filter-btn');
            
            filterButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.style.background = 'white';
                btn.style.color = '#333';
                btn.style.border = '1px solid #ddd';
            });
            
            const activeBtn = filterContainer.querySelector(`[data-filter="${status}"]`);
            
            if (activeBtn) {
                activeBtn.classList.add('active');
                activeBtn.style.background = '#007bff';
                activeBtn.style.color = 'white';
                activeBtn.style.border = 'none';
            }
        }
        
        // Filter table rows
        const rows = document.querySelectorAll(`#${tableBodyId} tr`);
        rows.forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            if (status === 'all' || rowStatus === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

</script>

<?php
// Include the footer
require_once 'footer.php';
?>
