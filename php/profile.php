<?php
$pageTitle = "User Profile";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-user me-2"></i>User Profile</h1>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Profile Information</h5>
                        </div>
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <img src="https://via.placeholder.com/150x150" class="rounded-circle" alt="Profile Picture">
                            </div>
                            <h5>John Doe</h5>
                            <p class="text-muted">john.doe@dwu.ac.pg</p>
                            <span class="badge bg-primary">Staff</span>
                            
                            <div class="mt-3">
                                <button class="btn btn-outline-primary btn-sm">Edit Profile</button>
                                <button class="btn btn-outline-secondary btn-sm">Change Photo</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Contact Information</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li><i class="fas fa-envelope me-2"></i>john.doe@dwu.ac.pg</li>
                                <li><i class="fas fa-phone me-2"></i>+675 422 2937</li>
                                <li><i class="fas fa-building me-2"></i>Computer Science Department</li>
                                <li><i class="fas fa-map-marker-alt me-2"></i>Room 205, Admin Building</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                        </div>
                        <div class="card-body">
                            <form>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" value="John">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" value="Doe">
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="john.doe@dwu.ac.pg">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" value="+675 422 2937">
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Department</label>
                                        <select class="form-select">
                                            <option selected>Computer Science</option>
                                            <option>Business Studies</option>
                                            <option>Education</option>
                                            <option>Health Sciences</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Position</label>
                                        <input type="text" class="form-control" value="Lecturer">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Office Location</label>
                                    <input type="text" class="form-control" value="Room 205, Admin Building">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                <button type="button" class="btn btn-secondary">Cancel</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form>
                                <div class="mb-3">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control">
                                </div>
                                
                                <button type="submit" class="btn btn-warning">Change Password</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Activity Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 text-center">
                                    <h4 class="text-primary">45</h4>
                                    <p>Total Transactions</p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h4 class="text-success">$850</h4>
                                    <p>Total Spent</p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h4 class="text-warning">12</h4>
                                    <p>Active Bookings</p>
                                </div>
                            </div>
                            
                            <div class="mt-3">
                                <h6>Recent Activity</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-print text-primary me-2"></i>
                                        Print job completed - Research Paper (2025-01-15)
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-utensils text-success me-2"></i>
                                        Catering order placed - Department Meeting (2025-01-14)
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-building text-warning me-2"></i>
                                        Venue booking confirmed - Conference Room A (2025-01-13)
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
';
?> 