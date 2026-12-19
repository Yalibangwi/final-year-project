<?php include 'header.php'; ?>

<!-- Google Fonts for Hero Text -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- 4. Hero Banner / Image Slider -->
<section class="hero-slider">
    <div class="slider-container">
        <div class="slide active">
            <div class="slide-bg slide-1"></div>
            <div class="slide-overlay">
                <h2 class="hero-text">Promoting e-learning as a modern way of learning</h2>
            </div>
        </div>
        <div class="slide">
            <div class="slide-bg slide-2"></div>
            <div class="slide-overlay">
                <h2 class="hero-text">Empowering Students Through Digital Education</h2>
            </div>
        </div>
        <div class="slide">
            <div class="slide-bg slide-3"></div>
            <div class="slide-overlay">
                <h2 class="hero-text">Excellence in Online Learning and Teaching</h2>
            </div>
        </div>
    </div>
    <button class="slider-btn prev-btn" onclick="changeSlide(-1)">
        <i class="fas fa-chevron-left"></i>
    </button>
    <button class="slider-btn next-btn" onclick="changeSlide(1)">
        <i class="fas fa-chevron-right"></i>
    </button>
    <div class="slider-dots">
        <span class="dot active" onclick="currentSlide(1)"></span>
        <span class="dot" onclick="currentSlide(2)"></span>
        <span class="dot" onclick="currentSlide(3)"></span>
    </div>
</section>

<!-- Main Content Area -->
<div class="main-content">
    <div class="container">
                 <div class="content-wrapper">
             <!-- 5. Left Sidebar -->
             <aside class="sidebar">
                 <div class="sidebar-widget">
                     <div class="navigation-header-bar">
                         <i class="fas fa-compass"></i>
                         <h3>Quick Navigation</h3>
                     </div>
                     <hr class="navigation-separator">
                     <div class="navigation-content">
                         <ul class="sidebar-nav">
                             <li><a href="#"><i class="fas fa-home"></i> Dashboard</a></li>
                             <li><a href="#"><i class="fas fa-book"></i> Courses</a></li>
                             <li><a href="#"><i class="fas fa-calendar"></i> Schedule</a></li>
                             <li><a href="#"><i class="fas fa-users"></i> Students</a></li>
                             <li><a href="#"><i class="fas fa-chart-bar"></i> Reports</a></li>
                         </ul>
                     </div>
                 </div>
                 
                 <div class="sidebar-widget">
                     <div class="assistant-header-bar">
                         <i class="fas fa-robot"></i>
                         <h3>Virtual Assistant</h3>
                     </div>
                     <hr class="assistant-separator">
                     <div class="assistant-content">
                         <button class="assistant-btn">
                             <i class="fas fa-robot"></i>
                             Start Chat
                         </button>
                     </div>
                 </div>
             </aside>

            <!-- Main Content -->
            <main class="main-section">
                <!-- 6. Moodle Information Section -->
                <section class="moodle-info">
                    <h2>Welcome to our e-Learning Platform</h2>
                    <p>
                        Our e-Learning platform is powered by Moodle, a robust and user-friendly Learning Management System 
                        that enables effective online education delivery. Moodle provides a comprehensive suite of tools for 
                        course management, student engagement, and assessment delivery.
                    </p>
                    <p>
                        Through this platform, students can access course materials, participate in discussions, submit 
                        assignments, and take quizzes from anywhere with an internet connection. Faculty members can create 
                        interactive content, track student progress, and provide timely feedback.
                    </p>
                    <p>
                        For additional support and resources, visit our 
                        <a href="#" class="clt-link">Centre for Learning and Teaching</a> 
                        which provides comprehensive guidance for both students and staff on maximizing the potential of 
                        digital learning tools.
                    </p>
                    <div class="features">
                        <div class="feature-item">
                            <i class="fas fa-laptop"></i>
                            <h4>Online Courses</h4>
                            <p>Access your courses anytime, anywhere</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-comments"></i>
                            <h4>Interactive Forums</h4>
                            <p>Engage with peers and instructors</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-file-alt"></i>
                            <h4>Digital Resources</h4>
                            <p>Download materials and assignments</p>
                        </div>
                    </div>
                </section>
            </main>

                                      <!-- 7. Right Sidebar -->
             <aside class="right-sidebar">
                 <div class="sidebar-widget">
                     <div class="calendar-header-bar">
                         <i class="fas fa-calendar"></i>
                         <h3>Calendar</h3>
                     </div>
                     <hr class="calendar-separator">
                     <div class="calendar">
                         <div class="calendar-header">
                             <button class="calendar-nav" onclick="changeMonth(-1)">‹</button>
                             <span class="calendar-title" id="calendarTitle">AUGUST 2025</span>
                             <button class="calendar-nav" onclick="changeMonth(1)">›</button>
                         </div>
                         <div class="calendar-grid" id="calendarGrid">
                             <div class="calendar-day-header">Mon</div>
                             <div class="calendar-day-header">Tue</div>
                             <div class="calendar-day-header">Wed</div>
                             <div class="calendar-day-header">Thu</div>
                             <div class="calendar-day-header">Fri</div>
                             <div class="calendar-day-header">Sat</div>
                             <div class="calendar-day-header">Sun</div>
                             <!-- Calendar days will be populated by JavaScript -->
                         </div>
                     </div>
                 </div>
                 
                 <div class="sidebar-widget">
                     <div class="quick-links-header-bar">
                         <i class="fas fa-link"></i>
                         <h3>Quick Links</h3>
                     </div>
                     <hr class="quick-links-separator">
                     <div class="quick-links-content">
                         <ul>
                             <li><a href="#">Course Catalog</a></li>
                             <li><a href="#">Academic Calendar</a></li>
                             <li><a href="#">Student Portal</a></li>
                             <li><a href="#">Library Resources</a></li>
                             <li><a href="#">IT Support</a></li>
                         </ul>
                     </div>
                 </div>
             </aside>
        </div>
    </div>
</div>

<style>
    /* Main Content Styles */
    .main-content {
        padding: 20px 0;
        background-color: #f5f5f5;
        min-height: calc(100vh - 202px);
    }

    .container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 0 25px;
    }

    .content-wrapper {
        display: grid;
        grid-template-columns: 250px 1fr 380px;
        gap: 35px;
        align-items: start;
    }

    /* Position sidebars on left and right */
    .sidebar {
        grid-column: 1;
    }

    .main-section {
        grid-column: 2;
    }

    .right-sidebar {
        grid-column: 3;
    }

    /* Hero Slider Styles */
    .hero-slider {
        position: relative;
        height: 400px;
        overflow: hidden;
        margin-bottom: 20px;
    }

    .slider-container {
        position: relative;
        width: 100%;
        height: 100%;
    }

    .slide {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        transition: opacity 0.5s ease-in-out;
    }

    .slide.active {
        opacity: 1;
    }

    .slide-bg {
        width: 100%;
        height: 100%;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }

    .slide-1 {
        background-image: url('./images/background.jpg');
    }

    .slide-2 {
        background-image: url('./images/background1.jpg');
    }

    .slide-3 {
        background-image: url('./images/background.jpg');
    }

    .slide-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(107, 102, 102, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    .hero-text {
        color: white;
        font-size: 2.5rem;
        font-weight: bold;
        font-style: normal;
        font-family: 'Dancing Script', cursive, 'Brush Script MT', serif;
        text-shadow: 4px 4px 8px rgba(0, 0, 0, 0.7);
        max-width: 800px;
        padding: 0 20px;
        text-align: center;
        letter-spacing: 1px;
        line-height: 1.2;
    }

    .slider-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(247, 238, 238, 0.5);
        color: dark-gray;
        border: none;
        padding: 15px;
        cursor: pointer;
        font-size: 18px;
        transition: background 0.3s ease;
    }

    .slider-btn:hover {
        background: rgba(247, 238, 238, 0.5);
    }

    .prev-btn {
        left: 20px;
    }

    .next-btn {
        right: 20px;
    }

    .slider-dots {
        position: absolute;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 10px;
    }

    .dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.5);
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .dot.active {
        background: white;
    }

    /* Sidebar Styles */
    .sidebar, .right-sidebar {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        overflow: hidden;
        margin: 10px 0;
        padding: 12px;
        flex-shrink: 0; /* Prevents sidebars from shrinking */
    }

    .sidebar-widget {
        background: #fafafa;
        border-radius: 10px;
        border: 1px solid #e9ecef;
        padding: 4px;
        margin-bottom: 15px;
    }

    .navigation-header-bar, .assistant-header-bar, .calendar-header-bar, .quick-links-header-bar {
        background:rgb(16, 131, 247);
        color: white;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        border-radius: 10px 10px 0 0;
    }

    .navigation-header-bar h3, .assistant-header-bar h3, .calendar-header-bar h3, .quick-links-header-bar h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }

    .navigation-separator, .assistant-separator, .calendar-separator, .quick-links-separator {
        border: none;
        height: 4px;
        background: linear-gradient(to right, #f39c12, #3498db);
        margin: 0;
    }

    .navigation-content, .assistant-content, .quick-links-content {
        padding: 20px;
    }

    .sidebar-nav {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-nav li {
        margin-bottom: 12px;
    }

    .sidebar-nav a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        color: #333;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-size: 15px;
        font-weight: 500;
    }

    .sidebar-nav a:hover {
        background: #f8f9fa;
        color: #3498db;
    }

    .assistant-btn {
        width: 100%;
        padding: 12px 18px;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        box-shadow: 0 3px 12px rgba(52, 152, 219, 0.4);
    }

    .assistant-btn:hover {
        background: #2980b9;
    }

    /* Main Section Styles */
    .main-section {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        padding: 40px 50px;
        margin: 20px 0;
        min-width: 0; /* Allows the section to expand properly */
    }

    .moodle-info h2 {
        color: #2c3e50;
        margin-bottom: 30px;
        font-size: 32px;
        font-weight: 700;
        line-height: 1.3;
    }

    .moodle-info p {
        color: #555;
        line-height: 1.8;
        margin-bottom: 25px;
        font-size: 18px;
        text-align: justify;
        max-width: none; /* Allows text to use full width */
    }

    .clt-link {
        color: #3498db;
        text-decoration: none;
        font-weight: 600;
    }

    .clt-link:hover {
        text-decoration: underline;
    }

    .features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
        margin-top: 40px;
        padding-top: 30px;
        border-top: 2px solid #e9ecef;
    }

    .feature-item {
        text-align: center;
        padding: 30px 25px;
        background: #f8f9fa;
        border-radius: 12px;
        transition: transform 0.3s ease;
        border: 1px solid #e9ecef;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }

    .feature-item:hover {
        transform: translateY(-5px);
    }

    .feature-item i {
        font-size: 3rem;
        color: #3498db;
        margin-bottom: 20px;
    }

    .feature-item h4 {
        color: #2c3e50;
        margin-bottom: 15px;
        font-size: 20px;
        font-weight: 600;
    }

    .feature-item p {
        color: #666;
        font-size: 16px;
        margin: 0;
        line-height: 1.6;
    }

    /* Calendar Styles */
    .calendar {
        padding: 25px;
        min-height: 350px;
    }

    .calendar-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding: 0 10px;
    }

    .calendar-nav {
        background: none;
        border: none;
        font-size: 18px;
        cursor: pointer;
        color: #333;
        padding: 6px;
        min-width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: all 0.3s ease;
    }

    .calendar-nav:hover {
        color: #3498db;
        background-color: #f8f9fa;
    }

    .calendar-title {
        font-weight: 600;
        color: #2c3e50;
        font-size: 15px;
        text-align: center;
        flex: 1;
        margin: 0 12px;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
        min-height: 280px;
    }

    .calendar-day-header {
        text-align: center;
        padding: 12px 6px;
        font-weight: 600;
        color: #666;
        font-size: 14px;
        min-height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .calendar-day {
        text-align: center;
        padding: 12px 6px;
        font-size: 14px;
        cursor: pointer;
        border-radius: 8px;
        transition: all 0.3s ease;
        margin: 2px;
        min-height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .calendar-day.current-month {
        color: #333;
        font-weight: 500;
    }

    .calendar-day.other-month {
        color: #ccc;
    }

    .calendar-day.today {
        background-color: #3498db;
        color: white;
        font-weight: bold;
    }

    .calendar-day:hover {
        background-color: #f0f0f0;
    }

    .calendar-day.today:hover {
        background-color: #2980b9;
    }

    /* Quick Links Styles */
    .quick-links-content ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .quick-links-content li {
        margin-bottom: 10px;
    }

    .quick-links-content a {
        display: block;
        padding: 12px 16px;
        color: #333;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-size: 15px;
        font-weight: 500;
        border: 1px solid transparent;
    }

    .quick-links-content a:hover {
        background: #f8f9fa;
        color: #3498db;
    }

    /* Responsive Design */
    @media (max-width: 1024px) {
        .content-wrapper {
            grid-template-columns: 1fr;
            gap: 25px;
        }

        .sidebar, .right-sidebar {
            grid-column: 1;
            order: 2;
            padding: 20px;
        }

        .main-section {
            grid-column: 1;
            order: 1;
            padding: 35px 40px;
        }

        .hero-text {
            font-size: 2rem;
        }
    }

    @media (max-width: 768px) {
        .hero-slider {
            height: 300px;
        }

        .hero-text {
            font-size: 1.5rem;
        }

        .main-section {
            padding: 25px 30px;
        }

        .features {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .content-wrapper {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .sidebar, .right-sidebar {
            grid-column: 1;
            order: 2;
            padding: 15px;
        }

        .main-section {
            grid-column: 1;
            order: 1;
        }
    }

    @media (max-width: 480px) {
        .hero-slider {
            height: 250px;
        }

        .hero-text {
            font-size: 1.3rem;
        }

        .main-section {
            padding: 20px 25px;
        }

        .moodle-info h2 {
            font-size: 26px;
            margin-bottom: 20px;
        }

        .moodle-info p {
            font-size: 16px;
            margin-bottom: 20px;
        }

        .features {
            margin-top: 30px;
            padding-top: 25px;
        }
    }
</style>

<script>
    // Slider functionality
    let currentSlideIndex = 0;
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.dot');

    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        dots.forEach(dot => dot.classList.remove('active'));
        
        slides[index].classList.add('active');
        dots[index].classList.add('active');
    }

    function changeSlide(direction) {
        currentSlideIndex += direction;
        
        if (currentSlideIndex >= slides.length) {
            currentSlideIndex = 0;
        } else if (currentSlideIndex < 0) {
            currentSlideIndex = slides.length - 1;
        }
        
        showSlide(currentSlideIndex);
    }

    function currentSlide(index) {
        currentSlideIndex = index - 1;
        showSlide(currentSlideIndex);
    }

    // Auto-advance slides
    setInterval(() => {
        changeSlide(1);
    }, 5000);

    // Calendar functionality
    let currentDate = new Date();
    let currentMonth = currentDate.getMonth();
    let currentYear = currentDate.getFullYear();

    function generateCalendar(month, year) {
        const calendarGrid = document.getElementById('calendarGrid');
        const calendarTitle = document.getElementById('calendarTitle');
        
        // Clear existing calendar days (keep headers)
        const headers = calendarGrid.querySelectorAll('.calendar-day-header');
        calendarGrid.innerHTML = '';
        headers.forEach(header => calendarGrid.appendChild(header));
        
        // Set calendar title
        const monthNames = [
            'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
            'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'
        ];
        calendarTitle.textContent = `${monthNames[month]} ${year}`;
        
        // Get first day of month and number of days
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const startDate = new Date(firstDay);
        startDate.setDate(startDate.getDate() - firstDay.getDay());
        
        // Generate calendar days
        for (let i = 0; i < 42; i++) {
            const dayElement = document.createElement('div');
            dayElement.className = 'calendar-day';
            
            const currentDay = new Date(startDate);
            currentDay.setDate(startDate.getDate() + i);
            
            dayElement.textContent = currentDay.getDate();
            
            // Style current month days
            if (currentDay.getMonth() === month) {
                dayElement.classList.add('current-month');
                
                // Highlight today
                if (currentDay.toDateString() === new Date().toDateString()) {
                    dayElement.classList.add('today');
                }
            } else {
                dayElement.classList.add('other-month');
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

    // Initialize calendar
    document.addEventListener('DOMContentLoaded', function() {
        generateCalendar(currentMonth, currentYear);
    });
</script>

<?php include 'footer.php'; ?>
