<?php
require_once '../includes/header.php';

// Date filtering
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$where = "WHERE 1=1";

switch($filter) {
    case 'today':
        $where .= " AND DATE(s.sale_date) = CURDATE()";
        break;
    case 'week':
        $where .= " AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $where .= " AND MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())";
        break;
    case 'custom':
        if ($date_from) $where .= " AND DATE(s.sale_date) >= '$date_from'";
        if ($date_to) $where .= " AND DATE(s.sale_date) <= '$date_to'";
        break;
}

// Fetch sales
$sales = $conn->query("
    SELECT s.*, c.full_name as customer_name, c.customer_code
    FROM sales s
    JOIN customers c ON s.customer_id = c.customer_id
    $where
    ORDER BY s.sale_date DESC
");

// Calculate totals
$totals = $conn->query("
    SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as revenue
    FROM sales s
    $where
")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">Sales Report</div>
        <div class="btn-group">
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <select name="filter" class="form-control" style="width: auto;" onchange="toggleCustomDate(this.value)">
                    <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Time</option>
                    <option value="today" <?php echo $filter == 'today' ? 'selected' : ''; ?>>Today</option>
                    <option value="week" <?php echo $filter == 'week' ? 'selected' : ''; ?>>This Week</option>
                    <option value="month" <?php echo $filter == 'month' ? 'selected' : ''; ?>>This Month</option>
                    <option value="custom" <?php echo $filter == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                </select>
                
                <div id="custom-dates" style="display: <?php echo $filter == 'custom' ? 'flex' : 'none'; ?>; gap: 10px;">
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="stats-grid" style="margin-bottom: 25px;">
            <div class="stat-card" style="padding: 16px;">
                <div class="stat-title">Total Transactions</div>
                <div class="stat-value" style="font-size: 22px;"><?php echo number_format($totals['count']); ?></div>
            </div>
            <div class="stat-card" style="padding: 16px;">
                <div class="stat-title">Total Revenue</div>
                <div class="stat-value" style="font-size: 22px; color: var(--success);"><?php echo formatCurrency($totals['revenue']); ?></div>
            </div>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    while($sale = $sales->fetch_assoc()):
                        $itemCount = $conn->query("SELECT COUNT(*) as count FROM sales_items WHERE sale_id = {$sale['sale_id']}")->fetch_assoc()['count'];
                    ?>
                    <tr>
                        <td><strong><?php echo $sale['invoice_number']; ?></strong></td>
                        <td>
                            <?php echo $sale['customer_name']; ?><br>
                            <small style="color: var(--secondary);"><?php echo $sale['customer_code']; ?></small>
                        </td>
                        <td><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></td>
                        <td><?php echo $itemCount; ?> items</td>
                        <td><?php echo formatCurrency($sale['subtotal']); ?></td>
                        <td><?php echo formatCurrency($sale['tax_amount']); ?></td>
                        <td><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></td>
                        <td>
                            <a href="invoice.php?id=<?php echo $sale['sale_id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-file-invoice"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($sales->num_rows == 0): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <h3>No sales found</h3>
                            <p>No transactions match your filter criteria</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCustomDate(value) {
    const customDates = document.getElementById('custom-dates');
    customDates.style.display = value === 'custom' ? 'flex' : 'none';
}
</script>

<?php require_once '../includes/footer.php'; ?>