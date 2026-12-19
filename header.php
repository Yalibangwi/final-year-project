<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DWU e-Learning</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --dark-blue-grey: #2c3e50;
            --dark-green: #1e4d2b;
            --yellow: #f39c12;
            --white: #ffffff;
            --light-grey: #95a5a6;
            --blue: #3498db;
            --orange: #e67e22;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        
        body {
            padding-top: 202px; /* Changed from 120px to 202px (36px utility + 120px header + 46px nav) */
            color: var(--white);
        }
        
        /* Top Utility Bar */
        .utility-bar {
            background-color: var(--dark-blue-grey);
            padding: 8px 80px;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1001;
            height: 36px;
        }
        
        .utility-links, .social-icons {
            display: flex;
            align-items: center;
        }
        
        .utility-links {
            gap: 25px;
        }
        
        .utility-links a {
            color: var(--blue);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .utility-links i {
            font-size: 12px;
        }
        
        .social-icons {
            gap: 2px;
        }
        
        .social-icons a {
            color: var(--blue);
            font-size: 15px;
            padding: 8px;
            border-radius: 0px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            text-decoration: none;
        }
        
        .social-icons a.facebook:hover {
            background-color: #1877f2;
            color: white;
        }
        
        .social-icons a.youtube:hover {
            background-color: #ff0000;
            color: white;
        }
        
        .social-icons a.linkedin:hover {
            background-color: #0077b5;
            color: white;
        }
        
        /* Main Header */
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 80px;
            background: linear-gradient(135deg,rgb(5, 70, 56)0%,rgb(243, 202, 18) 100%);
            position: fixed;
            top: 36px;
            left: 0;
            right: 0;
            z-index: 1000;
            height: 120px;
        }
        
        .logo-container img {
            height: 70px;
            width: auto;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
            transition: filter 0.3s ease;
        }
        
        .logo-container img:hover {
            filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.4));
        }
        
        .login-section {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }
        
        .login-form {
            display: flex;
            align-items: center;
            gap: 3px;
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-group i {
            position: absolute;
            left: 8px;
            color: var(--light-grey);
            font-size: 12px;
        }
        
        .login-form input {
            padding: 6px 10px 6px 25px;
            border: 1px solid var(--light-grey);
            border-radius: 3px;
            font-size: 13px;
            width: 130px;
            height: 32px;
            background-color: var(--white);
        }
        
        .login-button {
            background-color: var(--blue);
            color: var(--white);
            border: none;
            cursor: pointer;
            font-size: 12px;
            padding: 8px 10px;
            border-radius: 0px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            transition: all 0.3s ease;
        }
        
        .login-button:hover {
            background-color: #ffd700;
            color: var(--white);
        }
        
        .office-login-link {
            font-size: 12px;
            color: var(--orange);
            text-decoration: none;
            white-space: nowrap;
            margin-right: 0;
            transition: color 0.3s ease;
        }
        
        .office-login-link:hover {
            color: #000000;
        }
        
        /* Navigation Bar */
                 .nav-bar {
             background-color: var(--dark-blue-grey);
             padding: 0 60px;
             position: fixed;
             top: 156px; /* Changed from 120px to 156px (36px utility bar + 120px main header) */
             left: 0;
             right: 0;
             z-index: 999;
             height: 46px;
             display: flex;
             align-items: center;
             border-bottom: 1px solid #e5e5e5;
         }
        
        .main-nav {
            display: flex;
            list-style: none;
        }
        
        .main-nav li {
            margin-right: 0px;
            position: relative;
        }
        
        .main-nav a {
            text-decoration: none;
            color: var(--white);
            font-weight: 500;
            font-size: 13px;
            padding: 12px 15px;
            position: relative;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .main-nav a.active {
            background-color: rgb(41, 112, 245);
            border-radius: 0px;
        }
        
        .main-nav a:not(.active):hover {
            background-color: var(--blue);
            border-radius: 0px;
        }
        
        .dropdown-icon {
            font-size: 10px;
        }
        
        /* Dropdown Menu */
        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background-color: white;
            min-width: 220px;
            box-shadow: 0 8px 16px rgba(247, 240, 240, 0.2);
            border: 1px solid #e5e5e5;
            border-radius: 0px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .main-nav li:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .dropdown-menu a {
            color: #333333;
            padding: 12px 15px;
            text-decoration: none;
            display: block;
            font-size: 14px;
            border-radius: 0;
            border-bottom: 1px solid #e5e5e5;
            transition: background-color 0.3s ease;
        }
        
        .dropdown-menu a:hover {
            background-color: var(--blue);
            color: var(--white);
        }
        
        .dropdown-menu a:first-child {
            border-radius: 3px 3px 0 0;
        }
        
        .dropdown-menu a:last-child {
            border-radius: 0 0 3px 3px;
            border-bottom: none;
        }
        
        /* Mobile Home Button */
        .mobile-home-btn {
            display: none;
            background-color: rgb(41, 112, 245);
            color: var(--white);
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 0px;
            font-weight: 500;
            font-size: 15px;
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background-color: rgb(41, 112, 245);
            color: var(--white);
            border: none;
            cursor: pointer;
            padding: 12px 15px;
            font-size: 16px;
            border-radius: 0px;
        }
        
        /* Mobile Menu */
        .mobile-menu {
            display: none;
            position: fixed;
            top: 166px;
            left: 0;
            right: 0;
            background-color: white;
            z-index: 998;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .mobile-menu.active {
            display: block;
        }
        
        .mobile-menu ul {
            list-style: none;
        }
        
                 .mobile-menu li {
             border-bottom: 1px solid #e5e5e5;
         }
        
                 .mobile-menu a {
             color: #333333;
             text-decoration: none;
             padding: 15px 20px;
             display: block;
             font-size: 16px;
             transition: background-color 0.3s ease;
             background-color: var(--dark-blue-grey);
             color: var(--white);
         }
        
        .mobile-menu a:hover {
            background-color: var(--blue);
            color: white;
        }
        
        .mobile-menu a.active {
            background-color: rgb(41, 112, 245);
            color: white;
        }
        
        .mobile-menu .mobile-dropdown-toggle.active {
            background-color: rgb(41, 112, 245);
            color: white;
        }
        
        .mobile-menu .dropdown-icon {
            font-size: 10px;
        }
        
        .mobile-menu .dropdown-menu {
            position: static;
            opacity: 1;
            visibility: visible;
            transform: none;
            box-shadow: none;
            background-color: white;
            display: none;
            border-radius: 0;
        }
        
        .mobile-menu .dropdown-menu.active {
            display: block;
        }
        
                 .mobile-menu .dropdown-menu a {
             padding: 12px 20px 12px 40px;
             font-size: 14px;
             color: #333333;
             border-bottom: 1px solid #e5e5e5;
             background-color: white;
         }
        
        .mobile-menu .dropdown-menu a:hover {
            background-color: var(--blue);
            color: white;
        }
        
        /* Responsive Design */
        @media (max-width: 1000px) {
            body {
                padding-top: 166px; /* This should remain the same as it's for mobile */
            }
            
            .utility-bar {
                padding: 8px 30px;
                font-size: 11px;
            }
            
            .utility-links {
                gap: 15px;
            }
            
            .social-icons {
                gap: 1px;
            }
            
            .social-icons a {
                width: 30px;
                height: 30px;
                padding: 6px;
            }
            
            .main-header {
                padding: 0 30px;
                height: 70px;
            }
            
            .logo-container img {
                height: 50px;
                filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.3));
            }
            
            .login-form {
                gap: 2px;
            }
            
            .login-form input {
                width: 100px;
                height: 28px;
                font-size: 12px;
            }
            
            .login-button {
                width: 28px;
                height: 28px;
                font-size: 10px;
            }
            
            .office-login-link {
                font-size: 10px;
            }
            
            .nav-bar {
                padding: 0 30px;
                top: 106px; /* This should remain the same as it's for mobile */
                height: 60px;
                justify-content: space-between;
            }
            
            .main-nav {
                display: none;
            }
            
            .mobile-home-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                height: 40px;
            }
            
            .mobile-menu-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
            }
        }
        
        @media (max-width: 400px) {
            .main-header {
                flex-direction: column;
                justify-content: center;
                gap: 10px;
                height: auto;
                padding: 15px 10px;
                min-height: 120px;
            }
            
            .logo-container {
                order: 1;
            }
            
            .logo-container img {
                height: 45px;
                filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
            }
            
            .login-section {
                order: 2;
                align-items: center;
                width: 100%;
                gap: 3px;
            }
            
            .login-form {
                justify-content: center;
                gap: 2px;
                flex-wrap: wrap;
                width: 100%;
                max-width: 280px;
            }
            
            .login-form input {
                width: 75px;
                height: 25px;
                font-size: 10px;
            }
            
            .login-button {
                width: 25px;
                height: 25px;
                font-size: 8px;
            }
            
            .office-login-link {
                text-align: center;
                margin: 0;
                font-size: 8px;
                word-wrap: break-word;
                max-width: 100%;
                line-height: 1.1;
                padding: 0 5px;
            }
            
            body {
                padding-top: 180px;
            }
            
            .nav-bar {
                top: 120px;
            }
        }
        
        @media (max-width: 480px) {
            .utility-links {
                gap: 8px;
            }
            
            .utility-links a {
                font-size: 9px;
            }
            
            .social-icons {
                gap: 0px;
            }
            
            .social-icons a {
                width: 26px;
                height: 26px;
                font-size: 11px;
                padding: 4px;
            }
        }
        
        @media (max-width: 320px) {
            .main-header {
                padding: 10px 5px;
                gap: 8px;
            }
            
            .logo-container img {
                height: 35px;
                filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.3));
            }
            
            .login-form {
                gap: 1px;
                max-width: 250px;
            }
            
            .login-form input {
                width: 65px;
                height: 22px;
                font-size: 9px;
            }
            
            .login-button {
                width: 22px;
                height: 22px;
                font-size: 7px;
            }
            
            .office-login-link {
                font-size: 7px;
                line-height: 1.1;
                padding: 0 2px;
            }
            
            body {
                padding-top: 160px;
            }
            
            .nav-bar {
                top: 100px;
            }
        }
    </style>
</head>
<body>
    <!-- Top Utility Bar -->
    <div class="utility-bar">
        <div class="utility-links">
            <a href="https://www.dwu.ac.pg/en/" target="_blank">
                <i class="fas fa-link"></i>
                https://www.dwu.ac.pg/en/
            </a>
            <a href="mailto:info@dwu.ac.pg">
                <i class="fas fa-envelope"></i>
                info@dwu.ac.pg
            </a>
        </div>
        
        <div class="social-icons">
            <a href="#" aria-label="Facebook" class="facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" aria-label="YouTube" class="youtube"><i class="fab fa-youtube"></i></a>
            <a href="#" aria-label="LinkedIn" class="linkedin"><i class="fab fa-linkedin-in"></i></a>
        </div>
    </div>
    
    <!-- Main Header with Logo and Login -->
    <header class="main-header">
        <div class="logo-container">
            <img src="logo.png" alt="DWU Logo">
        </div>
        
        <div class="login-section">
            <div class="login-form">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" placeholder="Username">
                </div>
                <div class="input-group">
                    <i class="fas fa-key"></i>
                    <input type="password" placeholder="Password">
                </div>
                <button type="submit" class="login-button" title="Login">
                    <i class="fas fa-greater-than"></i>
                </button>
            </div>
            <a href="#" class="office-login-link">Office 365 login (Staff ONLY)</a>
        </div>
    </header>
    
    <!-- Navigation Bar -->
    <nav class="nav-bar">
        <ul class="main-nav">
            <li><a href="index.php" class="active">Home</a></li>
            <li>
                <a href="#">Staff Help <i class="fas fa-chevron-down dropdown-icon"></i></a>
                <div class="dropdown-menu">
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=533">Staff Support Hub</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18410">Teachers Moodle Guide</a>
                    <a href="https://sis.dwu.ac.pg/">Virtual University Portal</a>
                    <a href="https://login.microsoftonline.com/?whr=dwu.ac.pg">Staff Email</a>
                </div>
            </li>
            <li>
                <a href="#">Student Help <i class="fas fa-chevron-down dropdown-icon"></i></a>
                <div class="dropdown-menu">
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=534">Learner Support</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18411">Academic Policies</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18412">Online Exam Guide</a>
                    <a href="https://login.microsoftonline.com/?whr=dwu.ac.pg">Email</a>
                    <a href="https://sis.dwu.ac.pg/">VUP</a>
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=535">Online Learner Readiness</a>
                </div>
            </li>
            <li><a href="signin.php">Services</a></li>
        </ul>
        <a href="index.php" class="mobile-home-btn">Home</a>
        <button class="mobile-menu-btn" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>
    </nav>
    
    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <ul>
            <li>
                <a class="mobile-dropdown-toggle">Staff Help <i class="fas fa-chevron-down"></i></a>
                <div class="dropdown-menu">
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=533">Staff Support Hub</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18410">Teachers Moodle Guide</a>
                    <a href="https://sis.dwu.ac.pg/">Virtual University Portal</a>
                    <a href="https://login.microsoftonline.com/?whr=dwu.ac.pg">Staff email</a>
                </div>
            </li>
            <li>
                <a class="mobile-dropdown-toggle">Student Help <i class="fas fa-chevron-down"></i></a>
                <div class="dropdown-menu">
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=534">Learner Support</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18411">Academic Policies</a>
                    <a href="https://learninghub.dwu.ac.pg/mod/book/view.php?id=18412">Online Exam Guide</a>
                    <a href="https://login.microsoftonline.com/?whr=dwu.ac.pg">Email</a>
                    <a href="https://sis.dwu.ac.pg/">VUP</a>
                    <a href="https://learninghub.dwu.ac.pg/course/view.php?id=535">Online Learner Readiness</a>
                </div>
            </li>
            <li><a href="signin.php">Services</a></li>
        </ul>
    </div>

    <script>
        // Mobile menu functionality
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileDropdownToggles = document.querySelectorAll('.mobile-dropdown-toggle');

        // Toggle mobile menu
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
            
            // If closing the menu, collapse all submenus
            if (!mobileMenu.classList.contains('active')) {
                const activeDropdowns = mobileMenu.querySelectorAll('.dropdown-menu.active');
                activeDropdowns.forEach(dropdown => {
                    dropdown.classList.remove('active');
                });
                
                // Reset all chevron rotations
                const chevrons = mobileMenu.querySelectorAll('.mobile-dropdown-toggle .fas');
                chevrons.forEach(chevron => {
                    chevron.style.transform = 'rotate(0deg)';
                });
                
                                 // Remove active class from all toggle buttons
                 const toggleButtons = mobileMenu.querySelectorAll('.mobile-dropdown-toggle');
                 toggleButtons.forEach(button => {
                     button.classList.remove('active');
                 });
            }
        });

                 // Toggle dropdown menus in mobile view
         mobileDropdownToggles.forEach(toggle => {
             toggle.addEventListener('click', function(e) {
                 e.preventDefault();
                 const dropdownMenu = this.nextElementSibling;
                 const isCurrentlyActive = this.classList.contains('active');
                 
                 // Remove active class from all other toggle buttons (but keep dropdowns open)
                 mobileDropdownToggles.forEach(otherToggle => {
                     if (otherToggle !== this) {
                         otherToggle.classList.remove('active');
                     }
                 });
                 
                 // Toggle current dropdown menu
                 dropdownMenu.classList.toggle('active');
                 
                 // Set active class based on whether dropdown is now open
                 if (dropdownMenu.classList.contains('active')) {
                     this.classList.add('active');
                 } else {
                     this.classList.remove('active');
                 }
                 
                 // Rotate chevron icon
                 const chevron = this.querySelector('.fas');
                 chevron.style.transform = dropdownMenu.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
             });
         });

         // Ensure submenu links work correctly in mobile
         const mobileSubmenuLinks = mobileMenu.querySelectorAll('.dropdown-menu a');
         mobileSubmenuLinks.forEach(link => {
             link.addEventListener('click', function(e) {
                 // Allow the link to work normally - don't prevent default
                 // This ensures the href is followed
                 console.log('Mobile submenu link clicked:', this.href);
             });
         });

                 // Close mobile menu when clicking outside
         document.addEventListener('click', function(e) {
             if (!mobileMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                 mobileMenu.classList.remove('active');
                 
                 // Collapse all submenus when menu is closed
                 const activeDropdowns = mobileMenu.querySelectorAll('.dropdown-menu.active');
                 activeDropdowns.forEach(dropdown => {
                     dropdown.classList.remove('active');
                 });
                 
                 // Reset all chevron rotations
                 const chevrons = mobileMenu.querySelectorAll('.mobile-dropdown-toggle .fas');
                 chevrons.forEach(chevron => {
                     chevron.style.transform = 'rotate(0deg)';
                 });
                 
                 // Remove active class from all toggle buttons
                 const toggleButtons = mobileMenu.querySelectorAll('.mobile-dropdown-toggle');
                 toggleButtons.forEach(button => {
                     button.classList.remove('active');
                 });
             }
         });
    </script>
