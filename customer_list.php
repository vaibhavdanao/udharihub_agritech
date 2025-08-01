<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';
$krishi_id = $_SESSION['user'];

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$offset = ($page - 1) * $limit;

$where = "WHERE c.krishikendra_id = $krishi_id AND c.status = 1";
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $where .= " AND (c.customer_name LIKE '%$search%' OR c.customer_mobile LIKE '%$search%')";
}

$total_result = $conn->query("SELECT COUNT(DISTINCT c.customer_mobile) as count 
    FROM customers c 
    $where");
$total_rows = $total_result ? $total_result->fetch_assoc()['count'] : 0;
$total_pages = ceil($total_rows / $limit);

// Updated query with total_purchase
$sql = "
SELECT 
    c.*,
    IFNULL(SUM(b.total_amount), 0) AS total_purchase
FROM customers c
LEFT JOIN bills b 
    ON b.customer_mobile = c.customer_mobile AND b.krishikendra_id = c.krishikendra_id
$where
GROUP BY c.customer_mobile
ORDER BY c.customer_id 
LIMIT $offset, $limit
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <input type="text" id="search" class="form-control w-50" placeholder="Search by name or mobile">
        <a href="dashboard.php?section=add_customer" class="btn btn-warning">➕ Add Customer</a>
        </div>

    <div id="customerTable">
        <?php renderCustomerTable($result, $offset); ?>
    </div>

    <nav>
        <ul class="pagination justify-content-end mt-3">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="dashboard.php?section=customer&page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
                </li>
            <?php endif; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="dashboard.php?section=customer&page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>


<?php
function renderCustomerTable($result, $offset) {
    echo '<table class="table table-bordered table-striped">';
    echo '<thead class="table-light">
            <tr>
                <th>No</th>
                <th>Name</th>
                <th>Mobile</th>
                <th>Total Purchase</th>
                <th>Aadhar No</th>
                <th>Address</th>
                <th>Created At</th>
                <th>Action</th>
            </tr>
          </thead>';
    echo '<tbody>';

    if ($result && $result->num_rows > 0) {
        $no = $offset + 1;
        while ($row = $result->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $no++ . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_mobile']) . '</td>';
            echo '<td>₹' . number_format($row['total_purchase'], 2) . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_adhar_no']) . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_address']) . '</td>';
            echo '<td>' . htmlspecialchars($row['create_at']) . '</td>';
            echo '<td>
                    <a href="dashboard.php?section=update_customer&id=' . $row['customer_id'] . '" class="btn btn-warning btn-sm">Update</a>
                    <a href="delete_customer.php?id=' . $row['customer_id'] . '" class="btn btn-danger btn-sm">Delete</a>
                  </td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="8" class="text-center">No customers found.</td></tr>';
    }

    echo '</tbody></table>';
}
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById("search");

    searchInput.addEventListener("input", function () {
        const search = encodeURIComponent(this.value);
        fetch("customer_list.php?search=" + search)
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, "text/html");
                const newTable = doc.getElementById("customerTable").innerHTML;
                const newPagination = doc.querySelector(".pagination").innerHTML;

                document.getElementById("customerTable").innerHTML = newTable;
                document.querySelector(".pagination").innerHTML = newPagination;
            });
    });
});
</script>
</body>
</html>

