    <!-- Footer Border -->
    <div class="footer-border"></div>
    
    <!-- Footer Content -->
    <footer class="footer-container">
        <div class="footer-content">
            <!-- About Column -->
            <div class="footer-column">
                <h3>About</h3>
                <p>A national and leading University in Papua New Guinea. Open to all, serving society through our quality of research, teaching, learning and community service in a Christian environment.</p>
            </div>
            
            <!-- Contact Column -->
            <div class="footer-column">
                <h3>Contact</h3>
                <div class="contact-info">
                    <div class="contact-item">
                        <span>DWU Madang Campus |</span>
                        <i class="fas fa-building"></i>
                        <span>PO Box 483, Madang, Papua New Guinea</span>
                    </div>
                    <div class="contact-item">
                        <span>4222937 Fax: 4222812</span>
                        <i class="fas fa-phone"></i>
                        <a href="mailto:info@dwu.ac.pg">info@dwu.ac.pg</a>
                        <i class="fas fa-globe"></i>
                        <a href="https://www.dwu.ac.pg" target="_blank">www.dwu.ac.pg</a>
                    </div>
                    <div class="contact-item">
                        <a href="https://intranet.dwu.ac.pg" target="_blank">intranet.dwu.ac.pg</a>
                    </div>
                </div>
            </div>
            
            <!-- Support Column -->
            <div class="footer-column">
                <h3>Support</h3>
                <div class="support-text">
                    <p>Copyright © 2025 Divine Word University. All Rights Reserved. Maintained by</p>
                    <p><a href="#">Centre for Learning and Teaching</a></p>
                </div>
            </div>
        </div>
    </footer>

    <style>
        :root {
            --dark-blue-grey: #2c3e50;
            --dark-green: #1e4d2b;
            --yellow: #f39c12;
            --white: #ffffff;
            --light-grey: #95a5a6;
            --blue: #3498db;
            --orange: #e67e22;
            --footer-bg: #2C313A;
        }
        
        /* Footer Border */
        .footer-border {
            height: 4px;
            background: linear-gradient(to right, var(--yellow) 0%, var(--yellow) 50%, var(--blue) 50%, var(--blue) 100%);
        }
        
        .footer-border::before {
            content: '';
            display: block;
            height: 2px;
            background-color: var(--yellow);
        }
        
        .footer-border::after {
            content: '';
            display: block;
            height: 2px;
            background-color: var(--blue);
        }
        
        /* Footer Container */
        .footer-container {
            background-color: var(--footer-bg);
            padding: 25px 80px;
            max-width: none;
            margin: 0;
            width: 100%;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 30px;
        }
        
        /* Footer Columns */
        .footer-column {
            text-align: center;
        }
        
        .footer-column h3 {
            color: var(--white);
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .footer-column p {
            color: var(--light-grey);
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        
        .footer-column a {
            color: var(--blue);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-column a:hover {
            color: var(--yellow);
        }
        
        /* Contact Information */
        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: var(--light-grey);
            font-size: 13px;
        }
        
        .contact-item i {
            font-size: 12px;
            color: var(--light-grey);
            width: 16px;
            text-align: center;
        }
        
        .contact-item a {
            color: var(--blue);
            text-decoration: none;
        }
        
        .contact-item a:hover {
            color: var(--yellow);
        }
        
        /* Support Section */
        .support-text {
            color: var(--light-grey);
            font-size: 13px;
            line-height: 1.5;
        }
        
        .support-text a {
            color: var(--blue);
            text-decoration: none;
        }
        
        .support-text a:hover {
            color: var(--yellow);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .footer-container {
                padding: 20px 30px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .footer-column h3 {
                text-align: center;
                margin-bottom: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .footer-container {
                padding: 15px 20px;
            }
            
            .footer-column h3 {
                font-size: 16px;
            }
            
            .footer-column p,
            .contact-item,
            .support-text {
                font-size: 13px;
            }
        }
    </style>
</body>
</html>
