<?php
session_start();
require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_udhari'])) {
    $name = $_POST['name'];
    $mobile = $_POST['mobile'];
    $product = $_POST['product'];
    $amount = $_POST['amount'];
    $date = $_POST['date_of_udhari'];
    $krishikendra_id = $_SESSION['user']; // make sure 'user' session is set

    $stmt = $conn->prepare("INSERT INTO udhari_records (customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari, krishikendra_id, date_of_entry) VALUES (?, ?, ?, ?, ?, ?, NOW())");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sssdsi", $name, $mobile, $product, $amount, $date, $krishikendra_id);

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    } else {
        header("Location: dashboard.php");
        exit();
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Udhari</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .udhari-form {
            width: 100%;
            max-width: 450px;
            margin: 40px auto;
            padding: 25px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            display: flex;
            flex-direction: column;
            gap: 16px;
            font-family: 'Segoe UI', sans-serif;
            box-sizing: border-box;
        }

        .udhari-form input,
        .udhari-form button {
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 16px;
            outline: none;
            width: 100%;
            box-sizing: border-box;
        }

        .udhari-form input:focus {
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
        }

        .udhari-form button {
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        .udhari-form button:hover {
            background: #0056b3;
        }

        @media (max-width: 500px) {
            .udhari-form {
                padding: 20px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>

<form method="POST" class="udhari-form">
    <input type="text" name="name" placeholder="Customer Name" required>
    <input type="text" name="mobile" placeholder="Mobile Number" required>
    <input type="text" name="product" placeholder="Product Name" required>
    <input type="number" step="0.01" name="amount" placeholder="Amount" required>
    <input type="date" name="date_of_udhari" required>
    <button type="submit" name="add_udhari">Add Udhari</button>
</form>

</body>
</html>
