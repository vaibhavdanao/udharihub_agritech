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

$krishi_id = $_SESSION['user'];
$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

$offset = ($page - 1) * $limit;

// Build WHERE clause safely
$where = "WHERE krishikendra_id = $krishi_id AND status = 1";

if (!empty($search)) {
    $search = "%$search%";
    $where .= " AND (customer_name LIKE '$search' OR customer_mobile LIKE '$search')";
}

// Count total rows
$countQuery = "SELECT COUNT(*) as count FROM customers $where";
$countResult = $conn->query($countQuery);
$total_rows = $countResult ? $countResult->fetch_assoc()['count'] : 0;
$total_pages = ceil($total_rows / $limit);

// Fetch paginated data
$sql = "SELECT customer_id, customer_name, customer_mobile, customer_adhar_no, customer_address, create_at 
        FROM customers 
        $where 
        ORDER BY customer_id DESC 
        LIMIT $offset, $limit";

$result = $conn->query($sql);

// Start HTML table
$table = '<table class="table table-bordered table-striped">
    <thead class="table-light">
        <tr>
            <th>No</th>
            <th>Name</th>
            <th>Mobile</th>
            <th>Aadhar No</th>
            <th>Address</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>';

if ($result && $result->num_rows > 0) {
    $serial = $offset + 1;
    while ($row = $result->fetch_assoc()) {
        $table .= '<tr>
            <td>' . $serial++ . '</td>
            <td>' . htmlspecialchars($row['customer_name']) . '</td>
            <td>' . htmlspecialchars($row['customer_mobile']) . '</td>
            <td>' . htmlspecialchars($row['customer_adhar_no']) . '</td>
            <td>' . htmlspecialchars($row['customer_address']) . '</td>
            <td>' . htmlspecialchars($row['create_at']) . '</td>
            <td class="action-buttons">
                <a href="view_customer.php?id=' . $row['customer_id'] . '" class="btn btn-info btn-sm">View</a>
                <a href="update_customer.php?id=' . $row['customer_id'] . '" class="btn btn-warning btn-sm">Update</a>
                <a href="delete_customer.php?id=' . $row['customer_id'] . '" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure you want to delete this customer?\');">Delete</a>
            </td>
        </tr>';
    }
} else {
    $table .= '<tr><td colspan="7" class="text-center">No customers found.</td></tr>';
}

$table .= '</tbody></table>';

// Pagination buttons
$pagination = '';
if ($total_pages > 1) {
    if ($page > 1) {
        $pagination .= '<button class="btn btn-secondary btn-sm" onclick="goToPage(' . ($page - 1) . ')">Prev</button>';
    }
    if ($page < $total_pages) {
        $pagination .= '<button class="btn btn-secondary btn-sm" onclick="goToPage(' . ($page + 1) . ')">Next</button>';
    }
}

// Return response as JSON
echo json_encode([
    'table' => $table,
    'pagination' => $pagination
]);
