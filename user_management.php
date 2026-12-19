<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Allow access for printingadmin, cateringadmin, venueadmin and superadmin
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
	<div class="dashboard-content" style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
		<h1 style="margin-bottom: 15px; color: #2c3e50;">User Management</h1>
		<p style="color:#666; margin-bottom:20px;">Lightweight placeholder for managing users. Wire up actual CRUD as needed.</p>
		<div style="overflow-x:auto;">
			<table style="width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
				<thead>
					<tr style="background: #2c3e50; color:#fff;">
						<th style="padding:12px; text-align:left;">Full Name</th>
						<th style="padding:12px; text-align:left;">Email</th>
						<th style="padding:12px; text-align:left;">Role</th>
						<th style="padding:12px; text-align:left;">Actions</th>
					</tr>
				</thead>
				<tbody>
				<?php
				$stmt = $pdo->query("SELECT id, full_name, email, role FROM users ORDER BY full_name ASC LIMIT 20");
				foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u): ?>
					<tr>
						<td style="padding:12px; border-bottom:1px solid #e9ecef;"><?= htmlspecialchars($u['full_name']) ?></td>
						<td style="padding:12px; border-bottom:1px solid #e9ecef;"><?= htmlspecialchars($u['email']) ?></td>
						<td style="padding:12px; border-bottom:1px solid #e9ecef; text-transform:capitalize;"><?= htmlspecialchars($u['role']) ?></td>
						<td style="padding:12px; border-bottom:1px solid #e9ecef;">
							<button class="btn btn-primary" style="padding:6px 10px; background:#007bff; color:#fff; border:none; border-radius:6px; cursor:pointer;">View</button>
							<button class="btn btn-secondary" style="padding:6px 10px; background:#6c757d; color:#fff; border:none; border-radius:6px; cursor:pointer;">Edit</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php require_once 'footer.php'; ?>


