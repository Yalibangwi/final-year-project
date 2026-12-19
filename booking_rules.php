<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('venueadmin')) {
	redirect('index.html');
}

require_once 'header_venue_admin_dashboard.php';
?>

<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
	<div class="dashboard-content" style="background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
		<h1 style="margin-bottom: 15px; color: #2c3e50;">Booking Rules</h1>
		<p style="color:#666;">Placeholder page for setting venue booking rules.</p>
	</div>
</div>

<?php require_once 'footer.php'; ?>


