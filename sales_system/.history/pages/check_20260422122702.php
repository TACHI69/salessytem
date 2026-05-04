<?php ob_start(); ?>
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

// ============================
// DEBUG: Show available columns
// ============================
$cols = $conn->query("SHOW COLUMNS FROM customers");
echo "<pre>Your customers table columns:\n";
while ($c = $cols->fetch_assoc()) {
    echo "  - " . $c['Field'] . "\n";
}
echo "\nYour products table columns:\n";
$cols2 = $conn->query("SHOW COLUMNS FROM products");
while ($c = $cols2->fetch_assoc()) {
    echo "  - " . $c['Field'] . "\n";
}
echo "\nYour sales table columns:\n";
$cols3 = $conn->query("SHOW COLUMNS FROM sales");
while ($c = $cols3->fetch_assoc()) {
    echo "  - " . $c['Field'] . "\n";
}
echo "</pre>";
die("↑ Copy these column names and paste them here so I can fix your code!");
?>