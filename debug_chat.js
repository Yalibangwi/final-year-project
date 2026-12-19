// Debug Chat System - Let's see what's happening
console.log('Debug Chat System Loading...');

document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        console.log('=== DEBUGGING CHAT SYSTEM ===');
        
        // Check if elements exist
        const messageToggle = document.getElementById('messageToggle');
        const newMessageBtn = document.getElementById('newMessageBtn');
        const userSelectorModal = document.getElementById('userSelectorModal');
        
        console.log('messageToggle found:', !!messageToggle);
        console.log('newMessageBtn found:', !!newMessageBtn);
        console.log('userSelectorModal found:', !!userSelectorModal);
        
        if (messageToggle) {
            console.log('messageToggle classes:', messageToggle.className);
        }
        
        if (newMessageBtn) {
            console.log('newMessageBtn classes:', newMessageBtn.className);
            console.log('newMessageBtn onclick:', newMessageBtn.getAttribute('onclick'));
            
            // Remove ALL existing handlers and add our own
            const newBtn = newMessageBtn.cloneNode(true);
            newMessageBtn.parentNode.replaceChild(newBtn, newMessageBtn);
            
            // Add our handler
            document.getElementById('newMessageBtn').addEventListener('click', function(e) {
                console.log('NEW BUTTON CLICKED!');
                e.preventDefault();
                e.stopPropagation();
                
                // Force message panel to stay open
                const toggle = document.getElementById('messageToggle');
                if (toggle) {
                    toggle.classList.add('active');
                    console.log('Message panel forced open');
                }
                
                // Show modal
                const modal = document.getElementById('userSelectorModal');
                if (modal) {
                    modal.style.display = 'flex';
                    modal.classList.add('active');
                    modal.style.opacity = '1';
                    modal.style.zIndex = '10000';
                    console.log('Modal opened with styles:', modal.style.cssText);
                    
                    // Load users
                    loadUsersDebug();
                } else {
                    console.error('Modal not found!');
                }
            });
            
            console.log('New button handler attached');
        }
        
        if (userSelectorModal) {
            console.log('Modal styles:', window.getComputedStyle(userSelectorModal).display);
            console.log('Modal classes:', userSelectorModal.className);
        }
        
        console.log('=== DEBUG SETUP COMPLETE ===');
    }, 1000);
});

function loadUsersDebug() {
    console.log('Loading users...');
    
    fetch('get_users_for_chat.php')
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Users data:', data);
            
            if (data.success) {
                displayUsersDebug(data.grouped_users);
            } else {
                console.error('API Error:', data.error);
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
        });
}

function displayUsersDebug(groupedUsers) {
    const container = document.getElementById('usersByRole');
    if (!container) {
        console.error('usersByRole container not found');
        return;
    }
    
    console.log('Displaying users in container:', container);
    container.innerHTML = '<p style="padding: 20px; color: #333;">Users loaded! Check console for details.</p>';
    
    Object.keys(groupedUsers).forEach(role => {
        const roleData = groupedUsers[role];
        console.log(`Role: ${role}, Users: ${roleData.users.length}`);
        
        const roleDiv = document.createElement('div');
        roleDiv.innerHTML = `<h4>${roleData.label} (${roleData.users.length} users)</h4>`;
        container.appendChild(roleDiv);
        
        roleData.users.forEach(user => {
            const userDiv = document.createElement('div');
            userDiv.style.cssText = 'padding: 10px; margin: 5px; background: #f0f0f0; cursor: pointer; border-radius: 5px;';
            userDiv.innerHTML = `${user.name} (${user.role})`;
            userDiv.onclick = () => {
                console.log('User selected:', user.name);
                alert(`You selected: ${user.name}\nThis would open the chat drawer.`);
            };
            container.appendChild(userDiv);
        });
    });
}

// Close modal function
function closeModalDebug() {
    const modal = document.getElementById('userSelectorModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('active');
        console.log('Modal closed');
    }
}

// Add close functionality
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay') || e.target.classList.contains('modal-close-btn')) {
        closeModalDebug();
    }
});

console.log('Debug Chat System Loaded!');
