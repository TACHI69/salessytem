<?php
require_once '../includes/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: sales_report.php');
    exit;
}

$sale_id = intval($_GET['id']);

// Fetch sale details
$sale = $conn->query("
    SELECT s.*, c.full_name, c.email, c.phone, c.address, c.city, c.customer_code
    FROM sales s
    JOIN customers c ON s.customer_id = c.customer_id
    WHERE s.sale_id = $sale_id
")->fetch_assoc();

if (!$sale) {
    header('Location: sales_report.php');
    exit;
}

// Fetch items
$items = $conn->query("
    SELECT si.*, p.product_name, p.product_code
    FROM sales_items si
    JOIN products p ON si.product_id = p.product_id
    WHERE si.sale_id = $sale_id
");
?>

<div class="card">
    <div class="card-header" style="justify-content: flex-start; gap: 15px;">
        <a href="sales_report.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <div class="card-title">Invoice #<?php echo $sale['invoice_number']; ?></div>
    </div>
    <div class="card-body">
        <div class="invoice-container" id="invoice">
            <div class="invoice-header">
                <div class="invoice-company">
                    <h2>SalesPro Inc.</h2>
                    <p style="color: #64748b; margin-top: 5px;">
                        123 Business Street<br>
                        New York, NY 10001<br>
                        contact@salespro.com
                    </p>
                </div>
                <div class="invoice-details">
                    <h3>INVOICE</h3>
                    <p style="color: #64748b; margin-top: 5px;">
                        <strong>Invoice #:</strong> <?php echo $sale['invoice_number']; ?><br>
                        <strong>Date:</strong> <?php echo date('F d, Y', strtotime($sale['sale_date'])); ?><br>
                        <strong>Status:</strong> <span style="color: #10b981; font-weight: 600;">PAID</span>
                    </p>
                </div>
            </div>
            
            <div class="invoice-meta">
                <div class="invoice-section">
                    <h4>Bill To:</h4>
                    <p>
                        <strong><?php echo $sale['full_name']; ?></strong><br>
                        <?php echo $sale['customer_code']; ?><br>
                        <?php echo $sale['address']; ?><br>
                        <?php echo $sale['city']; ?><br>
                        Phone: <?php echo $sale['phone']; ?><br>
                        Email: <?php echo $sale['email']; ?>
                    </p>
                </div>
                <div class="invoice-section">
                    <h4>Payment Details:</h4>
                    <p>
                        <strong>Method:</strong> <?php echo ucfirst($sale['payment_method']); ?><br>
                        <strong>Transaction ID:</strong> TXN-<?php echo str_pad($sale['sale_id'], 6, '0', STR_PAD_LEFT); ?><br>
                        <strong>Date:</strong> <?php echo date('F d, Y H:i', strtotime($sale['sale_date'])); ?>
                    </p>
                </div>
            </div>
            
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Unit Price</th>
                        <th style="text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $i = 1;
                    while($item = $items->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td>
                            <strong><?php echo $item['product_name']; ?></strong><br>
                            <small style="color: #64748b;"><?php echo $item['product_code']; ?></small>
                        </td>
                        <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                        <td style="text-align: right;">$<?php echo number_format($item['unit_price'], 2); ?></td>
                        <td style="text-align: right;"><strong>$<?php echo number_format($item['subtotal'], 2); ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <div class="invoice-totals">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>$<?php echo number_format($sale['subtotal'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Tax (8%):</span>
                    <span>$<?php echo number_format($sale['tax_amount'], 2); ?></span>
                </div>
                <?php if($sale['discount_amount'] > 0): ?>
                <div class="total-row">
                    <span>Discount:</span>
                    <span>-$<?php echo number_format($sale['discount_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="total-row grand">
                    <span>Total Amount:</span>
                    <span>$<?php echo number_format($sale['total_amount'], 2); ?></span>
                </div>
            </div>
            
            <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #e2e8f0; text-align: center; color: #64748b; font-size: 12px;">
                <p>Thank you for your business!</p>
                <p style="margin-top: 5px;">This is a computer-generated invoice and does not require a signature.</p>
            </div>
        </div>
        
        <div class="print-btn">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <a href="sales_report.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> View All Sales
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>