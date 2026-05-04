<?php
$includes_path = dirname(__DIR__) . '/includes/';
require_once $includes_path . 'db.php';

$message = '';
$alert_type = 'success';

// Fetch customers and products
$customers = $conn->query("SELECT * FROM customers ORDER BY full_name");
$products = $conn->query("SELECT * FROM products WHERE stock_quantity > 0 ORDER BY product_name");

// Handle form submission
if (isset($_POST['process_sale'])) {
    $customer_id = intval($_POST['customer_id']);
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    
    if (empty($product_ids) || empty($customer_id)) {
        $message = "Please select a customer and at least one product!";
        $alert_type = 'danger';
    } else {
        $conn->begin_transaction();
        
        try {
            $invoice_number = generateInvoiceNumber($conn);
            $subtotal = 0;
            $sale_items = [];
            
            for ($i = 0; $i < count($product_ids); $i++) {
                $pid = intval($product_ids[$i]);
                $qty = intval($quantities[$i]);
                if ($qty <= 0) continue;
                
                $product = $conn->query("SELECT * FROM products WHERE product_id = $pid")->fetch_assoc();
                if (!$product) throw new Exception("Product not found!");
                if ($product['stock_quantity'] < $qty) throw new Exception("Insufficient stock for {$product['product_name']}! Available: {$product['stock_quantity']}");
                
                $item_subtotal = $product['unit_price'] * $qty;
                $subtotal += $item_subtotal;
                
                $sale_items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $product['unit_price'],
                    'subtotal' => $item_subtotal
                ];
            }
            
            if (empty($sale_items)) throw new Exception("No valid items selected!");
            
            $tax = $subtotal * 0.08;
            $total = $subtotal + $tax;
            
            // Insert sale
            $stmt = $conn->prepare("INSERT INTO sales (invoice_number, customer_id, subtotal, tax_amount, total_amount, sale_date, status, payment_method) VALUES (?, ?, ?, ?, ?, NOW(), 'completed', 'cash')");
            $stmt->bind_param("sdddd", $invoice_number, $customer_id, $subtotal, $tax, $total);
            $stmt->execute();
            $sale_id = $conn->insert_id;
            $stmt->close();
            
            // Insert sales_items (note: your table is sales_items, not sale_items)
            foreach ($sale_items as $item) {
                $stmt = $conn->prepare("INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $sale_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']);
                $stmt->execute();
                $stmt->close();
                
                // Update stock
                $conn->query("UPDATE products SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = {$item['product_id']}");
            }
            
            // Insert invoice record
            $conn->query("INSERT INTO invoices (sale_id, invoice_number, due_date) VALUES ($sale_id, '$invoice_number', DATE_ADD(CURDATE(), INTERVAL 30 DAY))");
            $conn->commit();
            
            $message = "Sale completed successfully! Invoice: $invoice_number";
            $alert_type = 'success';
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $alert_type = 'danger';
        }
    }
}

// Fetch sales for display
$sales_list = $conn->query("SELECT s.*, c.full_name as customer_name 
                            FROM sales s 
                            LEFT JOIN customers c ON s.customer_id = c.customer_id 
                            ORDER BY s.sale_date DESC");

// Calculate stats
$total_sales = $sales_list ? $sales_list->num_rows : 0;
$total_revenue = 0;
$total_items = 0;

if ($sales_list) {
    $sales_list->data_seek(0);
    while ($row = $sales_list->fetch_assoc()) {
        $total_revenue += floatval($row['total_amount']);
    }
    $sales_list->data_seek(0);
}

require_once $includes_path . 'header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $alert_type; ?>">
        <i class="fas fa-<?php echo $alert_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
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
        <div class="stat-header"><span class="stat-title">Tax Collected</span><div class="stat-icon orange"><i class="fas fa-receipt"></i></div></div>
        <div class="stat-value"><?php echo formatCurrency($total_revenue * 0.08); ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Sales Records</div>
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
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sales_list && $sales_list->num_rows > 0): ?>
                        <?php while($sale = $sales_list->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sale['invoice_number']); ?></td>
                                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                <td><?php echo formatCurrency($sale['subtotal']); ?></td>
                                <td><?php echo formatCurrency($sale['tax_amount']); ?></td>
                                <td><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                                <td><span class="badge badge-success"><?php echo ucfirst($sale['status']); ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="invoice.php?id=<?php echo $sale['sale_id']; ?>" class="btn btn-sm btn-secondary" title="View Invoice">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">
                                <div class="empty-state">
                                    <i class="fas fa-shopping-basket"></i>
                                    <p>No sales found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Sale Modal -->
<div class="modal-overlay" id="addSaleModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus-circle"></i> New Sale</h3>
            <button class="modal-close" onclick="document.getElementById('addSaleModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="saleForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Customer *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">-- Choose Customer --</option>
                        <?php $customers->data_seek(0); while($c = $customers->fetch_assoc()): ?>
                            <option value="<?php echo $c['customer_id']; ?>">
                                <?php echo $c['customer_code'] . ' - ' . htmlspecialchars($c['full_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Products</label>
                    <div id="products-container">
                        <div class="product-row" id="product-row-0" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:end;margin-bottom:10px;padding:10px;background:var(--dark);border-radius:8px;">
                            <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this, 0)" style="margin-bottom:0;">
                                <option value="">Select Product</option>
                                <?php $products->data_seek(0); while($p = $products->fetch_assoc()): ?>
                                    <option value="<?php echo $p['product_id']; ?>" data-price="<?php echo $p['unit_price']; ?>" data-stock="<?php echo $p['stock_quantity']; ?>">
                                        <?php echo htmlspecialchars($p['product_name']) . ' ($' . $p['unit_price'] . ' - Stock: ' . $p['stock_quantity'] . ')'; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <input type="number" name="quantity[]" class="form-control qty-input" placeholder="Qty" min="1" value="1" required onchange="calculateTotal()" style="margin-bottom:0;">
                            <input type="text" class="form-control price-display" placeholder="Unit Price" readonly style="margin-bottom:0;">
                            <input type="text" class="form-control subtotal-display" placeholder="Subtotal" readonly style="margin-bottom:0;">
                            <span class="remove-product" onclick="removeProductRow(0)" style="color:var(--danger);cursor:pointer;visibility:hidden;"><i class="fas fa-times-circle"></i></span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addProductRow()" style="margin-top:10px;">
                        <i class="fas fa-plus"></i> Add Another Product
                    </button>
                </div>
                
                <div class="sale-summary" style="background:var(--dark);border:1px solid var(--dark-lighter);border-radius:8px;padding:15px;margin-top:15px;">
                    <div style="display:flex;justify-content:space-between;padding:5px 0;"><span>Subtotal:</span><span id="summary-subtotal">$0.00</span></div>
                    <div style="display:flex;justify-content:space-between;padding:5px 0;"><span>Tax (8%):</span><span id="summary-tax">$0.00</span></div>
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid var(--dark-lighter);margin-top:5px;font-size:18px;font-weight:700;color:var(--primary);"><span>Total:</span><span id="summary-total">$0.00</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addSaleModal').classList.remove('active')">Cancel</button>
                <button type="submit" name="process_sale" class="btn btn-primary">
                    <i class="fas fa-check"></i> Process Sale
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let rowCount = 1;
function addProductRow() {
    const container = document.getElementById('products-container');
    const newRow = document.createElement('div');
    newRow.className = 'product-row';
    newRow.id = `product-row-${rowCount}`;
    newRow.style = 'display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:end;margin-bottom:10px;padding:10px;background:var(--dark);border-radius:8px;';
    const options = document.querySelector('.product-select').innerHTML;
    newRow.innerHTML = `
        <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this, ${rowCount})" style="margin-bottom:0;">${options}</select>
        <input type="number" name="quantity[]" class="form-control qty-input" placeholder="Qty" min="1" value="1" required onchange="calculateTotal()" style="margin-bottom:0;">
        <input type="text" class="form-control price-display" placeholder="Unit Price" readonly style="margin-bottom:0;">
        <input type="text" class="form-control subtotal-display" placeholder="Subtotal" readonly style="margin-bottom:0;">
        <span class="remove-product" onclick="removeProductRow(${rowCount})" style="color:var(--danger);cursor:pointer;"><i class="fas fa-times-circle"></i></span>
    `;
    container.appendChild(newRow);
    document.querySelectorAll('.remove-product').forEach(el => el.style.visibility = 'visible');
    rowCount++;
}
function removeProductRow(id) {
    const row = document.getElementById(`product-row-${id}`);
    if (row) { row.remove(); calculateTotal(); }
}
function updatePrice(select, rowId) {
    const option = select.selectedOptions[0];
    const price = parseFloat(option.dataset.price) || 0;
    const stock = parseInt(option.dataset.stock) || 0;
    const row = document.getElementById(`product-row-${rowId}`);
    const qtyInput = row.querySelector('.qty-input');
    const priceDisplay = row.querySelector('.price-display');
    priceDisplay.value = '$' + price.toFixed(2);
    qtyInput.max = stock;
    if (parseInt(qtyInput.value) > stock) qtyInput.value = stock;
    calculateTotal();
}
function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.product-row').forEach(row => {
        const select = row.querySelector('.product-select');
        const qty = parseInt(row.querySelector('.qty-input').value) || 0;
        const option = select.selectedOptions[0];
        const price = parseFloat(option.dataset.price) || 0;
        const subtotalDisplay = row.querySelector('.subtotal-display');
        const rowSubtotal = price * qty;
        subtotalDisplay.value = '$' + rowSubtotal.toFixed(2);
        subtotal += rowSubtotal;
    });
    const tax = subtotal * 0.08;
    const total = subtotal + tax;
    document.getElementById('summary-subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('summary-tax').textContent = '$' + tax.toFixed(2);
    document.getElementById('summary-total').textContent = '$' + total.toFixed(2);
}
document.getElementById('saleForm').addEventListener('change', function(e) {
    if (e.target.classList.contains('product-select')) {
        const selects = document.querySelectorAll('.product-select');
        const values = Array.from(selects).map(s => s.value).filter(v => v);
        const unique = [...new Set(values)];
        if (values.length !== unique.length) {
            alert('This product is already selected!');
            e.target.value = '';
        }
    }
});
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

<?php require_once $includes_path . 'footer.php'; ?>