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

// Fetch all receipts with customer info
$query = "SELECT r.*, c.customer_name, c.customer_mobile 
          FROM receipt r 
          JOIN customers c ON r.customer_id = c.customer_id 
          ORDER BY r.receipt_id DESC";

$result = mysqli_query($conn, $query);

// Detect device for WhatsApp link
$is_mobile = preg_match('/(android|iphone|ipad|mobile)/i', $_SERVER['HTTP_USER_AGENT']);
$wa_base_url = $is_mobile ? 'https://wa.me/' : 'https://web.whatsapp.com/send';
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Receipts</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: left; }
        th { background-color: #f2f2f2; }
        .header { text-align: center; }
        .action-buttons a {
            text-decoration: none;
            margin-right: 8px;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 13px;
        }
        .delete-btn { background-color: #e74c3c; color: white; }
        .edit-btn { background-color: #3498db; color: white; }
        .whatsapp-btn { background-color: #25d366; color: white; }
    </style>
</head>
<body>

<a href="dashboard.php?section=add_recepti" class="btn btn-primary" style="float:right;">+ Add Receipt</a>
<h2 class="header">Receipt List</h2>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Mobile</th>
            <th>Date</th>
            <th>Amount (₹)</th>
            <th>Payment Mode</th>
            <th>Remarks</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <?php
                    $receipt_id = $row['receipt_id'];
                    $name = $row['customer_name'];
                    $name_encoded = urlencode($name);
                    $mobile = preg_replace('/[^0-9]/', '', $row['customer_mobile']);
                    $amount = number_format($row['amount'], 2);
                    $date = date('d-m-Y', strtotime($row['receipt_date']));
                    $payment_mode = $row['payment_mode'];
                    $remarks = $row['remarks'];

                    $upi_id = "yourupi@bank"; // Replace with real UPI or fetch from DB if needed
                    $upi_link = "https://upi://pay?pa={$upi_id}&pn={$name_encoded}&am={$amount}&cu=INR";

                    // WhatsApp message
                    $msg = "*Receipt Confirmation*\n";
                    $msg .= "Name: {$name}\n";
                    $msg .= "Date: {$date}\n";
                    $msg .= "Amount: ₹{$amount}\n";
                    $msg .= "Mode: {$payment_mode}\n";
                    if ($remarks) $msg .= "Remarks: {$remarks}\n";
                    $encoded_msg = urlencode($msg);

                    $whatsapp_url = "{$wa_base_url}?phone=91{$mobile}&text={$encoded_msg}";
                ?>
                <tr>
                    <td><?= $receipt_id; ?></td>
                    <td><?= htmlspecialchars($name); ?></td>
                    <td><?= $mobile; ?></td>
                    <td><?= $date; ?></td>
                    <td><?= $amount; ?></td>
                    <td><?= htmlspecialchars($payment_mode); ?></td>
                    <td><?= nl2br(htmlspecialchars($remarks)); ?></td>
                    <td class="action-buttons">
                        <a class="edit-btn" href="dashboard.php?section=update_recepti&id=<?= $receipt_id; ?>">Update</a>
                        <a class="delete-btn" href="delete_recepti.php?id=<?= $receipt_id; ?>" >Delete</a>
                        <a class="whatsapp-btn" href="<?= $whatsapp_url; ?>" target="_blank">📤 Send</a>
                        <a class="btn btn-warning" href="view_full_recepti.php?id=<?= $receipt_id; ?>" target="_blank">View</a>
                        
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="8" style="text-align:center;">No receipts found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
