<?php
include "includes/db.php";

// Fetch active udhari records

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set your desired krishikendra ID here (can be dynamic too)
$krishikendra_id = $_SESSION["user"];

$sql = "SELECT customer_name, customer_mobile, udhari_amount, status_udhari 
        FROM udhari_records 
        WHERE krishikendra_id = ? AND status_udhari IN (1, 3)
        ORDER BY id DESC LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $krishikendra_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];

while ($row = $result->fetch_assoc()) {
    $name = htmlspecialchars($row['customer_name']);
    $mobile = htmlspecialchars($row['customer_mobile']);
    $amount = number_format($row['udhari_amount'], 2);
    $whatsapp_link = "https://wa.me/91{$mobile}";

    // Red if defaulter
    $style = ($row['status_udhari'] == 3) ? "color:darkred;" : "";

    $messages[] = "<span style='$style'>
        $name - ₹$amount - $mobile 
        <a href='$whatsapp_link' target='_blank' style='margin-left:5px; color:green; text-decoration:none;'>📱</a>
    </span>";
}
?>

<style>
    .marquee-box {
        background: linear-gradient(to right, rgb(211, 238, 162), rgb(195, 216, 204) );
        color: #000;
        padding: 10px 0;
        overflow: hidden;
        white-space: nowrap;
        font-weight: bold;
        font-size: 16px;
    }

    .marquee-content {
        display: inline-block;
        animation: marquee 60s linear infinite;
    }

    @keyframes marquee {
        from { transform: translateX(100%); }
        to   { transform: translateX(-100%); }
    }
</style>

<div class="marquee-box">
    <div class="marquee-content">
        <?= count($messages) > 0 ? implode(" &nbsp; | &nbsp; ", $messages) : "No udhari records found." ?>
    </div>
    
</div>
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <button onclick="window.print()" class="btn btn-primary">🖨️ Print this page</button>
    <a href="javascript:history.back()" class="btn btn-secondary">← Back</a>
</div>

