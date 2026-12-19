<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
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
    $new_full_name = sanitizeInput($_POST['full_name']);
    $new_email = sanitizeInput($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $profile_image = $_FILES['profile_image'];
    
    $errors = [];
    
    // Validate full name
    if (empty($new_full_name)) {
        $errors[] = "Full name is required";
    }
    
    // Validate email
    if (empty($new_email)) {
        $errors[] = "Email is required";
    } elseif (!validateEmail($new_email)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email is already taken by another user
    if ($new_email !== $user_email) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$new_email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Email is already taken";
        }
    }
    
    // Handle password change
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password";
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $user['password'])) {
                $errors[] = "Current password is incorrect";
            }
        }
        
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        }
    }
    
    // Handle profile image upload
    $new_profile_image = null;
    if ($profile_image['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadFile($profile_image, 'uploads/profile_images', ['jpg', 'jpeg', 'png', 'gif']);
        if (!$upload_result['success']) {
            $errors[] = $upload_result['message'];
        } else {
            $new_profile_image = $upload_result['filename'];
        }
    }
    
    // Update user information
    if (empty($errors)) {
        $sql = "UPDATE users SET full_name = ?, email = ?";
        $params = [$new_full_name, $new_email];
        
        if (!empty($new_password)) {
            $sql .= ", password = ?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        if ($new_profile_image) {
            $sql .= ", profile_image = ?";
            $params[] = $new_profile_image;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $user_id;
        
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($params)) {
            // Update session data
            $_SESSION['full_name'] = $new_full_name;
            $_SESSION['user_email'] = $new_email;
            if ($new_profile_image) {
                $_SESSION['profile_image'] = $new_profile_image;
            }
            
            $message = "Profile updated successfully!";
            $message_type = 'success';
            
            // Update variables for display
            $full_name = $new_full_name;
            $user_email = $new_email;
        } else {
            $message = "Error updating profile. Please try again.";
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - E-ISMS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .profile-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background: #0056b3;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #545b62;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .profile-image {
            text-align: center;
            margin-bottom: 20px;
        }
        .profile-image img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }
        .password-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .password-section h3 {
            margin-top: 0;
            color: #333;
        }
    </style>
</head>
<body style="background-color: <?= hasRole('staff') ? 'rgb(235, 241, 247)' : '#f8f9fa' ?>;">
    <!-- Top Bar -->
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

    <!-- Header -->
    <header class="main-header">
        <div class="container">
            <div class="header-left">
                <a href="#" class="logo-link">
                    <div class="logo">
                        <img src="./images/logo-dwu.png" alt="DWU Logo">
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
                    <img src="./uploads/profile_images/<?= htmlspecialchars($_SESSION['profile_image'] ?? 'default-avatar.png') ?>" 
                         alt="<?= htmlspecialchars($full_name) ?>">
                </div>
                <span class="user-name"><?= htmlspecialchars($full_name) ?></span>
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
    </header>

    <!-- Navigation -->
    <nav class="main-nav">
        <div class="container">
                            <div class="nav-container">
                    <ul class="nav-menu" id="navMenu">
                    <li class="nav-item">
                        <a href="<?= $user_role ?>_dashboard.php" class="nav-link">Dashboard</a>
                    </li>
                    <?php if (hasRole('student') || hasRole('staff')): ?>
                    <li class="nav-item">
                        <a href="book_venue.php" class="nav-link">Book Venue</a>
                    </li>
                    <li class="nav-item">
                        <a href="print_document.php" class="nav-link">Print Document</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasRole('staff')): ?>
                    <li class="nav-item">
                        <a href="request_catering.php" class="nav-link">Request Catering</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a href="my_bookings.php" class="nav-link">My Bookings</a>
                    </li>
                    <li class="nav-item active">
                        <a href="profile.php" class="nav-link">Profile</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="dashboard-content">
        <div class="container">
            <div class="profile-container">
                <?php if ($message): ?>
                    <div class="message <?= $message_type ?>">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <div class="profile-form">
                    <div class="form-header">
                        <div class="form-icon"><i class="fas fa-user"></i></div>
                        <h2 class="form-title">My Profile</h2>
                    </div>
                    <p class="form-subtitle">Update your profile information and settings.</p>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="profile-image">
                            <img src="./uploads/profile_images/<?= htmlspecialchars($user['profile_image'] ?? 'default-avatar.png') ?>" alt="Profile Image" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiM2NjY2NjYiLz4KPHN2ZyB4PSIxMCIgeT0iMTIiIHdpZHRoPSIyMCIgaGVpZ2h0PSIxNiIgZmlsbD0ibm9uZSI+CiAgPHBhdGggZD0iTTEwIDEyQzEwIDEwLjg5NTQgMTAuODk1NCAxMCAxMiAxMEgyOEMyOS4xMDQ2IDEwIDMwIDEwLjg5NTQgMzAgMTJWMzJDMzAgMzMuMTA0NiAyOS4xMDQ2IDM0IDI4IDM0SDEyQzEwLjg5NTQgMzQgMTAgMzMuMTA0NiAxMCAzMlYxMloiIGZpbGw9IndoaXRlIi8+Cjwvc3ZnPgo8L3N2Zz4K'">
                        </div>

                        <div class="form-group">
                            <label for="profile_image">Profile Image</label>
                            <input type="file" id="profile_image" name="profile_image" accept="image/*">
                            <small>Upload a new profile image (JPG, PNG, GIF - Max 5MB)</small>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" required 
                                       value="<?= htmlspecialchars($full_name) ?>">
                            </div>
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" required 
                                       value="<?= htmlspecialchars($user_email) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <input type="text" id="role" value="<?= getRoleDisplayName($user_role) ?>" readonly>
                            <small>Role cannot be changed</small>
                        </div>

                        <div class="password-section">
                            <h3>Change Password</h3>
                            <p>Leave blank if you don't want to change your password.</p>
                            
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password" minlength="6">
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" minlength="6">
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="<?= getDashboardUrl($user_role) ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
