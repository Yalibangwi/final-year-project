-- Create printing settings table
CREATE TABLE IF NOT EXISTS `printing_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create printing locations table
CREATE TABLE IF NOT EXISTS `printing_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default printing settings
INSERT INTO `printing_settings` (`setting_key`, `setting_value`) VALUES
('bw_price', '2.00'),
('color_price', '3.00'),
('allowed_document_types', '["pdf", "doc", "docx", "txt"]'),
('max_file_size_mb', '10'),
('daily_print_limit', '100'),
('monthly_print_limit', '1000'),
('max_pages_per_job', '50')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Insert some sample printing locations
INSERT INTO `printing_locations` (`name`, `address`, `is_active`) VALUES
('Main Library', 'Ground Floor, Main Library Building', 1),
('Computer Lab A', 'First Floor, Computer Science Building', 1),
('Student Center', 'Student Center, Room 101', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Add indexes for better performance
ALTER TABLE `printing_settings` ADD INDEX `idx_setting_key` (`setting_key`);
ALTER TABLE `printing_locations` ADD INDEX `idx_is_active` (`is_active`);
ALTER TABLE `printing_locations` ADD INDEX `idx_created_at` (`created_at`);
