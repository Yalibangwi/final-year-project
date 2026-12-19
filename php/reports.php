<?php
$pageTitle = "Reports";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Reports</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3>1,250</h3>
                            <p class="mb-0">Total Transactions</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3>$15,750</h3>
                            <p class="mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h3>850</h3>
                            <p class="mb-0">Active Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3>95%</h3>
                            <p class="mb-0">Satisfaction Rate</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Monthly Statistics</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyChart" width="400" height="200"></canvas>
                            <div class="row mt-3">
                                <div class="col-md-4 text-center">
                                    <h6>Printing Services</h6>
                                    <p class="text-primary">450 jobs</p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h6>Catering Services</h6>
                                    <p class="text-success">120 orders</p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h6>Venue Bookings</h6>
                                    <p class="text-warning">85 bookings</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-table me-2"></i>Recent Activity</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Service</th>
                                            <th>User</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>2025-01-15</td>
                                            <td>Printing</td>
                                            <td>john.doe@dwu.ac.pg</td>
                                            <td>$25.00</td>
                                            <td><span class="badge bg-success">Completed</span></td>
                                        </tr>
                                        <tr>
                                            <td>2025-01-15</td>
                                            <td>Catering</td>
                                            <td>jane.smith@dwu.ac.pg</td>
                                            <td>$150.00</td>
                                            <td><span class="badge bg-warning">Pending</span></td>
                                        </tr>
                                        <tr>
                                            <td>2025-01-14</td>
                                            <td>Venue Booking</td>
                                            <td>mike.wilson@dwu.ac.pg</td>
                                            <td>$75.00</td>
                                            <td><span class="badge bg-success">Completed</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-download me-2"></i>Generate Reports</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Report Type</label>
                                <select class="form-select">
                                    <option>Monthly Summary</option>
                                    <option>Service Usage Report</option>
                                    <option>Revenue Report</option>
                                    <option>User Activity Report</option>
                                    <option>System Performance Report</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Date Range</label>
                                <select class="form-select">
                                    <option>Last 30 days</option>
                                    <option>Last 3 months</option>
                                    <option>Last 6 months</option>
                                    <option>Last year</option>
                                    <option>Custom range</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Format</label>
                                <select class="form-select">
                                    <option>PDF</option>
                                    <option>Excel</option>
                                    <option>CSV</option>
                                </select>
                            </div>
                            
                            <button class="btn btn-primary w-100">Generate Report</button>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Service Distribution</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="serviceChart" width="300" height="300"></canvas>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Printing</span>
                                    <span class="text-primary">45%</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Catering</span>
                                    <span class="text-success">30%</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Venue Booking</span>
                                    <span class="text-warning">25%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-star me-2"></i>Top Performers</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Most Active Users</h6>
                                <ol>
                                    <li>john.doe@dwu.ac.pg (45 transactions)</li>
                                    <li>jane.smith@dwu.ac.pg (38 transactions)</li>
                                    <li>mike.wilson@dwu.ac.pg (32 transactions)</li>
                                </ol>
                            </div>
                            
                            <div>
                                <h6>Popular Services</h6>
                                <ol>
                                    <li>Document Printing (450 jobs)</li>
                                    <li>Conference Catering (120 orders)</li>
                                    <li>Venue Bookings (85 bookings)</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Placeholder for chart initialization
document.addEventListener("DOMContentLoaded", function() {
    console.log("Reports page loaded - charts would be initialized here");
});
</script>
';
?> 