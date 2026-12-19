<?php
session_start();
require 'db.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: signin.php");
    exit();
}

$user_email = $_SESSION['user_email'];
$full_name = $_SESSION['full_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - e-Learning @ Divine Word University Madang Campus</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Mobile Layout Inline Styles -->
    <style>
        /* Consistent navigation bar across all screen sizes */
        .main-nav {
            background-color: #2c3e50;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            min-height: 60px;
            height: 60px;
            padding: 0 15px;
        }
        
        /* Desktop Navigation - Show on larger screens */
        @media (min-width: 1025px) {
            .nav-menu {
                display: flex !important;
                align-items: center;
                gap: 0;
                list-style: none;
                margin: 0;
                padding: 0;
            }
            
            .nav-item {
                position: relative;
            }
            
            .nav-link {
                display: flex;
                align-items: center;
                height: 60px;
                padding: 0 25px;
                color: white;
                text-decoration: none;
                font-weight: 500;
                font-size: 16px;
                transition: all 0.3s ease;
                position: relative;
                margin: 0;
            }
            
            .nav-item:not(.dropdown):hover .nav-link {
                background-color: #1b4edb;
                color: white;
            }
            
            .nav-item.active .nav-link {
                background-color: #1b4edb;
                color: white;
            }
            
            .dropdown-toggle {
                display: flex;
                align-items: center;
                gap: 5px;
            }
            
            .dropdown-toggle i {
                color: white;
                font-size: 10px;
                margin-left: 5px;
            }
            
            .dropdown-menu {
                position: absolute;
                top: 100%;
                left: 0;
                background-color: white;
                list-style: none;
                min-width: 200px;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
                opacity: 0;
                visibility: hidden;
                transform: translateY(-10px);
                transition: all 0.3s ease;
                z-index: 1001;
                padding: 0;
                border-radius: 4px;
                border: 1px solid #d0d0d0;
            }
            
            .dropdown:hover .dropdown-menu {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
            }
            
            .dropdown-menu li a {
                display: block;
                padding: 10px 20px;
                color: #333;
                text-decoration: none;
                font-size: 14px;
                transition: all 0.3s ease;
                border-bottom: 1px solid #d0d0d0;
            }
            
            .dropdown-menu li:last-child a {
                border-bottom: none;
            }
            
            .dropdown-menu li a:hover {
                background-color: #1b4edb;
                color: white;
            }
            
            /* Hide mobile navigation on desktop */
            .mobile-nav-header {
                display: none !important;
            }
            
            .hamburger {
                display: none !important;
            }
        }
        
        /* Tablet and Mobile Navigation - Hide desktop nav on smaller screens */
        @media (max-width: 1024px) {
            /* Top bar - keep compact */
            .top-bar {
                padding: 5px 0;
                font-size: 12px;
            }
            
            .top-bar .container {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
            }
            
            .top-bar-left {
                flex-direction: row;
                gap: 15px;
                flex-wrap: wrap;
            }
            
            /* Main header - horizontal layout with logo and login form */
            .main-header {
                padding: 15px 0;
            }
            
            .main-header .container {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                gap: 15px;
                padding: 0 15px;
            }
            
            .header-left {
                display: flex;
                align-items: center;
                gap: 15px;
                flex: 1;
                min-width: 0;
            }
            
            .logo img {
                width: 60px;
                height: 60px;
                flex-shrink: 0;
            }
            
            .title-container {
                min-width: 0;
                flex: 1;
            }
            
            .main-title {
                font-size: 1rem;
                flex-direction: column;
                gap: 2px;
                text-align: left;
                line-height: 1.2;
                white-space: normal;
            }
            
            .campus-text {
                font-size: 0.8rem;
            }
            
            /* Header right - user profile */
            .header-right {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 5px;
                flex-shrink: 0;
            }
            
            /* Navigation - hide desktop nav, show mobile nav */
            .nav-menu {
                display: none !important;
            }
            
            .mobile-nav-header {
                display: flex !important;
                justify-content: space-between;
                align-items: center;
                width: 100%;
                padding: 5px 15px;
            }
            
            .mobile-home-link {
                display: flex;
                align-items: center;
            }
            
            .mobile-home-link .nav-link {
                background-color: #1b4edb;
                color: white;
                padding: 0 20px;
                border-radius: 0;
                text-decoration: none;
                font-weight: 500;
                font-size: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 80px;
                height: 50px;
                margin: 2px 0;
                box-shadow: none;
                transition: background-color 0.3s ease;
            }
            
            .mobile-home-link .nav-link:hover {
                background-color: #1b4edb;
            }
            
            .hamburger {
                display: flex !important;
                background-color: #1b4edb;
                border: none;
                padding: 12px;
                border-radius: 6px;
                color: white;
                cursor: pointer;
                min-width: 44px;
                min-height: 50px;
                justify-content: center;
                align-items: center;
                margin: 2px 0;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
                transition: background-color 0.3s ease;
                position: relative;
                z-index: 1001;
            }
            
            .hamburger:hover {
                background-color: #1b4edb;
            }
            
            .hamburger span {
                width: 24px;
                height: 3px;
                background-color: white;
                margin: 3px 0;
                border-radius: 2px;
                display: block;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                transform-origin: center;
            }
            
            .hamburger.active span:nth-child(1) {
                transform: none;
            }
            
            .hamburger.active span:nth-child(2) {
                opacity: 1;
            }
            
            .hamburger.active span:nth-child(3) {
                transform: none;
            }
            
            /* Mobile navigation menu */
            .mobile-nav {
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background-color: #2c3e50;
                border-radius: 0 0 8px 8px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
                z-index: 1000;
                margin-top: 0;
                max-height: 0;
                overflow: hidden;
                opacity: 0;
                transform: translateY(-20px);
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .mobile-nav.active {
                max-height: 500px;
                opacity: 1;
                transform: translateY(0);
            }
            
            .mobile-nav-menu {
                display: flex;
                flex-direction: column;
                list-style: none;
                padding: 0;
                margin: 0;
            }
            
            .mobile-nav-menu .nav-item {
                width: 100%;
                opacity: 0;
                transform: translateY(10px);
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .mobile-nav.active .mobile-nav-menu .nav-item {
                opacity: 1;
                transform: translateY(0);
            }
            
            .mobile-nav.active .mobile-nav-menu .nav-item:nth-child(1) {
                transition-delay: 0.1s;
            }
            
            .mobile-nav.active .mobile-nav-menu .nav-item:nth-child(2) {
                transition-delay: 0.2s;
            }
            
            .mobile-nav.active .mobile-nav-menu .nav-item:nth-child(3) {
                transition-delay: 0.3s;
            }
            
            .mobile-nav-menu .nav-link {
                padding: 12px 20px;
                border-bottom: 1px solid #2c3e50;
                color: white;
                text-decoration: none;
                display: block;
                font-size: 16px;
                font-weight: 500;
                transition: background-color 0.3s ease;
                margin: 0;
            }
            
            .mobile-nav-menu .nav-link:hover {
                background-color: #1b4edb;
            }
            
            .mobile-nav-menu .dropdown-toggle i {
                transition: transform 0.3s ease;
            }
            
            .mobile-nav-menu .nav-item.dropdown.active .dropdown-toggle i {
                transform: rotate(180deg);
            }
            
            .mobile-nav-menu .dropdown-menu {
                display: none;
                background-color: white;
                padding-left: 20px;
                list-style: none;
                margin: 0;
                padding: 0;
            }
            
            .mobile-nav-menu .nav-item.dropdown.active .dropdown-menu {
                display: block !important;
            }
            
            .mobile-nav-menu .dropdown-menu li a {
                padding: 10px 20px;
                color: #333;
                text-decoration: none;
                display: block;
                font-size: 14px;
                border-bottom: 1px solid #d0d0d0;
                transition: background-color 0.3s ease;
                margin: 0;
            }
            
            .mobile-nav-menu .dropdown-menu li a:hover {
                background-color: #1b4edb;
                color: white;
            }
            
            /* Debug styles - remove these after testing */
            .mobile-nav-menu .nav-item.dropdown.active {
                background-color: rgba(52, 73, 94, 0.3);
            }
        }
        
        /* Extra small devices */
        @media (max-width: 480px) {
            .main-header .container {
                padding: 0 10px;
            }
            
            .logo img {
                width: 50px;
                height: 50px;
            }
            
            .main-title {
                font-size: 0.9rem;
            }
            
            .campus-text {
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body>
    <!-- 1. Header / Top Bar -->
    <div class="top-bar">
        <div class="container">
            <div class="top-bar-left">
                <div class="website-info">
                    <i class="fas fa-link"></i>
                   <span><a href="https://www.dwu.ac.pg/en/">https://www.dwu.ac.pg/en/</a></span>
                </div>
                <div class="email-info">
                    <i class="fas fa-envelope"></i>
                    <span><a href="mailto:info@dwu.ac.pg">info@dwu.ac.pg</a></span>
                </div>
            </div>
            <div class="top-bar-right">
                                 <div class="social-icons">
                     <a href="https://www.facebook.com/dwu.official/" class="social-icon facebook" target="_blank" rel="noopener noreferrer"><i class="fab fa-facebook-f"></i></a>
                     <a href="https://www.youtube.com/channel/UCc2wSRXrff-rOZby__A8FKg/featured" class="social-icon youtube" target="_blank" rel="noopener noreferrer"><i class="fab fa-youtube"></i></a>
                     <a href="https://www.linkedin.com/school/divine-word-university-official/" class="social-icon linkedin" target="_blank" rel="noopener noreferrer"><i class="fab fa-linkedin-in"></i></a>
                 </div>
            </div>
        </div>
    </div>

    <!-- 2. Main Header -->
    <header class="main-header">
        <div class="container">
            <div class="header-left">
                <a href="#" class="logo-link">
                    <div class="logo">
                        <img src="./images/logo-dwu.png" alt="Divine Word University Logo" >
                    </div>
                    <div class="title-container">
                        <h1 class="main-title">
                            <span class="elearning-text">e-Learning</span>
                            <span class="university-text">@DIVINE WORD UNIVERSITY</span>
                        </h1>
                        <h2 class="campus-text">Madang Campus</h2>
                    </div>
                </a>
            </div>
            <!-- User Profile -->
            <div class="user-profile">
                        <div class="user-avatar">
                            <img src="./images/default-avatar.png" alt="<?= htmlspecialchars($full_name) ?>" >
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($full_name) ?></span>
                            
                        </div>
                        <button class="profile-dropdown-toggle" id="profileDropdownToggle">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        
                        <!-- Profile Dropdown Menu -->
                        <div class="profile-dropdown" id="profileDropdown">
                            <div class="dropdown-menu">
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>View Profile</span>
                        </a>
                        <hr class="dropdown-divider">
                        <a href="logout.php" class="dropdown-item logout-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                        </div>
                    </div>
                </div>
            </div>
    </header>

    <!-- 3. Navigation Bar -->
    <nav class="main-nav">
        <div class="container">
            <div class="nav-container">
                <!-- Desktop Navigation Menu -->
                <ul class="nav-menu" id="navMenu">
                    <li class="nav-item active">
                        <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle">User Management <i class="fas fa-chevron-down"></i></a>
                        <ul class="dropdown-menu">
                            <li><a href="#">All Users</a></li>
                            <li><a href="#">Add User</a></li>
                            <li><a href="#">User Roles</a></li>
                            <li><a href="#">User Permissions</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle">System Management <i class="fas fa-chevron-down"></i></a>
                        <ul class="dropdown-menu">
                            <li><a href="#">System Settings</a></li>
                            <li><a href="#">Database Management</a></li>
                            <li><a href="#">Logs & Monitoring</a></li>
                            <li><a href="#">Backup & Restore</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle">Reports <i class="fas fa-chevron-down"></i></a>
                        <ul class="dropdown-menu">
                            <li><a href="#">System Reports</a></li>
                            <li><a href="#">User Activity</a></li>
                            <li><a href="#">Performance Metrics</a></li>
                            <li><a href="#">Analytics</a></li>
                        </ul>
                    </li>
                </ul>
                
                <!-- Mobile Navigation Header -->
                <div class="mobile-nav-header">
                    <div class="mobile-home-link">
                        <a href="admin_dashboard.php" class="nav-link active">Dashboard</a>
                    </div>
                    <button class="hamburger" id="hamburger" onclick="toggleMenu()">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
                
                <!-- Mobile Navigation Menu -->
                <div class="mobile-nav" id="mobileNav">
                    <ul class="mobile-nav-menu" id="mobileNavMenu">
                        <li class="nav-item active">
                            <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle">User Management <i class="fas fa-chevron-down"></i></a>
                            <ul class="dropdown-menu">
                                <li><a href="#">All Users</a></li>
                                <li><a href="#">Add User</a></li>
                                <li><a href="#">User Roles</a></li>
                                <li><a href="#">User Permissions</a></li>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle">System Management <i class="fas fa-chevron-down"></i></a>
                            <ul class="dropdown-menu">
                                <li><a href="#">System Settings</a></li>
                                <li><a href="#">Database Management</a></li>
                                <li><a href="#">Logs & Monitoring</a></li>
                                <li><a href="#">Backup & Restore</a></li>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle">Reports <i class="fas fa-chevron-down"></i></a>
                            <ul class="dropdown-menu">
                                <li><a href="#">System Reports</a></li>
                                <li><a href="#">User Activity</a></li>
                                <li><a href="#">Performance Metrics</a></li>
                                <li><a href="#">Analytics</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <div class="main-content">
        <div class="container">
            <div class="content-wrapper">
                <!-- 5. Left Sidebar -->
                <aside class="sidebar">
                    <div class="navigation-widget">
                        <div class="navigation-header-bar">
                            <i class="fas fa-compass"></i>
                            <h3>Quick Navigation</h3>
                        </div>
                        <hr class="navigation-separator">
                        <div class="navigation-content">
                            <ul class="sidebar-nav">
                                <li><a href="#"><i class="fas fa-home"></i> Dashboard</a></li>
                                <li><a href="#"><i class="fas fa-users"></i> Users</a></li>
                                <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
                                <li><a href="#"><i class="fas fa-chart-bar"></i> Reports</a></li>
                                <li><a href="#"><i class="fas fa-shield-alt"></i> Security</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="virtual-assistant">
                        <div class="assistant-header-bar">
                            <i class="fas fa-robot"></i>
                            <h3>Virtual Assistant</h3>
                        </div>
                        <hr class="assistant-separator">
                        <div class="assistant-content">
                            <button class="assistant-btn">
                                <i class="fas fa-robot"></i>
                                Start Chat
                            </button>
                        </div>
                    </div>
                </aside>

                <!-- Main Content -->
                <main class="main-section">
                    <!-- 6. Admin Dashboard Content -->
                    <section class="dashboard-content">
                        <h2>Welcome, <?= htmlspecialchars($full_name) ?>!</h2>
                        <p>This is your system administration dashboard where you can manage users, monitor system performance, and configure system settings.</p>
                        
                        <div class="dashboard-stats">
                            <div class="stat-card">
                                <i class="fas fa-users"></i>
                                <h4>Total Users</h4>
                                <p>1,247 Active Users</p>
                            </div>
                            <div class="stat-card">
                                <i class="fas fa-server"></i>
                                <h4>System Status</h4>
                                <p>All Systems Operational</p>
                            </div>
                            <div class="stat-card">
                                <i class="fas fa-chart-line"></i>
                                <h4>Performance</h4>
                                <p>98.5% Uptime</p>
                            </div>
                        </div>

                        <div class="recent-activities">
                            <h3>Recent Activities</h3>
                            <div class="activity-list">
                                <div class="activity-item">
                                    <i class="fas fa-user-plus"></i>
                                    <div class="activity-content">
                                        <h4>New User Created</h4>
                                        <p>john.doe@student.dwu.ac.pg - Student role - Created 10 minutes ago</p>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <i class="fas fa-shield-alt"></i>
                                    <div class="activity-content">
                                        <h4>Security Update</h4>
                                        <p>System security patch applied successfully - 30 minutes ago</p>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <i class="fas fa-database"></i>
                                    <div class="activity-content">
                                        <h4>Database Backup</h4>
                                        <p>Daily backup completed successfully - 2 hours ago</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>

                <!-- 7. Right Sidebar with Calendar -->
                <aside class="right-sidebar">
                    <div class="calendar-widget">
                        <div class="calendar-header-bar">
                            <i class="fas fa-calendar"></i>
                            <h3>Calendar</h3>
                        </div>
                        <hr class="calendar-separator">
                        <div class="calendar">
                            <div class="calendar-header">
                                <button class="calendar-nav" onclick="changeMonth(-1)">‹</button>
                                <span class="calendar-title" id="calendarTitle">AUGUST 2025</span>
                                <button class="calendar-nav" onclick="changeMonth(1)">›</button>
                            </div>
                            <div class="calendar-grid" id="calendarGrid">
                                <div class="calendar-day-header">Mon</div>
                                <div class="calendar-day-header">Tue</div>
                                <div class="calendar-day-header">Wed</div>
                                <div class="calendar-day-header">Thu</div>
                                <div class="calendar-day-header">Fri</div>
                                <div class="calendar-day-header">Sat</div>
                                <div class="calendar-day-header">Sun</div>
                            </div>
                        </div>
                    </div>
                    <div class="quick-links">
                        <div class="quick-links-header-bar">
                            <i class="fas fa-link"></i>
                            <h3>Quick Links</h3>
                        </div>
                        <hr class="quick-links-separator">
                        <div class="quick-links-content">
                            <ul>
                                <li><a href="#">User Management</a></li>
                                <li><a href="#">System Settings</a></li>
                                <li><a href="#">Security Logs</a></li>
                                <li><a href="#">Performance Monitor</a></li>
                                <li><a href="#">IT Support</a></li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

         <!-- 8. Footer -->
     <footer class="main-footer">
         <div class="container">
             <div class="footer-content">
                 <div class="footer-section">
                     <h4>About</h4>
                     <p>Leading University in Papua New Guinea. Open to all, serving through our quality of research, teaching, learning and community service in a Christian environment.</p>
                 </div>
                 <div class="footer-section">
                     <h4>Contact</h4>
                     <p><i class="fas fa-building"></i> DWU Madang Campus</p>
                     <p><i class="fas fa-map-marker-alt"></i> PO Box 483, Madang, Papua New Guinea</p>
                     <p><i class="fas fa-phone"></i> 4222937</p>
                     <p>Fax: 4222812</p>
                     <p><i class="fas fa-envelope"></i> <a href="mailto:info@dwu.ac.pg">info@dwu.ac.pg</a></p>
                     <p><i class="fas fa-globe"></i> <a href="https://www.dwu.ac.pg">www.dwu.ac.pg</a></p>
                     <p><a href="#">intranet.dwu.ac.pg</a></p>
                 </div>
                 <div class="footer-section">
                     <h4>Support</h4>
                     <p>Copyright © 2025 Divine Word University. All Rights Reserved. Maintained by</p>
                     <p><a href="#">Centre for Learning and Teaching</a></p>
                 </div>
             </div>
         </div>
     </footer>

    <script src="script.js"></script>
    <script src="script.js"></script>
</body>
</html>
