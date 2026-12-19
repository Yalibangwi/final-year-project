<?php
$pageTitle = "User Management";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-users me-2"></i>User Management</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>1,250</h3>
                            <p class="mb-0">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>850</h3>
                            <p class="mb-0">Active Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>25</h3>
                            <p class="mb-0">Pending Approval</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>15</h3>
                            <p class="mb-0">New This Week</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>User Directory</h5>
                    <button class="btn btn-light btn-sm"><i class="fas fa-plus me-1"></i>Add User</button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>#USR001</td>
                                    <td>John Doe</td>
                                    <td>john.doe@dwu.ac.pg</td>
                                    <td><span class="badge bg-primary">Staff</span></td>
                                    <td>Computer Science</td>
                                    <td><span class="badge bg-success">Active</span></td>
                                    <td>2025-01-15 14:30</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary">Edit</button>
                                        <button class="btn btn-sm btn-warning">Suspend</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>#USR002</td>
                                    <td>Jane Smith</td>
                                    <td>jane.smith@dwu.ac.pg</td>
                                    <td><span class="badge bg-info">Student</span></td>
                                    <td>Business Studies</td>
                                    <td><span class="badge bg-success">Active</span></td>
                                    <td>2025-01-15 10:15</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary">Edit</button>
                                        <button class="btn btn-sm btn-warning">Suspend</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Role Management</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>User Roles</h6>
                            <ul>
                                <li><strong>Super Admin:</strong> Full system access</li>
                                <li><strong>Staff:</strong> Basic services access</li>
                                <li><strong>Student:</strong> Limited services access</li>
                                <li><strong>Printing Admin:</strong> Printing management</li>
                                <li><strong>Catering Admin:</strong> Catering management</li>
                                <li><strong>Venue Admin:</strong> Venue management</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Permissions</h6>
                            <ul>
                                <li>User creation and management</li>
                                <li>Role assignment and modification</li>
                                <li>System settings configuration</li>
                                <li>Activity monitoring and reporting</li>
                                <li>Backup and restore operations</li>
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