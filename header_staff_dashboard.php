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
            padding-top: 202px;
            color: var(--white);
            background-color: rgb(235, 241, 247);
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
        }
        
        .login-section {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }
        
        .user-profile-section {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }
        
        /* Notification and Message Toggles */
        .notification-toggle, .message-toggle {
            position: relative;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: background-color 0.3s ease;
            color: var(--white);
            font-size: 16px;
        }
        
        .notification-toggle:hover, .message-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .notification-badge, .message-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            background-color: #e74c3c;
            color: var(--white);
            border-radius: 50%;
            min-width: 18px;
            height: 18px;
            font-size: 10px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--white);
        }
        
        .notification-panel, .message-panel {
            position: absolute;
            top: 100%;
            right: 0;
            background-color: var(--white);
            min-width: 320px;
            max-width: 400px;
            max-height: 400px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e5e5;
            border-radius: 4px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .notification-toggle.active .notification-panel,
        .message-toggle.active .message-panel {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .notification-panel::before, .message-panel::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid var(--white);
        }
        
        .panel-header {
            padding: 12px 15px;
            border-bottom: 1px solid #e5e5e5;
            background-color: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .panel-header h3 {
            color: var(--blue);
            font-size: 14px;
            font-weight: 600;
            margin: 0;
        }
        
        .panel-header .clear-all {
            color: var(--blue);
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }
        
        .panel-header .clear-all:hover {
            text-decoration: underline;
        }
        
        .panel-content {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .notification-item, .message-item {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .notification-item:hover, .message-item:hover {
            background-color: #f8f9fa;
        }
        
        .notification-item.unread, .message-item.unread {
            background-color: #e3f2fd;
            border-left: 3px solid var(--blue);
        }
        
        .notification-item.unread:hover, .message-item.unread:hover {
            background-color: #bbdefb;
        }
        
        .notification-content, .message-content {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .notification-icon, .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: var(--white);
            flex-shrink: 0;
        }
        
        .notification-icon {
            background-color: var(--blue);
        }
        
        .message-avatar {
            background-color: var(--orange);
            background-size: cover;
            background-position: center;
        }
        
        .notification-text, .message-text {
            flex: 1;
            min-width: 0;
        }
        
        .notification-title, .message-sender {
            font-weight: 600;
            font-size: 13px;
            color: #333;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .notification-message, .message-preview {
            font-size: 12px;
            color: #666;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .notification-time, .message-time {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
        }
        
        .empty-state {
            padding: 30px 15px;
            text-align: center;
            color: #999;
        }
        
        .empty-state i {
            font-size: 24px;
            margin-bottom: 8px;
            opacity: 0.5;
        }
        
        .empty-state p {
            font-size: 13px;
            margin: 0;
        }
        
        /* Chat Drawer Styles */
        .chat-drawer {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: #f8f9fa;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
            transition: right 0.3s ease;
            z-index: 10000;
            display: flex;
            flex-direction: column;
        }
        
        .chat-drawer.active {
            right: 0;
        }
        
        .chat-header {
            background: #e9ecef;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chat-back-btn {
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            color: #6c757d;
            padding: 5px;
        }
        
        .chat-user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }
        
        .chat-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
        }
        
        .chat-user-details {
            flex: 1;
        }
        
        .chat-user-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
            margin: 0;
        }
        
        .chat-user-status {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: #6c757d;
        }
        
        .online-indicator {
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            display: inline-block;
        }
        
        .chat-actions {
            display: flex;
            gap: 10px;
        }
        
        .chat-action-btn {
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            color: #6c757d;
            padding: 5px;
        }
        
        .chat-close-btn {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: #6c757d;
            padding: 5px;
        }
        
        .chat-date-separator {
            text-align: center;
            padding: 10px;
            color: #6c757d;
            font-weight: 600;
            font-size: 12px;
            background: #f8f9fa;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .chat-message {
            max-width: 80%;
            padding: 10px 15px;
            border-radius: 15px;
            position: relative;
            word-wrap: break-word;
        }
        
        .chat-message.incoming {
            align-self: flex-start;
            background: #fff;
            border: 1px solid #e9ecef;
        }
        
        .chat-message.outgoing {
            align-self: flex-end;
            background: #007bff;
            color: #fff;
        }
        
        .chat-message-sender {
            font-size: 11px;
            color: #6c757d;
            margin-bottom: 2px;
            font-weight: 600;
        }
        
        .chat-message-content {
            font-size: 13px;
            line-height: 1.4;
        }
        
        .chat-message-time {
            font-size: 10px;
            color: #6c757d;
            margin-top: 5px;
            text-align: right;
        }
        
        .chat-message.outgoing .chat-message-time {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .chat-input-area {
            padding: 15px;
            border-top: 1px solid #dee2e6;
            background: #fff;
        }
        
        .chat-input-container {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        
        .chat-input {
            flex: 1;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 10px 15px;
            font-size: 13px;
            resize: none;
            max-height: 100px;
            min-height: 40px;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .chat-emoji-btn {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: #6c757d;
            padding: 5px;
        }
        
        .chat-send-btn {
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        
        .chat-send-btn:hover {
            background: #0056b3;
        }
        
        .chat-send-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        /* Responsive chat drawer */
        @media (max-width: 768px) {
            .chat-drawer {
                width: 100%;
                right: -100%;
            }
        }
        
        .user-profile-dropdown {
            position: relative;
            cursor: pointer;
        }
        
        .user-profile-header {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--white);
            font-size: 14px;
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }
        
        .user-name {
            color: var(--blue);
            font-weight: 600;
        }
        
        .user-profile-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background-color: var(--white);
            min-width: 220px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e5e5;
            border-radius: 4px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            margin-top: 3px;
        }
        
        .user-profile-dropdown.active .user-profile-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .user-profile-menu-header {
            padding: 8px 15px;
            border-bottom: 1px solid #e5e5e5;
            background-color: #f8f9fa;
        }
        
        .user-profile-menu-header .user-name {
            color: var(--blue);
            font-weight: 600;
            font-size: 14px;
        }
        
        .user-profile-menu a {
            color: #333333;
            padding: 8px 15px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.3s ease;
        }
        
        .user-profile-menu a:hover {
            background-color: var(--blue);
            color: var(--white);
        }
        
        .user-profile-menu a:last-child {
            border-bottom: none;
        }
        
        .user-profile-menu i {
            width: 16px;
            text-align: center;
            font-size: 14px;
        }
        
        .user-photo {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border: 2px solid var(--white);
        }
        
        /* Navigation Bar */
        .nav-bar {
            background-color: var(--dark-blue-grey);
            padding: 0 60px;
            position: fixed;
            top: 156px;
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
        
        /* Submenu styling */
        .dropdown {
            position: relative;
        }
        
        .dropdown .dropdown-menu {
            position: absolute;
            top: 0;
            left: 100%;
            margin-left: 0;
            opacity: 0;
            visibility: hidden;
            transform: translateX(-10px);
            transition: all 0.3s ease;
            z-index: 1001;
        }
        
        /* Only show submenu when hovering over the specific dropdown item */
        .dropdown:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }
        
        /* Ensure parent dropdown stays open when hovering submenu */
        .dropdown:hover {
            background-color: #3498db;
        }
        
        .dropdown:hover > a {
            background-color: #3498db;
            color: white;
        }
        
        /* Hide all submenus by default */
        .dropdown-menu .dropdown .dropdown-menu {
            opacity: 0 !important;
            visibility: hidden !important;
            transform: translateX(-10px) !important;
        }
        
        /* Only show submenu when hovering over the specific dropdown parent */
        .dropdown-menu .dropdown:hover .dropdown-menu {
            opacity: 1 !important;
            visibility: visible !important;
            transform: translateX(0) !important;
        }
        
        .dropdown-icon {
            font-size: 10px;
            transition: transform 0.3s ease;
        }
        
        .dropdown a .dropdown-icon {
            margin-left: 8px;
        }
        
        /* Ensure proper spacing and alignment for dropdown items */
        .dropdown-menu a {
            white-space: nowrap;
            min-width: 200px;
        }
        
        /* Style for submenu items to match the screenshot */
        .dropdown .dropdown-menu a {
            padding: 12px 15px;
            font-size: 14px;
            color: #333333;
            border-bottom: 1px solid #e5e5e5;
        }
        
        .dropdown .dropdown-menu a:hover {
            background-color: #3498db;
            color: white;
        }
        
        .dropdown .dropdown-menu a:last-child {
            border-bottom: none;
        }
        
        /* Additional styling for better dropdown appearance */
        .dropdown-menu {
            min-width: 220px;
            max-width: 280px;
        }
        
        .dropdown .dropdown-menu {
            min-width: 200px;
            max-width: 250px;
        }
        
        /* Ensure submenu positioning is correct */
        .dropdown .dropdown-menu {
            left: 100%;
            top: 0;
            margin-left: 0;
        }
        
        /* Mobile submenu styling */
        .mobile-submenu {
            border-bottom: 1px solid #e5e5e5;
        }
        
        .mobile-submenu .mobile-dropdown-toggle {
            background-color: #f8f9fa;
            color: #333333;
            padding: 12px 20px 12px 40px;
            font-size: 14px;
            border-bottom: 1px solid #e5e5e5;
        }
        
        .mobile-submenu .dropdown-menu {
            background-color: #f1f3f4;
            margin-left: 0;
        }
        
        .mobile-submenu .dropdown-menu a {
            padding: 10px 20px 10px 60px;
            background-color: #f1f3f4;
            color: #333333;
            font-size: 13px;
        }
        
        .mobile-submenu .dropdown-menu a:hover {
            background-color: #e9ecef;
            color: #333333;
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
        
        /* Mobile Home Button - Hidden by default */
        .mobile-home-btn {
            display: none;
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
                padding-top: 166px;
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
            }
            
            .user-profile-section {
                gap: 8px;
            }
            
            .notification-toggle, .message-toggle {
                font-size: 14px;
                padding: 6px;
            }
            
            .notification-badge, .message-badge {
                min-width: 16px;
                height: 16px;
                font-size: 9px;
            }
            
            .notification-panel, .message-panel {
                min-width: 280px;
                max-width: 320px;
            }
            
            .user-photo {
                width: 45px;
                height: 45px;
            }
            
            .user-profile-header {
                font-size: 12px;
                padding: 6px 10px;
            }
            
            .nav-bar {
                padding: 0 30px;
                top: 106px;
                height: 60px;
            }
            
            .main-nav {
                display: none;
            }
            
            .mobile-menu-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
            }
            
            .nav-bar {
                justify-content: space-between;
                align-items: center;
            }
            
            .mobile-home-btn {
                display: block;
                background-color: rgb(41, 112, 245);
                color: var(--white);
                text-decoration: none;
                padding: 12px 15px;
                border-radius: 0px;
                font-weight: 500;
                font-size: 15px;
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
            }
            
            .login-section {
                order: 2;
                align-items: center;
                width: 100%;
                gap: 5px;
            }
            
            .user-profile-section {
                justify-content: center;
                gap: 5px;
                flex-wrap: wrap;
                width: 100%;
                max-width: 280px;
            }
            
            .notification-toggle, .message-toggle {
                font-size: 12px;
                padding: 4px;
            }
            
            .notification-badge, .message-badge {
                min-width: 14px;
                height: 14px;
                font-size: 8px;
            }
            
            .notification-panel, .message-panel {
                min-width: 250px;
                max-width: 280px;
                right: -50px;
            }
            
            .user-photo {
                width: 40px;
                height: 40px;
            }
            
            .user-profile-header {
                font-size: 10px;
                padding: 4px 8px;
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
            }
            
            .user-profile-section {
                gap: 3px;
                max-width: 250px;
            }
            
            .user-photo {
                width: 35px;
                height: 35px;
            }
            
            .user-profile-header {
                font-size: 8px;
                padding: 3px 6px;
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
            <div class="user-profile-section">
                <!-- Message Toggle (Live Chat) -->
                <div class="message-toggle" id="messageToggle">
                    <i class="fas fa-comments"></i>
                    <span class="message-badge" id="messageBadge">0</span>
                    <div class="message-panel" id="messagePanel">
                        <div class="panel-header">
                            <h3>Messages</h3>
                            <div class="panel-actions">
                                <button class="new-message-btn" id="newMessageBtn" onclick="openUserSelector(event)">
                                    <i class="fas fa-plus"></i> New
                                </button>
                                <a href="#" class="clear-all" id="clearAllMessages">Clear all</a>
                            </div>
                        </div>
                        <div class="panel-content" id="messageContent">
                            <!-- Recent conversations will be loaded here -->
                        </div>
                    </div>
                </div>
                
                <!-- Notification Toggle -->
                <div class="notification-toggle" id="notificationToggle">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge">0</span>
                    <div class="notification-panel" id="notificationPanel">
                        <div class="panel-header">
                            <h3>Notifications</h3>
                            <a href="#" class="clear-all" id="clearAllNotifications">Clear all</a>
                        </div>
                        <div class="panel-content" id="notificationContent">
                            <!-- Notifications will be loaded dynamically from database -->
                        </div>
                    </div>
                </div>
                
                <!-- User Profile Dropdown -->
                <div class="user-profile-dropdown">
                    <div class="user-profile-header">
                        <img src="./uploads/profile_images/<?= htmlspecialchars($_SESSION['profile_image'] ?? 'default-avatar.png') ?>" alt="<?= htmlspecialchars($full_name) ?>" class="user-photo">
                        <span class="user-name"><?= htmlspecialchars($full_name) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="user-profile-menu">
                        <div class="user-profile-menu-header">
                            <span class="user-name"><?= htmlspecialchars($full_name) ?></span>
                        </div>
                        <a href="staff_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                        <a href="my_bookings.php"><i class="fas fa-calendar"></i> My Bookings</a>
                        <a href="my_printing.php"><i class="fas fa-print"></i> My Printing</a>
                        <a href="my_catering.php"><i class="fas fa-utensils"></i> My Catering</a>
                        <a href="messages.php"><i class="fas fa-comments"></i> Messages</a>
                        <a href="preferences.php"><i class="fas fa-cog"></i> Preferences</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log out</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Navigation Bar -->
    <nav class="nav-bar">
        <a href="staff_dashboard.php" class="mobile-home-btn">Dashboard</a>
        <ul class="main-nav">
            <li><a href="staff_dashboard.php" class="active">Dashboard</a></li>
            <li><a href="book_venue.php">Book Venue</a></li>
            <li><a href="print_document.php">Print Document</a></li>
            <li><a href="request_catering.php">Catering Request</a></li>
            <li><a href="my_bookings.php">My Bookings</a></li>
            <li>
                <a href="#">Other Services <i class="fas fa-chevron-down dropdown-icon"></i></a>
                <div class="dropdown-menu">
                    <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=category&layout=blog&id=37&Itemid=12">Pastoral Care</a>
                    <a href="https://learninghub.dwu.ac.pg/course/index.php?categoryid=224">Staff Programs</a>
                    
                    <!-- ICT Support Submenu -->
                    <div class="dropdown">
                        <a href="#">ICT Support <i class="fas fa-chevron-right dropdown-icon"></i></a>
                        <div class="dropdown-menu">
                            <a href="https://servicedesk.dwu.ac.pg">Service Desk</a>
                            <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=article&id=318&Itemid=120">Staff Support</a>
                            <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=article&id=352&Itemid=119">Student Support</a>
                        </div>
                    </div>
                    
                    <!-- Library Submenu -->
                    <div class="dropdown">
                        <a href="#">Library <i class="fas fa-chevron-right dropdown-icon"></i></a>
                        <div class="dropdown-menu">
                            <a href="http://library.dwu.ac.pg:8080/liberty3/libraryHome.do">DWU Library OPAC</a>
                            <a href="https://ebookcentral.proquest.com/lib/divineword/home.action">ProQuest eBooks</a>
                            <a href="https://www.jstor.org/">JSTOR Portal</a>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
        <button class="mobile-menu-btn" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>
    </nav>
    
    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <ul>
            <li><a href="book_venue.php">Book Venue</a></li>
            <li><a href="print_document.php">Print Document</a></li>
            <li><a href="request_catering.php">Catering Request</a></li>
            <li><a href="my_bookings.php">My Bookings</a></li>
            <li>
                <a href="#" class="mobile-dropdown-toggle">Other Services <i class="fas fa-chevron-down"></i></a>
                <div class="dropdown-menu">
                    <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=category&layout=blog&id=37&Itemid=12">Pastoral Care</a>
                    <a href="https://learninghub.dwu.ac.pg/course/index.php?categoryid=224">Staff Programs</a>
                    
                    <!-- ICT Support Submenu -->
                    <div class="mobile-submenu">
                        <a href="#" class="mobile-dropdown-toggle">ICT Support <i class="fas fa-chevron-down"></i></a>
                        <div class="dropdown-menu">
                            <a href="https://servicedesk.dwu.ac.pg">Service Desk</a>
                            <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=article&id=318&Itemid=120">Staff Support</a>
                            <a href="https://intranet.dwu.ac.pg/index.php?option=com_content&view=article&id=352&Itemid=119">Student Support</a>
                        </div>
                    </div>
                    
                    <!-- Library Submenu -->
                    <div class="mobile-submenu">
                        <a href="#" class="mobile-dropdown-toggle">Library <i class="fas fa-chevron-down"></i></a>
                        <div class="dropdown-menu">
                            <a href="http://library.dwu.ac.pg:8080/liberty3/libraryHome.do">DWU Library OPAC</a>
                            <a href="https://ebookcentral.proquest.com/lib/divineword/home.action">ProQuest eBooks</a>
                            <a href="https://www.jstor.org/">JSTOR Portal</a>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
    
    <!-- Chat Drawer -->
    <div class="chat-drawer" id="chatDrawer">
        <div class="chat-header">
            <button class="chat-back-btn" onclick="closeChatDrawer()">
                <i class="fas fa-arrow-left"></i>
            </button>
            <div class="chat-user-info">
                <img src="" alt="" class="chat-user-avatar" id="chatUserAvatar">
                <div class="chat-user-details">
                    <h4 class="chat-user-name" id="chatUserName"></h4>
                    <div class="chat-user-status">
                        <span class="online-indicator"></span>
                        <span>Online</span>
                    </div>
                </div>
            </div>
            <div class="chat-actions">
                <button class="chat-action-btn">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <button class="chat-close-btn" onclick="closeChatDrawer()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="chat-messages" id="chatMessages">
            <!-- Messages will be loaded here -->
        </div>
        
        <div class="chat-input-area">
            <div class="chat-input-container">
                <textarea 
                    class="chat-input" 
                    id="chatInput" 
                    placeholder="Write a message..."
                    rows="1"
                ></textarea>
                <button class="chat-emoji-btn" onclick="toggleChatEmojiPicker()">
                    <i class="far fa-smile"></i>
                </button>
                <button class="chat-send-btn" id="chatSendBtn" onclick="sendChatMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
        // User profile dropdown functionality
        const userProfileDropdown = document.querySelector('.user-profile-dropdown');
        
        // Toggle user profile dropdown on click
        userProfileDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
            this.classList.toggle('active');
        });
        
        // Close user profile dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userProfileDropdown.contains(e.target)) {
                userProfileDropdown.classList.remove('active');
            }
        });
        
        // Notification and Message Toggle Functionality
        const notificationToggle = document.getElementById('notificationToggle');
        const messageToggle = document.getElementById('messageToggle');
        const notificationPanel = document.getElementById('notificationPanel');
        const messagePanel = document.getElementById('messagePanel');
        const notificationBadge = document.getElementById('notificationBadge');
        const messageBadge = document.getElementById('messageBadge');
        
        // Toggle notification panel
        notificationToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            this.classList.toggle('active');
            
            // Close message panel if open
            if (messageToggle.classList.contains('active')) {
                messageToggle.classList.remove('active');
            }
        });
        
        // Message panel toggle is handled in header_shared.php
        
        // Close panels when clicking outside
        document.addEventListener('click', function(e) {
            if (!notificationToggle.contains(e.target)) {
                notificationToggle.classList.remove('active');
            }
            if (!messageToggle.contains(e.target)) {
                messageToggle.classList.remove('active');
            }
        });
        
        // Mark notification as read when clicked
        const notificationItems = document.querySelectorAll('.notification-item');
        notificationItems.forEach(item => {
            item.addEventListener('click', function() {
                if (this.classList.contains('unread')) {
                    this.classList.remove('unread');
                    updateNotificationBadge();
                }
            });
        });
        
        // Mark message as read when clicked
        const messageItems = document.querySelectorAll('.message-item');
        messageItems.forEach(item => {
            item.addEventListener('click', function() {
                if (this.classList.contains('unread')) {
                    this.classList.remove('unread');
                    updateMessageBadge();
                }
            });
        });
        
        // Clear all notifications
        document.getElementById('clearAllNotifications').addEventListener('click', function(e) {
            e.preventDefault();
            const unreadNotifications = document.querySelectorAll('.notification-item.unread');
            unreadNotifications.forEach(item => {
                item.classList.remove('unread');
            });
            updateNotificationBadge();
        });
        
        // Clear all messages
        document.getElementById('clearAllMessages').addEventListener('click', function(e) {
            e.preventDefault();
            const unreadMessages = document.querySelectorAll('.message-item.unread');
            unreadMessages.forEach(item => {
                item.classList.remove('unread');
            });
            updateMessageBadge();
        });
        
        // Update notification badge count
        function updateNotificationBadge() {
            const unreadCount = document.querySelectorAll('.notification-item.unread').length;
            if (unreadCount > 0) {
                notificationBadge.textContent = unreadCount;
                notificationBadge.style.display = 'flex';
            } else {
                notificationBadge.style.display = 'none';
            }
        }
        
        // Update message badge count
        function updateMessageBadge() {
            const unreadCount = document.querySelectorAll('.message-item.unread').length;
            if (unreadCount > 0) {
                messageBadge.textContent = unreadCount;
                messageBadge.style.display = 'flex';
            } else {
                messageBadge.style.display = 'none';
            }
        }
        
        // Initialize badge counts
        updateNotificationBadge();
        updateMessageBadge();
        
        // Load notifications and messages from database
        loadNotifications();
        loadMessages();
        
        // Function to load notifications from database
        function loadNotifications() {
            fetch('get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notificationContent = document.getElementById('notificationContent');
                        notificationContent.innerHTML = '';
                        
                        if (data.notifications.length === 0) {
                            notificationContent.innerHTML = `
                                <div class="empty-state">
                                    <i class="fas fa-bell"></i>
                                    <p>No new notifications</p>
                                </div>
                            `;
                        } else {
                            data.notifications.forEach(notification => {
                                const iconClass = getNotificationIcon(notification.type);
                                const notificationHtml = `
                                    <div class="notification-item ${notification.read_status}" data-notification-id="${notification.id || ''}">
                                        <div class="notification-content">
                                            <div class="notification-icon">
                                                <i class="${iconClass}"></i>
                                            </div>
                                            <div class="notification-text">
                                                <div class="notification-title">${notification.title}</div>
                                                <div class="notification-message">${notification.message}</div>
                                                <div class="notification-time" data-timestamp="${notification.created_at}">${notification.time_ago}</div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                                notificationContent.innerHTML += notificationHtml;
                            });
                        }
                        
                        // Update badge count
                        const unreadCount = data.notifications.filter(n => n.read_status === 'unread').length;
                        
                        if (unreadCount > 0) {
                            notificationBadge.textContent = unreadCount;
                            notificationBadge.style.display = 'flex';
                        } else {
                            notificationBadge.style.display = 'none';
                        }
                        
                        // Reattach event listeners
                        attachNotificationListeners();
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }
        
        // Function to load messages from database
        function loadMessages() {
            fetch('get_messages.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const messageContent = document.getElementById('messageContent');
                        messageContent.innerHTML = '';
                        
                        if (data.messages.length === 0) {
                            messageContent.innerHTML = `
                                <div class="empty-state">
                                    <i class="fas fa-comments"></i>
                                    <p>No new messages</p>
                                </div>
                            `;
                        } else {
                            data.messages.forEach(message => {
                                const messageHtml = `
                                    <div class="message-item ${message.read_status}" data-message-id="${message.id}" data-sender-id="${message.sender_id}">
                                        <div class="message-content">
                                            <div class="message-avatar" style="background-image: url('${message.sender_avatar}')">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="message-text">
                                                <div class="message-sender">${message.sender_name}</div>
                                                <div class="message-preview">${message.message}</div>
                                                <div class="message-time" data-timestamp="${message.created_at}">${message.time_ago}</div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                                messageContent.innerHTML += messageHtml;
                            });
                        }
                        
                        // Update badge count
                        const unreadCount = data.messages.filter(m => m.read_status === 'unread').length;
                        if (unreadCount > 0) {
                            messageBadge.textContent = unreadCount;
                            messageBadge.style.display = 'flex';
                        } else {
                            messageBadge.style.display = 'none';
                        }
                        
                        // Reattach event listeners
                        attachMessageListeners();
                    }
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                });
        }
        
        // Function to get notification icon based on type
        function getNotificationIcon(type) {
            switch (type) {
                case 'printing':
                    return 'fas fa-print';
                case 'catering':
                    return 'fas fa-utensils';
                case 'venue':
                    return 'fas fa-calendar';
                default:
                    return 'fas fa-bell';
            }
        }
        
        // Function to attach notification event listeners
        function attachNotificationListeners() {
            const notificationItems = document.querySelectorAll('.notification-item');
            notificationItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (this.classList.contains('unread')) {
                        this.classList.remove('unread');
                        updateNotificationBadge();
                        
                        // Mark notification as read in database
                        const notificationId = this.dataset.notificationId;
                        if (notificationId) {
                            markNotificationAsRead(notificationId);
                        }
                    }
                });
            });
        }
        
        // Function to mark notification as read
        function markNotificationAsRead(notificationId) {
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload notifications to update badge count
                    loadNotifications();
                }
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
            });
        }
        
        // Function to attach message event listeners
        function attachMessageListeners() {
            const messageItems = document.querySelectorAll('.message-item');
            messageItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (this.classList.contains('unread')) {
                        this.classList.remove('unread');
                        updateMessageBadge();
                        // Here you could also mark the message as read in the database
                        const messageId = this.dataset.messageId;
                        if (messageId) {
                            markMessageAsRead(messageId);
                        }
                    }
                    
                    // Open chat drawer when clicking on message
                    const senderId = this.dataset.senderId;
                    if (senderId) {
                        openChatDrawer(senderId);
                    }
                });
            });
        }
        
        // Function to mark message as read in database
        function markMessageAsRead(messageId) {
            fetch('mark_message_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message_id: messageId })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Error marking message as read:', data.error);
                }
            })
            .catch(error => {
                console.error('Error marking message as read:', error);
            });
        }
        
        // Function to update time displays in real-time
        function updateTimeDisplays() {
            // Update notification times
            const notificationTimes = document.querySelectorAll('.notification-time');
            notificationTimes.forEach(timeElement => {
                const timestamp = timeElement.dataset.timestamp;
                if (timestamp) {
                    timeElement.textContent = formatTimeAgo(timestamp);
                }
            });
            
            // Update message times
            const messageTimes = document.querySelectorAll('.message-time');
            messageTimes.forEach(timeElement => {
                const timestamp = timeElement.dataset.timestamp;
                if (timestamp) {
                    timeElement.textContent = formatTimeAgo(timestamp);
                }
            });
        }
        
        // Function to format time ago (client-side version)
        function formatTimeAgo(timestamp) {
            const time = new Date(timestamp).getTime();
            const now = new Date().getTime();
            const diff = Math.floor((now - time) / 1000); // difference in seconds
            
            // Handle negative time differences (future dates or timezone issues)
            if (diff < 0) {
                return 'Just now';
            }
            
            if (diff < 60) {
                return diff + ' second' + (diff > 1 ? 's' : '') + ' ago';
            } else if (diff < 3600) { // 60 minutes = 3600 seconds
                const minutes = Math.floor(diff / 60);
                return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
            } else if (diff < 86400) { // 24 hours = 86400 seconds
                const hours = Math.floor(diff / 3600);
                return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
            } else if (diff < 604800) { // 7 days = 604800 seconds
                const days = Math.floor(diff / 86400);
                return days + ' day' + (days > 1 ? 's' : '') + ' ago';
            } else if (diff < 2419200) { // 4 weeks = 2419200 seconds
                const weeks = Math.floor(diff / 604800);
                return weeks + ' week' + (weeks > 1 ? 's' : '') + ' ago';
            } else if (diff < 31536000) { // 12 months = 31536000 seconds
                const months = Math.floor(diff / 2592000); // 30 days = 2592000 seconds
                return months + ' month' + (months > 1 ? 's' : '') + ' ago';
            } else {
                const years = Math.floor(diff / 31536000);
                return years + ' year' + (years > 1 ? 's' : '') + ' ago';
            }
        }
        
        // Refresh notifications and messages every 10 seconds for real-time updates
        setInterval(() => {
            loadNotifications();
            loadMessages();
        }, 10000);
        
        // Update time displays every 30 seconds
        setInterval(() => {
            updateTimeDisplays();
        }, 30000);
        
        // Update online status every 30 seconds
        setInterval(() => {
            updateOnlineStatus();
        }, 30000);
        
        // Update online status on page load
        updateOnlineStatus();
        
        // Update online status when page becomes visible
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                updateOnlineStatus();
            }
        });
        
        // Update online status before page unload
        window.addEventListener('beforeunload', function() {
            navigator.sendBeacon('update_online_status.php', new FormData());
        });
        
        // Function to update online status
        function updateOnlineStatus() {
            const formData = new FormData();
            formData.append('action', 'ping');
            
            fetch('update_online_status.php', {
                method: 'POST',
                body: formData
            }).catch(error => {
                console.error('Error updating online status:', error);
            });
        }
        
        // Chat Drawer Functionality
        let currentChatUserId = null;
        
        // Function to open chat drawer
        function openChatDrawer(userId) {
            currentChatUserId = userId;
            const chatDrawer = document.getElementById('chatDrawer');
            
            // Load chat data
            fetch(`chat_drawer.php?user_id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update chat header
                        document.getElementById('chatUserName').textContent = data.chat_user.full_name;
                        document.getElementById('chatUserAvatar').src = data.chat_user.profile_image 
                            ? `./uploads/profile_images/${data.chat_user.profile_image}` 
                            : './uploads/profile_images/default-avatar.png';
                        
                        // Update online status
                        const onlineIndicator = document.querySelector('.online-indicator');
                        const statusText = document.querySelector('.chat-user-status span:last-child');
                        
                        if (data.chat_user.is_online) {
                            onlineIndicator.style.background = '#28a745';
                            statusText.textContent = 'Online';
                        } else {
                            onlineIndicator.style.background = '#6c757d';
                            statusText.textContent = 'Offline';
                        }
                        
                        // Load messages
                        loadChatMessages(data.messages);
                        
                        // Show chat drawer
                        chatDrawer.classList.add('active');
                        
                        // Focus on input
                        setTimeout(() => {
                            document.getElementById('chatInput').focus();
                        }, 300);
                    }
                })
                .catch(error => {
                    console.error('Error loading chat:', error);
                });
        }
        
        // Function to close chat drawer
        function closeChatDrawer() {
            const chatDrawer = document.getElementById('chatDrawer');
            chatDrawer.classList.remove('active');
            currentChatUserId = null;
            
            // Clear messages
            document.getElementById('chatMessages').innerHTML = '';
        }
        
        // Function to load chat messages
        function loadChatMessages(messages) {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.innerHTML = '';
            
            if (messages.length === 0) {
                chatMessages.innerHTML = '<div class="chat-date-separator">No messages yet. Start a conversation!</div>';
                return;
            }
            
            let currentDate = null;
            
            messages.forEach(message => {
                const messageDate = new Date(message.created_at).toDateString();
                
                // Add date separator if needed
                if (messageDate !== currentDate) {
                    currentDate = messageDate;
                    const dateSeparator = document.createElement('div');
                    dateSeparator.className = 'chat-date-separator';
                    dateSeparator.textContent = formatDate(message.created_at);
                    chatMessages.appendChild(dateSeparator);
                }
                
                const messageElement = document.createElement('div');
                messageElement.className = `chat-message ${message.sender_id == <?= $_SESSION['user_id'] ?? 0 ?> ? 'outgoing' : 'incoming'}`;
                
                const isOutgoing = message.sender_id == <?= $_SESSION['user_id'] ?? 0 ?>;
                
                messageElement.innerHTML = `
                    ${!isOutgoing ? `<div class="chat-message-sender">${message.sender_name}</div>` : ''}
                    <div class="chat-message-content">${escapeHtml(message.message)}</div>
                    <div class="chat-message-time">${formatTime(message.created_at)}</div>
                `;
                
                chatMessages.appendChild(messageElement);
            });
            
            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        // Function to send chat message
        function sendChatMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (!message || !currentChatUserId) return;
            
            const sendBtn = document.getElementById('chatSendBtn');
            sendBtn.disabled = true;
            
            fetch('send_chat_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    receiver_id: currentChatUserId,
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Add message to chat
                    const chatMessages = document.getElementById('chatMessages');
                    const messageElement = document.createElement('div');
                    messageElement.className = 'chat-message outgoing';
                    
                    messageElement.innerHTML = `
                        <div class="chat-message-content">${escapeHtml(data.message.message)}</div>
                        <div class="chat-message-time">${formatTime(data.message.created_at)}</div>
                    `;
                    
                    chatMessages.appendChild(messageElement);
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                    
                    // Clear input
                    input.value = '';
                    input.style.height = 'auto';
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
            })
            .finally(() => {
                sendBtn.disabled = false;
            });
        }
        
        // Helper functions
        function formatDate(dateString) {
            const date = new Date(dateString);
            const today = new Date();
            const yesterday = new Date(today);
            yesterday.setDate(yesterday.getDate() - 1);
            
            if (date.toDateString() === today.toDateString()) {
                return 'TODAY';
            } else if (date.toDateString() === yesterday.toDateString()) {
                return 'YESTERDAY';
            } else {
                return date.toLocaleDateString('en-US', { 
                    month: 'short', 
                    day: 'numeric' 
                }).toUpperCase();
            }
        }
        
        function formatTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: false 
            });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Auto-resize textarea
        document.getElementById('chatInput').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });
        
        // Send message on Enter key
        document.getElementById('chatInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendChatMessage();
            }
        });
        
        // Emoji picker for chat
        function toggleChatEmojiPicker() {
            const emojis = ['😊', '😂', '❤️', '👍', '🎉', '🔥', '💯', '😎', '🤔', '👏'];
            const chatInput = document.getElementById('chatInput');
            const currentValue = chatInput.value;
            const cursorPos = chatInput.selectionStart;
            
            // Insert a random emoji at cursor position
            const randomEmoji = emojis[Math.floor(Math.random() * emojis.length)];
            const newValue = currentValue.slice(0, cursorPos) + randomEmoji + currentValue.slice(cursorPos);
            chatInput.value = newValue;
            
            // Set cursor position after the emoji
            chatInput.setSelectionRange(cursorPos + randomEmoji.length, cursorPos + randomEmoji.length);
            chatInput.focus();
        }
        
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
    
    <!-- Simple Chat System - Reliable Implementation -->
    <script src="simple_chat_system.js"></script>
</body>
</html>

