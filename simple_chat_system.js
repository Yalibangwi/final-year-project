// Simple, Reliable Chat System - No Conflicts
// This script will be loaded after all other scripts to ensure it works

document.addEventListener('DOMContentLoaded', function() {
    // Wait a bit to ensure all other scripts are loaded
    setTimeout(initializeSimpleChatSystem, 500);
});

function initializeSimpleChatSystem() {
    console.log('Initializing Simple Chat System...');
    
    // Remove all existing event listeners by cloning elements
    const messageToggle = document.getElementById('messageToggle');
    const newMessageBtn = document.getElementById('newMessageBtn');
    
    if (!messageToggle || !newMessageBtn) {
        console.error('Required elements not found');
        return;
    }
    
    // Clone the message toggle to remove all existing event listeners
    const newMessageToggle = messageToggle.cloneNode(true);
    messageToggle.parentNode.replaceChild(newMessageToggle, messageToggle);
    
    // Get the new elements after cloning
    const freshMessageToggle = document.getElementById('messageToggle');
    const freshNewMessageBtn = document.getElementById('newMessageBtn');
    const messagePanel = document.getElementById('messagePanel');
    
    // Simple click handler for message icon (only the icon itself)
    freshMessageToggle.addEventListener('click', function(e) {
        // Only toggle if clicking the icon, not the panel
        if (e.target.classList.contains('fa-comments') || 
            e.target === freshMessageToggle && !e.target.closest('.message-panel')) {
            
            e.stopPropagation();
            this.classList.toggle('active');
            console.log('Message panel toggled:', this.classList.contains('active'));
        }
    });
    
    // Simple click handler for New button
    freshNewMessageBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('New button clicked - opening user selector');
        
        // Ensure panel stays open
        freshMessageToggle.classList.add('active');
        
        // Open user selector modal
        openUserSelectorSimple();
    });
    
    // Prevent panel from closing when clicking inside it
    messagePanel.addEventListener('click', function(e) {
        e.stopPropagation();
    });
    
    // Close panel when clicking outside
    document.addEventListener('click', function(e) {
        if (!freshMessageToggle.contains(e.target)) {
            freshMessageToggle.classList.remove('active');
        }
    });
    
    console.log('Simple Chat System initialized successfully');
}

// Simple user selector function
function openUserSelectorSimple() {
    const modal = document.getElementById('userSelectorModal');
    if (modal) {
        modal.classList.add('active');
        loadUsersForChatSimple();
        console.log('User selector modal opened');
    } else {
        console.error('User selector modal not found');
    }
}

// Simple user loading function
function loadUsersForChatSimple() {
    fetch('get_users_for_chat.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayRecentConversationsSimple(data.recent_conversations);
                displayUsersByRoleSimple(data.grouped_users);
                console.log('Users loaded successfully');
            } else {
                console.error('Error loading users:', data.error);
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
        });
}

// Simple display functions
function displayRecentConversationsSimple(conversations) {
    const container = document.getElementById('recentConversationsList');
    const section = document.getElementById('recentConversationsSection');
    
    if (!container || !section) return;
    
    if (!conversations || conversations.length === 0) {
        section.style.display = 'none';
        return;
    }
    
    section.style.display = 'block';
    container.innerHTML = '';
    
    conversations.forEach(conv => {
        const userItem = createUserItemSimple(conv, true);
        container.appendChild(userItem);
    });
}

function displayUsersByRoleSimple(groupedUsers) {
    const container = document.getElementById('usersByRole');
    if (!container) return;
    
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
            const userItem = createUserItemSimple(user, false);
            roleGroup.appendChild(userItem);
        });
        
        container.appendChild(roleGroup);
    });
}

function createUserItemSimple(user, showUnreadCount = false) {
    const userItem = document.createElement('div');
    userItem.className = 'user-item';
    userItem.onclick = () => startChatWithUserSimple(user.id, user.name);
    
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

function startChatWithUserSimple(userId, userName) {
    closeUserSelectorSimple();
    openChatDrawerSimple(userId);
}

function closeUserSelectorSimple() {
    const modal = document.getElementById('userSelectorModal');
    if (modal) {
        modal.classList.remove('active');
    }
    
    // Clear search input
    const searchInput = document.getElementById('userSearchInput');
    if (searchInput) {
        searchInput.value = '';
    }
}

function openChatDrawerSimple(userId) {
    const chatDrawer = document.getElementById('chatDrawer');
    if (!chatDrawer) return;
    
    // Set current chat user for sending messages
    setCurrentChatUser(userId);
    
    // Load chat data
    fetch(`get_conversation.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update chat header
                const chatUserName = document.getElementById('chatUserName');
                const chatUserAvatar = document.getElementById('chatUserAvatar');
                
                if (chatUserName) chatUserName.textContent = data.chat_user.name;
                if (chatUserAvatar) chatUserAvatar.src = data.chat_user.avatar;
                
                // Load messages
                loadChatMessagesSimple(data.messages);
                
                // Set up chat input if not already done
                setupChatInput();
                
                // Show chat drawer
                chatDrawer.classList.add('active');
                
                // Focus on input
                setTimeout(() => {
                    const chatInput = document.getElementById('chatInput');
                    if (chatInput) chatInput.focus();
                }, 100);
                
                console.log('Chat drawer opened for user:', data.chat_user.name);
            } else {
                console.error('Error loading conversation:', data.error);
            }
        })
        .catch(error => {
            console.error('Error loading conversation:', error);
        });
}

function loadChatMessagesSimple(messages) {
    const chatMessages = document.getElementById('chatMessages');
    if (!chatMessages) return;
    
    chatMessages.innerHTML = '';
    
    if (messages.length === 0) {
        chatMessages.innerHTML = '<div class="chat-date-separator">No messages yet. Start a conversation!</div>';
        return;
    }
    
    messages.forEach(message => {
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

// Helper function
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Search functionality
function filterUsers() {
    const searchTerm = document.getElementById('userSearchInput').value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    
    userItems.forEach(item => {
        const name = item.querySelector('.user-name').textContent.toLowerCase();
        const role = item.querySelector('.user-role').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || role.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

// Simple send message function - prevents duplicates
let lastSentMessage = '';
let lastSentTime = 0;

function sendChatMessageSimple() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    
    if (!message || !window.currentChatUserId) return;
    
    // Prevent duplicate messages within 2 seconds
    const now = Date.now();
    if (message === lastSentMessage && (now - lastSentTime) < 2000) {
        console.log('Duplicate message prevented');
        return;
    }
    
    const sendBtn = document.getElementById('chatSendBtn');
    if (sendBtn) {
        if (sendBtn.disabled) return; // Prevent duplicate sends
        sendBtn.disabled = true;
    }
    
    console.log('Sending message:', message);
    
    // Update last sent tracking
    lastSentMessage = message;
    lastSentTime = now;
    
    fetch('send_chat_message.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            receiver_id: window.currentChatUserId,
            message: message
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Message sent successfully');
            
            // Add message to chat (only once)
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                const messageElement = document.createElement('div');
                messageElement.className = 'chat-message outgoing';
                messageElement.dataset.messageId = Date.now(); // Unique identifier
                
                messageElement.innerHTML = `
                    <div class="chat-message-content">${escapeHtml(message)}</div>
                    <div class="chat-message-time">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                `;
                
                chatMessages.appendChild(messageElement);
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
            
            // Clear input
            input.value = '';
            input.style.height = 'auto';
        } else {
            console.error('Failed to send message:', data.error);
        }
    })
    .catch(error => {
        console.error('Error sending message:', error);
    })
    .finally(() => {
        if (sendBtn) {
            sendBtn.disabled = false;
        }
    });
}

// Set up chat input handlers - prevent duplicates
function setupChatInput() {
    const chatInput = document.getElementById('chatInput');
    const chatSendBtn = document.getElementById('chatSendBtn');
    
    if (chatInput) {
        // Remove existing handlers by cloning
        const newChatInput = chatInput.cloneNode(true);
        chatInput.parentNode.replaceChild(newChatInput, chatInput);
        
        const freshChatInput = document.getElementById('chatInput');
        
        // Auto-resize textarea
        freshChatInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        
        // Send message on Enter (but not Shift+Enter)
        freshChatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendChatMessageSimple();
            }
        });
    }
    
    if (chatSendBtn) {
        // Remove existing handlers by cloning
        const newSendBtn = chatSendBtn.cloneNode(true);
        chatSendBtn.parentNode.replaceChild(newSendBtn, chatSendBtn);
        
        const freshSendBtn = document.getElementById('chatSendBtn');
        freshSendBtn.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            sendChatMessageSimple();
        };
    }
    
    console.log('Chat input handlers set up (duplicates prevented)');
}

// Set current chat user for sending messages
function setCurrentChatUser(userId) {
    window.currentChatUserId = userId;
}

// Close and Back Button Functions
function closeChatDrawer() {
    const chatDrawer = document.getElementById('chatDrawer');
    if (chatDrawer) {
        chatDrawer.classList.remove('active');
        console.log('Chat drawer closed');
        
        // Clear current chat user
        window.currentChatUserId = null;
        
        // Clear chat content
        const chatMessages = document.getElementById('chatMessages');
        const chatUserName = document.getElementById('chatUserName');
        const chatUserAvatar = document.getElementById('chatUserAvatar');
        
        if (chatMessages) chatMessages.innerHTML = '';
        if (chatUserName) chatUserName.textContent = '';
        if (chatUserAvatar) chatUserAvatar.src = '';
    }
}

function goBackFromChat() {
    // Same as close for now, but could be enhanced to show conversation list
    closeChatDrawer();
}

// Set up close and back button handlers
function setupChatButtons() {
    // Close button (X)
    const closeBtn = document.querySelector('.chat-close-btn');
    if (closeBtn) {
        closeBtn.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            closeChatDrawer();
        };
    }
    
    // Back button (←)
    const backBtn = document.querySelector('.chat-back-btn');
    if (backBtn) {
        backBtn.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            goBackFromChat();
        };
    }
    
    console.log('Chat buttons set up');
}

// Initialize chat buttons when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(setupChatButtons, 600);
});

console.log('Simple Chat System script loaded');

// Override global functions
window.openUserSelector = openUserSelectorSimple;
window.closeUserSelector = closeUserSelectorSimple;
window.filterUsers = filterUsers;
window.sendChatMessage = sendChatMessageSimple;
window.closeChatDrawer = closeChatDrawer;
