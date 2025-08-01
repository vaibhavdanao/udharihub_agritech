<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    include("backup.php");
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit(); // Ensure redirection happens only once
}

require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Pagination logic
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Category filter
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// SQL query
$sql = "SELECT p.id, p.name, p.unit, p.current_stock, p.category_id, p.purchase_price, p.selling_price, p.udhari_selling_price, p.hsn_code, p.batch_number, p.expiry_date, p.gst, s.name AS supplier_name, c.name AS category_name
        FROM products p 
        LEFT JOIN suppliers s ON p.supplier_id = s.id
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.krishikendra_id = ?";

if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
}

$sql .= " ORDER BY p.current_stock DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if ($category_id > 0) {
    $stmt->bind_param("iiii", $krishikendra_id, $category_id, $limit, $offset);
} else {
    $stmt->bind_param("iii", $krishikendra_id, $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch categories
$category_sql = "SELECT id, name FROM categories";
$category_res = $conn->query($category_sql);
$categories = $category_res->fetch_all(MYSQLI_ASSOC);

// Count total products
$count_sql = "SELECT COUNT(*) AS total FROM products WHERE krishikendra_id = ?";
if ($category_id > 0) {
    $count_sql .= " AND category_id = ?";
}
$count_stmt = $conn->prepare($count_sql);
if ($category_id > 0) {
    $count_stmt->bind_param("ii", $krishikendra_id, $category_id);
} else {
    $count_stmt->bind_param("i", $krishikendra_id);
}
$count_stmt->execute();
$count_res = $count_stmt->get_result();
$total_products = $count_res->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">📦 Stock Management</h4>
    <div class="d-flex gap-2 flex-wrap">
        <a href="dashboard.php?section=add_product" class="btn btn-success btn-sm">+ Add Product</a>
        <a href="dashboard.php?section=add_stock" class="btn btn-primary btn-sm">+ Add Stock</a>
    </div>
</div>

<!-- Category Filter -->
<form method="GET" class="mb-3">
    <div class="d-flex justify-content-between">
        <div>
            <label for="category_id" class="form-label">Select Category</label>
            <select name="category_id" id="category_id" class="form-select" onchange="this.form.submit()">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $category_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <input type="hidden" name="section" value="stock">
</form>
<div class="alert alert-warning">+ Added new stock then make sure HSN,Expiry,Batch Number is same other wise you edit. </div>
<!-- Product Table -->
<div class="table-responsive shadow rounded">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Unit</th>
                <th>HSN Code</th>
                <th>Batch No</th>
                <th>Expiry Date</th>
                <th>GST (%)</th>
                <th>Stock</th>
                <th>Purchase Price</th>
                <th>Selling Price</th>
                <th>Udhari selling Price</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $count = 1;
$today = new DateTime();
while ($row = $result->fetch_assoc()):
    $stock_class = $row['current_stock'] <= 10 ? 'table-danger' : ($row['current_stock'] <= 20 ? 'table-warning' : 'table-success');

  $expiry_class = 'bg-secondary text-white'; // Default class
$days_left = null;
$expiry_date_formatted = 'N/A'; // Default display text

if (!empty($row['expiry_date'])) {
    try {
        $expiry_date = new DateTime($row['expiry_date']);
        $expiry_date_formatted = $expiry_date->format('d-m-Y');
        $days_left = $today->diff($expiry_date)->days;

        if ($expiry_date < $today) {
            $expiry_class = 'bg-dark text-white'; // Already expired
        } elseif ($days_left <= 10) {
            $expiry_class = 'bg-danger text-white'; // Expiring in 10 days
        } elseif ($days_left <= 20) {
            $expiry_class = 'bg-warning text-dark'; // Expiring in 11–20 days
        } else {
            $expiry_class = 'bg-success text-white'; // Safe
        }
    } catch (Exception $e) {
        $expiry_class = 'bg-secondary text-white'; // Fallback on error
        $expiry_date_formatted = 'Invalid Date';
    }
}
?>
<tr class="<?= $stock_class ?>">
    <td><?= $count++ ?></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['category_name']) ?></td>
    <td><?= htmlspecialchars($row['supplier_name']) ?></td>
    <td><?= htmlspecialchars($row['unit']) ?></td>
    <td><?= htmlspecialchars($row['hsn_code']) ?></td>
    <td><?= htmlspecialchars($row['batch_number']) ?></td>
    <td class="<?= $expiry_class ?>">
    <?= htmlspecialchars($expiry_date_formatted) ?>
    <small>(
        <?= is_null($days_left) ? 'N/A' : htmlspecialchars($days_left . ' days') ?>
    )</small>
</td>

    <td><?= (int)$row['gst'] ?>%</td>
    <td class="text-center fw-bold"><?= (int)$row['current_stock'] ?></td>
    <td class="text-end">₹<?= number_format((float)$row['purchase_price'], 2) ?></td>
    <td class="text-end">₹<?= number_format((float)$row['selling_price'], 2) ?></td>
    <td class="text-end">₹<?= number_format((float)$row['udhari_selling_price'], 2) ?></td>
    <td class="text-center">
        <div class="btn-group btn-group-sm" role="group">
            <a href="dashboard.php?section=update_product&id=<?= $row['id'] ?>" class="btn btn-warning">Edit</a>
            <a href="dashboard.php?section=view_stock_history&product_id=<?= $row['id'] ?>" class="btn btn-info">History</a>
            <a href="dashboard.php?section=add_stock&product_id=<?= $row['id'] ?>&action=in" class="btn btn-success">+ Stock</a>
            <a href="dashboard.php?section=add_stock&product_id=<?= $row['id'] ?>&action=out" class="btn btn-danger">− Stock</a>
            
        </div>
    </td>
</tr>
<?php endwhile; ?>

        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="d-flex justify-content-center">
    <ul class="pagination">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="dashboard.php?section=stock&page=<?= $page - 1 ?>&category_id=<?= $category_id ?>">Previous</a>
        </li>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="dashboard.php?section=stock&page=<?= $i ?>&category_id=<?= $category_id ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="dashboard.php?section=stock&page=<?= $page + 1 ?>&category_id=<?= $category_id ?>">Next</a>
        </li>
    </ul>
</div>
 