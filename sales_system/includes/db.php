<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sales_system');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function generateCustomerCode($conn) {
    $result = $conn->query("SELECT customer_code FROM customers ORDER BY customer_id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $num = intval(substr($row['customer_code'], 4)) + 1;
        return 'CUS-' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
    return 'CUS-001';
}

function generateInvoiceNumber($conn) {
    $prefix = 'INV-' . date('Ymd');
    $result = $conn->query("SELECT invoice_number FROM sales WHERE invoice_number LIKE '$prefix%' ORDER BY sale_id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $seq = intval(substr($row['invoice_number'], -4)) + 1;
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
    return $prefix . '-0001';
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function showAlert($message, $type = 'success') {
    return "<div class='alert alert-{$type}'><i class='fas fa-check-circle'></i> {$message}</div>";
}
?>