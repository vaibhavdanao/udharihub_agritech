<?php
// Session check to ensure user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit(); // Ensure redirection happens only once
}

require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user']; // Get the current logged-in user

// Handle POST request to add supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    // Get supplier data from the POST request
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation: Check if the supplier already exists based on name or phone
    $check = $conn->prepare("SELECT id FROM suppliers WHERE krishikendra_id = ? AND (name = ? OR phone = ?)");
    $check->bind_param("iss", $user_id, $name, $phone);
    $check->execute();
    $check->store_result();

    // If supplier exists, prevent adding the new supplier
    if ($check->num_rows > 0) {
        echo "Supplier already exists.";
        exit();
    }

    $check->close();

    // Validate required fields are not empty
    if (!empty($name) && !empty($phone)) {
        // Insert the new supplier into the database with status 1 (active)
        $stmt = $conn->prepare("INSERT INTO suppliers (krishikendra_id, name, phone, address, status) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("isss", $user_id, $name, $phone, $address);
        $stmt->execute();
        $stmt->close();
        echo "Supplier added successfully!";
    } else {
        echo "Please fill in all required fields!";
    }
    exit();
}

// Pagination logic
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$total_query = $conn->prepare("SELECT COUNT(*) FROM suppliers WHERE krishikendra_id = ? AND status = 1");
$total_query->bind_param("i", $user_id);
$total_query->execute();
$total_query->bind_result($total_suppliers);
$total_query->fetch();
$total_query->close();

$stmt = $conn->prepare("SELECT id, name, phone, address, created_at FROM suppliers WHERE krishikendra_id = ? AND status = 1 ORDER BY created_at DESC LIMIT ?, ?");
$stmt->bind_param("iii", $user_id, $offset, $limit);
$stmt->execute();
$result = $stmt->get_result();
?>

<!-- ✅ Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Supplier List</h4>
        <a class="btn btn-info text-white" href="dashboard.php?section=add_supplier" >➕ Add Supplier</a>
    </div>

    <!-- ✅ Supplier Table -->
    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-primary">
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Date Added</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['phone']) ?></td>
                        <td><?= htmlspecialchars($row['address']) ?></td>
                        <td><?= date("d-m-Y", strtotime($row['created_at'])) ?></td>
                        <td>
                        <div class="d-flex flex-column flex-sm-row gap-2">
    <a class="btn btn-sm btn-success mb-2 mb-sm-0" href="dashboard.php?section=view_supplier_purches&supplier_id=<?= $row['id'] ?>">View Purchess</a>
    <a class="btn btn-sm btn-primary mb-2 mb-sm-0" href="dashboard.php?section=update_supplier&supplier_id=<?= $row['id'] ?>">Update</a>
    <a class="btn btn-sm btn-danger" href="remove_supplier.php?supplier_id=<?= $row['id'] ?>" >Remove</a>
</div>
           </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($result->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center text-muted">No suppliers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ✅ Pagination -->
    <?php
    $total_pages = ceil($total_suppliers / $limit);
    if ($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="dashboard.php?section=supplier&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- ✅ Modal Form -->
<div class="modal fade" id="supplierModal" tabindex="-1" aria-labelledby="supplierModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="supplierForm" method="POST" action="dashboard.php?section=supplier">
      <div class="modal-header">
        <h5 class="modal-title" id="supplierModalLabel">Add New Supplier</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div id="formError" class="text-danger mb-2" style="display:none;"></div>
          <div class="mb-3">
              <label for="name" class="form-label">Supplier Name</label>
              <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
              <label for="phone" class="form-label">Phone</label>
              <input type="tel" name="phone" class="form-control" required>
          </div>
          <div class="mb-3">
              <label for="address" class="form-label">Address</label>
              <textarea name="address" class="form-control" rows="2"></textarea>
          </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Save Supplier</button>
      </div>
      <input type="hidden" name="action" value="add"> <!-- Add action field -->
    </form>
  </div>
</div>

<!-- ✅ Bootstrap JS + Custom JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openSupplierModal() {
    document.getElementById('formError').style.display = 'none';
    document.getElementById("supplierForm").reset();
    const modal = new bootstrap.Modal(document.getElementById('supplierModal'));
    modal.show();
}

function removeSupplier(supplierId) {
    if (confirm("Are you sure you want to remove this supplier?")) {
        fetch('dashboard.php?section=supplier', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'remove',
                supplier_id: supplierId
            })
        })
        .then(res => res.text())
        .then(() => location.reload())
        .catch(err => alert("Failed to remove supplier"));
    }
}

function openUpdateModal(supplierId, name, phone, address) {
    document.getElementById('updateSupplierId').value = supplierId;
    document.getElementById('updateName').value = name;
    document.getElementById('updatePhone').value = phone;
    document.getElementById('updateAddress').value = address;
    const modal = new bootstrap.Modal(document.getElementById('updateSupplierModal'));
    modal.show();
}
</script>
