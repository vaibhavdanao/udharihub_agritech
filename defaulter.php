<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/db.php';
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$krishikendra_id = $_SESSION['user'];
$records_per_page = 20;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $records_per_page;

$count_sql = "SELECT COUNT(*) FROM udhari_records WHERE krishikendra_id = ? AND status_udhari = 3";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $krishikendra_id);
$count_stmt->execute();
$count_stmt->bind_result($total_records);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = max(1, ceil($total_records / $records_per_page));

$sql = "SELECT id, customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari, date_of_entry,
        DATEDIFF(NOW(), date_of_udhari) AS days_passed
        FROM udhari_records
        WHERE krishikendra_id = ? AND status_udhari = 3
        ORDER BY date_of_udhari DESC
        LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $krishikendra_id, $offset, $records_per_page);
$stmt->execute();
$result = $stmt->get_result();
$udharies = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Defaulter List</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        h4.heading {
            background: linear-gradient(90deg, #dc3545, #a71d2a);
            padding: 15px 20px;
            color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            text-align: center;
        }

        .table-container {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        table th {
            background: #9e0b0f;
            color: white;
        }

        table td, table th {
            vertical-align: middle;
            font-size: 15px;
        }

        .btn {
            padding: 6px 12px;
            font-size: 14px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            color: #fff;
            margin: 0 3px;
        }

        .btn-paid { background-color: #28a745; }
        .btn-udhari { background-color:rgb(7, 164, 255); color: #000; }
        .btn-delete { background-color: #6f42c1; }
        .btn:hover { opacity: 0.9; }

        .pagination a {
            padding: 8px 16px;
            margin: 5px;
            background-color: #007bff;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .pagination a.disabled {
            background-color: #ccc;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            table th, table td {
                font-size: 13px;
                padding: 8px;
            }

            .pagination {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h4 class="heading">🚨 Defaulter List - Customers</h4>

    <div class="table-container table-responsive">
        <?php if (count($udharies) > 0): ?>
        <table class="table table-bordered text-center">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Product</th>
                    <th>Amount (₹)</th>
                    <th>Udhari Date</th>
                    <th>Entry Date</th>
                    <th>Days Since</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($udharies as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td><a href="tel:<?= htmlspecialchars($row['customer_mobile']) ?>"><?= htmlspecialchars($row['customer_mobile']) ?></a></td>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= number_format($row['udhari_amount'], 2) ?></td>
                    <td><?= htmlspecialchars($row['date_of_udhari']) ?></td>
                    <td><?= htmlspecialchars($row['date_of_entry']) ?></td>
                    <td><?= $row['days_passed'] ?> days</td>
                    <td>
                        <a href="paid_udhari.php?id=<?= $row['id'] ?>" class="btn btn-paid" >Paid</a>
                        <a href="add_to_udhari.php?id=<?= $row['id'] ?>" class="btn btn-udhari" >Back to udhari</a>
                        <a href="delete_udhari.php?id=<?= $row['id'] ?>" class="btn btn-delete" >Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="pagination d-flex justify-content-center mt-4">
            <?php if ($page > 1): ?>
                <a href="dashboard.php?section=defaulter_list&page=<?= $page - 1 ?>">⟵ Prev</a>
            <?php else: ?>
                <a class="disabled">⟵ Prev</a>
            <?php endif; ?>

            <?php if ($page < $total_pages): ?>
                <a href="dashboard.php?section=defaulter_list&page=<?= $page + 1 ?>">Next ⟶</a>
            <?php else: ?>
                <a class="disabled">Next ⟶</a>
            <?php endif; ?>
        </div>

        <?php else: ?>
            <p class="text-center mt-3">No defaulter records found.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
