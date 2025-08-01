<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';
$krishi_id = $_SESSION['user'];

// Fetch Krishikendra details
$stmt = $conn->prepare("SELECT * FROM krishikendra WHERE id = ?");
$stmt->bind_param("i", $krishi_id);
$stmt->execute();
$result = $stmt->get_result();
$krishi = $result->fetch_assoc();

if (!$krishi) {
    echo "Krishikendra not found.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Comprehensive Credit Agreement</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; line-height: 1.6; }
        .agreement-box { border: 2px solid #000; padding: 30px; }
        h2, h3 { text-align: center; }
        .section { margin-top: 30px; }
        .print-btn { margin-top: 30px; }
        @media print {
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

<div class="agreement-box">
    <h2>Comprehensive Credit Agreement</h2>
    <p><strong>Date of Agreement:</strong> <?php echo date('d/m/Y'); ?></p>

    <div class="section">
        <h3>1. Parties</h3>
        <p><strong>Krishikendra (Seller):</strong><br>
            Name: <?php echo htmlspecialchars($krishi['name']); ?><br>
            Owner: <?php echo htmlspecialchars($krishi['owner_name']); ?><br>
            Address: <?php echo htmlspecialchars($krishi['address']); ?><br>
            Contact: <?php echo htmlspecialchars($krishi['mobile']); ?>
        </p>
        <p><strong>Customer (Buyer):</strong><br>
            Name: ___________________________<br>
            Address: ___________________________<br>
            Phone: ___________________________
        </p>
    </div>

    <div class="section">
        <h3>2. Credit Details</h3>
        <p>
            Item Description: ___________________________________________<br>
            Quantity: __________  Rate per Unit: __________<br>
            Total Amount: ₹ ___________<br>
            Payment Due Date: ___ / ___ / ______
        </p>
    </div>

    <div class="section">
        <h3>3. Terms and Conditions</h3>
        <ol>
            <li>Customer agrees to pay the full amount by the due date.</li>
            <li>If payment is not made on time, the Krishikendra will issue a first written/email/WhatsApp reminder.</li>
            <li>If unpaid after the first reminder, a second and final reminder will be issued.</li>
            <li>Failure to respond to the final notice will result in the customer's name being added to <strong>UdhariHub.online</strong> defaulter list.</li>
            <li>The defaulter listing will include only the customer's name and invoice details (invoice no., due date, outstanding amount). No personal contact or address will be published.</li>
            <li>All listed defaulters have the right to be removed from the list upon full settlement of dues.</li>
            <li>The Krishikendra shall remove the name from UdhariHub within 7 working days of payment.</li>
            <li>If Krishikendra extends further credit to a listed defaulter, it is solely their responsibility to update the listing accordingly.</li>
            <li>This agreement does not authorize harassment or coercion for recovery; legal recovery procedures must be followed.</li>
            <li>Disputes arising shall be governed by laws under the jurisdiction of Krishikendra's registered location.</li>
        </ol>
    </div>

    <div class="section">
        <h3>4. Customer Consent</h3>
        <p>The customer fully consents to the above terms and the listing of their name (not personal data) in the defaulter list if payment is not made after due notice. The intent of this system is to safeguard the interests of local businesses and promote financial discipline.</p>
    </div>

    <div class="section">
        <h3>5. Legal Binding</h3>
        <p>This document is legally binding as per the Indian Contract Act, 1872. Even if signed on plain paper, this agreement is valid. However, if presented in court, the applicable stamp duty and penalty (if any) must be paid as per the Indian Stamp Act.</p>
    </div>

    <div class="section">
        <h3>6. Signatures</h3>
        <p>
            Customer Signature: _____________________ Date: ___________<br>
            Krishikendra Signature: _____________________ Date: ___________
        </p>
    </div>

    <div class="section">
        <h3>7. Witnesses</h3>
        <p>
            Witness 1: _____________________ Contact: ___________<br>
            Witness 2: _____________________ Contact: ___________
        </p>
    </div>
</div>

<button class="print-btn" onclick="window.print()">Print Agreement</button>
<button class="print-btn" onclick="window.history.back()">⬅ Back</button>


</body>
</html>
