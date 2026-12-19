-- Update catering_requests table to add new fields for better data organization
-- This script adds the new fields: additional_preferences and menu_selection

-- Add new columns to catering_requests table
ALTER TABLE catering_requests 
ADD COLUMN additional_preferences TEXT DEFAULT NULL AFTER special_requirements,
ADD COLUMN menu_selection TEXT DEFAULT NULL AFTER additional_preferences;

-- Update existing records to extract data from menu_type field
-- This will parse the existing formatted menu_type data and separate it into the new fields
UPDATE catering_requests 
SET 
    additional_preferences = CASE 
        WHEN menu_type LIKE '%ADDITIONAL PREFERENCES:%' THEN 
            TRIM(SUBSTRING(menu_type, LOCATE('ADDITIONAL PREFERENCES:', menu_type) + LENGTH('ADDITIONAL PREFERENCES:') + 1))
        ELSE NULL 
    END,
    menu_selection = CASE 
        WHEN menu_type LIKE '%Selected Menu:%' THEN 
            TRIM(SUBSTRING(menu_type, LOCATE('Selected Menu:', menu_type) + LENGTH('Selected Menu:'), 
                LOCATE('ADDITIONAL PREFERENCES:', menu_type) - LOCATE('Selected Menu:', menu_type) - LENGTH('Selected Menu:')))
        ELSE menu_type 
    END
WHERE menu_type IS NOT NULL AND menu_type != '';

-- Optional: Keep the original menu_type field for backward compatibility
-- Or you can drop it if you want: ALTER TABLE catering_requests DROP COLUMN menu_type;
