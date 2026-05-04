<?php ob_start(); ?>
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

// ============================
// ALL PHP LOGIC - NO OUTPUT
// ============================

$success_message = $_GET['success'] ?? '';
$error_message = '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['add_sale'])) {
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['price'] ?? [];
        
        if ($customer_id > 0 && !empty($product_ids)) {
            $conn->begin_transaction();
            
            $subtotal = 0;
            $total_items = 0;
            for ($i = 0; $i < count($product_ids); $i++) {
                $subtotal += floatval($quantities[$i]) * floatval($prices[$i]);
                $total_items += intval($quantities[$i]);
            }
            $tax = $subtotal * 0.10;
            $total = $subtotal + $tax;
            
            $stmt = $conn->prepare("INSERT INTO sales (customer_id, total_items, subtotal, tax, total, sale_date, status, invoice_number) 
                                    VALUES (?, ?, ?, ?, ?, NOW(), 'completed', ?)");
            $invoice_number = generateInvoiceNumber($conn);
            $stmt->bind_param("idddds", $customer_id, $total_items, $subtotal, $tax, $total, $invoice_number);
            $stmt->execute();
            $sale_id = $conn->insert_id;
            $stmt->close();
            
            $item_stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)");
            $stock_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ?");
            
            for ($i = 0; $i < count($product_ids); $i++) {
                $pid = intval($product_ids[$i]);
                $qty = intval($quantities[$i]);
                $price = floatval($prices[$i]);
                $item_total = $qty * $price;
                $item_stmt->bind_param("iiidd", $sale_id, $pid, $qty, $price, $item_total);
                $item_stmt->execute();
                $stock_stmt->bind_param("ii", $qty, $pid);
                $stock_stmt->execute();
            }
            $item_stmt->close();
            $stock_stmt->close();
            $conn->commit();
            
            header('Location: sales.php?success=Sale+added+successfully');
            exit;
        } else {
            $error_message = 'Please select a customer and at least one product.';
        }
    }
    
    if (isset($_POST['delete_sale'])) {
        $sale_id = intval($_POST['sale_id'] ?? 0);
        if ($sale_id > 0) {
            $stmt = $conn->prepare("DELETE FROM sale_items WHERE sale_id = ?");
            $stmt->bind_param("i", $sale_id);
            $stmt->execute();
            $stmt->close();
            $stmt = $conn->prepare("DELETE FROM sales WHERE sale_id = ?");
            $stmt->bind_param("i", $sale_id);
            $stmt->execute();
            $stmt->close();
            header('Location: sales.php?success=Sale+deleted+successfully');
            exit;
        }
    }
}

// ============================
// FETCH DATA
// ============================

// Try to detect customer name column
$customer_name_col = 'name'; // default guess
$cols_result = $conn->query("SHOW COLUMNS FROM customers");
if ($cols_result) {
    while ($col = $cols_result->fetch_assoc()) {
        if (in_array($col['Field'], ['customer_name', 'fullname', 'name'])) {
            $customer_name_col = $col['Field'];
            break;
        }
    }
}

// Build customer query based on detected column
if ($customer_name_col == 'name') {
    $customer_query = "SELECT customer_id, name, email, phone FROM customers ORDER BY name";
} else {
    $customer_query = "SELECT customer_id, $customer_name_col as name, email, phone FROM customers ORDER BY $customer_name_col";
}

$customers = [];
$result = $conn->query($customer_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}

$products = [];
$result = $conn->query("SELECT product_id, name, price, stock FROM products WHERE stock > 0 ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Build sales query with detected customer name column
$sales_query = "SELECT s.*, c.$customer_name_col as customer_name 
                FROM sales s 
                LEFT JOIN customers c ON s.customer_id = c.customer_id 
                ORDER BY s.sale_date DESC";

$sales = [];
$result = $conn->query($sales_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
}

$total_sales = count($sales);
$total_revenue = array_sum(array_column($sales, 'total'));
$total_items_sold = array_sum(array_column($sales, 'total_items'));

// ============================
// NOW INCLUDE HEADER (OUTPUT)
// ============================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Content -->
<?php if ($success_message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>
<?php if ($error_message): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header"><span class="stat-title">Total Sales</span><div class="stat-icon blue"><i class="fas fa-shopping-cart"></i></div></div>
        <div class="stat-value"><?php echo $total_sales; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header"><span class="stat-title">Total Revenue</span><div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div></div>
        <div class="stat-value"><?php echo formatCurrency($total_revenue); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header"><span class="stat-title">Items Sold</span><div class="stat-icon orange"><i class="fas fa-box"></i></div></div>
        <div class="stat-value"><?php echo $total_items_sold; ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Sales Records</h3>
        <button class="btn btn-primary" onclick="document.getElementById('addSaleModal').classList.add('active')"><i class="fas fa-plus"></i> New Sale</button>
    </div>
    <div class="card-body">
        <div class="search-wrapper"><i class="fas fa-search"></i><input type="text" id="searchSales" placeholder="Search sales..." onkeyup="filterTable()"></div>
        <div class="table-container">
            <table id="salesTable">
                <thead>
                    <tr><th>Invoice</th><th>Customer</th><th>Items</th><th>Subtotal</th><th>Tax</th><th>Total</th><th>Date</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr><td colspan="9" class="text-center"><div class="empty-state"><i class="fas fa-shopping-basket"></i><p>No sales found.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sale['invoice_number'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                <td><?php echo $sale['total_items']; ?></td>
                                <td><?php echo formatCurrency($sale['subtotal']); ?></td>
                                <td><?php echo formatCurrency($sale['tax']); ?></td>
                                <td><strong><?php echo formatCurrency($sale['total']); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                                <td><span class="badge badge-success"><?php echo ucfirst($sale['status']); ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="invoice.php?id=<?php echo $sale['sale_id']; ?>" class="btn btn-sm btn-secondary"><i class="fas fa-file-invoice"></i></a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                            <input type="hidden" name="sale_id" value="<?php echo $sale['sale_id']; ?>">
                                            <button type="submit" name="delete_sale" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="addSaleModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus-circle"></i> New Sale</h3>
            <button class="modal-close" onclick="document.getElementById('addSaleModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['customer_id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <h4 style="margin:15px 0 10px;font-size:14px;color:var(--secondary);">Products</h4>
                <div id="productRows">
                    <div class="product-row" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:end;margin-bottom:10px;padding:10px;background:var(--dark);border-radius:8px;">
                        <select name="product_id[]" class="form-control" required onchange="updatePrice(this)" style="margin-bottom:0;">
                            <option value="">Select Product</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?php echo $p['product_id']; ?>" data-price="<?php echo $p['price']; ?>"><?php echo htmlspecialchars($p['name']); ?> (Stock: <?php echo $p['stock']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="quantity[]" class="form-control" min="1" value="1" required onchange="calcTotals()" style="margin-bottom:0;">
                        <input type="number" name="price[]" class="form-control" step="0.01" readonly style="margin-bottom:0;">
                        <input type="text" class="form-control row-total" readonly value="$0.00" style="margin-bottom:0;">
                        <span style="color:var(--danger);cursor:pointer;" onclick="removeRow(this)"><i class="fas fa-times"></i></span>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary" onclick="addRow()" style="margin-top:10px;"><i class="fas fa-plus"></i> Add Product</button>
                <div class="sale-summary" style="background:var(--dark);border:1px solid var(--dark-lighter);border-radius:8px;padding:15px;margin-top:15px;">
                    <div style="display:flex;justify-content:space-between;padding:5px 0;"><span>Subtotal:</span><span id="subtotal">$0.00</span></div>
                    <div style="display:flex;justify-content:space-between;padding:5px 0;"><span>Tax (10%):</span><span id="tax">$0.00</span></div>
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid var(--dark-lighter);margin-top:5px;font-size:18px;font-weight:700;color:var(--primary);"><span>Total:</span><span id="grandTotal">$0.00</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addSaleModal').classList.remove('active')">Cancel</button>
                <button type="submit" name="add_sale" class="btn btn-primary"><i class="fas fa-check"></i> Complete Sale</button>
            </div>
        </form>
    </div>
</div>

<script>
function updatePrice(select) {
    const price = select.options[select.selectedIndex].dataset.price || 0;
    const row = select.closest('.product-row');
    row.children[2].value = price;
    calcTotals();
}
function calcTotals() {
    let sub = 0;
    document.querySelectorAll('.product-row').forEach(row => {
        const q = parseFloat(row.children[1].value) || 0;
        const p = parseFloat(row.children[2].value) || 0;
        const t = q * p;
        row.children[3].value = '$' + t.toFixed(2);
        sub += t;
    });
    const tax = sub * 0.10, grand = sub + tax;
    document.getElementById('subtotal').textContent = '$' + sub.toFixed(2);
    document.getElementById('tax').textContent = '$' + tax.toFixed(2);
    document.getElementById('grandTotal').textContent = '$' + grand.toFixed(2);
}
function addRow() {
    const c = document.getElementById('productRows');
    const r = c.children[0].cloneNode(true);
    r.children[0].selectedIndex = 0;
    r.children[1].value = 1;
    r.children[2].value = '';
    r.children[3].value = '$0.00';
    c.appendChild(r);
}
function removeRow(x) {
    if (document.querySelectorAll('.product-row').length > 1) x.closest('.product-row').remove(), calcTotals();
}
function filterTable() {
    const t = document.getElementById('searchSales').value.toLowerCase();
    document.querySelectorAll('#salesTable tbody tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(t) ? '' : 'none');
}
document.querySelector('.modal-overlay').addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
</script>

</div></main></div></body></html>
<?php ob_end_flush(); ?>