<?php
// Database Models for E-Integrated Services Management System

class User {
    public $id;
    public $name;
    public $email;
    public $passwordHash;
    public $role;
    public $status;
    public $createdAt;
    public $updatedAt;
}

class Venue {
    public $id;
    public $name;
    public $location;
    public $capacity;
    public $availabilityStatus;
    public $description;
    public $createdAt;
    public $updatedAt;
}

class Event {
    public $id;
    public $title;
    public $description;
    public $date;
    public $startTime;
    public $endTime;
    public $venueId;
    public $createdByUserId;
    public $status;
    public $createdAt;
    public $updatedAt;
}

class PrintingRequest {
    public $id;
    public $documentPath;
    public $type;
    public $quantity;
    public $pickupTime;
    public $requestedByUserId;
    public $status;
    public $paymentStatus;
    public $amount;
    public $createdAt;
    public $updatedAt;
}

class CateringRequest {
    public $id;
    public $menuType;
    public $date;
    public $guestCount;
    public $estimatedCost;
    public $requestedByUserId;
    public $status;
    public $paymentStatus;
    public $specialRequirements;
    public $createdAt;
    public $updatedAt;
}

class Payment {
    public $id;
    public $serviceType;
    public $amount;
    public $date;
    public $userId;
    public $status;
    public $transactionReference;
    public $paymentProvider;
    public $requestId;
    public $createdAt;
    public $updatedAt;
}

class VenueBooking {
    public $id;
    public $venueId;
    public $userId;
    public $date;
    public $startTime;
    public $endTime;
    public $purpose;
    public $status;
    public $paymentStatus;
    public $amount;
    public $createdAt;
    public $updatedAt;
}
?> 