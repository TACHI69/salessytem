<?php
$includes_path = dirname(__DIR__) . '/includes/';
require_once $includes_path . 'header.php';
require_once $includes_path . 'functions.php';

// Generate new order number
$newOrderNumber = generateOrderNumber($conn);

// Fetch customers and products for dropdowns
$customers = $conn->query("SELECT customer_id, full_name, customer_code FROM customers ORDER BY full_name");
$products = $conn->query("SELECT product_id, product_name, price, stock_quantity FROM products WHERE stock_quantity > 0 ORDER BY product_name");

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id']);
    $items = $_POST['items'] ?? [];
    $tax_rate = floatval($_POST['tax_rate'] ?? 0);
    
    if (empty($customer_id)) {
        $error = 'Please select a customer';
    } elseif (empty($items)) {
        $error = 'Please add at least one item';
    } else {
        $conn->begin_transaction();
        
        try {
            // Calculate totals
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += floatval($item['price']) * intval($item['quantity']);
            }
            $tax_amount = $subtotal * ($tax_rate / 100);
            $total_amount = $subtotal + $tax_amount;
            
            // Insert sale with generated order number
            $orderNum = generateOrderNumber($conn);
            $stmt = $conn->prepare("
                INSERT INTO sales (invoice_number, customer_id, sale_date, subtotal, tax_rate, tax_amount, total_amount, status, created_by) 
                VALUES (?, ?, NOW(), ?, ?, ?, ?, 'completed', ?)
            ");
            $created_by = $_SESSION['user_id'] ?? 1;
            $stmt->bind_param("sidddddi", $orderNum, $customer_id, $subtotal, $tax_rate, $tax_amount, $total_amount, $created_by);
            $stmt->execute();
            $sale_id = $conn->insert_id;
            
            // Insert sale items
            $itemStmt = $conn->prepare("
                INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, total_price) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            foreach ($items as $item) {
                $product_id = intval($item['product_id']);
                $quantity = intval($item['quantity']);
                $price = floatval($item['price']);
                $item_total = $price * $quantity;
                
                $itemStmt->bind_param("iiidd", $sale_id, $product_id, $quantity, $price, $item_total);
                $itemStmt->execute();
                
                // Update stock
                $conn->query("UPDATE products SET stock_quantity = stock_quantity - $quantity WHERE product_id = $product_id");
            }
            
            $conn->commit();
            $success = true;
            $generatedOrder = $orderNum;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error creating sale: ' . $e->getMessage();
        }
    }
}
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-plus-circle"></i> Create New Sale
        </div>
        <div class="order-number-display">
            <span class="label">Order Number:</span>
            <span class="value"><?php echo $newOrderNumber; ?></span>
        </div>
    </div>
    
    <div class="card-body">
        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div>
                <h4>Sale Created Successfully!</h4>
                <p>Order Number: <strong><?php echo $generatedOrder; ?></strong></p>
                <a href="invoice.php?id=<?php echo $sale_id; ?>" class="btn btn-primary">
                    <i class="fas fa-file-invoice"></i> View Invoice
                </a>
                <a href="create_sale.php" class="btn btn-secondary">Create Another</a>
            </div>
        </div>
        <?php else: ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" id="saleForm">
            <div class="form-section">
                <h3><i class="fas fa-user"></i> Customer Information</h3>
                <div class="form-group">
                    <label>Select Customer</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">-- Choose Customer --</option>
                        <?php while($c = $customers->fetch_assoc()): ?>
                        <option value="<?php echo $c['customer_id']; ?>">
                            <?php echo htmlspecialchars($c['full_name']); ?> (<?php echo $c['customer_code']; ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-section">
                <h3><i class="fas fa-boxes"></i> Order Items</h3>
                <div id="items-container">
                    <div class="item-row">
                        <select class="form-control product-select" onchange="updatePrice(this)" required>
                            <option value="">Select Product</option>
                            <?php 
                            $products->data_seek(0);
                            while($p = $products->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $p['product_id']; ?>" 
                                    data-price="<?php echo $p['price']; ?>"
                                    data-stock="<?php echo $p['stock_quantity']; ?>">
                                <?php echo htmlspecialchars($p['product_name']); ?> 
                                ($<?php echo number_format($p['price'], 2); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <input type="number" class="form-control qty-input" placeholder="Qty" min="1" value="1" onchange="calculateTotals()">
                        <input type="text" class="form-control price-input" placeholder="Price" readonly>
                        <input type="text" class="form-control total-input" placeholder="Total" readonly>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary" onclick="addItem()">
                    <i class="fas fa-plus"></i> Add Item
                </button>
            </div>
            
            <div class="form-section">
                <h3><i class="fas fa-calculator"></i> Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <strong id="subtotal">$0.00</strong>
                </div>
                <div class="form-group">
                    <label>Tax Rate (%)</label>
                    <input type="number" name="tax_rate" id="taxRate" class="form-control" value="0" step="0.01" onchange="calculateTotals()">
                </div>
                <div class="summary-row">
                    <span>Tax Amount:</span>
                    <strong id="taxAmount">$0.00</strong>
                </div>
                <div class="summary-row total">
                    <span>Total Amount:</span>
                    <strong id="grandTotal">$0.00</strong>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-check"></i> Create Order <?php echo $newOrderNumber; ?>
                </button>
                <a href="sales_report.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
let productOptions = `<?php 
    $products->data_seek(0);
    $opts = '';
    while($p = $products->fetch_assoc()) {
        $opts .= '<option value="'.$p['product_id'].'" data-price="'.$p['price'].'" data-stock="'.$p['stock_quantity'].'">'.htmlspecialchars($p['product_name']).' ($'.number_format($p['price'],2).')</option>';
    }
    echo $opts;
?>`;

function addItem() {
    const container = document.getElementById('items-container');
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = `
        <select class="form-control product-select" onchange="updatePrice(this)" name="items[][product_id]" required>
            <option value="">Select Product</option>
            ${productOptions}
        </select>
        <input type="number" class="form-control qty-input" name="items[][quantity]" placeholder="Qty" min="1" value="1" onchange="calculateTotals()">
        <input type="hidden" name="items[][price]" class="price-hidden">
        <input type="text" class="form-control price-input" placeholder="Price" readonly>
        <input type="text" class="form-control total-input" placeholder="Total" readonly>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">
            <i class="fas fa-trash"></i>
        </button>
    `;
    container.appendChild(row);
}

function removeItem(btn) {
    btn.closest('.item-row').remove();
    calculateTotals();
}

function updatePrice(select) {
    const row = select.closest('.item-row');
    const price = select.options[select.selectedIndex].dataset.price || 0;
    row.querySelector('.price-input').value = '$' + parseFloat(price).toFixed(2);
    row.querySelector('.price-hidden').value = price;
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const select = row.querySelector('.product-select');
        const qty = parseInt(row.querySelector('.qty-input').value) || 0;
        const price = parseFloat(select.options[select.selectedIndex].dataset.price) || 0;
        const total = qty * price;
        row.querySelector('.total-input').value = '$' + total.toFixed(2);
        if (price > 0) subtotal += total;
    });
    
    const taxRate = parseFloat(document.getElementById('taxRate').value) || 0;
    const taxAmount = subtotal * (taxRate / 100);
    const grandTotal = subtotal + taxAmount;
    
    document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('taxAmount').textContent = '$' + taxAmount.toFixed(2);
    document.getElementById('grandTotal').textContent = '$' + grandTotal.toFixed(2);
}
</script>

<style>
.order-number-display {
    background: var(--primary);
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    font-family: 'Courier New', monospace;
}
.order-number-display .label {
    font-size: 12px;
    opacity: 0.8;
    margin-right: 8px;
}
.order-number-display .value {
    font-size: 16px;
    font-weight: bold;
    letter-spacing: 1px;
}
.form-section {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--border);
}
.form-section h3 {
    margin-bottom: 15px;
    color: var(--primary);
    font-size: 16px;
}
.item-row {
    display: grid;
    grid-template-columns: 2fr 80px 120px 120px 40px;
    gap: 10px;
    align-items: center;
    margin-bottom: 10px;
    padding: 10px;
    background: rgba(0,0,0,0.02);
    border-radius: 6px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
}
.summary-row.total {
    font-size: 20px;
    color: var(--success);
    border-top: 2px solid var(--success);
    margin-top: 10px;
    padding-top: 15px;
}
.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 30px;
}
.alert {
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>

<?php require_once $includes_path . 'footer.php'; ?>