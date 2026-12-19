// SIMPLE FIX - Direct approach that will definitely work
console.log('Loading Simple Fix...');

// Wait for page to fully load
window.addEventListener('load', function() {
    setTimeout(function() {
        console.log('Applying Simple Fix...');
        
        // Find the New button
        const newBtn = document.getElementById('newMessageBtn');
        if (newBtn) {
            // Replace the onclick completely
            newBtn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('NEW BUTTON CLICKED - OPENING MODAL');
                
                // Keep message panel open
                const messageToggle = document.getElementById('messageToggle');
                if (messageToggle) {
                    messageToggle.classList.add('active');
                }
                
                // Open modal with direct styling
                const modal = document.getElementById('userSelectorModal');
                if (modal) {
                    modal.style.display = 'flex';
                    modal.style.opacity = '1';
                    modal.style.zIndex = '10000';
                    modal.classList.add('active');
                    
                    console.log('Modal opened successfully');
                    
                    // Load users
                    loadUsersSimple();
                } else {
                    // If modal doesn't exist, create a simple alert
                    alert('User Selector Modal not found. Let me create a simple version...');
                    createSimpleUserSelector();
                }
                
                return false;
            };
            
            console.log('New button onclick replaced successfully');
        } else {
            console.error('New message button not found');
        }
        
        // Also add click handler to message icon for testing
        const messageIcon = document.querySelector('.message-toggle i.fa-comments');
        if (messageIcon) {
            messageIcon.onclick = function(e) {
                e.stopPropagation();
                const messageToggle = document.getElementById('messageToggle');
                if (messageToggle) {
                    messageToggle.classList.toggle('active');
                    console.log('Message panel toggled via icon click');
                }
            };
        }
        
    }, 1000);
});

function loadUsersSimple() {
    console.log('Loading users...');
    
    fetch('get_users_for_chat.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsersInModal(data.grouped_users);
            } else {
                console.error('Error loading users:', data.error);
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
            // Create a simple fallback
            createSimpleUserSelector();
        });
}

function displayUsersInModal(groupedUsers) {
    const container = document.getElementById('usersByRole');
    if (!container) {
        console.error('usersByRole container not found');
        return;
    }
    
    container.innerHTML = '';
    
    Object.keys(groupedUsers).forEach(role => {
        const roleData = groupedUsers[role];
        
        if (roleData.users.length === 0) return;
        
        const roleSection = document.createElement('div');
        roleSection.innerHTML = `
            <div style="font-weight: bold; margin: 15px 0 10px 0; color: #333; padding: 8px; background: #f8f9fa; border-radius: 5px;">
                ${roleData.label} (${roleData.users.length} users)
            </div>
        `;
        
        roleData.users.forEach(user => {
            const userItem = document.createElement('div');
            userItem.style.cssText = `
                display: flex;
                align-items: center;
                padding: 10px;
                margin: 5px 0;
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 5px;
                cursor: pointer;
                transition: background 0.3s ease;
            `;
            
            userItem.innerHTML = `
                <img src="${user.avatar}" alt="${user.name}" style="width: 30px; height: 30px; border-radius: 50%; margin-right: 10px;" onerror="this.src='./uploads/profile_images/default-avatar.png'">
                <div>
                    <div style="font-weight: bold; color: #333;">${user.name}</div>
                    <div style="font-size: 12px; color: #666;">${user.role}</div>
                </div>
                <div style="margin-left: auto; width: 8px; height: 8px; border-radius: 50%; background: ${user.is_online ? '#28a745' : '#6c757d'};"></div>
            `;
            
            userItem.onclick = function() {
                alert(`You selected: ${user.name}\nChat functionality will open here.\n\nUser ID: ${user.id}\nRole: ${user.role}\nOnline: ${user.is_online ? 'Yes' : 'No'}`);
                closeModalSimple();
            };
            
            userItem.onmouseover = function() {
                this.style.background = '#f8f9fa';
            };
            
            userItem.onmouseout = function() {
                this.style.background = '#fff';
            };
            
            roleSection.appendChild(userItem);
        });
        
        container.appendChild(roleSection);
    });
    
    console.log('Users displayed in modal');
}

function closeModalSimple() {
    const modal = document.getElementById('userSelectorModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('active');
        console.log('Modal closed');
    }
}

function createSimpleUserSelector() {
    // Create a simple popup if the modal doesn't work
    const userList = [
        'Printing Admin - For document printing services',
        'Catering Admin - For catering and food services', 
        'Venue Admin - For venue bookings and events',
        'Super Admin - For general system administration',
        'Staff Members - For academic and administrative staff',
        'Students - For fellow students'
    ];
    
    const selection = prompt('Select who you want to chat with:\n\n' + 
        userList.map((user, index) => `${index + 1}. ${user}`).join('\n') + 
        '\n\nEnter the number (1-6):');
    
    if (selection && selection >= 1 && selection <= 6) {
        const selectedUser = userList[selection - 1];
        alert(`You selected: ${selectedUser}\n\nIn the full system, this would open a chat window where you can send real-time messages.`);
    }
}

// Add close functionality for modal
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay') || e.target.closest('.modal-close-btn')) {
        closeModalSimple();
    }
});

console.log('Simple Fix loaded successfully');
