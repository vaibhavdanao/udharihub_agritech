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

// --- FETCH RECEIPT DATA FOR FORM ---
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid receipt ID.";
    exit();
}

$receipt_id = intval($_GET['id']);

// Get current receipt data
$query = "SELECT * FROM receipt WHERE receipt_id = $receipt_id LIMIT 1";
$result = mysqli_query($conn, $query);
if (!$result || mysqli_num_rows($result) === 0) {
    echo "Receipt not found.";
    exit();
}
$row = mysqli_fetch_assoc($result);

// Prepare current values
$current_customer_id    = $row['customer_id'];
$current_kk_id          = $row['krishikendra_id'];
$current_amount         = $row['amount'];
$current_mode           = $row['payment_mode'];
$current_date           = $row['receipt_date'];
$current_remarks        = $row['remarks'];

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id    = intval($_POST['customer_id']);
    $kk_id          = intval($_POST['krishikendra_id']);
    $amount         = floatval($_POST['amount']);
    $payment_mode   = mysqli_real_escape_string($conn, trim($_POST['payment_mode']));
    $receipt_date   = mysqli_real_escape_string($conn, trim($_POST['receipt_date']));
    $remarks        = isset($_POST['remarks']) ? mysqli_real_escape_string($conn, trim($_POST['remarks'])) : "";

    $update_query = "UPDATE receipt 
                     SET customer_id = ?, krishikendra_id = ?, amount = ?, payment_mode = ?, receipt_date = ?, remarks = ?
                     WHERE receipt_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iidsssi", 
            $customer_id, $kk_id, $amount, $payment_mode, $receipt_date, $remarks, $receipt_id);

        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color:green;'>✅ Receipt updated successfully.</p>";
            echo "<script>window.location.href = 'dashboard.php?section=receipt';</script>";
            // Optionally redirect:
            // header("Location: view_receipt.php?id=$receipt_id");
        } else {
            echo "<p style='color:red;'>❌ Error updating receipt: " . mysqli_stmt_error($stmt) . "</p>";
        }
        mysqli_stmt_close($stmt);
    } else {
        echo "<p style='color:red;'>❌ Query preparation failed: " . mysqli_error($conn) . "</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f9f9f9;
        }
        form {
            background: #fff;
            padding: 20px;
            max-width: 600px;
            margin: auto;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        label {
            display: block;
            margin-top: 12px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            margin-top: 20px;
            padding: 10px 18px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 15px;
        }
        button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<h2 style="text-align:center;">Edit Receipt #<?= $receipt_id; ?></h2>

<form method="post">
    <label for="customer_id">Customer</label>
    <select name="customer_id" required>
        <?php
        $customers = mysqli_query($conn, "SELECT customer_id, customer_name FROM customers ORDER BY customer_name ASC");
        while ($c = mysqli_fetch_assoc($customers)) {
            $selected = $c['customer_id'] == $current_customer_id ? 'selected' : '';
            echo "<option value='{$c['customer_id']}' $selected>{$c['customer_name']}</option>";
        }
        ?>
    </select>

    <label for="krishikendra_id">Krishi Kendra</label>
    <select name="krishikendra_id" required>
        <?php
        $kks = mysqli_query($conn, "SELECT id, name FROM krishikendra ORDER BY name ASC");
        while ($k = mysqli_fetch_assoc($kks)) {
            $selected = $k['id'] == $current_kk_id ? 'selected' : '';
            echo "<option value='{$k['id']}' $selected>{$k['name']}</option>";
        }
        ?>
    </select>

    <label for="amount">Amount</label>
    <input type="number" name="amount" step="0.01" value="<?= $current_amount; ?>" required>

    <label for="payment_mode">Payment Mode</label>
    <input type="text" name="payment_mode" value="<?= htmlspecialchars($current_mode); ?>" required>

    <label for="receipt_date">Receipt Date</label>
    <input type="date" name="receipt_date" value="<?= $current_date; ?>" required>

    <label for="remarks">Remarks</label>
    <textarea name="remarks"><?= htmlspecialchars($current_remarks); ?></textarea>

    <button type="submit">Update Receipt</button>
</form>

</body>
</html>
