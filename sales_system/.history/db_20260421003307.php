<?php
// Database Configuration - XAMPP Default Settings
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Default XAMPP password is empty
define('DB_NAME', 'sales_system');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to handle special characters
$conn->set_charset("utf8mb4");

// Helper function to generate next customer code
function generateCustomerCode($conn) {
    $result = $conn->query("SELECT customer_code FROM customers ORDER BY customer_id DESC LIMIT 1");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastCode = $row['customer_code'];
        $num = intval(substr($lastCode, 4)) + 1;
        return 'CUS-' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
    return 'CUS-001';
}

// Helper function to generate invoice number
function generateInvoiceNumber($conn) {
    $prefix = 'INV-' . date('Ymd');
    $result = $conn->query("SELECT invoice_number FROM sales WHERE invoice_number LIKE '$prefix%' ORDER BY sale_id DESC LIMIT 1");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNum = $row['invoice_number'];
        $seq = intval(substr($lastNum, -4)) + 1;
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
    return $prefix . '-0001';
}

// Helper function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Helper function to show alert messages
function showAlert($message, $type = 'success') {
    return "<div class='alert alert-{$type}'><i class='fas fa-check-circle'></i> {$message}</div>";
}
?>