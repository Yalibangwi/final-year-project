<?php
$pageTitle = "Venue Management";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-building me-2"></i>Venue Management</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>8</h3>
                            <p class="mb-0">Pending Bookings</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>15</h3>
                            <p class="mb-0">Active Bookings</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>6</h3>
                            <p class="mb-0">Available Venues</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>2</h3>
                            <p class="mb-0">Maintenance</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Venue Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Requester</th>
                                    <th>Venue</th>
                                    <th>Event</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>#VEN001</td>
                                    <td>john.doe@dwu.ac.pg</td>
                                    <td>Main Auditorium</td>
                                    <td>Faculty Meeting</td>
                                    <td>2025-01-16 14:00-16:00</td>
                                    <td><span class="badge bg-warning">Pending</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-success">Approve</button>
                                        <button class="btn btn-sm btn-danger">Reject</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>#VEN002</td>
                                    <td>jane.smith@dwu.ac.pg</td>
                                    <td>Conference Room A</td>
                                    <td>Student Presentation</td>
                                    <td>2025-01-17 10:00-12:00</td>
                                    <td><span class="badge bg-success">Approved</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary">View Details</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Venue Status</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Available Venues</h6>
                            <ul>
                                <li>Main Auditorium - Available</li>
                                <li>Conference Room A - Booked</li>
                                <li>Conference Room B - Available</li>
                                <li>Seminar Room 1 - Maintenance</li>
                                <li>Seminar Room 2 - Available</li>
                                <li>Outdoor Amphitheater - Available</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Venue Capacities</h6>
                            <ul>
                                <li>Main Auditorium: 500 people</li>
                                <li>Conference Room A: 50 people</li>
                                <li>Conference Room B: 30 people</li>
                                <li>Seminar Room 1: 20 people</li>
                                <li>Seminar Room 2: 15 people</li>
                                <li>Outdoor Amphitheater: 200 people</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
';
?> 