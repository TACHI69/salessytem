<?php
$includes_path = dirname(__DIR__) . '/includes/';
require_once $includes_path . 'header.php';
?>

<div class="card">
    <div class="card-header"><div class="card-title">System Settings</div></div>
    <div class="card-body">
        <div style="max-width: 600px;">
            <div class="form-group"><label class="form-label">Company Name</label><input type="text" class="form-control" value="SalesPro Inc."></div>
            <div class="form-group"><label class="form-label">Company Address</label><textarea class="form-control" rows="2">123 Business Street, New York, NY 10001</textarea></div>
            <div class="form-group"><label class="form-label">Contact Email</label><input type="email