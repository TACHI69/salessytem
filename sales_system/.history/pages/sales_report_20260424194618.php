<?php
$includes_path = dirname(__DIR__) . '/includes/';
require_once $includes_path . 'header.php';

// Add this function directly here (or move to header.php if you prefer)
function generateOrderNumber($conn, $prefix = 'ORD') {
    $date = date('Ymd');
    $prefix = strtoupper($prefix);
    
    $sql = "SELECT invoice_number FROM sales 
            WHERE invoice_number LIKE '{$prefix}-{$date}-%' 
            ORDER BY sale_id DESC LIMIT 1";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $lastOrder = $result->fetch_assoc()['invoice_number'];
        $lastNum = intval(substr($lastOrder, -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return sprintf('%s-%s-%04d', $prefix, $date, $newNum);
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function getStatusBadge($status) {
    $status = $status ?? 'completed';
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'processing' => '<span class="badge badge-info">Processing</span>',
        'completed' => '<span class="badge badge-success">Completed</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelled</span>',
        'refunded' => '<span class="badge badge-secondary">Refunded</span>'
    ];
    return $badges[$status] ?? '<span class="badge">' . ucfirst($status) . '</span>';
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where = "WHERE 1=1";
switch($filter) {
    case 'today': $where .= " AND DATE(s.sale_date) = CURDATE()"; break;
    case 'week': $where .= " AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"; break;
    case 'month': $where .= " AND MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())"; break;
    case 'custom':
        if ($date_from) $where .= " AND DATE(s.sale_date) >= '$date_from'";
        if ($date_to) $where .= " AND DATE(s.sale_date) <= '$date_to'";
        break;
}

if ($status_filter) {
    $where .= " AND s.status = '$status_filter'";
}

$sales = $conn->query("
    SELECT s.*, c.full_name as customer_name, c.customer_code, c.phone, c.email
    FROM sales s
    JOIN customers c ON s.customer_id = c.customer_id
    $where
    ORDER BY s.sale_date DESC
");

$totals = $conn->query("
    SELECT 
        COUNT(*) as count, 
        COALESCE(SUM(total_amount), 0) as revenue,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0) as completed_revenue,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
    FROM sales s 
    $where
")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-receipt"></i> Sales Records & Order Numbers
        </div>
        <div class="btn-group">
            <a href="create_sale.php" class="btn btn-success">
                <i class="fas fa-plus"></i> New Sale
            </a>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card-body" style="border-bottom: 1px solid var(--border);">
        <form method="GET" class="filter-form">
            <div class="filter-row">
                <select name="filter" class="form-control" onchange="toggleCustomDate(this.value)">
                    <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Time</option>
                    <option value="today" <?php echo $filter == 'today' ? 'selected' : ''; ?>>Today</option>
                    <option value="week" <?php echo $filter == 'week' ? 'selected' : ''; ?>>This Week</option>
                    <option value="month" <?php echo $filter == 'month' ? 'selected' : ''; ?>>This Month</option>
                    <option value="custom" <?php echo $filter == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                </select>
                
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                
                <div id="custom-dates" style="display: <?php echo $filter == 'custom' ? 'flex' : 'none'; ?>; gap: 10px;">
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>" placeholder="From">
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>" placeholder="To">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="sales_report.php" class="btn btn-secondary">
                    <i class="fas fa-undo"></i> Reset
                </a>
            </div>
        </form>
    </div>
    
    <!-- Statistics -->
    <div class="card-body">
        <div class="stats-grid" style="margin-bottom: 25px;">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-title">Total Orders</div>
                <div class="stat-value"><?php echo number_format($totals['count']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--success);"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-title">Total Revenue</div>
                <div class="stat-value" style="color: var(--success);"><?php echo formatCurrency($totals['revenue']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--info);"><i class="fas fa-check-circle"></i></div>
                <div class="stat-title">Completed Revenue</div>
                <div class="stat-value" style="color: var(--info);"><?php echo formatCurrency($totals['completed_revenue']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--warning);"><i class="fas fa-clock"></i></div>
                <div class="stat-title">Pending Orders</div>
                <div class="stat-value" style="color: var(--warning);"><?php echo number_format($totals['pending_count']); ?></div>
            </div>
        </div>
        
        <!-- Sales Table -->
        <div class="table-container">
            <table class="table-hover">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($sale = $sales->fetch_assoc()):
                        $itemCount = $conn->query("SELECT COUNT(*) as count FROM sales_items WHERE sale_id = {$sale['sale_id']}")->fetch_assoc()['count'];
                    ?>
                    <tr>
                        <td>
                            <div class="order-number">
                                <i class="fas fa-hashtag"></i>
                                <strong><?php echo htmlspecialchars($sale['invoice_number']); ?></strong>
                            </div>
                            <small class="text-muted">ID: #<?php echo $sale['sale_id']; ?></small>
                        </td>
                        <td>
                            <div class="customer-info">
                                <strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong>
                                <small class="customer-code"><?php echo htmlspecialchars($sale['customer_code']); ?></small>
                                <?php if($sale['phone']): ?>
                                <small><i class="fas fa-phone"></i> <?php echo $sale['phone']; ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="date-info">
                                <span class="date-main"><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></span>
                                <small class="time-sub"><?php echo date('h:i A', strtotime($sale['sale_date'])); ?></small>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info">
                                <i class="fas fa-box"></i> <?php echo $itemCount; ?> items
                            </span>
                        </td>
                        <td><?php echo formatCurrency($sale['subtotal']); ?></td>
                        <td><?php echo formatCurrency($sale['tax_amount']); ?></td>
                        <td>
                            <strong class="total-amount"><?php echo formatCurrency($sale['total_amount']); ?></strong>
                        </td>
                        <td><?php echo getStatusBadge($sale['status']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="invoice.php?id=<?php echo $sale['sale_id']; ?>" class="btn btn-sm btn-primary" title="View Invoice">
                                    <i class="fas fa-file-invoice"></i>
                                </a>
                                <button onclick="copyOrderNumber('<?php echo $sale['invoice_number']; ?>')" class="btn btn-sm btn-info" title="Copy Order #">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if($sales->num_rows == 0): ?>
                    <tr>
                        <td colspan="9" class="empty-state">
                            <i class="fas fa-inbox fa-3x"></i>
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

<div id="toast" class="toast">Order number copied!</div>

<script>
function toggleCustomDate(value) {
    document.getElementById('custom-dates').style.display = value === 'custom' ? 'flex' : 'none';
}

function copyOrderNumber(orderNum) {
    navigator.clipboard.writeText(orderNum).then(() => {
        const toast = document.getElementById('toast');
        toast.textContent = 'Copied: ' + orderNum;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2000);
    });
}
</script>

<style>
.filter-row {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}
.stat-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 20px;
    text-align: center;
}
.stat-icon {
    font-size: 24px;
    margin-bottom: 8px;
    color: var(--primary);
}
.stat-title {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--secondary);
    margin-bottom: 5px;
}
.stat-value {
    font-size: 28px;
    font-weight: 700;
}
.order-number {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--primary);
}
.order-number strong {
    font-family: 'Courier New', monospace;
    font-size: 14px;
    letter-spacing: 0.5px;
}
.customer-info, .date-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.customer-code {
    color: var(--secondary);
    font-size: 11px;
    text-transform: uppercase;
}
.date-main {
    font-weight: 500;
}
.time-sub {
    color: var(--secondary);
    font-size: 12px;
}
.total-amount {
    color: var(--success);
    font-size: 15px;
}
.action-buttons {
    display: flex;
    gap: 5px;
}
.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
}
.badge-warning { background: #fff3cd; color: #856404; }
.badge-success { background: #d4edda; color: #155724; }
.badge-info { background: #d1ecf1; color: #0c5460; }
.badge-danger { background: #f8d7da; color: #721c24; }
.badge-secondary { background: #e2e3e5; color: #383d41; }
.toast {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: var(--success);
    color: white;
    padding: 12px 24px;
    border-radius: 6px;
    opacity: 0;
    transition: opacity 0.3s;
    z-index: 1000;
}
.toast.show {
    opacity: 1;
}
.table-hover tbody tr:hover {
    background: rgba(0,0,0,0.02);
}
</style>

<?php require_once $includes_path . 'footer.php'; ?>