<?php
require_once '../includes/header.php';

$message = '';

// Handle Add Product
if (isset($_POST['add_product'])) {
    $code = 'PRD-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    $name = $conn->real_escape_string($_POST['product_name']);
    $desc = $conn->real_escape_string($_POST['description']);
    $category = $conn->real_escape_string($_POST['category']);
    $price = floatval($_POST['unit_price']);
    $stock = intval($_POST['stock_quantity']);
    
    $sql = "INSERT INTO products (product_code, product_name, description, category, unit_price, stock_quantity) 
            VALUES ('$code', '$name', '$desc', '$category', $price, $stock)";
    
    if ($conn->query($sql)) {
        $message = showAlert("Product added successfully!");
    } else {
        $message = showAlert("Error: " . $conn->error, "danger");
    }
}

// Handle Edit Product
if (isset($_POST['edit_product'])) {
    $id = intval($_POST['product_id']);
    $name = $conn->real_escape_string($_POST['product_name']);
    $desc = $conn->real_escape_string($_POST['description']);
    $category = $conn->real_escape_string($_POST['category']);
    $price = floatval($_POST['unit_price']);
    $stock = intval($_POST['stock_quantity']);
    
    $sql = "UPDATE products SET 
            product_name='$name', description='$desc', category='$category', 
            unit_price=$price, stock_quantity=$stock 
            WHERE product_id=$id";
    
    if ($conn->query($sql)) {
        $message = showAlert("Product updated successfully!");
    } else {
        $message = showAlert("Error: " . $conn->error, "danger");
    }
}

// Handle Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM products WHERE product_id = $id");
    $message = showAlert("Product deleted successfully!");
}

// Fetch products
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = $search ? "WHERE product_name LIKE '%$search%' OR product_code LIKE '%$search%' OR category LIKE '%$search%'" : '';
$products = $conn->query("SELECT * FROM products $where ORDER BY product_id DESC");
?>

<?php echo $message; ?>

<div class="card">
    <div class="card-header">
        <div class="card-title">Inventory Management</div>
        <div class="btn-group">
            <div class="search-wrapper" style="margin-bottom: 0;">
                <form method="GET" style="margin: 0;">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search products..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           onchange="this.form.submit()">
                </form>
            </div>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Product
            </button>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $products->fetch_assoc()): 
                        $stockClass = $row['stock_quantity'] <= $row['min_stock_level'] ? 'stock-low' : 'stock-ok';
                        $statusBadge = $row['stock_quantity'] > 0 ? 
                            '<span class="badge badge-success">In Stock</span>' : 
                            '<span class="badge badge-danger">Out of Stock</span>';
                    ?>
                    <tr>
                        <td><strong><?php echo $row['product_code']; ?></strong></td>
                        <td>
                            <?php echo $row['product_name']; ?><br>
                            <small style="color: var(--secondary);"><?php echo substr($row['description'], 0, 50); ?>...</small>
                        </td>
                        <td><?php echo $row['category']; ?></td>
                        <td><?php echo formatCurrency($row['unit_price']); ?></td>
                        <td class="<?php echo $stockClass; ?>">
                            <?php echo $row['stock_quantity']; ?> units
                        </td>
                        <td><?php echo $statusBadge; ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-secondary" onclick='editProduct(<?php echo json_encode($row); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $row['product_id']; ?>" class="btn btn-sm btn-danger delete-btn">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($products->num_rows == 0): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i class="fas fa-boxes"></i>
                            <h3>No products found</h3>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add New Product</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Product Name *</label>
                    <input type="text" name="product_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" class="form-control" placeholder="e.g., Electronics, Accessories">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Unit Price *</label>
                        <input type="number" step="0.01" name="unit_price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock Quantity *</label>
                        <input type="number" name="stock_quantity" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Edit Product</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="product_id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Product Name *</label>
                    <input type="text" name="product_name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" id="edit_category" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Unit Price *</label>
                        <input type="number" step="0.01" name="unit_price" id="edit_price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock Quantity *</label>
                        <input type="number" name="stock_quantity" id="edit_stock" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" name="edit_product" class="btn btn-primary">Update Product</button>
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

function editProduct(data) {
    document.getElementById('edit_id').value = data.product_id;
    document.getElementById('edit_name').value = data.product_name;
    document.getElementById('edit_category').value = data.category;
    document.getElementById('edit_description').value = data.description;
    document.getElementById('edit_price').value = data.unit_price;
    document.getElementById('edit_stock').value = data.stock_quantity;
    openModal('editModal');
}

document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.classList.remove('active');
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>