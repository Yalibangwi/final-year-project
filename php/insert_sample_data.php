<?php
require 'db.php';

// Insert sample venues
$venues = [
    ['name' => 'Conference Room A', 'location' => 'Main Building, 1st Floor', 'capacity' => 50, 'availabilityStatus' => 'available'],
    ['name' => 'Conference Room B', 'location' => 'Main Building, 2nd Floor', 'capacity' => 30, 'availabilityStatus' => 'available'],
    ['name' => 'Lecture Hall 1', 'location' => 'Academic Building, Ground Floor', 'capacity' => 100, 'availabilityStatus' => 'available'],
    ['name' => 'Lecture Hall 2', 'location' => 'Academic Building, 1st Floor', 'capacity' => 80, 'availabilityStatus' => 'available'],
    ['name' => 'Computer Lab 1', 'location' => 'IT Building, Ground Floor', 'capacity' => 25, 'availabilityStatus' => 'available'],
    ['name' => 'Computer Lab 2', 'location' => 'IT Building, 1st Floor', 'capacity' => 25, 'availabilityStatus' => 'available'],
    ['name' => 'Study Room 1', 'location' => 'Library, 1st Floor', 'capacity' => 10, 'availabilityStatus' => 'available'],
    ['name' => 'Study Room 2', 'location' => 'Library, 2nd Floor', 'capacity' => 8, 'availabilityStatus' => 'available'],
    ['name' => 'Auditorium', 'location' => 'Main Building, Ground Floor', 'capacity' => 200, 'availabilityStatus' => 'available'],
    ['name' => 'Seminar Room', 'location' => 'Research Building, 1st Floor', 'capacity' => 20, 'availabilityStatus' => 'available']
];

$stmt = $conn->prepare("INSERT INTO venues (name, location, capacity, availabilityStatus) VALUES (?, ?, ?, ?)");

foreach ($venues as $venue) {
    try {
        $stmt->execute([$venue['name'], $venue['location'], $venue['capacity'], $venue['availabilityStatus']]);
        echo "Inserted venue: " . $venue['name'] . "\n";
    } catch (Exception $e) {
        echo "Error inserting venue " . $venue['name'] . ": " . $e->getMessage() . "\n";
    }
}

// Insert sample users (with hashed passwords)
$users = [
    ['FullName' => 'John Student', 'Email' => 'john.student@student.dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'student'],
    ['FullName' => 'Jane Staff', 'Email' => 'jane.staff@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'staff'],
    ['FullName' => 'Admin User', 'Email' => 'admin@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'admin'],
    ['FullName' => 'Printing Admin', 'Email' => 'printing.admin@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'printingadmin'],
    ['FullName' => 'Catering Admin', 'Email' => 'catering.admin@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'cateringadmin'],
    ['FullName' => 'Venue Admin', 'Email' => 'venue.admin@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'venueadmin'],
    ['FullName' => 'Super Admin', 'Email' => 'super.admin@dwu.ac.pg', 'PasswordHash' => password_hash('password123', PASSWORD_DEFAULT), 'Role' => 'superadmin']
];

$stmt = $conn->prepare("INSERT INTO users (FullName, Email, PasswordHash, Role) VALUES (?, ?, ?, ?)");

foreach ($users as $user) {
    try {
        $stmt->execute([$user['FullName'], $user['Email'], $user['PasswordHash'], $user['Role']]);
        echo "Inserted user: " . $user['FullName'] . " (" . $user['Email'] . ")\n";
    } catch (Exception $e) {
        echo "Error inserting user " . $user['FullName'] . ": " . $e->getMessage() . "\n";
    }
}

echo "\nSample data insertion completed!\n";
echo "You can now test the system with these credentials:\n";
echo "- Student: john.student@student.dwu.ac.pg / password123\n";
echo "- Staff: jane.staff@dwu.ac.pg / password123\n";
echo "- Admin: admin@dwu.ac.pg / password123\n";
echo "- Printing Admin: printing.admin@dwu.ac.pg / password123\n";
echo "- Catering Admin: catering.admin@dwu.ac.pg / password123\n";
echo "- Venue Admin: venue.admin@dwu.ac.pg / password123\n";
echo "- Super Admin: super.admin@dwu.ac.pg / password123\n";
?> 