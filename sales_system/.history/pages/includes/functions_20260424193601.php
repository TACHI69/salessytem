<?php
// Add this to your existing functions.php or create it

/**
 * Generate a unique order/invoice number
 * Format: ORD-YYYYMMDD-XXXX (e.g., ORD-20260424-0001)
 * 
 * @param PDO|mysqli $conn Database connection
 * @param string $prefix Prefix for the order number (default: ORD)
 * @return string Unique order number
 */
function generateOrderNumber($conn, $prefix = 'ORD') {
    $date = date('Ymd');
    $prefix = strtoupper($prefix);
    
    // Get the last order number for today
    $sql = "SELECT invoice_number FROM sales 
            WHERE invoice_number LIKE '{$prefix}-{$date}-%' 
            ORDER BY sale_id DESC LIMIT 1";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $lastOrder = $result->fetch_assoc()['invoice_number'];
        // Extract the sequence number
        $lastNum = intval(substr($lastOrder, -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    // Format: PREFIX-YYYYMMDD-XXXX
    return sprintf('%s-%s-%04d', $prefix, $date, $newNum);
}

/**
 * Alternative: Generate order number with random suffix
 * Format: ORD-240424-A7B2
 */
function generateShortOrderNumber($conn, $prefix = 'ORD') {
    $date = date('ymd');
    $prefix = strtoupper($prefix);
    
    do {
        $random = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 4));
        $orderNumber = sprintf('%s-%s-%s', $prefix, $date, $random);
        
        // Check if exists
        $check = $conn->query("SELECT 1 FROM sales WHERE invoice_number = '{$orderNumber}' LIMIT 1");
    } while ($check && $check->num_rows > 0);
    
    return $orderNumber;
}

/**
 * Format currency with proper symbol
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Get order status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'processing' => '<span class="badge badge-info">Processing</span>',
        'completed' => '<span class="badge badge-success">Completed</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelled</span>',
        'refunded' => '<span class="badge badge-secondary">Refunded</span>'
    ];
    return $badges[$status] ?? '<span class="badge">' . ucfirst($status) . '</span>';
}
?>