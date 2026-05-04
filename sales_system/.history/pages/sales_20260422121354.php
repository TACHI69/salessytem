<?php
// ============================================================
// sales.php - ALL PHP LOGIC FIRST (NO OUTPUT BEFORE THIS)
// ============================================================

session_start();
require_once __DIR__ . '/../includes/db.php';

// --- STEP 1: HANDLE ALL POST REQUESTS & REDIRECTS ---
// These MUST happen before any output (including header.php)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Handle: Add New Sale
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
            
            $item_stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price, total) 
                                         VALUES (?, ?, ?, ?, ?)");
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
            
            // ✅ REDIRECT BEFORE ANY OUTPUT
            header('Location: sales.php?success=Sale+added+successfully');
            exit;
        } else {
            $_SESSION['error_message'] = 'Please select a customer and at least one product.';
            header('Location: sales.php');
            exit;
        }
    }
    
    // Handle: Delete Sale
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
            
            // ✅ REDIRECT BEFORE ANY OUTPUT
            header('Location: sales.php?success=Sale+deleted+successfully');
            exit;
        }
    }
}

// --- STEP 2: FETCH ALL DATA FOR THE PAGE ---
$success_message = $_GET['success'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);

// Get customers for dropdown
$customers = [];
$result = $conn->query("SELECT customer_id, name, email, phone FROM customers ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}

// Get products for dropdown
$products = [];
$result = $conn->query("SELECT product_id, name, price, stock FROM products WHERE stock > 0 ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Get sales list
$sales = [];
$result = $conn->query("SELECT s.*, c.name as customer_name, c.email as customer_email 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.customer_id 
                        ORDER BY s.sale_date DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
}

// Calculate stats
$total_sales = count($sales);
$total_revenue = array_sum(array_column($sales, 'total'));
$total_items_sold = array_sum(array_column($sales, 'total_items'));

// ============================================================
// STEP 3: NOW INCLUDE HEADER (THIS OUTPUTS HTML)
// ============================================================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Content -->
<?php if ($success_message): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Sales</span>
            <div class="stat-icon blue"><i class="fas fa-shopping-cart"></i></div>
        </div>
        <div class="stat-value"><?php echo $total_sales; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Revenue</span>
            <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
        </div>
        <div class="stat-value"><?php echo formatCurrency($total_revenue); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Items Sold</span>
            <div class="stat-icon orange"><i class="fas fa-box"></i></div>
        </div>
        <div class="stat-value"><?php echo $total_items_sold; ?></div>
    </div>
</div>

<!-- Sales Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Sales Records</h3>
        <button class="btn btn-primary" onclick="document.getElementById('addSaleModal').classList.add('active')">
            <i class="fas fa-plus"></i> New Sale
        </button>
    </div>
    <div class="card-body">
        <div class="search-wrapper">
            <i class="fas fa-search"></i>
            <input type="text" id="searchSales" placeholder="Search sales..." onkeyup="filterTable()">
        </div>
        <div class="table-container">
            <table id="salesTable">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="9" class="text-center">
                                <div class="empty-state">
                                    <i class="fas fa-shopping-basket"></i>
                                    <p>No sales found. Create your first sale!</p>
                                </div>
                            </td>
                        </tr>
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
                                        <a href="invoice.php?id=<?php echo $sale['sale_id']; ?>" class="btn btn-sm btn-secondary" title="View Invoice">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this sale?');">
                                            <input type="hidden" name="sale_id" value="<?php echo $sale['sale_id']; ?>">
                                            <button type="submit" name="delete_sale" class="btn btn-sm btn-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Add Sale Modal -->
<div class="modal-overlay" id="addSaleModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus-circle"></i> New Sale</h3>
            <button class="modal-close" onclick="document.getElementById('addSaleModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="saleForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['customer_id']; ?>">
                                <?php echo htmlspecialchars($customer['name']); ?> 
                                (<?php echo htmlspecialchars($customer['phone'] ?? $customer['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <h4 style="margin: 20px 0 10px; font-size: 14px; color: var(--secondary);">Products</h4>
                <div id="productRows">
                    <div class="product-row">
                        <div class="form-group" style="margin-bottom:0;">
                            <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this)">
                                <option value="">Select Product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['product_id']; ?>" data-price="<?php echo $product['price']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['stock']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <input type="number" name="quantity[]" class="form-control qty-input" min="1" value="1" required onchange="calculateTotals()">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <input type="number" name="price[]" class="form-control price-input" step="0.01" readonly>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <input type="text" class="form-control row-total" readonly value="$0.00">
                        </div>
                        <div class="remove-product" onclick="removeRow(this)">
                            <i class="fas fa-times"></i>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-secondary" onclick="addRow()" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Add Product
                </button>
                
                <div class="sale-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">$0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (10%):</span>
                        <span id="tax">$0.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span id="grandTotal">$0.00</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addSaleModal').classList.remove('active')">Cancel</button>
                <button type="submit" name="add_sale" class="btn btn-primary">
                    <i class="fas fa-check"></i> Complete Sale
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updatePrice(select) {
    const price = select.options[select.selectedIndex].dataset.price || 0;
    const row = select.closest('.product-row');
    row.querySelector('.price-input').value = price;
    calculateTotals();
}
function calculateTotals() {
    let subtotal = 0;
    document.querySelectorAll('.product-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
        const price = parseFloat(row.querySelector('.price-input').value) || 0;
        const total = qty * price;
        row.querySelector('.row-total').value = '$' + total.toFixed(2);
        subtotal += total;
    });
    const tax = subtotal * 0.10;
    const grand = subtotal + tax;
    document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('tax').textContent = '$' + tax.toFixed(2);
    document.getElementById('grandTotal').textContent = '$' + grand.toFixed(2);
}
function addRow() {
    const container = document.getElementById('productRows');
    const firstRow = container.querySelector('.product-row');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelector('.product-select').selectedIndex = 0;
    newRow.querySelector('.price-input').value = '';
    newRow.querySelector('.qty-input').value = 1;
    newRow.querySelector('.row-total').value = '$0.00';
    container.appendChild(newRow);
    calculateTotals();
}
function removeRow(btn) {
    if (document.querySelectorAll('.product-row').length > 1) {
        btn.closest('.product-row').remove();
        calculateTotals();
    }
}
function filterTable() {
    const term = document.getElementById('searchSales').value.toLowerCase();
    document.querySelectorAll('#salesTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
    });
}
document.querySelector('.modal-overlay').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
});
</script>

<?php
// Close tags opened in header.php
?>
</div></main></div></body></html>