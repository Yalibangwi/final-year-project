<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    // Validate DWU email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || 
        (!preg_match('/@dwu\.ac\.pg$/', $email) && !preg_match('/@student\.dwu\.ac\.pg$/', $email))) {
        $error = "Please enter a valid DWU email address (@dwu.ac.pg for staff/admins or @student.dwu.ac.pg for students)";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['login_email'] = $email;
            header("Location: enterpassword.php");
            exit();
        } else {
            $error = "Email not found or account is inactive";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DWU Sign In</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="auth.js" defer></script>
  <style>
                   body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: url('./images/DWU-OTS.png') no-repeat center center fixed;
        background-size: cover;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 20px;
      }
    
    
    
                   .signin-box {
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
    
         .form-title {
       font-size: 18px;
       font-weight: 500;
       color: #333;
       margin-bottom: 20px;
     }
    
         .form-control {
       width: 100%;
       padding: 12px 0;
       border: none;
       border-bottom: 2px solid #e0e0e0;
       font-size: 16px;
       outline: none;
       transition: border-color 0.3s ease;
       background: transparent;
     }
    
         .form-control:focus,
         .form-control:hover {
       border-bottom-color: #007bff;
     }
    
         .form-control::placeholder {
       color: #999;
     }
    
                                                                               .links-section {
          margin-bottom: 30px;
        }
      
      .links-section span {
        display: block;
        margin-bottom: 8px;
        font-size: 14px;
        color: #666;
      }
    
                   .links-section a {
        color: #007bff;
        text-decoration: none;
        font-size: 14px;
        transition: color 0.3s ease;
      }
    
         .links-section a:hover {
       color: #0056b3;
       text-decoration: underline;
     }
    
.btn-next {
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
    
         .btn-next:hover {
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
    
    .sign-options {
      width: 100%;
      max-width: 420px;
      background: white;
      padding: 12px;
      border-radius: 0;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
      text-align: center;
      margin-top: 8px;
    }
    
    .btn-sign-options {
      background: transparent;
      border: none;
      color: #5f6368;
      font-size: 14px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      padding: 8px;
    }
    
    .btn-sign-options:hover {
      background-color: #f8f9fa;
      border-radius: 4px;
    }
    
         .error-message {
       color: #dc3545;
       font-size: 14px;
       margin-bottom: 15px;
       text-align: center;
     }
    
         @media (max-width: 480px) {
       .signin-box, .sign-options {
         width: 90%;
         max-width: 400px;
       }
       
       .signin-box {
         padding: 30px 20px;
         padding-bottom: 100px;
       }
       
       .btn-next {
         width: 90px;
         margin-bottom: 25px;
       }
     }
     
     /* Animation for better UX */
     .signin-box {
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
     .form-control:focus {
       border-bottom-color: #007bff;
     }
     
     .btn-next:focus {
       outline: 2px solid #007bff;
       outline-offset: 2px;
     }
  </style>
</head>
<body>

   <?php if (isset($error)): ?>
     <div class="error-message"><?= htmlspecialchars($error) ?></div>
   <?php endif; ?>

   <div class="signin-box">
    <img src="./images/logo-dwu.png" alt="DWU Logo" class="logo">
    <h4 class="form-title">Sign in</h4>
    <form method="POST" id="login-form">
      <input type="email" class="form-control" name="email" placeholder="Enter your DWU email address" required>
             <div class="links-section">
         <span>No account? <a href="#">Contact IT Support</a></span>
         <a href="#">Can't access your account?</a>
       </div>
      <button type="submit" class="btn-next">Next</button>
    </form>
    <div class="footer">
      Powered by DWU ICT Services Division<br>
      <a href="https://www.dwu.ac.pg">www.dwu.ac.pg</a>
    </div>
  </div>
  </div>

     <div class="sign-options">
     <button class="btn-sign-options">
       🔑 Sign-in options
     </button>
   </div>

</body>
</html>