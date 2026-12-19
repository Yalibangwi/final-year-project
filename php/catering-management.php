<?php
$pageTitle = "Catering Management";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-utensils me-2"></i>Catering Management</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>12</h3>
                            <p class="mb-0">Pending Orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>45</h3>
                            <p class="mb-0">Completed Today</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>8</h3>
                            <p class="mb-0">In Preparation</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>2</h3>
                            <p class="mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Catering Orders</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Event</th>
                                    <th>Menu</th>
                                    <th>Quantity</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>#CAT001</td>
                                    <td>john.doe@dwu.ac.pg</td>
                                    <td>Department Meeting</td>
                                    <td>Conference Package</td>
                                    <td>25 people</td>
                                    <td>2025-01-16</td>
                                    <td><span class="badge bg-warning">Pending</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-success">Approve</button>
                                        <button class="btn btn-sm btn-danger">Reject</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>#CAT002</td>
                                    <td>jane.smith@dwu.ac.pg</td>
                                    <td>Student Orientation</td>
                                    <td>Buffet Package</td>
                                    <td>100 people</td>
                                    <td>2025-01-17</td>
                                    <td><span class="badge bg-info">In Preparation</span></td>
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
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Menu Management</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Available Packages</h6>
                            <ul>
                                <li>Conference Package - $15/person</li>
                                <li>Buffet Package - $20/person</li>
                                <li>VIP Package - $30/person</li>
                                <li>Student Package - $10/person</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Special Requirements</h6>
                            <ul>
                                <li>Vegetarian options available</li>
                                <li>Halal certification</li>
                                <li>Allergy considerations</li>
                                <li>Custom menu requests</li>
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