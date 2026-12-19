<?php
$pageTitle = "Printing Management";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-print me-2"></i>Printing Management</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>25</h3>
                            <p class="mb-0">Pending Jobs</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>150</h3>
                            <p class="mb-0">Completed Today</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>5</h3>
                            <p class="mb-0">In Progress</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>3</h3>
                            <p class="mb-0">Rejected</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Print Job Queue</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Job ID</th>
                                    <th>User</th>
                                    <th>Document</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>#PRT001</td>
                                    <td>john.doe@dwu.ac.pg</td>
                                    <td>Research_Paper.pdf</td>
                                    <td>B&W</td>
                                    <td><span class="badge bg-warning">Pending</span></td>
                                    <td>2025-01-15 10:30</td>
                                    <td>
                                        <button class="btn btn-sm btn-success">Approve</button>
                                        <button class="btn btn-sm btn-danger">Reject</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>#PRT002</td>
                                    <td>jane.smith@dwu.ac.pg</td>
                                    <td>Presentation.pptx</td>
                                    <td>Color</td>
                                    <td><span class="badge bg-info">In Progress</span></td>
                                    <td>2025-01-15 09:15</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary">View</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>System Settings</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Print Settings</h6>
                            <ul>
                                <li>Default paper size: A4</li>
                                <li>Color printing: Enabled</li>
                                <li>Large format: Available</li>
                                <li>Auto-approval: Disabled</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Queue Management</h6>
                            <ul>
                                <li>Max queue size: 100 jobs</li>
                                <li>Priority system: Enabled</li>
                                <li>Auto-cleanup: 7 days</li>
                                <li>Notifications: Enabled</li>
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