<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
	redirect('index.html');
}

$role = $_SESSION['user_role'] ?? 'printingadmin';
switch ($role) {
	case 'printingadmin':
		require_once 'header_printing_admin_dashboard.php';
		break;
	case 'cateringadmin':
		require_once 'header_catering_admin_dashboard.php';
		break;
	case 'venueadmin':
		require_once 'header_venue_admin_dashboard.php';
		break;
	default:
		require_once 'header_dashboards.php';
}
?>

<div class="container" style="max-width: 900px; margin: 0 auto; padding: 20px;">
	<div class="dashboard-content" style="background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
		<h1 style="margin-bottom: 15px; color: #2c3e50;">Contact Support</h1>
		<p style="color:#666;">For assistance, please contact the Service Desk at <a href="https://servicedesk.dwu.ac.pg" target="_blank">servicedesk.dwu.ac.pg</a> or email <a href="mailto:info@dwu.ac.pg">info@dwu.ac.pg</a>.</p>
	</div>
</div>

<?php require_once 'footer.php'; ?>


