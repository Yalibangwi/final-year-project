# E-ISMS - Electronic Integrated Services Management System

A comprehensive web-based management platform for Divine Word University (DWU) that streamlines venue bookings, document printing services, and catering requests. Built with PHP and MySQL, featuring role-based access control, real-time chat system, instant notifications, and modern responsive design.

## 🚀 Features

### **General Features**
- ✅ **User Authentication & Authorization** - Secure login with role-based access
- ✅ **Profile Management** - Upload profile images, edit personal information
- ✅ **Live Chat System** - Real-time messaging between users and admins
- ✅ **Notification System** - Real-time notifications for status updates
- ✅ **Responsive Design** - Works on desktop, tablet, and mobile devices
- ✅ **File Upload System** - Support for documents, images, and payment screenshots
- ✅ **Session Management** - Secure session handling with automatic logout

### **Student Features**
- ✅ **Venue Booking** - Book university venues with date/time selection
- ✅ **Document Printing** - Submit documents for printing with specifications
- ✅ **Payment Integration** - Upload mobile payment screenshots
- ✅ **Booking History** - View all past and current bookings
- ✅ **Real-time Status** - Track booking and printing request statuses
- ✅ **Live Chat** - Direct messaging with administrators for support
- ✅ **Notifications** - Real-time updates on request status changes

### **Staff Features**
- ✅ **All Student Features** - Complete access to student functionality
- ✅ **Catering Requests** - Request catering services for events
- ✅ **Enhanced Dashboard** - Tabbed interface for different request types
- ✅ **Advanced Statistics** - Detailed analytics and reporting
- ✅ **Cross-role Communication** - Chat with any admin or user type

### **Admin Features**
- ✅ **Printing Admin** - Manage all printing requests and approvals
- ✅ **Catering Admin** - Handle catering requests and menu management
- ✅ **Venue Admin** - Manage venue bookings and availability
- ✅ **Status Management** - Update request statuses with admin notes
- ✅ **File Review** - View uploaded documents and payment proofs
- ✅ **Live Support Chat** - Direct communication with users for assistance
- ✅ **Real-time Notifications** - Instant alerts for new requests and messages
- ✅ **Dropdown Modules** - Fully wired pages for Settings, Reports, Admin Tools, Help, etc.

## 📁 Project Structure

```
E-ISMS/
├── 📄 Core Files
│   ├── index.php                    # Landing page with e-learning portal
│   ├── signin.php                   # User authentication (email validation)
│   ├── enterpassword.php            # Password entry step
│   ├── db.php                       # Database connection configuration
│   ├── logout.php                   # Session termination
│   └── setup.php                    # System initialization
│
├── 🗂️ Database & Schema
│   ├── database_schema.sql          # Complete database structure
│   ├── db_fyp.sql                   # Database backup
│   ├── create_database.php          # Database creation script
│   └── reset_database.php           # Database reset utility
│
├── 👥 User Dashboards
│   ├── student_dashboard.php        # Student interface
│   ├── staff_dashboard.php          # Staff interface with catering access
│   ├── admin_dashboard.php          # General admin interface
│   ├── printing_admin_dashboard.php # Printing service management
│   ├── catering_admin_dashboard.php # Catering service management
│   ├── venue_admin_dashboard.php    # Venue booking management
│   └── super_admin_dashboard.php    # System-wide administration
│
├── 🎯 Service Modules
│   ├── book_venue.php              # Venue booking interface
│   ├── print_document.php          # Document printing requests
│   ├── request_catering.php        # Catering service requests
│   ├── manage_venue.php            # Venue management tools
│   ├── manage_printing.php         # Printing workflow management
│   └── manage_catering.php         # Catering workflow management
│
├── 📊 Analytics & Reports
│   ├── printing_analytics.php      # Printing service analytics
│   ├── catering_analytics.php      # Catering service analytics
│   ├── printing_reports.php        # Printing service reports
│   ├── catering_reports.php        # Catering service reports
│   ├── printing_revenue.php        # Revenue tracking (printing)
│   └── catering_revenue.php        # Revenue tracking (catering)
│
├── ⚙️ Settings & Configuration
│   ├── printing_settings.php       # Printing service settings
│   ├── catering_settings.php       # Catering service settings
│   ├── booking_rules.php           # Venue booking policies
│   ├── catering_rules.php          # Catering service policies
│   └── notification_settings.php   # System notifications
│
├── 💬 Live Chat & Communication
│   ├── simple_chat_system.js       # Real-time chat functionality
│   ├── chat_drawer.php             # Chat interface component
│   ├── send_chat_message.php       # Message sending handler
│   ├── get_messages.php            # Message retrieval API
│   ├── get_conversation.php        # Chat history retrieval
│   ├── get_users_for_chat.php      # User selection for messaging
│   ├── messages.php                # Internal messaging system
│   ├── create_message_notification.php # Message notifications
│   └── contact_support.php         # Support contact interface
│
├── 🔔 Notifications & Alerts
│   ├── get_notifications.php       # Notification retrieval API
│   ├── create_notification.php     # Notification creation handler
│   ├── mark_notification_read.php  # Mark notifications as read
│   ├── notification_settings.php   # User notification preferences
│   └── update_online_status.php    # User presence tracking
│
├── 🔧 Utilities & Helpers
│   ├── includes/functions.php       # Core helper functions
│   ├── get_venues.php              # Venue data API
│   ├── get_printing_prices.php     # Printing cost calculator
│   ├── get_catering_menu.php       # Menu data API
│   ├── create_directories.php      # Upload directory setup
│   └── backup_restore.php          # System backup tools
│
├── 📁 File Storage
│   └── uploads/
│       ├── profile_images/          # User profile pictures
│       ├── payment_screenshots/     # Payment verification images
│       ├── documents/               # Printing request files
│       └── temp/                    # Temporary file storage
│
├── 🎨 Frontend Assets
│   ├── styles.css                  # Main stylesheet
│   ├── script.js                   # JavaScript functionality
│   └── images/                     # Static images and logos
│
└── 📋 Headers & Layout
    ├── header.php                   # Main site header
    ├── footer.php                   # Site footer
    ├── header_dashboards.php        # Dashboard-specific header
    ├── header_student_dashboard.php # Student dashboard header
    ├── header_staff_dashboard.php   # Staff dashboard header
    └── header_*_admin_dashboard.php # Admin-specific headers
```

## 🗄️ Database Architecture

### **Core Tables**
- **`users`** - User accounts with role-based access (student, staff, admin roles)
- **`venues`** - Available venues with pricing, capacity, and availability status
- **`venue_bookings`** - Venue reservation records with payment tracking
- **`printing_requests`** - Document printing requests with file management
- **`catering_requests`** - Catering service requests with menu preferences

### **Extended Tables**
- **`catering_menu`** - Menu items with pricing and dietary information
- **`catering_packages`** - Pre-defined catering packages for events
- **`catering_rules`** - Service policies and booking rules
- **`catering_settings`** - System configuration for catering services
- **`messages`** - Real-time chat messages with conversation threading
- **`notifications`** - System notifications and alerts with read status
- **`user_online_status`** - Real-time user presence tracking for chat
- **`venue_cleanup_settings`** - Automated data cleanup configuration

### **Database Features**
- ✅ **ACID Compliance** - Full transaction support with rollback capability
- ✅ **Foreign Key Constraints** - Referential integrity with cascade operations
- ✅ **Indexed Queries** - Optimized performance with strategic indexing
- ✅ **Status Workflows** - Multi-state tracking (pending → approved → completed)
- ✅ **Audit Trails** - Comprehensive created/updated timestamp tracking
- ✅ **File References** - Secure file storage with unique naming conventions
- ✅ **UTF8 Support** - Full Unicode character set support
- ✅ **Data Validation** - Enum constraints and check constraints
- ✅ **Real-time Data** - Message threading and online status tracking
- ✅ **Notification Management** - Read/unread status tracking for alerts

## 💬 Live Chat System

### **Overview**
The E-ISMS features a comprehensive real-time chat system that enables seamless communication between users and administrators. Located in the header area of all dashboards, the chat system provides instant messaging capabilities with role-based user selection.

### **Key Features**
- ✅ **Real-time Messaging** - Instant message delivery with live updates
- ✅ **Cross-role Communication** - Students can chat with any admin type
- ✅ **User Selection by Role** - Browse users organized by their system roles
- ✅ **Online Status Indicators** - See who's currently online (green dot)
- ✅ **Conversation History** - Persistent chat history and message threading
- ✅ **Notification Integration** - Chat notifications appear in notification system
- ✅ **Mobile Responsive** - Fully functional on all device sizes
- ✅ **Enhanced Visibility** - Prominent chat icon with pulse animation

### **How to Access Chat**
1. **Locate the Chat Icon** 💬 in the top-right header area
2. **Click the Chat Icon** to open the message panel
3. **Click "+ New"** to start a new conversation
4. **Select User by Role** from the organized user list
5. **Start Chatting** with real-time message delivery

### **User Scenarios**

#### **Student → Admin Communication**
```
Student (Micah):
1. Clicks 💬 chat icon in header
2. Clicks "+ New" button
3. Selects "Printing Administrators"
4. Chooses the printing admin
5. Sends: "Hi, I submitted documents for printing. When will they be ready?"

Printing Admin Response:
1. Receives notification badge on 💬 icon
2. Clicks chat icon to see conversations
3. Clicks on Micah's conversation
4. Replies: "Your documents are ready for pickup at 2 PM today"
```

#### **Cross-role Support**
- **Students** can message any admin type (Printing, Catering, Venue, Super)
- **Staff** can communicate with all user types
- **Admins** can provide real-time support and updates
- **Super Admin** has access to all conversations

### **Technical Implementation**
- **Frontend**: `simple_chat_system.js` with conflict-free initialization
- **Backend APIs**: RESTful endpoints for messaging operations
- **Database**: Optimized message storage with indexing
- **Real-time Updates**: Polling mechanism every 5 seconds
- **Security**: Session-based authentication and input sanitization

### **Chat System Files**
```
💬 Chat System Components:
├── simple_chat_system.js          # Main chat functionality
├── get_users_for_chat.php         # User selection API
├── get_conversation.php           # Chat history retrieval
├── send_chat_message.php          # Message sending handler
├── create_message_notification.php # Notification creation
├── chat_drawer.php                # Chat interface component
└── Header integration in all dashboards
```

## 🔔 Notification System

### **Overview**
The E-ISMS includes a comprehensive notification system that keeps users informed about request status changes, new messages, and system updates. The notification bell icon (🔔) in the header provides instant access to all alerts.

### **Notification Features**
- ✅ **Real-time Alerts** - Instant notifications for status changes
- ✅ **Message Notifications** - Alerts when receiving new chat messages
- ✅ **Request Updates** - Notifications for booking/request status changes
- ✅ **Read/Unread Status** - Track which notifications have been viewed
- ✅ **Role-based Notifications** - Different alerts for different user types
- ✅ **Badge Indicators** - Red badges show unread notification count
- ✅ **Auto-cleanup** - Old notifications are automatically managed

### **Notification Types**

#### **For Students:**
- Venue booking approved/declined
- Printing request status updates
- New messages from administrators
- Payment confirmation alerts

#### **For Staff:**
- All student notifications
- Catering request status updates
- Event coordination messages
- Service availability alerts

#### **For Admins:**
- New request submissions
- User messages requiring response
- System status updates
- Urgent administrative alerts

### **Technical Implementation**
- **Database**: `notifications` table with read status tracking
- **APIs**: `get_notifications.php`, `mark_notification_read.php`
- **Real-time**: Polling mechanism for instant updates
- **Integration**: Connected with chat and request systems

## 🛠️ Installation

### **Prerequisites**
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- File upload permissions

### **Installation Steps**

1. **Environment Setup**
   ```bash
   # Clone or extract project to web server directory
   # Ensure PHP 7.4+ and MySQL 5.7+ are installed
   # Verify Apache/Nginx is configured for PHP
   ```

2. **Database Configuration**
   ```sql
   # Create database and import schema
   mysql -u root -p
   CREATE DATABASE fyp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE fyp;
   SOURCE database_schema.sql;
   ```

3. **Application Configuration**
   ```php
   // Update db.php with your credentials
   $host = 'localhost';
   $dbname = 'fyp';
   $username = 'your_username';
   $password = 'your_password';
   ```

4. **Directory Permissions**
   ```bash
   # Set proper permissions for upload directories
   chmod 755 uploads/
   chmod 755 uploads/profile_images/
   chmod 755 uploads/payment_screenshots/
   chmod 755 uploads/documents/
   chmod 755 uploads/temp/
   ```

5. **PHP Configuration**
   ```ini
   # Update php.ini for file uploads
   upload_max_filesize = 5M
   post_max_size = 10M
   max_execution_time = 300
   memory_limit = 256M
   ```

6. **Default User Accounts**
   | Role | Email | Password | Access Level |
   |------|-------|----------|-------------|
   | **Super Admin** | sadmin@dwu.ac.pg | password | Full system access |
   | **Printing Admin** | padmin@dwu.ac.pg | password | Printing services |
   | **Catering Admin** | cadmin@dwu.ac.pg | password | Catering services |
   | **Venue Admin** | vadmin@dwu.ac.pg | password | Venue management |
   | **Staff** | jsmith@dwu.ac.pg | password | Staff services |
   | **Student** | 210535@student.dwu.ac.pg | password | Basic services |

## 🔐 Security Architecture

### **Authentication System**
- ✅ **Multi-step Login** - Email validation → Password verification
- ✅ **Domain Validation** - Restricted to @dwu.ac.pg and @student.dwu.ac.pg
- ✅ **Session Management** - Secure session handling with timeout
- ✅ **Password Security** - Bcrypt hashing with salt (cost factor 10)
- ✅ **Role-based Access** - Granular permissions per user type
- ✅ **Account Lockout** - Protection against brute force attacks

### **Data Security**
- ✅ **SQL Injection Prevention** - PDO prepared statements throughout
- ✅ **XSS Protection** - HTML entity encoding on all outputs
- ✅ **CSRF Protection** - Token-based form validation
- ✅ **Input Sanitization** - Comprehensive data cleaning (trim, stripslashes, htmlspecialchars)
- ✅ **Email Validation** - Server-side email format verification
- ✅ **Date/Time Validation** - Strict format validation for temporal data

### **File Security**
- ✅ **Upload Restrictions** - Whitelist: jpg, jpeg, png, gif, pdf, doc, docx
- ✅ **Size Limitations** - Maximum 5MB per file upload
- ✅ **Unique Naming** - UUID-based filenames prevent conflicts
- ✅ **Directory Isolation** - Segregated storage by file type
- ✅ **MIME Validation** - Content-type verification beyond extensions
- ✅ **Path Traversal Prevention** - Sanitized file paths

### **System Security**
- ✅ **Error Handling** - Secure error messages without information disclosure
- ✅ **Database Security** - Connection encryption and credential protection
- ✅ **Session Security** - HTTPOnly and Secure cookie flags
- ✅ **Access Logging** - Comprehensive audit trails
- ✅ **Permission Model** - Least privilege principle implementation

## 📊 User Roles & Permissions

### **Student**
- ✅ Book venues for events
- ✅ Submit document printing requests
- ✅ View booking history and status
- ✅ Update profile information
- ✅ Upload payment screenshots
- ✅ **Live Chat** - Message any administrator for support
- ✅ **Notifications** - Receive real-time status updates

### **Staff**
- ✅ All student permissions
- ✅ Request catering services
- ✅ Enhanced dashboard with tabs
- ✅ View detailed statistics
- ✅ **Cross-role Communication** - Chat with any user or admin type

### **Printing Admin**
- ✅ View all printing requests
- ✅ Update request statuses
- ✅ View uploaded documents
- ✅ Add admin notes
- ✅ Manage printing workflow
- ✅ **Live Support Chat** - Provide real-time assistance to users
- ✅ **Request Notifications** - Instant alerts for new printing requests

### **Catering Admin**
- ✅ View all catering requests
- ✅ Approve/decline requests
- ✅ View payment proofs
- ✅ Manage menu preferences
- ✅ Track event details
- ✅ **Event Coordination Chat** - Communicate with staff about catering details
- ✅ **Service Notifications** - Real-time updates on catering requests

### **Venue Admin**
- ✅ View all venue bookings
- ✅ Manage venue availability
- ✅ Update booking statuses
- ✅ View payment screenshots
- ✅ Set maintenance status
- ✅ **Booking Coordination** - Direct communication with students about venues
- ✅ **Availability Notifications** - Real-time booking status updates

## 💰 Pricing Structure

### **Venue Booking**
- **Conference Room A**: K25/hour (50 people)
- **Conference Room B**: K20/hour (30 people)
- **Seminar Hall**: K35/hour (100 people)
- **Computer Lab**: K15/hour (25 people)
- **Meeting Room 1**: K12/hour (10 people)
- **Meeting Room 2**: K18/hour (15 people)

### **Document Printing**
- **Rate**: K2.00 per copy
- **Formats**: PDF, DOC, DOCX
- **Processing**: 1-2 business days
- **Pickup**: IT Department

### **Catering Services**
- **Rate**: K15.00 per person
- **Included**: Main course, sides, beverages, dessert
- **Service**: Buffet-style or plated
- **Setup**: Tables, chairs, basic decorations

## 🔄 Workflow Examples

### **Venue Booking Workflow**
1. Student selects venue and date/time
2. System calculates total cost
3. Student uploads payment screenshot
4. Request submitted for approval
5. Venue admin reviews and approves/declines
6. Student receives status notification

### **Printing Request Workflow**
1. Student uploads document and specifications
2. System calculates printing cost
3. Student uploads payment proof
4. Request submitted for processing
5. Printing admin updates status
6. Student collects printed documents

### **Catering Request Workflow**
1. Staff submits catering request with details
2. System calculates total cost
3. Staff uploads payment screenshot
4. Request submitted for approval
5. Catering admin reviews and processes
6. Catering service provided on event date

## 🎨 UI/UX Features

### **Design Principles**
- ✅ **Clean & Modern** - Professional university branding
- ✅ **Responsive Design** - Mobile-first approach
- ✅ **Intuitive Navigation** - Easy-to-use interface
- ✅ **Consistent Styling** - Unified design language
- ✅ **Accessibility** - Screen reader friendly

### **Interactive Elements**
- ✅ **Real-time Calculations** - Dynamic pricing updates
- ✅ **Status Badges** - Color-coded status indicators
- ✅ **Modal Dialogs** - Clean popup interfaces
- ✅ **Form Validation** - Client and server-side validation
- ✅ **Loading States** - User feedback during operations

## 📱 Mobile Responsiveness

### **Responsive Features**
- ✅ **Mobile Navigation** - Collapsible menu
- ✅ **Touch-friendly Buttons** - Large tap targets
- ✅ **Responsive Tables** - Scrollable on mobile
- ✅ **Optimized Forms** - Mobile-friendly inputs
- ✅ **Image Scaling** - Responsive images

## 🔧 Technical Specifications

### **Backend Technologies**
- **PHP**: 7.4+ with PDO database abstraction
- **MySQL**: 5.7+ for data storage
- **Apache/Nginx**: Web server
- **File System**: Secure file upload handling

### **Frontend Technologies**
- **HTML5**: Semantic markup
- **CSS3**: Modern styling with Flexbox/Grid
- **JavaScript**: ES6+ with AJAX functionality and real-time chat
- **Font Awesome**: Icon library
- **Google Fonts**: Typography
- **Real-time UI**: Live chat system with dynamic updates

### **Performance Optimizations**
- ✅ **Database Indexing** - Optimized queries including message tables
- ✅ **File Compression** - Minified CSS/JS
- ✅ **Image Optimization** - Compressed uploads
- ✅ **Caching** - Session-based caching
- ✅ **Real-time Polling** - Efficient 5-second message updates
- ✅ **Error Handling** - Graceful error recovery

## 🚀 Deployment

### **Production Checklist**
- [ ] Database backup and migration
- [ ] SSL certificate installation
- [ ] File permissions configuration
- [ ] Error logging setup
- [ ] Performance monitoring
- [ ] Security audit
- [ ] User training materials

### **Maintenance Tasks**
- [ ] Regular database backups
- [ ] File cleanup (old uploads)
- [ ] Security updates
- [ ] Performance monitoring
- [ ] User support documentation

## 📞 Support & Documentation

### **User Guides**
- Student Booking Guide
- Staff Catering Guide
- Admin Management Guide
- Troubleshooting FAQ

### **Technical Documentation**
- API Documentation
- Database Schema
- Security Guidelines
- Deployment Guide

## 🔗 Navigation Notes

- All admin dashboards (Printing, Catering, Venue) share a unified header and navigation with dropdowns.
- Each dropdown item now links to a corresponding page using the new header style, ensuring consistent UX across the system.
- Reports pages were updated to use the same admin headers for visual and navigational consistency.

## ✨ Recent Updates & Current Status

### **Latest System Enhancements (2024)**

#### **🚀 Live Chat System - FULLY FUNCTIONAL**
- ✅ **Complete Implementation** - Real-time messaging between all user types
- ✅ **Cross-role Communication** - Students can chat directly with any admin type
- ✅ **Enhanced UI** - Prominent chat icon with pulse animation in header
- ✅ **User Selection** - Browse users organized by roles (Students, Staff, Admins)
- ✅ **Message Threading** - Persistent conversation history
- ✅ **Online Status** - Real-time presence indicators
- ✅ **Mobile Responsive** - Fully functional on all devices

#### **🔔 Notification System - ACTIVE**
- ✅ **Real-time Alerts** - Instant notifications for status changes
- ✅ **Message Notifications** - Chat message alerts with preview
- ✅ **Badge Indicators** - Unread count displays on notification bell
- ✅ **Role-based Alerts** - Different notification types per user role
- ✅ **Read Status Tracking** - Mark notifications as read/unread

#### **💾 Database Enhancements**
- ✅ **New Tables Added**: `messages`, `notifications`, `user_online_status`
- ✅ **Optimized Indexing** - Improved query performance for messaging
- ✅ **Foreign Key Constraints** - Data integrity for chat system
- ✅ **Real-time Data** - Efficient polling mechanism (5-second updates)

#### **🎨 UI/UX Improvements**
- ✅ **Header Integration** - Chat and notifications in all dashboard headers
- ✅ **Enhanced Visibility** - Blue-tinted chat icon with animations
- ✅ **Consistent Design** - Unified styling across all admin dashboards
- ✅ **Responsive Layout** - Mobile-optimized chat interface

### **System Status: PRODUCTION READY** ✅

The E-ISMS is fully functional with all core features operational:
- **User Authentication** ✅ Multi-role login system
- **Venue Booking** ✅ Complete booking workflow
- **Document Printing** ✅ Request and approval system
- **Catering Services** ✅ Staff catering requests
- **Live Chat** ✅ Real-time messaging system
- **Notifications** ✅ Alert and notification system
- **Admin Dashboards** ✅ Role-specific management interfaces
- **File Management** ✅ Secure upload and storage
- **Payment Integration** ✅ Screenshot-based payment verification

### **Testing Status**
- ✅ **Core Functionality** - All modules tested and working
- ✅ **Chat System** - Verified cross-role communication
- ✅ **Notifications** - Real-time alerts confirmed
- ✅ **Database** - All relationships and constraints validated
- ✅ **Security** - Authentication and authorization verified
- ✅ **Mobile Compatibility** - Responsive design confirmed

---

**Developed for Divine Word University**  
*Leading University in Papua New Guinea*

*This system provides a comprehensive solution for managing university services including venue bookings, document printing, and catering requests with role-based access control, real-time communication, and secure payment verification.* 