<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !in_array($_SESSION['user_role'] ?? '', ['printingadmin','cateringadmin','venueadmin','superadmin'])) {
	redirect('index.html');
}

$role = $_SESSION['user_role'];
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
		require_once 'header_super_admin_dashboard.php';
}
?>

<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
	<div class="dashboard-content" style="background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
		<h1 style="margin-bottom:15px; color:#2c3e50;">Backup & Restore</h1>
		<p style="color:#666;">Placeholder tools to initiate backups and restore data. Integrate actual logic as needed.</p>
		<div style="display:flex; gap:10px; margin-top:16px;">
			<button class="btn btn-primary" style="padding:10px 16px; background:#007bff; color:#fff; border:none; border-radius:6px; cursor:pointer;">Create Backup</button>
			<button class="btn btn-secondary" style="padding:10px 16px; background:#6c757d; color:#fff; border:none; border-radius:6px; cursor:pointer;">Restore Backup</button>
		</div>
	</div>
</div>

<?php require_once 'footer.php'; ?>


