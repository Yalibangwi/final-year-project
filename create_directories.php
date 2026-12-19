<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Base upload directory
$base_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

// Create base uploads directory first
if (!file_exists($base_dir)) {
    if (!mkdir($base_dir, 0755)) {
        die("Failed to create base uploads directory\n");
    }
    echo "Created base directory: uploads\n";
}

// Subdirectories to create
$directories = [
    'profile_images',
    'payment_screenshots',
    'documents',
    'temp'
];

// Create each subdirectory
foreach ($directories as $dir) {
    $full_path = $base_dir . DIRECTORY_SEPARATOR . $dir;
    if (!file_exists($full_path)) {
        if (mkdir($full_path, 0755, true)) {
            echo "Created directory: uploads/$dir\n";
        } else {
            echo "Failed to create directory: uploads/$dir\n";
        }
    } else {
        echo "Directory already exists: uploads/$dir\n";
    }
}

// Verify all directories exist and are writable
$all_ok = true;
foreach ($directories as $dir) {
    $full_path = $base_dir . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($full_path)) {
        echo "ERROR: Directory does not exist: uploads/$dir\n";
        $all_ok = false;
    } elseif (!is_writable($full_path)) {
        echo "ERROR: Directory is not writable: uploads/$dir\n";
        $all_ok = false;
    }
}

if ($all_ok) {
    echo "\nAll directories created and writable successfully!\n";
    echo "You can now upload files to:\n";
    foreach ($directories as $dir) {
        echo "- uploads/$dir\n";
    }
} else {
    echo "\nThere were some issues creating the directories.\n";
    echo "Please check the permissions and try again.\n";
}
?>
