<?php
// ============================================================
// sales.php - ALL PHP LOGIC MUST COME BEFORE ANY OUTPUT
// ============================================================

// If db.php is in a sibling folder:
require_once __DIR__ . '/../../includes/db.php';

// --- HANDLE ALL FORM SUBMISSIONS & REDIRECTS FIRST ---
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_sale'])) {
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['price'] ?? [];
        
        if ($customer_id > 0 && !empty($product_ids)) {
            try {
                $pdo->beginTransaction();
                
                // Calculate totals
                $subtotal = 0;
                $total_items = 0;
                for ($i = 0; $i < count($product_ids); $i++) {
                    $subtotal += floatval($quantities[$i]) * floatval($prices[$i]);
                    $total_items += intval($quantities[$i]);
                }
                $tax = $subtotal * 0.10; // 10% tax
                $total = $subtotal + $tax;
                
                // Insert sale
                $stmt = $pdo->prepare("INSERT INTO sales (customer_id, total_items, subtotal, tax, total, sale_date, status) 
                                       VALUES (?, ?, ?, ?, ?, NOW(), 'completed')");
                $stmt->execute([$customer_id, $total_items, $subtotal, $tax, $total]);
                $sale_id = $pdo->lastInsertId();
                
                // Insert sale items & update inventory
                $item_stmt = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price, total) 
                                            VALUES (?, ?, ?, ?, ?)");
                $stock_stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                
                for ($i = 0; $i < count($product_ids); $i++) {
                    $pid = intval($product_ids[$i]);
                    $qty = intval($quantities[$i]);
                    $price = floatval($prices[$i]);
                    $item_total = $qty * $price;
                    
                    $item_stmt->execute([$sale_id, $pid, $qty, $price, $item_total]);
                    $stock_stmt->execute([$qty, $pid]);
                }
                
                $pdo->commit();
                
                // ✅ REDIRECT AFTER SUCCESS (before any output)
                header('Location: sales.php?success=Sale+added+successfully');
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_message = 'Error: ' . $e->getMessage();
            }
        } else {
            $error_message = 'Please select a customer and at least one product.';
        }
    }
    
    if (isset($_POST['delete_sale'])) {
        $sale_id = intval($_POST['sale_id'] ?? 0);
        if ($sale_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?");
            $stmt->execute([$sale_id]);
            $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ?");
            $stmt->execute([$sale_id]);
            
            // ✅ REDIRECT AFTER DELETE (before any output)
            header('Location: sales.php?success=Sale+deleted+successfully');
            exit;
        }
    }
}

// --- FETCH DATA FOR THE PAGE ---
// Get customers for dropdown
$customers = $pdo->query("SELECT id, name, email, phone FROM customers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get products for dropdown
$products = $pdo->query("SELECT id, name, price, stock FROM products WHERE stock > 0 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get sales with customer info
$sales = $pdo->query("SELECT s.*, c.name as customer_name, c.email as customer_email 
                      FROM sales s 
                      LEFT JOIN customers c ON s.customer_id = c.id 
                      ORDER BY s.sale_date DESC")->fetchAll(PDO::FETCH_ASSOC);

// Check for success message from redirect
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}

// ============================================================
// NOW INCLUDE HEADER (this outputs HTML - must be LAST)
// ============================================================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Success/Error Alerts -->
<?php if ($success_message): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
    </div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Sales</span>
            <div class="stat-icon blue"><i class="fas fa-shopping-cart"></i></div>
        </div>
        <div class="stat-value"><?php echo count($sales); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Today's Revenue</span>
            <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
        </div>
        <div class="stat-value">$<?php echo number_format(array_sum(array_column($sales, 'total')), 2); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">Items Sold</span>
            <div class="stat-icon orange"><i class="fas fa-box"></i></div>
        </div>
        <div class="stat-value"><?php echo array_sum(array_column($sales, 'total_items')); ?></div>
    </div>
</div>

<!-- Sales Table Card -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> All Sales</h3>
        <button class="btn btn-primary" onclick="openModal('addSaleModal')">
            <i class="fas fa-plus"></i> New Sale
        </button>
    </div>
    <div class="card-body">
        <div class="search-wrapper">
            <i class="fas fa-search"></i>
            <input type="text" id="searchSales" placeholder="Search sales..." onkeyup="filterSales()">
        </div>
        <div class="table-container">
            <table id="salesTable">
                <thead>
                    <tr>
                        <th>ID</th>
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
                                <td>#<?php echo $sale['id']; ?></td>
                                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                <td><?php echo $sale['total_items']; ?></td>
                                <td>$<?php echo number_format($sale['subtotal'], 2); ?></td>
                                <td>$<?php echo number_format($sale['tax'], 2); ?></td>
                                <td><strong>$<?php echo number_format($sale['total'], 2); ?></strong></td>
                                <td><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></td>
                                <td><span class="badge badge-success"><?php echo ucfirst($sale['status']); ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="invoice.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-secondary">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this sale?');">
                                            <input type="hidden" name="sale_id" value="<?php echo $sale['id']; ?>">
                                            <button type="submit" name="delete_sale" class="btn btn-sm btn-danger">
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
            <button class="modal-close" onclick="closeModal('addSaleModal')">&times;</button>
        </div>
        <form method="POST" id="saleForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['name']); ?> 
                                (<?php echo htmlspecialchars($customer['phone'] ?? $customer['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <h4 style="margin: 20px 0 10px; font-size: 14px; color: var(--secondary);">Products</h4>
                <div id="productRows">
                    <div class="product-row">
                        <div class="form-group">
                            <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this)">
                                <option value="">Select Product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>" data-stock="<?php echo $product['stock']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['stock']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="number" name="quantity[]" class="form-control qty-input" min="1" value="1" required onchange="calculateTotals()">
                        </div>
                        <div class="form-group">
                            <input type="number" name="price[]" class="form-control price-input" step="0.01" readonly>
                        </div>
                        <div class="form-group">
                            <input type="text" class="form-control row-total" readonly value="$0.00">
                        </div>
                        <div class="remove-product" onclick="removeProductRow(this)">
                            <i class="fas fa-times"></i>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-secondary" onclick="addProductRow()" style="margin-top: 10px;">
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
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSaleModal')">Cancel</button>
                <button type="submit" name="add_sale" class="btn btn-primary">
                    <i class="fas fa-check"></i> Complete Sale
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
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
function addProductRow() {
    const container = document.getElementById('productRows');
    const firstRow = container.querySelector('.product-row');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelectorAll('input').forEach(input => {
        if (!input.classList.contains('price-input') && !input.classList.contains('row-total')) {
            input.value = input.classList.contains('qty-input') ? 1 : '';
        }
    });
    newRow.querySelector('.product-select').selectedIndex = 0;
    newRow.querySelector('.price-input').value = '';
    newRow.querySelector('.row-total').value = '$0.00';
    container.appendChild(newRow);
    calculateTotals();
}
function removeProductRow(btn) {
    const rows = document.querySelectorAll('.product-row');
    if (rows.length > 1) {
        btn.closest('.product-row').remove();
        calculateTotals();
    }
}
function filterSales() {
    const term = document.getElementById('searchSales').value.toLowerCase();
    document.querySelectorAll('#salesTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
    });
}
// Close modal on outside click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});
</script>

<?php
// Close the content div and body/html tags (header.php opened them)
// If you have a footer.php, include it here:
// require_once __DIR__ . '/../includes/footer.php';
?>
</div></main></div></body></html>