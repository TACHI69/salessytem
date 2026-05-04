<?php
$includes_path = dirname(__DIR__) . '/includes/';
require_once $includes_path . 'header.php';
require_once $includes_path . 'functions.php';

$sale_id = intval($_GET['id'] ?? 0);

$sale = $conn->query("
    SELECT s.*, c.full_name, c.customer_code, c.phone, c.email, c.address
    FROM sales s
    JOIN customers c ON s.customer_id = c.customer_id
    WHERE s.sale_id = $sale_id
")->fetch_assoc();

if (!$sale) {
    echo '<div class="alert alert-danger">Sale not found</div>';
    require_once $includes_path . 'footer.php';
    exit;
}

$items = $conn->query("
    SELECT si.*, p.product_name, p.sku
    FROM sales_items si
    JOIN products p ON si.product_id = p.product_id
    WHERE si.sale_id = $sale_id
");
?>

<div class="card invoice-card">
    <div class="invoice-header">
        <div class="company-info">
            <h1>INVOICE</h1>
            <p>Your Company Name</p>
            <p>123 Business Street</p>
            <p>City, State 12345</p>
        </div>
        <div class="invoice-meta">
            <div class="meta-item">
                <span class="label">Order Number</span>
                <span class="value order-num"><?php echo $sale['invoice_number']; ?></span>
            </div>
            <div class="meta-item">
                <span class="label">Invoice Date</span>
                <span class="value"><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></span>
            </div>
            <div class="meta-item">
                <span class="label">Status</span>
                <span class="value"><?php echo getStatusBadge($sale['status'] ?? 'completed'); ?></span>
            </div>
        </div>
    </div>
    
    <div class="invoice-body">
        <div class="bill-to">
            <h4>Bill To:</h4>
            <p><strong><?php echo htmlspecialchars($sale['full_name']); ?></strong></p>
            <p>Code: <?php echo $sale['customer_code']; ?></p>
            <?php if($sale['phone']): ?><p>Phone: <?php echo $sale['phone']; ?></p><?php endif; ?>
            <?php if($sale['email']): ?><p>Email: <?php echo $sale['email']; ?></p><?php endif; ?>
            <?php if($sale['address']): ?><p><?php echo nl2br(htmlspecialchars($sale['address'])); ?></p><?php endif; ?>
        </div>
        
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>SKU</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1;
                while($item = $items->fetch_assoc()): 
                ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['sku'] ?? 'N/A'; ?></td>
                    <td class="text-right"><?php echo $item['quantity']; ?></td>
                    <td class="text-right"><?php echo formatCurrency($item['unit_price']); ?></td>
                    <td class="text-right"><?php echo formatCurrency($item['total_price']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <div class="invoice-summary">
            <div class="summary-line">
                <span>Subtotal:</span>
                <strong><?php echo formatCurrency($sale['subtotal']); ?></strong>
            </div>
            <div class="summary-line">
                <span>Tax (<?php echo $sale['tax_rate']; ?>%):</span>
                <strong><?php echo formatCurrency($sale['tax_amount']); ?></strong>
            </div>
            <div class="summary-line grand-total">
                <span>Total Amount:</span>
                <strong><?php echo formatCurrency($sale['total_amount']); ?></strong>
            </div>
        </div>
    </div>
    
    <div class="invoice-footer">
        <p>Thank you for your business!</p>
        <p class="order-barcode">* <?php echo $sale['invoice_number']; ?> *</p>
    </div>
    
    <div class="print-actions no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Invoice
        </button>
        <a href="sales_report.php" class="btn btn-secondary">Back to Sales</a>
    </div>
</div>

<style>
.invoice-card {
    max-width: 800px;
    margin: 0 auto;
    padding: 40px;
}
.invoice-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    padding-bottom: 20px;
    border-bottom: 3px solid var(--primary);
}
.company-info h1 {
    color: var(--primary);
    margin: 0;
    font-size: 36px;
}
.invoice-meta {
    text-align: right;
}
.meta-item {
    margin-bottom: 10px;
}
.meta-item .label {
    display: block;
    font-size: 12px;
    color: var(--secondary);
    text-transform: uppercase;
}
.meta-item .value {
    font-size: 16px;
    font-weight: 600;
}
.order-num {
    font-family: 'Courier New', monospace;
    font-size: 20px !important;
    color: var(--primary);
    letter-spacing: 1px;
}
.bill-to {
    margin-bottom: 30px;
    padding: 20px;
    background: rgba(0,0,0,0.02);
    border-radius: 8px;
}
.invoice-table {
    width: 100%;
    margin-bottom: 30px;
    border-collapse: collapse;
}
.invoice-table th {
    background: var(--primary);
    color: white;
    padding: 12px;
    text-align: left;
}
.invoice-table td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
}
.text-right {
    text-align: right;
}
.invoice-summary {
    margin-left: auto;
    width: 300px;
}
.summary-line {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
}
.grand-total {
    font-size: 20px;
    color: var(--success);
    border-top: 2px solid var(--success);
    margin-top: 10px;
    padding-top: 15px;
}
.invoice-footer {
    text-align: center;
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}
.order-barcode {
    font-family: 'Courier New', monospace;
    font-size: 18px;
    letter-spacing: 3px;
    margin-top: 10px;
}
.print-actions {
    margin-top: 30px;
    text-align: center;
    display: flex;
    gap: 10px;
    justify-content: center;
}
@media print {
    .no-print { display: none !important; }
    .sidebar, .navbar { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .invoice-card { box-shadow: none; }
}
</style>

<?php require_once $includes_path . 'footer.php'; ?>