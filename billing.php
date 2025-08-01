<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user'];
$krishikendra_id = $_SESSION['user']; // Add this if not already set

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$offset = ($page - 1) * $limit;

// Filters
$type_filter = $_GET['type'] ?? 'all';
$customer_filter = $_GET['customer'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Count total rows
$count_sql = "SELECT COUNT(*) as total FROM bills WHERE krishikendra_id = ?";
$count_params = [$krishikendra_id];
$count_types = "i";

if ($type_filter === 'cash' || $type_filter === 'udhari') {
    $count_sql .= " AND type = ?";
    $count_params[] = $type_filter;
    $count_types .= "s";
}
if (!empty($customer_filter)) {
    $count_sql .= " AND (customer_name LIKE ? OR customer_mobile LIKE ?)";
    $count_params[] = "%$customer_filter%";
    $count_params[] = "%$customer_filter%";
    $count_types .= "ss";
}
if (!empty($start_date)) {
    $count_sql .= " AND DATE(created_at) >= ?";
    $count_params[] = $start_date;
    $count_types .= "s";
}
if (!empty($end_date)) {
    $count_sql .= " AND DATE(created_at) <= ?";
    $count_params[] = $end_date;
    $count_types .= "s";
}

$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param($count_types, ...$count_params);
$count_stmt->execute();
$total_rows = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch rows
$sql = "SELECT id, customer_name, customer_mobile, total_amount, type, created_at, updated_at FROM bills WHERE krishikendra_id = ?";
$params = [$krishikendra_id];
$types = "i";

if ($type_filter === 'cash' || $type_filter === 'udhari') {
    $sql .= " AND type = ?";
    $params[] = $type_filter;
    $types .= "s";
}
if (!empty($customer_filter)) {
    $sql .= " AND (customer_name LIKE ? OR customer_mobile LIKE ?)";
    $params[] = "%$customer_filter%";
    $params[] = "%$customer_filter%";
    $types .= "ss";
}
if (!empty($start_date)) {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $start_date;
    $types .= "s";
}
if (!empty($end_date)) {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $end_date;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">🧾 Billing Records</h4>
    <div class="d-flex gap-2 flex-wrap">
        <a href="dashboard.php?section=create_bill&type=cash" class="btn btn-primary btn-sm">+ Cash Bill</a>
        <a href="dashboard.php?section=create_bill&type=udhari" class="btn btn-danger btn-sm">+ Udhari Bill</a>
       <a href="udhari_agreement.php" class="btn btn-ex btn-info">➕ Download udhari agrement</a>
   
    </div>
</div>

<!-- Filter Form -->
<form method="GET" class="mb-3">
    <input type="hidden" name="section" value="bill">
    <input type="hidden" name="page" value="1">

    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label for="type" class="form-label">Type</label>
            <select name="type" id="type" class="form-select">
                <option value="all" <?= $type_filter === 'all' ? 'selected' : '' ?>>All</option>
                <option value="cash" <?= $type_filter === 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="udhari" <?= $type_filter === 'udhari' ? 'selected' : '' ?>>Udhari</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="customer" class="form-label">Customer</label>
            <input type="text" name="customer" id="customer" value="<?= htmlspecialchars($customer_filter) ?>" class="form-control" placeholder="Name or Mobile">
        </div>
        <div class="col-md-2">
            <label for="start_date" class="form-label">Start Date</label>
            <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <label for="end_date" class="form-label">End Date</label>
            <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-success w-100">Search</button>
        </div>
    </div>
</form>

<!-- Billing Table -->
<div class="table-responsive shadow rounded">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
            <tr>
                <th>#</th>
                <th>Customer</th>
                <th>Mobile</th>
                <th>Type</th>
                <th>Total</th>
                <th>Last change Date</th>
            
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $count = $offset + 1; while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $count++ ?></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['customer_mobile'] ?? '') ?></td>
                    <td class="text-capitalize"><?= $row['type'] ?></td>
                    <td>₹<?= number_format($row['total_amount'], 2) ?></td>
                   <td>
    <?php
        $updated = $row['updated_at'];
        $timestamp = (!empty($updated) && $updated !== '0000-00-00 00:00:00') ? $updated : $row['created_at'];
        echo date('d M Y, h:i A', strtotime($timestamp));
    ?>
</td>

                    <td class="text-center">
                        <a href="dashboard.php?section=edit_bill&bill_id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="view_bill.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info">View</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            <?php if ($result->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="text-center">No bills found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="mt-3 d-flex justify-content-between">
    <div>Page <?= $page ?> of <?= $total_pages ?></div>
    <div>
        <?php if ($page > 1): ?>
            <a href="dashboard.php?section=bill&type=<?= urlencode($type_filter) ?>&customer=<?= urlencode($customer_filter) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">← Prev</a>
        <?php endif; ?>

        <?php if ($page < $total_pages): ?>
            <a href="dashboard.php?section=bill&type=<?= urlencode($type_filter) ?>&customer=<?= urlencode($customer_filter) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Next →</a>
        <?php endif; ?>
    </div>
</div>
