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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid receipt ID.";
    exit();
}

$receipt_id = intval($_GET['id']);

$query = "SELECT r.*, c.customer_name, c.customer_mobile, c.customer_address, 
                 k.name AS kk_name, k.owner_name, k.mobile AS kk_mobile, k.address AS kk_address
          FROM receipt r
          JOIN customers c ON r.customer_id = c.customer_id
          JOIN krishikendra k ON r.krishikendra_id = k.id
          WHERE r.receipt_id = $receipt_id
          LIMIT 1";

$result = mysqli_query($conn, $query);
if (!$result || mysqli_num_rows($result) === 0) {
    echo "Receipt not found.";
    exit();
}

$row = mysqli_fetch_assoc($result);

$name       = htmlspecialchars($row['customer_name']);
$mobile     = $row['customer_mobile'];
$address    = htmlspecialchars($row['customer_address']);
$amount     = number_format($row['amount'], 2);
$mode       = htmlspecialchars($row['payment_mode']);
$date       = date('d-m-Y', strtotime($row['receipt_date']));
$remarks    = htmlspecialchars($row['remarks']);
$kk_name    = htmlspecialchars($row['kk_name']);
$kk_owner   = htmlspecialchars($row['owner_name']);
$kk_mobile  = htmlspecialchars($row['kk_mobile']);
$kk_address = htmlspecialchars($row['kk_address']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Receipt #<?= $receipt_id; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 15px;
        }
        .receipt {
            max-width: 600px;
            margin: auto;
            border: 1px solid #000;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .header h2 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
        }
        .header .info {
            font-size: 14px;
        }
        .top-right {
            text-align: right;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .field {
            margin: 5px 0;
        }
        .label {
            font-weight: bold;
            width: 160px;
            display: inline-block;
        }
        hr {
            border: none;
            border-top: 1px dashed #000;
            margin: 12px 0;
        }
        .signature {
            text-align: right;
            margin-top: 40px;
            font-size: 13px;
        }
        .print-btn {
            display: block;
            margin: 20px auto;
            padding: 8px 20px;
            font-size: 14px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        .print-btn:hover {
            background: #0056b3;
        }
        @media print {
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt">
    <div class="top-right">
        <div><strong>Receipt #:</strong> <?= $receipt_id; ?></div>
        <div><strong>Date:</strong> <?= $date; ?></div>
    </div>

    <div class="header">
        <h2><?= $kk_name; ?></h2>
        <div class="info"><?= $kk_address; ?></div>
        <div class="info">Mobile: <?= $kk_mobile; ?></div>
    </div>

    <hr>

    <div class="field"><span class="label">Customer Name:</span> <?= $name; ?></div>
    <div class="field"><span class="label">Mobile:</span> <?= $mobile; ?></div>
    <div class="field"><span class="label">Address:</span> <?= $address; ?></div>

    <hr>

    <div class="field"><span class="label">Amount:</span> ₹ <?= $amount; ?> /-</div>
    <div class="field"><span class="label">Payment Mode:</span> <?= $mode; ?></div>
    <?php if (!empty($remarks)): ?>
        <div class="field"><span class="label">Remarks:</span> <?= $remarks; ?></div>
    <?php endif; ?>

    <hr>

    <div class="signature">
        <div>Authorized Signature</div>
        <div style="margin-top: 30px;">_____________________</div>
    </div>
</div>

<button class="print-btn" onclick="window.print()">🖨️ Print Receipt</button>

</body>
</html>
