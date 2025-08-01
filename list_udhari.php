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

$count_sql = "SELECT COUNT(*) FROM udhari_records WHERE krishikendra_id = ? AND status_udhari = 1";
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
        WHERE krishikendra_id = ? AND status_udhari = 1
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
    <title>Udhari List</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            background: #eef2f3;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        h4.heading {
            background: linear-gradient(90deg, #007bff, #00c6ff);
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
            background: #007bff;
            color: white;
        }

        table td, table th {
            vertical-align: middle;
            font-size: 15px;
        }

        .btn-action {
            border: none;
            padding: 6px 12px;
            margin: 2px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease-in-out;
        }

        .btn-update { background-color: #e91e63; }
        .btn-paid { background-color: #4caf50; }
        .btn-delete { background-color: #673ab7; }
        .btn-default { background-color: #f44336; }

        .btn-action:hover {
            transform: scale(1.05);
            opacity: 0.9;
        }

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

            .btn-action {
                display: block;
                width: 100%;
                margin-bottom: 6px;
            }

            .pagination {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h4 class="heading">🧾 Udhari List - Customers</h4>

    <div class="table-container table-responsive">
        <table class="table table-bordered text-center">
            <thead>
                <tr>
                    <th>No</th>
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
            <?php
                if (empty($udharies)) {
                    echo '<tr><td colspan="9">No records found.</td></tr>';
                } else {
                    $i = $offset + 1;
                    foreach ($udharies as $row) {
                        echo "<tr>
                            <td>{$i}</td>
                            <td>{$row['customer_name']}</td>
                            <td><a href='tel:{$row['customer_mobile']}'>{$row['customer_mobile']}</a></td>
                            <td>{$row['product_name']}</td>
                            <td>" . number_format((float)$row['udhari_amount'], 2) . "</td>
                            <td>{$row['date_of_udhari']}</td>
                            <td>{$row['date_of_entry']}</td>
                            <td>{$row['days_passed']} days</td>
                            <td>
                               <a href='update_udhari.php?id={$row['id']}' class='btn-action btn-update'>Update</a>
                               <a href='paid_udhari.php?id={$row['id']}' class='btn-action btn-paid'>Paid</a>
                               <a href='delete_udhari.php?id={$row['id']}' class='btn-action btn-delete'>Delete</a>
                               <a href='add_to_default.php?id={$row['id']}' class='btn-action btn-default'>Default</a>
                            </td>
                        </tr>";
                        $i++;
                    }
                }
            ?>
            </tbody>
        </table>
    </div>

    <div class="pagination d-flex justify-content-center mt-4">
        <a href="dashboard.php?section=udhari&page=<?= max(1, $page - 1) ?>#udhari" class="<?= $page <= 1 ? 'disabled' : '' ?>">⟵ Prev</a>
        <a href="dashboard.php?section=udhari&page=<?= min($total_pages, $page + 1) ?>#udhari" class="<?= $page >= $total_pages ? 'disabled' : '' ?>">Next ⟶</a>
    </div>
</div>

</body>
</html>
