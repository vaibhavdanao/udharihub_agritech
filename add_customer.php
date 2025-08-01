<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

$nameErr = $mobileErr = $adharErr = $addressErr = "";
$errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_name = trim($_POST['customer_name']);
    $customer_mobile = trim($_POST['customer_mobile']);
    $customer_adhar_no = trim($_POST['customer_adhar_no']);
    $customer_address = trim($_POST['customer_address']);
    $krishikendra_id = (int) $_SESSION['user'];

    $isValid = true;

    if (empty($customer_name)) {
        $nameErr = "Customer name is required";
        $isValid = false;
    }

    if (empty($customer_mobile) || !is_numeric($customer_mobile)) {
        $mobileErr = "Valid mobile number is required";
        $isValid = false;
    }

    // if (empty($customer_adhar_no) || !is_numeric($customer_adhar_no)) {
    //     $adharErr = "Valid Aadhar number is required";
    //     $isValid = false;
    // }

    // if (empty($customer_address)) {
    //     $addressErr = "Customer address is required";
    //     $isValid = false;
    // }

    if ($isValid) {
        $stmt = $conn->prepare("INSERT INTO customers (krishikendra_id, customer_name, customer_mobile, customer_adhar_no, customer_address, status, create_at) VALUES (?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("isiss", $krishikendra_id, $customer_name, $customer_mobile, $customer_adhar_no, $customer_address);

        if ($stmt->execute()) {
            include("customer_send_server.php");
            echo "<script>window.location.href = 'dashboard.php?section=bill';</script>";
          exit();
        } else {
            $errorMsg = "Failed to add customer: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Customer</title>
    <style>
        .form-container {
            width: 400px;
            margin: 40px auto;
            padding: 20px;
            border: 1px solid #aaa;
            border-radius: 8px;
        }
        label {
            display: block;
            margin-top: 10px;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
        }
        .error {
            color: red;
            font-size: 0.9em;
        }
        button {
            margin-top: 15px;
            padding: 8px 16px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #555;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Add New Customer</h2>

    <?php if ($errorMsg): ?>
        <p class="error"><?= htmlspecialchars($errorMsg) ?></p>
    <?php endif; ?>

    <form method="post" action="">
        <label>Customer Name:</label>
        <input type="text" name="customer_name" value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>">
        <div class="error"><?= $nameErr ?></div>

        <label>Mobile Number:</label>
        <input type="text" name="customer_mobile" value="<?= htmlspecialchars($_POST['customer_mobile'] ?? '') ?>">
        <div class="error"><?= $mobileErr ?></div>

        <label>Aadhar Number:</label>
        <input type="text" name="customer_adhar_no" value="<?= htmlspecialchars($_POST['customer_adhar_no'] ?? '') ?>">
        <div class="error"><?= $adharErr ?></div>

        <label>Address:</label>
        <textarea name="customer_address"><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
        <div class="error"><?= $addressErr ?></div>

        <button type="submit">Add Customer</button>
    </form>

    <a href="customer_list.php" class="back-link">← Back to Customer List</a>
</div>

</body>
</html>
