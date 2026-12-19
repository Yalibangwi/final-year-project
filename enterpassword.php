<?php
session_start();
require 'db.php';

if (!isset($_SESSION['login_email'])) {
    header("Location: signin.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $email = $_SESSION['login_email'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Password is correct
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['role'] = $user['role']; // Also set the role variable used by dashboards
        $_SESSION['full_name'] = $user['full_name']; // Set full name for dashboards
        $_SESSION['profile_image'] = $user['profile_image']; // Set profile image for user
        $_SESSION['logged_in'] = true;
        
        // Redirect based on user role
        switch ($user['role']) {
            case 'admin':
                header("Location: admin_dashboard.php");
                break;
            case 'staff':
                header("Location: staff_dashboard.php");
                break;
            case 'student':
                header("Location: student_dashboard.php");
                break;
            case 'superadmin':
                header("Location: super_admin_dashboard.php");
                break;
            case 'printingadmin':
                header("Location: printing_admin_dashboard.php");
                break;
            case 'cateringadmin':
                header("Location: catering_admin_dashboard.php");
                break;
            case 'venueadmin':
                header("Location: venue_admin_dashboard.php");
                break;
            default:
                header("Location: home.php");
        }
        exit();
    } else {
        $error = "Invalid password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DWU Password - Divine Word University</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('./images/DWU-OTS.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

                 .login-container {
             background: white;
             border-radius: 0;
             box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
             padding: 40px;
             padding-bottom: 80px;
             width: 100%;
             max-width: 420px;
             position: relative;
         }

                 .logo {
             max-width: 200px;
             height: auto;
             margin-bottom: 20px;
         }

                 .back-section {
             display: flex;
             align-items: center;
             margin-bottom: 25px;
         }

                                       .back-arrow {
               display: flex;
               align-items: center;
               justify-content: center;
               width: 24px;
               height: 24px;
               border-radius: 50%;
               color: #666;
               text-decoration: none;
               margin-right: 4px;
               transition: background-color 0.3s ease;
           }

         .back-arrow:hover {
             background-color: #e0e0e0;
         }

         .back-arrow i {
             font-size: 12px;
         }

         .user-email {
             color: #666;
             font-size: 14px;
         }

        .password-title {
            font-size: 18px;
            font-weight: 500;
            color: #333;
            margin-bottom: 20px;
        }

        .password-input-container {
            position: relative;
            margin-bottom: 20px;
        }

        .password-input {
            width: 100%;
            padding: 12px 0;
            border: none;
            border-bottom: 2px solid #e0e0e0;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s ease;
            background: transparent;
        }

        .password-input:focus,
        .password-input:hover {
            border-bottom-color: #007bff;
        }

        .password-input::placeholder {
            color: #999;
        }

                                   .forgot-password {
              color: #007bff;
              text-decoration: none;
              font-size: 14px;
              display: block;
              margin-bottom: 30px;
              transition: color 0.3s ease;
          }

        .forgot-password:hover {
            color: #0056b3;
            text-decoration: underline;
        }

                                   .signin-button {
              background: #007bff;
              color: white;
              border: none;
              padding: 10px 20px;
              border-radius: 0;
              font-size: 16px;
              font-weight: 500;
              cursor: pointer;
              transition: background-color 0.3s ease;
              font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
              width: 90px;
              display: block;
              margin-left: auto;
              margin-bottom: 20px;
          }

        .signin-button:hover {
            background: #0056b3;
        }
   .footer {
                text-align: center;
                font-size: 12px;
                color: #666;
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                line-height: 1.4;
                background-color: #f8f9fa;
                padding: 15px;
                border-radius: 0;
            }

        .footer a {
            color: #007bff;
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-bottom: 15px;
            text-align: center;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 25px;
                padding-bottom: 100px;
                margin: 10px;
            }

            .logo {
                max-width: 150px;
            }

            .password-title {
                font-size: 16px;
            }

            .password-input {
                font-size: 14px;
            }

            .signin-button {
                font-size: 14px;
                padding: 10px 20px;
                width: 90px;
                margin-bottom: 25px;
            }
        }

        @media (max-width: 360px) {
            .login-container {
                padding: 25px 20px;
            }

            .logo {
                max-width: 120px;
            }
        }

        /* Animation for better UX */
        .login-container {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Focus styles for accessibility */
        .password-input:focus {
            border-bottom-color: #007bff;
        }

        .signin-button:focus {
            outline: 2px solid #007bff;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
         <div class="login-container">
         <img src="./images/logo-dwu.png" alt="Divine Word University Papua New Guinea" class="logo">

                 <div class="back-section">
             <a href="signin.php" class="back-arrow">
                 <i class="fas fa-arrow-left"></i>
             </a>
             <span class="user-email"><?= htmlspecialchars($_SESSION['login_email']) ?></span>
         </div>
        
        <h2 class="password-title">Enter password</h2>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

                                   <form method="POST">
              <div class="password-input-container">
                  <input type="password" 
                         class="password-input" 
                         name="password" 
                         placeholder="Password" 
                         required 
                         autocomplete="current-password">
              </div>
              
              <a href="#" class="forgot-password">Forgot my password</a>
              
              <button type="submit" class="signin-button">Sign in</button>
          </form>
          <div class="footer">
              Powered by DWU ICT Services Division<br>
              <a href="https://www.dwu.ac.pg" target="_blank">www.dwu.ac.pg</a>
          </div>
      </div>
    </div>
</body>
</html>

