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

// Handle form submission
if (isset($_POST['submit'])) {
    $customer_id   = $_POST['customer_id'];
    $receipt_date  = $_POST['receipt_date'];
    $amount        = $_POST['amount'];
    $payment_mode  = $_POST['payment_mode'];
    $remarks       = $_POST['remarks'];

    // Get krishikendra_id from customers table
    $custQuery = mysqli_query($conn, "SELECT krishikendra_id FROM customers WHERE customer_id = $customer_id AND status = 1");
    $custData = mysqli_fetch_assoc($custQuery);
    $krishikendra_id = $custData['krishikendra_id'];

    $insert = mysqli_query($conn, "INSERT INTO receipt (customer_id, krishikendra_id, receipt_date, amount, payment_mode, remarks)
        VALUES ('$customer_id', '$krishikendra_id', '$receipt_date', '$amount', '$payment_mode', '$remarks')");

    if ($insert) {
        echo "<script>window.location.href = 'dashboard.php?section=receipt';</script>";
        exit();
    } else {
        $message = "❌ Error saving receipt: " . mysqli_error($conn);
    }
}

// Fetch customers
$customers = mysqli_query($conn, "SELECT customer_id, customer_name, customer_mobile FROM customers WHERE status = 1");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body { font-family: Arial; margin: 20px; }
        form { max-width: 500px; margin: auto; }
        label { display: block; margin-top: 10px; }
        input, select, textarea { width: 100%; padding: 8px; margin-top: 4px; }
        button { margin-top: 15px; padding: 10px 15px; }
        .message { margin: 10px auto; text-align: center; font-weight: bold; }
        .select2-container .select2-selection--single {
            height: 38px;
            padding: 4px 10px;
        }
    </style>
</head>
<body>

<h2 style="text-align: center;">Add Receipt</h2>

<?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>

<form method="POST" action="">
    <label for="customer_id">Search/Select Customer:</label>
    <select name="customer_id" id="customer_id" required>
        <option value="">-- Select Customer --</option>
        <?php while($row = mysqli_fetch_assoc($customers)): ?>
            <option value="<?= $row['customer_id']; ?>">
                <?= htmlspecialchars($row['customer_name']) . ' - ' . $row['customer_mobile']; ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label for="receipt_date">Receipt Date:</label>
    <input type="date" name="receipt_date" id="receipt_date" value="<?= date('Y-m-d'); ?>" required>

    <label for="amount">Amount (₹):</label>
    <input type="number" step="0.01" name="amount" id="amount" required>

    <label for="payment_mode">Payment Mode:</label>
    <select name="payment_mode" id="payment_mode" required>
        <option value="Cash">Cash</option>
        <option value="Bank Transfer">Bank Transfer</option>
        <option value="UPI">UPI</option>
    </select>

    <label for="remarks">Remarks:</label>
    <textarea name="remarks" id="remarks" rows="3"></textarea>

    <button type="submit" name="submit">Save Receipt</button>
</form>

<!-- Include jQuery and Select2 -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#customer_id').select2({
            placeholder: "Search customer by name or mobile",
            allowClear: true
        });
    });
</script>

</body>
</html>
