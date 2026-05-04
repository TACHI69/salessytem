<?php
require_once '../includes/header.php';

$message = '';

// Fetch customers and products for dropdowns
$customers = $conn->query("SELECT * FROM customers ORDER BY full_name");
$products = $conn->query("SELECT * FROM products WHERE stock_quantity > 0 ORDER BY product_name");

// Handle Process Sale
if (isset($_POST['process_sale'])) {
    $customer_id = intval($_POST['customer_id']);
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    
    if (empty($product_ids) || empty($customer_id)) {
        $message = showAlert("Please select a customer and at least one product!", "danger");
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            $invoice_number = generateInvoiceNumber($conn);
            $subtotal = 0;
            $sale_items = [];
            
            // Validate stock and calculate
            for ($i = 0; $i < count($product_ids); $i++) {
                $pid = intval($product_ids[$i]);
                $qty = intval($quantities[$i]);
                
                if ($qty <= 0) continue;
                
                $product = $conn->query("SELECT * FROM products WHERE product_id = $pid")->fetch_assoc();
                
                if (!$product) {
                    throw new Exception("Product not found!");
                }
                
                if ($product['stock_quantity'] < $qty) {
                    throw new Exception("Insufficient stock for {$product['product_name']}! Available: {$product['stock_quantity']}");
                }
                
                $item_subtotal = $product['unit_price'] * $qty;
                $subtotal += $item_subtotal;
                
                $sale_items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $product['unit_price'],
                    'subtotal' => $item_subtotal,
                    'product_name' => $product['product_name']
                ];
            }
            
            if (empty($sale_items)) {
                throw new Exception("No valid items selected!");
            }
            
            $tax = $subtotal * 0.08; // 8% tax
            $total = $subtotal + $tax;
            
            // Insert sale
            $stmt = $conn->prepare("INSERT INTO sales (invoice_number, customer_id, subtotal, tax_amount, total_amount) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sdddd", $invoice_number, $customer_id, $subtotal, $tax, $total);
            $stmt->execute();
            $sale_id = $conn->insert_id;
            
            // Insert items and update stock
            foreach ($sale_items as $item) {
                $stmt = $conn->prepare("INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $sale_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']);
                $stmt->execute();
                
                // Deduct stock
                $conn->query("UPDATE products SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = {$item['product_id']}");
            }
            
            // Create invoice record
            $conn->query("INSERT INTO invoices (sale_id, invoice_number, due_date) VALUES ($sale_id, '$invoice_number', DATE_ADD(CURDATE(), INTERVAL 30 DAY))");
            
            $conn->commit();
            
            // Redirect to invoice
            header("Location: invoice.php?id=$sale_id");
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = showAlert($e->getMessage(), "danger");
        }
    }
}
?>

<?php echo $message; ?>

<div class="card">
    <div class="card-header">
        <div class="card-title">New Sale / Purchase</div>
    </div>
    <div class="card-body">
        <form method="POST" id="saleForm">
            <div class="form-group">
                <label class="form-label">Select Customer *</label>
                <select name="customer_id" class="form-control" required>
                    <option value="">-- Choose Customer --</option>
                    <?php while($c = $customers->fetch_assoc()): ?>
                    <option value="<?php echo $c['customer_id']; ?>">
                        <?php echo $c['customer_code'] . ' - ' . $c['full_name']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Products</label>
                <div id="products-container">
                    <div class="product-row" id="product-row-0">
                        <div class="form-group">
                            <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this, 0)">
                                <option value="">Select Product</option>
                                <?php 
                                $products->data_seek(0);
                                while($p = $products->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $p['product_id']; ?>" 
                                        data-price="<?php echo $p['unit_price']; ?>"
                                        data-stock="<?php echo $p['stock_quantity']; ?>">
                                    <?php echo $p['product_name'] . ' ($' . $p['unit_price'] . ' - Stock: ' . $p['stock_quantity'] . ')'; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="number" name="quantity[]" class="form-control qty-input" 
                                   placeholder="Qty" min="1" value="1" required onchange="calculateTotal()">
                        </div>
                        <div class="form-group">
                            <input type="text" class="form-control price-display" placeholder="Unit Price" readonly>
                        </div>
                        <div class="form-group">
                            <input type="text" class="form-control subtotal-display" placeholder="Subtotal" readonly>
                        </div>
                        <div class="remove-product" onclick="removeProductRow(0)" style="visibility: hidden;">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-secondary mt-20" onclick="addProductRow()">
                    <i class="fas fa-plus"></i> Add Another Product
                </button>
            </div>
            
            <div class="sale-summary">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="summary-subtotal">$0.00</span>
                </div>
                <div class="summary-row">
                    <span>Tax (8%):</span>
                    <span id="summary-tax">$0.00</span>
                </div>
                <div class="summary-row total">
                    <span>Total Amount:</span>
                    <span id="summary-total">$0.00</span>
                </div>
            </div>
            
            <div class="mt-20" style="text-align: right;">
                <button type="submit" name="process_sale" class="btn btn-primary btn-lg">
                    <i class="fas fa-check"></i> Process Sale & Generate Invoice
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
    
    const options = document.querySelector('.product-select').innerHTML;
    
    newRow.innerHTML = `
        <div class="form-group">
            <select name="product_id[]" class="form-control product-select" required onchange="updatePrice(this, ${rowCount})">
                ${options}
            </select>
        </div>
        <div class="form-group">
            <input type="number" name="quantity[]" class="form-control qty-input" 
                   placeholder="Qty" min="1" value="1" required onchange="calculateTotal()">
        </div>
        <div class="form-group">
            <input type="text" class="form-control price-display" placeholder="Unit Price" readonly>
        </div>
        <div class="form-group">
            <input type="text" class="form-control subtotal-display" placeholder="Subtotal" readonly>
        </div>
        <div class="remove-product" onclick="removeProductRow(${rowCount})">
            <i class="fas fa-times-circle"></i>
        </div>
    `;
    
    container.appendChild(newRow);
    rowCount++;
}

function removeProductRow(id) {
    const row = document.getElementById(`product-row-${id}`);
    if (row) {
        row.remove();
        calculateTotal();
    }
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
    
    if (parseInt(qtyInput.value) > stock) {
        qtyInput.value = stock;
    }
    
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    const rows = document.querySelectorAll('.product-row');
    
    rows.forEach(row => {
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

// Prevent duplicate products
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
</script>

<?php require_once '../includes/footer.php'; ?>