<?php
require_once '../includes/header.php';

// Fetch statistics
$totalCustomers = $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count'];
$totalProducts = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$totalSales = $conn->query("SELECT COUNT(*) as count FROM sales")->fetch_assoc()['count'];
$totalRevenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE status = 'completed'")->fetch_assoc()['total'];

// Recent sales
$recentSales = $conn->query("
    SELECT s.*, c.full_name as customer_name 
    FROM sales s 
    JOIN customers c ON s.customer_id = c.customer_id 
    ORDER BY s.sale_date DESC 
    LIMIT 5
");

// Low stock products
$lowStock = $conn->query("
    SELECT * FROM products 
    WHERE stock_quantity <= min_stock_level 
    ORDER BY stock_quantity ASC 
    LIMIT 5
");
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div>
                <div class="stat-title">Total Customers</div>
                <div class="stat-value"><?php echo number_format($totalCustomers); ?></div>
                <div class="stat-change">Active accounts</div>
            </div>
            <div class="stat-icon blue">
                <i class="fas fa-users"></i>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div>
                <div class="stat-title">Total Products</div>
                <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
                <div class="stat-change">In inventory</div>
            </div>
            <div class="stat-icon orange">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div>
                <div class="stat-title">Total Sales</div>
                <div class="stat-value"><?php echo number_format($totalSales); ?></div>
                <div class="stat-change">Transactions</div>
            </div>
            <div class="stat-icon green">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div>
                <div class="stat-title">Revenue</div>
                <div class="stat-value"><?php echo formatCurrency($totalRevenue); ?></div>
                <div class="stat-change">Total earnings</div>
            </div>
            <div class="stat-icon red">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Recent Sales</div>
            <a href="sales_report.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($sale = $recentSales->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo $sale['invoice_number']; ?></strong></td>
                            <td><?php echo $sale['customer_name']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo formatCurrency($sale['total_amount']); ?></td>
                            <td><span class="badge badge-success">Completed</span></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($recentSales->num_rows == 0): ?>
                        <tr>
                            <td colspan="5" class="text-center" style="padding: 40px; color: var(--secondary);">No sales yet</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div class="card-title">Low Stock Alert</div>
            <a href="inventory.php" class="btn btn-sm btn-secondary">Manage</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($product = $lowStock->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $product['product_name']; ?></td>
                            <td class="stock-low"><?php echo $product['stock_quantity']; ?> left</td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($lowStock->num_rows == 0): ?>
                        <tr>
                            <td colspan="2" class="text-center" style="padding: 40px; color: var(--success);">
                                <i class="fas fa-check-circle" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                                All stock levels healthy
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>