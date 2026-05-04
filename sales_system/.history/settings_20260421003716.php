<?php
require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">System Settings</div>
    </div>
    <div class="card-body">
        <div style="max-width: 600px;">
            <div class="form-group">
                <label class="form-label">Company Name</label>
                <input type="text" class="form-control" value="SalesPro Inc.">
            </div>
            <div class="form-group">
                <label class="form-label">Company Address</label>
                <textarea class="form-control" rows="2">123 Business Street, New York, NY 10001</textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Contact Email</label>
                <input type="email" class="form-control" value="contact@salespro.com">
            </div>
            <div class="form-group">
                <label class="form-label">Tax Rate (%)</label>
                <input type="number" class="form-control" value="8" step="0.01">
            </div>
            <div class="form-group">
                <label class="form-label">Currency</label>
                <select class="form-control">
                    <option value="USD" selected>USD ($)</option>
                    <option value="EUR">EUR (€)</option>
                    <option value="GBP">GBP (£)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Low Stock Alert Threshold</label>
                <input type="number" class="form-control" value="10">
            </div>
            
            <button class="btn btn-primary">
                <i class="fas fa-save"></i> Save Settings
            </button>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>