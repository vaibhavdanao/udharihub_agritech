<?php
// DB connection
require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$krishikendra_id = $_SESSION['user'];

$sql = "SELECT id, customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari, date_of_entry,
        DATEDIFF(NOW(), date_of_udhari) AS days_passed
        FROM udhari_records
        WHERE krishikendra_id = ? AND status_udhari = 1 
        ORDER BY date_of_udhari DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $krishikendra_id);
$stmt->execute();
$result = $stmt->get_result();
$udharies = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Udhari List</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 20px; }
        h2 { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px 15px; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; text-align: left; }
        tr:hover { background-color: #f1f1f1; }
        .btn { padding: 6px 10px; margin-right: 5px; border: none; border-radius: 4px; cursor: pointer; color: #fff; text-decoration: none; font-size: 14px; }
        .btn-update { background-color: #28a745; }
        .btn-delete { background-color:rgb(103, 25, 167); }
        .btn-default { background-color:rgb(143, 9, 9);  }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>

<h2>🧾 Udhari List - Customers</h2>

<?php if (count($udharies) > 0): ?>
<table>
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
        <?php $i =1; foreach ($udharies as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['customer_name']) ?></td>
            <td><a href="tel:<?= htmlspecialchars($row['customer_mobile']) ?>"><?= htmlspecialchars($row['customer_mobile']) ?></a></td>
            <td><?= htmlspecialchars($row['product_name']) ?></td>
            <td><?= number_format($row['udhari_amount'], 2) ?></td>
            <td><?= htmlspecialchars($row['date_of_udhari']) ?></td>
            <td><?= htmlspecialchars($row['date_of_entry']) ?></td>
            <td><?= $row['days_passed'] ?> days</td>
            <td>
                <a href="update_udhari.php?id=<?= $row['id'] ?>" class="btn btn-update">Update</a>
                <a href="delete_udhari.php?id=<?= $row['id'] ?>" class="btn btn-delete" >Delete</a>
                <a href="add_to_default.php?id=<?= $row['id'] ?>" class="btn btn-default">Add to Default</a>
            </td>
        </tr>
        <?php $i++; endforeach; ?>
    </tbody>
</table>
<?php else: ?>
    <p>No udhari records found.</p>
<?php endif; ?>

</body>
</html>
