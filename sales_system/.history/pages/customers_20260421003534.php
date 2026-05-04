<?php
require_once '../includes/header.php';

$message = '';

// Handle Add Customer
if (isset($_POST['add_customer'])) {
    $code = generateCustomerCode($conn);
    $name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $address = $conn->real_escape_string($_POST['address']);
    $city = $conn->real_escape_string($_POST['city']);
    
    $sql = "INSERT INTO customers (customer_code, full_name, email, phone, address, city) 
            VALUES ('$code', '$name', '$email', '$phone', '$address', '$city')";
    
    if ($conn->query($sql)) {
        $message = showAlert("Customer added successfully! Code: $code");
    } else {
        $message = showAlert("Error: " . $conn->error, "danger");
    }
}

// Handle Edit Customer
if (isset($_POST['edit_customer'])) {
    $id = intval($_POST['customer_id']);
    $name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $address = $conn->real_escape_string($_POST['address']);
    $city = $conn->real_escape_string($_POST['city']);
    
    $sql = "UPDATE customers SET 
            full_name='$name', email='$email', phone='$phone', 
            address='$address', city='$city' 
            WHERE customer_id=$id";
    
    if ($conn->query($sql)) {
        $message = showAlert("Customer updated successfully!");
    } else {
        $message = showAlert("Error: " . $conn->error, "danger");
    }
}

// Handle Delete Customer
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if customer has sales
    $check = $conn->query("SELECT COUNT(*) as count FROM sales WHERE customer_id = $id")->fetch_assoc()['count'];
    
    if ($check > 0) {
        $message = showAlert("Cannot delete customer with existing sales records!", "danger");
    } else {
        $conn->query("DELETE FROM customers WHERE customer_id = $id");
        $message = showAlert("Customer deleted successfully!");
    }
}

// Fetch all customers
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = $search ? "WHERE full_name LIKE '%$search%' OR customer_code LIKE '%$search%' OR email LIKE '%$search%'" : '';
$customers = $conn->query("SELECT * FROM customers $where ORDER BY customer_id DESC");
?>

<?php echo $message; ?>

<div class="card">
    <div class="card-header">
        <div class="card-title">Customer Management</div>
        <div class="btn-group">
            <div class="search-wrapper" style="margin-bottom: 0;">
                <form method="GET" style="margin: 0;">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search customers..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           onchange="this.form.submit()">
                </form>
            </div>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Customer
            </button>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $customers->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $row['customer_code']; ?></strong></td>
                        <td><?php echo $row['full_name']; ?></td>
                        <td><?php echo $row['email']; ?></td>
                        <td><?php echo $row['phone']; ?></td>
                        <td><?php echo $row['city']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-secondary" onclick='editCustomer(<?php echo json_encode($row); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $row['customer_id']; ?>" class="btn btn-sm btn-danger delete-btn">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($customers->num_rows == 0): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i class="fas fa-users"></i>
                            <h3>No customers found</h3>
                            <p>Add your first customer to get started</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add New Customer</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" name="add_customer" class="btn btn-primary">Add Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Edit Customer</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="customer_id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" id="edit_city" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" name="edit_customer" class="btn btn-primary">Update Customer</button>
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

function editCustomer(data) {
    document.getElementById('edit_id').value = data.customer_id;
    document.getElementById('edit_name').value = data.full_name;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_phone').value = data.phone;
    document.getElementById('edit_address').value = data.address;
    document.getElementById('edit_city').value = data.city;
    openModal('editModal');
}

// Close modal on outside click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.classList.remove('active');
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>