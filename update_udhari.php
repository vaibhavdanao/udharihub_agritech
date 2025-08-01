<?php
session_start();
require_once 'includes/db.php';

if (!isset($_GET['id'])) {
    die("No Udhari ID provided.");
}

$udhari_id = intval($_GET['id']);

// Fetch existing data
$stmt = $conn->prepare("SELECT customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari FROM udhari_records WHERE id = ?");
$stmt->bind_param("i", $udhari_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("No record found for given ID.");
}
$stmt->close();

// Handle update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_udhari'])) {
    $name = $_POST['name'];
    $mobile = $_POST['mobile'];
    $product = $_POST['product'];
    $amount = $_POST['amount'];
    $date = $_POST['date_of_udhari'];

    $update = $conn->prepare("UPDATE udhari_records SET customer_name=?, customer_mobile=?, product_name=?, udhari_amount=?, date_of_udhari=? WHERE id=?");
    $update->bind_param("sssdsi", $name, $mobile, $product, $amount, $date, $udhari_id);

    if ($update->execute()) {
        header("Location: dashboard.php?section=udhari"); // or wherever your list page is
        exit();
    } else {
        die("Update failed: " . $update->error);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Udhari</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .udhari-form {
            max-width: 450px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .udhari-form input, .udhari-form button {
            padding: 12px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            width: 100%;
            box-sizing: border-box;
        }

        .udhari-form button {
            background: #28a745;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        .udhari-form button:hover {
            background: #218838;
        }
    </style>
</head>
<body>

<form method="POST" class="udhari-form">
    <input type="text" name="name" value="<?= htmlspecialchars($data['customer_name']) ?>" placeholder="Customer Name" required>
    <input type="text" name="mobile" value="<?= htmlspecialchars($data['customer_mobile']) ?>" placeholder="Mobile" required>
    <input type="text" name="product" value="<?= htmlspecialchars($data['product_name']) ?>" placeholder="Product Name" required>
    <input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($data['udhari_amount']) ?>" placeholder="Amount" required>
    <input type="date" name="date_of_udhari" value="<?= htmlspecialchars($data['date_of_udhari']) ?>" required>
    <button type="submit" name="update_udhari">Update Udhari</button>
</form>

</body>
</html>
