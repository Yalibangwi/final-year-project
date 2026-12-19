<?php
// This file contains the shared notification and message toggle functionality
// Include this in all dashboard headers to ensure consistency

// Get user information from session
$full_name = $_SESSION['full_name'] ?? 'User';
$user_id = $_SESSION['user_id'] ?? 0;
?>

<!-- Message and Notification Toggles -->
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
            <!-- Notifications will be loaded here -->
        </div>
    </div>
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

<!-- User Selector Modal -->
<div class="user-selector-modal" id="userSelectorModal">
    <div class="modal-overlay" onclick="closeUserSelector()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-users"></i> Start New Conversation</h3>
            <button class="modal-close-btn" onclick="closeUserSelector()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <!-- Search Bar -->
            <div class="user-search-container">
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="userSearchInput" placeholder="Search users..." onkeyup="filterUsers()">
                </div>
            </div>
            
            <!-- Recent Conversations -->
            <div class="recent-conversations-section" id="recentConversationsSection">
                <h4><i class="fas fa-clock"></i> Recent Conversations</h4>
                <div class="recent-conversations-list" id="recentConversationsList">
                    <!-- Recent conversations will be loaded here -->
                </div>
            </div>
            
            <!-- All Users by Role -->
            <div class="all-users-section" id="allUsersSection">
                <h4><i class="fas fa-users"></i> All Users</h4>
                <div class="users-by-role" id="usersByRole">
                    <!-- Users grouped by role will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Notification and Message Toggles */
.notification-toggle, .message-toggle {
    position: relative;
    cursor: pointer;
    padding: 10px;
    border-radius: 50%;
    transition: all 0.3s ease;
    color: var(--white);
    font-size: 18px;
    background-color: rgba(255, 255, 255, 0.05);
}

.notification-toggle:hover, .message-toggle:hover {
    background-color: rgba(255, 255, 255, 0.15);
    transform: scale(1.05);
}

/* Make message toggle more prominent */
.message-toggle {
    background-color: rgba(52, 152, 219, 0.2);
    border: 1px solid rgba(52, 152, 219, 0.3);
    animation: subtle-pulse 3s infinite;
}

.message-toggle:hover {
    background-color: rgba(52, 152, 219, 0.3);
    border-color: rgba(52, 152, 219, 0.5);
    animation: none;
}

/* Subtle pulse animation for chat icon */
@keyframes subtle-pulse {
    0% { 
        box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.4);
    }
    70% { 
        box-shadow: 0 0 0 8px rgba(52, 152, 219, 0);
    }
    100% { 
        box-shadow: 0 0 0 0 rgba(52, 152, 219, 0);
    }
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

.panel-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.new-message-btn {
    background: var(--blue);
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 12px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    display: flex;
    align-items: center;
    gap: 4px;
}

.new-message-btn:hover {
    background: #0056b3;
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

/* User Selector Modal Styles */
.user-selector-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 10000;
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.user-selector-modal.active {
    display: flex !important;
    opacity: 1 !important;
    align-items: center;
    justify-content: center;
}

.modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
}

.modal-content {
    position: relative;
    background: white;
    border-radius: 12px;
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    display: flex;
    flex-direction: column;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    color: var(--text-primary);
    font-size: 18px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-close-btn {
    background: none;
    border: none;
    font-size: 20px;
    color: #666;
    cursor: pointer;
    padding: 5px;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.modal-close-btn:hover {
    background: #f0f0f0;
}

.modal-body {
    padding: 20px;
    overflow-y: auto;
    flex: 1;
}

.user-search-container {
    margin-bottom: 20px;
}

.search-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.search-input-wrapper i {
    position: absolute;
    left: 12px;
    color: #666;
    z-index: 1;
}

.search-input-wrapper input {
    width: 100%;
    padding: 12px 12px 12px 40px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    transition: border-color 0.3s ease;
}

.search-input-wrapper input:focus {
    border-color: var(--blue);
}

.recent-conversations-section,
.all-users-section {
    margin-bottom: 20px;
}

.recent-conversations-section h4,
.all-users-section h4 {
    margin: 0 0 15px 0;
    color: var(--text-primary);
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.user-item {
    display: flex;
    align-items: center;
    padding: 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    margin-bottom: 4px;
}

.user-item:hover {
    background: #f8f9fa;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-right: 12px;
    object-fit: cover;
    position: relative;
}

.user-info {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.user-name {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 14px;
    margin-bottom: 2px;
}

.user-role {
    font-size: 12px;
    color: #666;
    text-transform: capitalize;
}

.user-status {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    color: #666;
}

.online-status {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #28a745;
}

.offline-status {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #6c757d;
}

.role-group {
    margin-bottom: 20px;
}

.role-group-header {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 13px;
    margin-bottom: 8px;
    padding: 8px 12px;
    background: #f8f9fa;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.unread-count {
    background: var(--blue);
    color: white;
    border-radius: 10px;
    padding: 2px 6px;
    font-size: 11px;
    font-weight: 600;
    min-width: 18px;
    text-align: center;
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

/* Responsive Design for toggles */
@media (max-width: 1000px) {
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
}

@media (max-width: 400px) {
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
}
</style>

<script>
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

// Toggle message panel (only on icon click, not panel content)
messageToggle.addEventListener('click', function(e) {
    // Don't toggle if clicking inside the panel or on buttons
    if (e.target.closest('.message-panel')) {
        return;
    }
    
    e.stopPropagation();
    this.classList.toggle('active');
    
    // Close notification panel if open
    if (notificationToggle.classList.contains('active')) {
        notificationToggle.classList.remove('active');
    }
});

// Close panels when clicking outside
document.addEventListener('click', function(e) {
    if (!notificationToggle.contains(e.target)) {
        notificationToggle.classList.remove('active');
    }
    if (!messageToggle.contains(e.target)) {
        messageToggle.classList.remove('active');
    }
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
function updateMessageBadge(count = null) {
    const messageBadge = document.getElementById('messageBadge');
    if (!messageBadge) return;
    
    const unreadCount = count !== null ? count : document.querySelectorAll('.message-item.unread').length;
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
                            <div class="notification-item ${notification.read_status}">
                                <div class="notification-content">
                                    <div class="notification-icon">
                                        <i class="${iconClass}"></i>
                                    </div>
                                    <div class="notification-text">
                                        <div class="notification-title">${notification.title}</div>
                                        <div class="notification-message">${notification.message}</div>
                                        <div class="notification-time">${notification.time_ago}</div>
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
                displayMessagesInPanel(data.messages);
            } else {
                console.error('Error loading messages:', data.error);
            }
        })
        .catch(error => {
            console.error('Error loading messages:', error);
        });
}

function displayMessagesInPanel(messages) {
    const messageContent = document.getElementById('messageContent');
    messageContent.innerHTML = '';
    
    if (messages.length === 0) {
        messageContent.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-comments"></i>
                <p>No messages yet</p>
            </div>
        `;
        updateMessageBadge(0);
        return;
    }
    
    // Group messages by conversation (sender/receiver pairs)
    const conversations = {};
    messages.forEach(message => {
        const conversationKey = message.sender_id;
        if (!conversations[conversationKey]) {
            conversations[conversationKey] = {
                user_id: message.sender_id,
                user_name: message.sender_name,
                user_avatar: message.sender_avatar,
                user_type: message.sender_type,
                latest_message: message.message,
                latest_time: message.created_at,
                time_ago: message.time_ago,
                unread_count: 0,
                is_unread: message.read_status === 'unread'
            };
        }
        
        if (message.read_status === 'unread') {
            conversations[conversationKey].unread_count++;
        }
    });
    
    // Convert to array and sort by latest message time
    const conversationArray = Object.values(conversations).sort((a, b) => 
        new Date(b.latest_time) - new Date(a.latest_time)
    );
    
    // Display conversations
    conversationArray.forEach(conv => {
        const messageHtml = `
            <div class="message-item ${conv.is_unread ? 'unread' : ''}" data-sender-id="${conv.user_id}" onclick="openChatDrawer(${conv.user_id})">
                <div class="message-content">
                    <div class="message-avatar">
                        <img src="${conv.user_avatar}" alt="${conv.user_name}" onerror="this.src='./uploads/profile_images/default-avatar.png'">
                    </div>
                    <div class="message-text">
                        <div class="message-sender">
                            ${conv.user_name}
                            ${conv.unread_count > 0 ? `<span class="unread-count">${conv.unread_count}</span>` : ''}
                        </div>
                        <div class="message-preview">${truncateMessage(conv.latest_message, 50)}</div>
                        <div class="message-time">${conv.time_ago}</div>
                    </div>
                </div>
            </div>
        `;
        messageContent.innerHTML += messageHtml;
    });
    
    // Update badge count
    const totalUnread = conversationArray.reduce((sum, conv) => sum + conv.unread_count, 0);
    updateMessageBadge(totalUnread);
}

function truncateMessage(message, maxLength) {
    if (message.length <= maxLength) return message;
    return message.substring(0, maxLength) + '...';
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
            }
        });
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

// Refresh notifications and messages every 30 seconds
setInterval(() => {
    loadNotifications();
    loadMessages();
}, 30000);

// Update online status every 30 seconds
setInterval(() => {
    updateOnlineStatus();
}, 30000);

// Update online status on page load
updateOnlineStatus();

// Add keyboard support for chat input and fix New button functionality
document.addEventListener('DOMContentLoaded', function() {
    const chatInput = document.getElementById('chatInput');
    if (chatInput) {
        // Auto-resize textarea
        chatInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        
        // Send message on Enter (but not Shift+Enter)
        chatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendChatMessage();
            }
        });
    }
    
    // Fix New Message button to prevent panel closing
    const newMessageBtn = document.getElementById('newMessageBtn');
    if (newMessageBtn) {
        // Remove any existing onclick handler to prevent conflicts
        newMessageBtn.removeAttribute('onclick');
        
        newMessageBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openUserSelector(e);
        });
    }
});

// Add polling for new messages when chat drawer is open
let messagePollingInterval = null;

function startMessagePolling() {
    if (messagePollingInterval) return;
    
    messagePollingInterval = setInterval(() => {
        if (currentChatUserId && document.getElementById('chatDrawer').classList.contains('active')) {
            // Reload conversation to get new messages
            fetch(`get_conversation.php?user_id=${currentChatUserId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const currentMessages = document.querySelectorAll('.chat-message').length;
                        if (data.messages.length > currentMessages) {
                            loadChatMessages(data.messages);
                        }
                    }
                })
                .catch(error => console.error('Error polling messages:', error));
        }
        
        // Also refresh the message panel
        loadMessages();
    }, 5000); // Poll every 5 seconds
}

function stopMessagePolling() {
    if (messagePollingInterval) {
        clearInterval(messagePollingInterval);
        messagePollingInterval = null;
    }
}

// Start polling when chat drawer opens
const originalOpenChatDrawer = openChatDrawer;
openChatDrawer = function(userId) {
    originalOpenChatDrawer(userId);
    startMessagePolling();
};

// Stop polling when chat drawer closes
const originalCloseChatDrawer = closeChatDrawer;
closeChatDrawer = function() {
    originalCloseChatDrawer();
    stopMessagePolling();
};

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
    fetch(`get_conversation.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update chat header
                document.getElementById('chatUserName').textContent = data.chat_user.name;
                document.getElementById('chatUserAvatar').src = data.chat_user.avatar;
                
                // Update online status
                const onlineIndicator = document.querySelector('.online-indicator');
                const statusText = document.querySelector('.chat-user-status span:last-child');
                
                if (data.chat_user.is_online) {
                    onlineIndicator.style.background = '#28a745';
                    statusText.textContent = 'Online';
                } else {
                    onlineIndicator.style.background = '#6c757d';
                    const lastSeen = data.chat_user.last_seen ? formatLastSeen(data.chat_user.last_seen) : 'Offline';
                    statusText.textContent = lastSeen;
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
        messageElement.className = `chat-message ${message.is_outgoing ? 'outgoing' : 'incoming'}`;
        
        messageElement.innerHTML = `
            ${!message.is_outgoing ? `<div class="chat-message-sender">${message.sender_name}</div>` : ''}
            <div class="chat-message-content">${escapeHtml(message.message)}</div>
            <div class="chat-message-time">${message.time_formatted}</div>
        `;
        
        chatMessages.appendChild(messageElement);
    });
    
    // Scroll to bottom
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// User Selector Functions
let allUsersData = null;
let filteredUsersData = null;

function openUserSelector(event) {
    // Prevent event bubbling to parent elements
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Ensure message panel stays open
    const messageToggle = document.getElementById('messageToggle');
    if (messageToggle) {
        messageToggle.classList.add('active');
    }
    
    const modal = document.getElementById('userSelectorModal');
    modal.classList.add('active');
    loadUsersForChat();
}

function closeUserSelector() {
    const modal = document.getElementById('userSelectorModal');
    modal.classList.remove('active');
    
    // Clear search input
    const searchInput = document.getElementById('userSearchInput');
    if (searchInput) {
        searchInput.value = '';
    }
}

function loadUsersForChat() {
    fetch('get_users_for_chat.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allUsersData = data;
                filteredUsersData = data;
                displayRecentConversations(data.recent_conversations);
                displayUsersByRole(data.grouped_users);
            } else {
                console.error('Error loading users:', data.error);
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
        });
}

function displayRecentConversations(conversations) {
    const container = document.getElementById('recentConversationsList');
    const section = document.getElementById('recentConversationsSection');
    
    if (!conversations || conversations.length === 0) {
        section.style.display = 'none';
        return;
    }
    
    section.style.display = 'block';
    container.innerHTML = '';
    
    conversations.forEach(conv => {
        const userItem = createUserItem(conv, true);
        container.appendChild(userItem);
    });
}

function displayUsersByRole(groupedUsers) {
    const container = document.getElementById('usersByRole');
    container.innerHTML = '';
    
    Object.keys(groupedUsers).forEach(role => {
        const roleData = groupedUsers[role];
        
        if (roleData.users.length === 0) return;
        
        const roleGroup = document.createElement('div');
        roleGroup.className = 'role-group';
        
        const roleHeader = document.createElement('div');
        roleHeader.className = 'role-group-header';
        roleHeader.textContent = roleData.label;
        roleGroup.appendChild(roleHeader);
        
        roleData.users.forEach(user => {
            const userItem = createUserItem(user, false);
            roleGroup.appendChild(userItem);
        });
        
        container.appendChild(roleGroup);
    });
}

function createUserItem(user, showUnreadCount = false) {
    const userItem = document.createElement('div');
    userItem.className = 'user-item';
    userItem.onclick = () => startChatWithUser(user.id, user.name);
    
    const avatar = document.createElement('img');
    avatar.className = 'user-avatar';
    avatar.src = user.avatar;
    avatar.alt = user.name;
    avatar.onerror = () => {
        avatar.src = './uploads/profile_images/default-avatar.png';
    };
    
    const userInfo = document.createElement('div');
    userInfo.className = 'user-info';
    
    const userName = document.createElement('div');
    userName.className = 'user-name';
    userName.textContent = user.name;
    
    const userRole = document.createElement('div');
    userRole.className = 'user-role';
    userRole.textContent = user.role.replace(/admin$/, ' admin');
    
    userInfo.appendChild(userName);
    userInfo.appendChild(userRole);
    
    userItem.appendChild(avatar);
    userItem.appendChild(userInfo);
    
    // Add online status indicator
    const statusIndicator = document.createElement('div');
    statusIndicator.className = user.is_online ? 'online-status' : 'offline-status';
    userItem.appendChild(statusIndicator);
    
    // Add unread count if applicable
    if (showUnreadCount && user.unread_count > 0) {
        const unreadBadge = document.createElement('div');
        unreadBadge.className = 'unread-count';
        unreadBadge.textContent = user.unread_count;
        userItem.appendChild(unreadBadge);
    }
    
    return userItem;
}

function startChatWithUser(userId, userName) {
    closeUserSelector();
    openChatDrawer(userId);
}

function filterUsers() {
    const searchTerm = document.getElementById('userSearchInput').value.toLowerCase();
    
    if (!searchTerm) {
        filteredUsersData = allUsersData;
        displayRecentConversations(allUsersData.recent_conversations);
        displayUsersByRole(allUsersData.grouped_users);
        return;
    }
    
    // Filter recent conversations
    const filteredRecent = allUsersData.recent_conversations.filter(conv => 
        conv.name.toLowerCase().includes(searchTerm) ||
        conv.email.toLowerCase().includes(searchTerm) ||
        conv.role.toLowerCase().includes(searchTerm)
    );
    
    // Filter grouped users
    const filteredGrouped = {};
    Object.keys(allUsersData.grouped_users).forEach(role => {
        const roleData = allUsersData.grouped_users[role];
        const filteredUsers = roleData.users.filter(user =>
            user.name.toLowerCase().includes(searchTerm) ||
            user.email.toLowerCase().includes(searchTerm) ||
            user.role.toLowerCase().includes(searchTerm)
        );
        
        if (filteredUsers.length > 0) {
            filteredGrouped[role] = {
                label: roleData.label,
                users: filteredUsers
            };
        }
    });
    
    displayRecentConversations(filteredRecent);
    displayUsersByRole(filteredGrouped);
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
                <div class="chat-message-content">${escapeHtml(message)}</div>
                <div class="chat-message-time">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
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

// Helper function to format last seen time
function formatLastSeen(lastSeenString) {
    const lastSeen = new Date(lastSeenString);
    const now = new Date();
    const diffMs = now - lastSeen;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) {
        return 'Just now';
    } else if (diffMins < 60) {
        return `${diffMins}m ago`;
    } else if (diffHours < 24) {
        return `${diffHours}h ago`;
    } else if (diffDays < 7) {
        return `${diffDays}d ago`;
    } else {
        return lastSeen.toLocaleDateString();
    }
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
</script>
