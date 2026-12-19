<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentUser = null;
$userRole = null;

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    $currentUser = $_SESSION['user_email'];
    $userRole = $_SESSION['user_role'];
}

// Dynamic page loading functionality
$pageTitle = "DWU E-Integrated Services Management System";
$pageContent = "";

// Check if a specific page is requested
if (isset($_GET['page'])) {
    $page = $_GET['page'];
    $pageFile = "php/{$page}.php";
    
    if (file_exists($pageFile)) {
        // Include the page file to get $pageTitle and $pageContent
        ob_start();
        include $pageFile;
        ob_end_clean();
    } else {
        $pageContent = '
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-danger">
                        <h4><i class="fas fa-exclamation-triangle me-2"></i>Page Not Found</h4>
                        <p>The requested page could not be found.</p>
                        <a href="index.php" class="btn btn-primary">Return to Home</a>
                    </div>
                </div>
            </div>
        </div>
        ';
    }
} else {
    // Default home page content
    $pageContent = '
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="jumbotron bg-light p-5 rounded">
                    <h1 class="display-4">Welcome to DWU E-ISMS</h1>
                    <p class="lead">Divine Word University E-Integrated Services Management System</p>
                    <hr class="my-4">
                    <p>Access all university services including printing, catering, venue booking, and more.</p>
                    <a class="btn btn-primary btn-lg" href="signin.php" role="button">Get Started</a>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-print fa-3x text-primary mb-3"></i>
                        <h5 class="card-title">Printing Services</h5>
                        <p class="card-text">Submit print jobs, manage documents, and track printing costs.</p>
                        <a href="?page=printing-help" class="btn btn-primary">Learn More</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-utensils fa-3x text-success mb-3"></i>
                        <h5 class="card-title">Catering Services</h5>
                        <p class="card-text">Order catering for events, meetings, and special occasions.</p>
                        <a href="?page=catering-help" class="btn btn-success">Learn More</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-building fa-3x text-warning mb-3"></i>
                        <h5 class="card-title">Venue Booking</h5>
                        <p class="card-text">Book venues for events, presentations, and meetings.</p>
                        <a href="?page=venue-booking-help" class="btn btn-warning">Learn More</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    ';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>DWU E-Integrated Services Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <?php if (isset($additionalCss)): ?>
        <?= $additionalCss ?>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <img src="images/dwu-logo2.png" alt="DWU Logo" height="40" class="me-2">
                DWU E-ISMS
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    
                    <?php if ($userRole === 'staff'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                Services
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="?page=venue-booking">Book Venue</a></li>
                                <li><a class="dropdown-item" href="?page=printing-request">Print Request</a></li>
                                <li><a class="dropdown-item" href="?page=catering-request">Catering Request</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="?page=catering-help">Catering Help</a></li>
                                <li><a class="dropdown-item" href="?page=printing-help">Printing Help</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($userRole === 'student'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                Services
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="?page=venue-booking">Book Venue</a></li>
                                <li><a class="dropdown-item" href="printing-request.php">Print Request</a></li>
                                <li><a class="dropdown-item" href="?page=catering-request">Catering Request</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="?page=venue-booking-help">Venue Booking Help</a></li>
                                <li><a class="dropdown-item" href="?page=printing-help">Printing Help</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($userRole === 'printingadmin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=printing-management">Printing Management</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($userRole === 'cateringadmin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=catering-management">Catering Management</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($userRole === 'venueadmin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=venue-management">Venue Management</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($userRole === 'superadmin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="?page=user-management">User Management</a></li>
                                <li><a class="dropdown-item" href="?page=system-settings">System Settings</a></li>
                                <li><a class="dropdown-item" href="?page=reports">Reports</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if ($currentUser): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($currentUser) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="?page=profile">Profile</a></li>
                                <li><a class="dropdown-item" href="?page=my-bookings">My Bookings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light" href="signin.php">Services</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container-fluid py-4">
        <?php if (isset($pageContent)): ?>
            <?= $pageContent ?>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-light py-4 mt-auto">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2025 Divine Word University. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Powered by DWU ICT Services Division</p>
                    <a href="https://www.dwu.ac.pg" class="text-decoration-none">www.dwu.ac.pg</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="java/auth.js"></script>
    
    <?php if (isset($additionalJs)): ?>
        <?= $additionalJs ?>
    <?php endif; ?>
</body>
</html> 