<?php
$pageTitle = "System Settings";
$pageContent = '
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4"><i class="fas fa-cog me-2"></i>System Settings</h1>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>General Settings</h5>
                        </div>
                        <div class="card-body">
                            <form>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">System Name</label>
                                        <input type="text" class="form-control" value="DWU E-Integrated Services Management System">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">System Version</label>
                                        <input type="text" class="form-control" value="2.1.0" readonly>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Maintenance Mode</label>
                                        <select class="form-select">
                                            <option>Disabled</option>
                                            <option>Enabled</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Session Timeout (minutes)</label>
                                        <input type="number" class="form-control" value="30">
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Email Notifications</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked>
                                            <label class="form-check-label">Enable email notifications</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">SMS Notifications</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox">
                                            <label class="form-check-label">Enable SMS notifications</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save Settings</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-database me-2"></i>Database Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Database Information</h6>
                                    <ul>
                                        <li><strong>Host:</strong> localhost</li>
                                        <li><strong>Database:</strong> dwu_isms</li>
                                        <li><strong>Version:</strong> MySQL 8.0</li>
                                        <li><strong>Size:</strong> 2.5 GB</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Backup Settings</h6>
                                    <ul>
                                        <li><strong>Auto Backup:</strong> Daily</li>
                                        <li><strong>Retention:</strong> 30 days</li>
                                        <li><strong>Last Backup:</strong> 2025-01-15 02:00</li>
                                        <li><strong>Next Backup:</strong> 2025-01-16 02:00</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button class="btn btn-warning me-2">Create Backup</button>
                                <button class="btn btn-info">Restore Backup</button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>System Status</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>CPU Usage</h6>
                                <div class="progress">
                                    <div class="progress-bar" style="width: 45%">45%</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Memory Usage</h6>
                                <div class="progress">
                                    <div class="progress-bar bg-success" style="width: 60%">60%</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Disk Usage</h6>
                                <div class="progress">
                                    <div class="progress-bar bg-warning" style="width: 75%">75%</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Network</h6>
                                <div class="progress">
                                    <div class="progress-bar bg-info" style="width: 30%">30%</div>
                                </div>
                            </div>
                            
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                All systems operational
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0"><i class="fas fa-tools me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <button class="btn btn-outline-primary w-100 mb-2">Clear Cache</button>
                            <button class="btn btn-outline-warning w-100 mb-2">Optimize Database</button>
                            <button class="btn btn-outline-info w-100 mb-2">Generate Reports</button>
                            <button class="btn btn-outline-danger w-100">Emergency Mode</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
';
?> 