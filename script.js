// Slider functionality
let currentSlideIndex = 0;
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dot');

function showSlide(index) {
    // Hide all slides
    slides.forEach(slide => slide.classList.remove('active'));
    dots.forEach(dot => dot.classList.remove('active'));
    
    // Show current slide
    if (slides[index]) {
        slides[index].classList.add('active');
        dots[index].classList.add('active');
    }
    
    currentSlideIndex = index;
}

function changeSlide(direction) {
    let newIndex = currentSlideIndex + direction;
    
    if (newIndex >= slides.length) {
        newIndex = 0;
    } else if (newIndex < 0) {
        newIndex = slides.length - 1;
    }
    
    showSlide(newIndex);
}

function currentSlide(index) {
    showSlide(index - 1);
}

// Auto-slide functionality
function autoSlide() {
    changeSlide(1);
}

// Start auto-sliding when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded - Script.js is working!');
    
    // Initialize first slide
    showSlide(0);
    
    // Auto-slide every 5 seconds
    setInterval(autoSlide, 5000);
    
    // Initialize calendar
    initializeCalendar();
    
    // Initialize dropdown functionality
    initializeDropdowns();
    
    // Initialize login form
    initializeLoginForm();
    
    // Initialize hamburger menu
    initializeHamburgerMenu();
    
    // Initialize mobile dropdowns
    initializeMobileDropdowns();
    
    // Test if toggleMenu function is available
    console.log('toggleMenu function available:', typeof toggleMenu);
    
    // Test if elements exist
    const hamburger = document.getElementById('hamburger');
    const mobileNav = document.getElementById('mobileNav');
    console.log('Hamburger element found:', hamburger);
    console.log('Mobile nav element found:', mobileNav);
});

// Calendar functionality
let currentMonth = 7; // August (0-based)
let currentYear = 2025;

const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

function initializeCalendar() {
    generateCalendar(currentMonth, currentYear);
}

function generateCalendar(month, year) {
    const calendarTitle = document.getElementById('calendarTitle');
    const calendarGrid = document.getElementById('calendarGrid');
    
    if (!calendarTitle || !calendarGrid) return;
    
    // Update title to uppercase
    calendarTitle.textContent = `${months[month].toUpperCase()} ${year}`;
    
    // Get first day of month and number of days
    // Note: getDay() returns 0 for Sunday, but we want Monday as 0
    let firstDay = new Date(year, month, 1).getDay();
    // Convert to Monday-based (0 = Monday, 6 = Sunday)
    firstDay = firstDay === 0 ? 6 : firstDay - 1;
    
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();
    
    // Remove existing calendar days (keep the headers)
    const existingDays = calendarGrid.querySelectorAll('.calendar-day');
    existingDays.forEach(day => day.remove());
    
    // Create a complete grid of 35 cells (5 rows × 7 days) for the dates
    const totalCells = 35;
    
    for (let i = 0; i < totalCells; i++) {
        const dayElement = document.createElement('div');
        dayElement.className = 'calendar-day';
        
        // Calculate which day this cell represents
        let dayNumber;
        let isCurrentMonth = false;
        let isOtherMonth = false;
        
        if (i < firstDay) {
            // Previous month days
            dayNumber = daysInPrevMonth - (firstDay - i - 1);
            isOtherMonth = true;
        } else if (i >= firstDay && i < firstDay + daysInMonth) {
            // Current month days
            dayNumber = i - firstDay + 1;
            isCurrentMonth = true;
        } else {
            // Next month days
            dayNumber = i - (firstDay + daysInMonth) + 1;
            isOtherMonth = true;
        }
        
        dayElement.textContent = dayNumber;
        
        if (isOtherMonth) {
            dayElement.classList.add('other-month');
        }
        
        // Check if it's today - highlight current day
        const today = new Date();
        if (isCurrentMonth && dayNumber === today.getDate() && 
            today.getMonth() === month && today.getFullYear() === year) {
            dayElement.classList.add('today');
        }
        
        calendarGrid.appendChild(dayElement);
    }
}

function changeMonth(direction) {
    currentMonth += direction;
    
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    } else if (currentMonth < 0) {
        currentMonth = 11;
        currentYear--;
    }
    
    generateCalendar(currentMonth, currentYear);
}

// Dropdown functionality
function initializeDropdowns() {
    const dropdownItems = document.querySelectorAll('.nav-item.dropdown');
    
    dropdownItems.forEach(item => {
        const toggle = item.querySelector('.dropdown-toggle');
        const dropdownMenu = item.querySelector('.dropdown-menu');
        
        if (toggle && dropdownMenu) {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                // Close other dropdowns
                dropdownItems.forEach(other => {
                    if (other !== item) {
                        other.classList.remove('active');
                        // Also close any active submenus
                        const submenus = other.querySelectorAll('.dropdown-submenu');
                        submenus.forEach(submenu => submenu.classList.remove('active'));
                    }
                });
                
                // Toggle current dropdown
                item.classList.toggle('active');
                
                // Prevent the event from bubbling up
                return false;
            });
        }
    });
    
    // Handle submenu functionality
    const submenuItems = document.querySelectorAll('.dropdown-submenu');
    
    submenuItems.forEach(submenu => {
        const submenuToggle = submenu.querySelector('a');
        
        if (submenuToggle) {
            submenuToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Close other submenus at the same level
                const parentDropdown = submenu.closest('.dropdown');
                if (parentDropdown) {
                    const siblingSubmenus = parentDropdown.querySelectorAll('.dropdown-submenu');
                    siblingSubmenus.forEach(sibling => {
                        if (sibling !== submenu) {
                            sibling.classList.remove('active');
                        }
                    });
                }
                
                // Toggle current submenu
                submenu.classList.toggle('active');
            });
        }
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.nav-item.dropdown')) {
            dropdownItems.forEach(item => {
                item.classList.remove('active');
                // Also close any active submenus
                const submenus = item.querySelectorAll('.dropdown-submenu');
                submenus.forEach(submenu => submenu.classList.remove('active'));
            });
        }
    });
    
    // Handle hover events for desktop
    if (window.innerWidth > 768) {
        dropdownItems.forEach(item => {
            item.addEventListener('mouseenter', function() {
                // Close other dropdowns
                dropdownItems.forEach(other => {
                    if (other !== item) {
                        other.classList.remove('active');
                        const submenus = other.querySelectorAll('.dropdown-submenu');
                        submenus.forEach(submenu => submenu.classList.remove('active'));
                    }
                });
            });
            
            item.addEventListener('mouseleave', function() {
                // Small delay to allow moving to submenu
                setTimeout(() => {
                    if (!item.matches(':hover')) {
                        item.classList.remove('active');
                        const submenus = item.querySelectorAll('.dropdown-submenu');
                        submenus.forEach(submenu => submenu.classList.remove('active'));
                    }
                }, 150);
            });
        });
        
        // Handle submenu hover events
        submenuItems.forEach(submenu => {
            submenu.addEventListener('mouseenter', function() {
                // Close other submenus at the same level
                const parentDropdown = submenu.closest('.dropdown');
                if (parentDropdown) {
                    const siblingSubmenus = parentDropdown.querySelectorAll('.dropdown-submenu');
                    siblingSubmenus.forEach(sibling => {
                        if (sibling !== submenu) {
                            sibling.classList.remove('active');
                            // Hide sibling submenus
                            const siblingSubmenu = sibling.querySelector('.dropdown-menu');
                            if (siblingSubmenu) {
                                siblingSubmenu.style.opacity = '0';
                                siblingSubmenu.style.visibility = 'hidden';
                                siblingSubmenu.style.transform = 'translateX(-10px)';
                            }
                        }
                    });
                }
                
                // Show current submenu
                const submenuDropdown = submenu.querySelector('.dropdown-menu');
                if (submenuDropdown) {
                    submenuDropdown.style.opacity = '1';
                    submenuDropdown.style.visibility = 'visible';
                    submenuDropdown.style.transform = 'translateX(0)';
                }
            });
            
            submenu.addEventListener('mouseleave', function() {
                // Small delay to allow moving to submenu items
                setTimeout(() => {
                    if (!submenu.matches(':hover')) {
                        submenu.classList.remove('active');
                        // Hide submenu
                        const submenuDropdown = submenu.querySelector('.dropdown-menu');
                        if (submenuDropdown) {
                            submenuDropdown.style.opacity = '0';
                            submenuDropdown.style.visibility = 'hidden';
                            submenuDropdown.style.transform = 'translateX(-10px)';
                        }
                    }
                }, 150);
            });
        });
    }
    
    // Handle window resize to switch between hover and click modes
    window.addEventListener('resize', function() {
        if (window.innerWidth <= 768) {
            // Remove hover event listeners for mobile
            dropdownItems.forEach(item => {
                item.removeEventListener('mouseenter', item._hoverHandler);
                item.removeEventListener('mouseleave', item._leaveHandler);
            });
            
            submenuItems.forEach(submenu => {
                submenu.removeEventListener('mouseenter', submenu._hoverHandler);
                submenu.removeEventListener('mouseleave', submenu._leaveHandler);
            });
        } else {
            // Add hover event listeners for desktop
            dropdownItems.forEach(item => {
                if (!item._hoverHandler) {
                    item._hoverHandler = function() {
                        dropdownItems.forEach(other => {
                            if (other !== item) {
                                other.classList.remove('active');
                                const submenus = other.querySelectorAll('.dropdown-submenu');
                                submenus.forEach(submenu => submenu.classList.remove('active'));
                            }
                        });
                    };
                    
                    item._leaveHandler = function() {
                        setTimeout(() => {
                            if (!item.matches(':hover')) {
                                item.classList.remove('active');
                                const submenus = item.querySelectorAll('.dropdown-submenu');
                                submenus.forEach(submenu => submenu.classList.remove('active'));
                            }
                        }, 100);
                    };
                    
                    item.addEventListener('mouseenter', item._hoverHandler);
                    item.addEventListener('mouseleave', item._leaveHandler);
                }
            });
            
            submenuItems.forEach(submenu => {
                if (!submenu._hoverHandler) {
                    submenu._hoverHandler = function() {
                        const parentDropdown = submenu.closest('.dropdown');
                        if (parentDropdown) {
                            const siblingSubmenus = parentDropdown.querySelectorAll('.dropdown-submenu');
                            siblingSubmenus.forEach(sibling => {
                                if (sibling !== submenu) {
                                    sibling.classList.remove('active');
                                    // Hide sibling submenus
                                    const siblingSubmenu = sibling.querySelector('.dropdown-menu');
                                    if (siblingSubmenu) {
                                        siblingSubmenu.style.opacity = '0';
                                        siblingSubmenu.style.visibility = 'hidden';
                                        siblingSubmenu.style.transform = 'translateX(-10px)';
                                    }
                                }
                            });
                        }
                        
                        // Show current submenu
                        const submenuDropdown = submenu.querySelector('.dropdown-menu');
                        if (submenuDropdown) {
                            submenuDropdown.style.opacity = '1';
                            submenuDropdown.style.visibility = 'visible';
                            submenuDropdown.style.transform = 'translateX(0)';
                        }
                    };
                    
                    submenu._leaveHandler = function() {
                        setTimeout(() => {
                            if (!submenu.matches(':hover')) {
                                submenu.classList.remove('active');
                                // Hide submenu
                                const submenuDropdown = submenu.querySelector('.dropdown-menu');
                                if (submenuDropdown) {
                                    submenuDropdown.style.opacity = '0';
                                    submenuDropdown.style.visibility = 'hidden';
                                    submenuDropdown.style.transform = 'translateX(-10px)';
                                }
                            }
                        }, 100);
                    };
                    
                    submenu.addEventListener('mouseenter', submenu._hoverHandler);
                    submenu.addEventListener('mouseleave', submenu._leaveHandler);
                }
            });
        }
    });
    
    // Initialize based on current screen size
    if (window.innerWidth > 768) {
        // Trigger resize event to set up desktop hover handlers
        window.dispatchEvent(new Event('resize'));
    }
}

// Login form functionality
function initializeLoginForm() {
    const loginForm = document.querySelector('.login-form form');
    
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            if (username && password) {
                // Simulate login process
                showNotification('Login successful! Redirecting...', 'success');
                
                setTimeout(() => {
                    // In a real application, you would redirect to the dashboard
                    console.log('Redirecting to dashboard...');
                }, 2000);
            } else {
                showNotification('Please enter both username and password.', 'error');
            }
        });
    }
}

// Notification system
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    // Create new notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span class="notification-message">${message}</span>
            <button class="notification-close">&times;</button>
        </div>
    `;
    
    // Add styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#f44336' : '#2196F3'};
        color: white;
        padding: 15px 20px;
        border-radius: 5px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        z-index: 10000;
        transform: translateX(100%);
        transition: transform 0.3s ease;
        min-width: 300px;
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Slide in
    setTimeout(() => {
        notification.style.transform = 'translateX(0)';
    }, 100);
    
    // Add close functionality
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => notification.remove(), 300);
    });
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

// Virtual Assistant functionality
document.addEventListener('DOMContentLoaded', function() {
    const assistantBtn = document.querySelector('.assistant-btn');
    
    if (assistantBtn) {
        assistantBtn.addEventListener('click', function() {
            showNotification('Virtual Assistant feature coming soon! This will provide help with navigation and course assistance.', 'info');
        });
    }
});

// Smooth scrolling for anchor links
document.addEventListener('DOMContentLoaded', function() {
    const links = document.querySelectorAll('a[href^="#"]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

// Global function to close all mobile dropdowns
window.closeAllMobileDropdowns = function() {
    const mobileDropdownItems = document.querySelectorAll('.mobile-nav-menu .nav-item.dropdown');
    mobileDropdownItems.forEach(item => {
        item.classList.remove('active');
    });
    console.log('All mobile dropdowns closed');
};

// Global function for hamburger menu
window.toggleMenu = function() {
    const mobileNav = document.getElementById('mobileNav');
    const hamburger = document.getElementById('hamburger');
    
    console.log('toggleMenu called');
    console.log('mobileNav:', mobileNav);
    console.log('hamburger:', hamburger);
    
    if (mobileNav && hamburger) {
        mobileNav.classList.toggle('active');
        hamburger.classList.toggle('active');
        
        console.log('Mobile menu active:', mobileNav.classList.contains('active'));
        
        // Prevent body scroll when menu is open
        if (mobileNav.classList.contains('active')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
            // Close all dropdowns when closing the mobile menu
            closeAllMobileDropdowns();
        }
        
        // Test dropdown functionality after menu opens
        if (mobileNav.classList.contains('active')) {
            setTimeout(() => {
                const mobileDropdownItems = document.querySelectorAll('.mobile-nav-menu .nav-item.dropdown');
                console.log('Mobile dropdown items found:', mobileDropdownItems.length);
                mobileDropdownItems.forEach((item, index) => {
                    console.log(`Dropdown ${index + 1}:`, item);
                });
            }, 100);
        }
    } else {
        console.error('Elements not found! mobileNav:', mobileNav, 'hamburger:', hamburger);
    }
}





// Mobile dropdown functionality
function initializeMobileDropdowns() {
    console.log('initializeMobileDropdowns called');
    
    // Get all mobile dropdown toggles
    const mobileDropdownToggles = document.querySelectorAll('.mobile-nav-menu .dropdown-toggle');
    
    console.log('Found mobile dropdown toggles:', mobileDropdownToggles.length);
    mobileDropdownToggles.forEach((toggle, index) => {
        console.log(`Dropdown ${index + 1}:`, toggle.textContent.trim());
        
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const dropdownItem = this.closest('.nav-item.dropdown');
            
            console.log('Mobile dropdown clicked:', dropdownItem);
            console.log('Dropdown text:', this.textContent.trim());
            
            // Toggle current dropdown (don't close others)
            dropdownItem.classList.toggle('active');
            
            console.log('Dropdown active state:', dropdownItem.classList.contains('active'));
        });
    });
    
    console.log('Direct event listeners set up for mobile dropdowns');
}

// Initialize hamburger menu functionality
function initializeHamburgerMenu() {
    const hamburger = document.getElementById('hamburger');
    const mobileNav = document.getElementById('mobileNav');
    
    console.log('initializeHamburgerMenu called');
    console.log('hamburger:', hamburger);
    console.log('mobileNav:', mobileNav);
    
    if (hamburger && mobileNav) {
        // Remove existing onclick attribute and add event listener
        hamburger.removeAttribute('onclick');
        
        // Add click event listener
        hamburger.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Hamburger clicked via event listener!');
            toggleMenu();
        });
        
        console.log('Event listeners added to hamburger');
    } else {
        console.error('Hamburger or mobile nav not found during initialization');
    }
}

// Close mobile menu when clicking on a link
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.nav-link');
    const mobileNav = document.getElementById('mobileNav');
    const hamburger = document.querySelector('.hamburger');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Don't close menu if clicking on dropdown toggle
            if (e.target.closest('.dropdown-toggle')) {
                return;
            }
            
            // If clicking on Home link, close all dropdowns
            if (this.textContent.trim() === 'Home') {
                closeAllMobileDropdowns();
            }
            
            if (window.innerWidth <= 1024) {
                mobileNav.classList.remove('active');
                hamburger.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.main-nav') && window.innerWidth <= 1024) {
            mobileNav.classList.remove('active');
            hamburger.classList.remove('active');
            document.body.style.overflow = '';
            
            // Close all dropdowns when clicking outside
            closeAllMobileDropdowns();
        }
    });
    
    // Close menu when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && window.innerWidth <= 1024) {
            mobileNav.classList.remove('active');
            hamburger.classList.remove('active');
            document.body.style.overflow = '';
            
            // Close all dropdowns when pressing Escape
            closeAllMobileDropdowns();
        }
    });
    
    // Handle window resize to close menu when switching to desktop
    window.addEventListener('resize', function() {
        const hamburger = document.getElementById('hamburger');
        
        if (window.innerWidth > 1024) {
            mobileNav.classList.remove('active');
            hamburger.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
});

// Add loading animation
window.addEventListener('load', function() {
    const loader = document.querySelector('.loader');
    if (loader) {
        loader.style.opacity = '0';
        setTimeout(() => loader.remove(), 500);
    }
});

// Feature item hover effects
document.addEventListener('DOMContentLoaded', function() {
    const featureItems = document.querySelectorAll('.feature-item');
    
    featureItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});

// Quick links functionality
document.addEventListener('DOMContentLoaded', function() {
    const quickLinks = document.querySelectorAll('.quick-links a, .sidebar-nav a');
    
    quickLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const linkText = this.textContent.trim();
            showNotification(`${linkText} feature will be available soon. Stay tuned for updates!`, 'info');
        });
    });
});

// Social media links functionality - Removed preventDefault to allow actual link navigation
// The social media links now work properly with their href attributes and target="_blank"

// User Profile Toggle Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize user profile toggles
    initializeUserProfileToggles();
});

function initializeUserProfileToggles() {
    // Profile dropdown toggle
    const profileToggles = document.querySelectorAll('.profile-dropdown-toggle');
    
    profileToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Find the closest dropdown
            const userProfile = this.closest('.user-profile');
            const dropdown = userProfile ? userProfile.querySelector('.profile-dropdown') : null;
            
            // Close all other dropdowns first
            document.querySelectorAll('.profile-dropdown').forEach(d => {
                if (d !== dropdown) {
                    d.classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            if (dropdown) {
                dropdown.classList.toggle('active');
                this.classList.toggle('active');
            }
        });
    });
    
    // Also allow clicking the entire profile area to toggle dropdown
    const profileAreas = document.querySelectorAll('.user-profile');
    
    profileAreas.forEach(area => {
        area.addEventListener('click', function(e) {
            // Don't trigger if clicking on dropdown items
            if (e.target.closest('.dropdown-menu')) {
                return;
            }
            
            const dropdown = this.querySelector('.profile-dropdown');
            const toggle = this.querySelector('.profile-dropdown-toggle');
            
            if (dropdown && toggle) {
                dropdown.classList.toggle('active');
                toggle.classList.toggle('active');
            }
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.user-profile')) {
            closeAllDropdowns();
        }
    });
    
    // Close dropdowns when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllDropdowns();
        }
    });
}

function closeAllDropdowns() {
    // Close all profile dropdowns
    const dropdowns = document.querySelectorAll('.profile-dropdown');
    const toggles = document.querySelectorAll('.profile-dropdown-toggle');
    
    dropdowns.forEach(dropdown => {
        dropdown.classList.remove('active');
    });
    
    toggles.forEach(toggle => {
        toggle.classList.remove('active');
    });
}

// Add hover effects for dropdown items
document.addEventListener('DOMContentLoaded', function() {
    const dropdownItems = document.querySelectorAll('.dropdown-item');
    
    dropdownItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(5px)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
});