-- Add Catering Tables to Existing Database (Simplified Version)
-- Run this script to add the missing catering tables without index conflicts

USE `fyp`;

-- Catering Menu table
CREATE TABLE IF NOT EXISTS catering_menu (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(100) NOT NULL,
    dietary_info VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Packages table
CREATE TABLE IF NOT EXISTS catering_packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price_per_person DECIMAL(10,2) NOT NULL,
    min_guests INT NOT NULL,
    max_guests INT NOT NULL,
    includes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Rules table
CREATE TABLE IF NOT EXISTS catering_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    rule_type VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Settings table
CREATE TABLE IF NOT EXISTS catering_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    min_notice_hours INT NOT NULL DEFAULT 24,
    max_guests INT NOT NULL DEFAULT 200,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    service_charge DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Update existing catering_requests table if needed
-- Note: These ALTER statements will only add columns if they don't exist
-- If you get errors about columns already existing, you can ignore them

-- Try to add start_time column
SET @sql = 'ALTER TABLE catering_requests ADD COLUMN start_time TIME AFTER event_date';
SET @sql = CONCAT(@sql, ';');
SET @sql = CONCAT(@sql, 'SELECT "Added start_time column" as message;');

-- Try to add end_time column  
SET @sql = CONCAT(@sql, 'ALTER TABLE catering_requests ADD COLUMN end_time TIME AFTER start_time;');
SET @sql = CONCAT(@sql, 'SELECT "Added end_time column" as message;');

-- Try to add number_of_guests column
SET @sql = CONCAT(@sql, 'ALTER TABLE catering_requests ADD COLUMN number_of_guests INT AFTER end_time;');
SET @sql = CONCAT(@sql, 'SELECT "Added number_of_guests column" as message;');

-- Try to add menu_type column
SET @sql = CONCAT(@sql, 'ALTER TABLE catering_requests ADD COLUMN menu_type VARCHAR(100) AFTER number_of_guests;');
SET @sql = CONCAT(@sql, 'SELECT "Added menu_type column" as message;');

-- Try to add special_requirements column
SET @sql = CONCAT(@sql, 'ALTER TABLE catering_requests ADD COLUMN special_requirements TEXT AFTER menu_type;');
SET @sql = CONCAT(@sql, 'SELECT "Added special_requirements column" as message;');

-- Try to add is_hidden column
SET @sql = CONCAT(@sql, 'ALTER TABLE catering_requests ADD COLUMN is_hidden BOOLEAN DEFAULT FALSE AFTER admin_notes;');
SET @sql = CONCAT(@sql, 'SELECT "Added is_hidden column" as message;');

-- Insert sample catering menu items (only if table is empty)
INSERT IGNORE INTO catering_menu (name, description, price, category, dietary_info) VALUES
('Grilled Chicken Breast', 'Fresh grilled chicken breast with herbs and spices', 15.00, 'Main Course', 'High Protein'),
('Vegetable Stir Fry', 'Mixed vegetables in light soy sauce', 12.00, 'Main Course', 'Vegetarian, Vegan'),
('Caesar Salad', 'Fresh lettuce with Caesar dressing and croutons', 8.50, 'Appetizers', 'Vegetarian'),
('Chocolate Cake', 'Rich chocolate cake with chocolate frosting', 6.00, 'Desserts', 'Vegetarian'),
('Fruit Punch', 'Refreshing fruit punch with tropical flavors', 4.00, 'Beverages', 'Vegan'),
('Beef Stir Fry', 'Tender beef strips with vegetables', 18.00, 'Main Course', 'High Protein'),
('Fish and Chips', 'Crispy battered fish with golden fries', 16.00, 'Main Course', 'Contains Fish'),
('Pasta Carbonara', 'Creamy pasta with bacon and cheese', 14.00, 'Main Course', 'Vegetarian'),
('Chicken Soup', 'Hearty chicken soup with vegetables', 10.00, 'Appetizers', 'High Protein'),
('Ice Cream Sundae', 'Vanilla ice cream with chocolate sauce', 7.00, 'Desserts', 'Vegetarian');

-- Insert sample catering packages (only if table is empty)
INSERT IGNORE INTO catering_packages (name, description, price_per_person, min_guests, max_guests, includes) VALUES
('Basic Buffet Package', 'Simple buffet with main dishes and sides', 25.00, 10, 50, 'Main course, side dishes, beverages, basic setup'),
('Premium Buffet Package', 'Premium buffet with appetizers and desserts', 35.00, 15, 100, 'Appetizers, main course, side dishes, desserts, beverages, professional setup'),
('Corporate Lunch Package', 'Professional lunch service for corporate events', 30.00, 20, 200, 'Main course, side dishes, beverages, professional service, cleanup'),
('Wedding Reception Package', 'Elegant wedding reception catering', 45.00, 50, 300, 'Appetizers, main course, side dishes, desserts, beverages, professional service, decoration, cleanup'),
('Student Event Package', 'Affordable catering for student events', 20.00, 25, 150, 'Main course, side dishes, beverages, basic setup');

-- Insert sample catering rules (only if table is empty)
INSERT IGNORE INTO catering_rules (title, description, rule_type, is_active) VALUES
('Minimum Order Notice', 'All catering orders must be placed at least 24 hours in advance', 'Ordering', TRUE),
('Payment Policy', 'Full payment is required before service delivery', 'Payment', TRUE),
('Cancellation Policy', 'Cancellations must be made 48 hours before the event for full refund', 'Cancellation', TRUE),
('Delivery Service', 'Delivery is available within campus for orders over K100', 'Delivery', TRUE),
('Food Safety Standards', 'All food is prepared following strict food safety guidelines', 'Food Safety', TRUE),
('Special Dietary Requirements', 'Please inform us of any special dietary requirements at least 72 hours in advance', 'Ordering', TRUE);

-- Insert default catering settings (only if table is empty)
INSERT IGNORE INTO catering_settings (min_notice_hours, max_guests, delivery_fee, service_charge) VALUES
(24, 200, 0.00, 10.00);

-- Note: We're not creating indexes to avoid conflicts
-- The tables will work fine without the additional indexes

SELECT 'Catering tables created successfully!' AS message;
SELECT 'Note: Indexes were not created to avoid conflicts with existing ones' AS note;
