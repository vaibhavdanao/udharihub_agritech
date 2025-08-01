<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

$bill_id = intval($_GET['id'] ?? 0);

$bill_sql = "SELECT b.*, 
                    k.name AS kk_name, k.address, k.owner_name, k.mobile AS kk_mobile, 
                    l.gst_no, l.coton_lic, l.seed_lic, l.fertilizer_lic, l.pestiside_lic, l.upi_id,l.upi_idd, l.logo
             FROM bills b
             JOIN krishikendra k ON b.krishikendra_id = k.id
             LEFT JOIN license l ON l.krishikendra_id = k.id
             WHERE b.id = ?";
$stmt = $conn->prepare($bill_sql);
$stmt->bind_param("i", $bill_id);
$stmt->execute();
$bill_result = $stmt->get_result();
$bill = $bill_result->fetch_assoc();

if (!$bill) die("Bill not found.");

$items = [];
$item_stmt = $conn->prepare("SELECT bi.*, 
                                     p.name AS product_name, 
                                     p.unit,
                                     p.company,
                                     c.name AS category_name
                              FROM bill_items bi
                              LEFT JOIN products p ON bi.product_id = p.id
                              LEFT JOIN categories c ON p.category_id = c.id
                              WHERE bi.bill_id = ?");
$item_stmt->bind_param("i", $bill_id);
$item_stmt->execute();
$item_result = $item_stmt->get_result();
while ($row = $item_result->fetch_assoc()) $items[] = $row;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GST Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background: #f8f9fa; font-size: 12px; font-weight: bold; }
    .invoice-box {
        background: #fff;
        padding: 7px;
        border: 2px solid rgb(0, 0, 0);
        max-width: 960px;
        margin: auto;
    }
    .invoice-header img { height: 80px; }
    .invoice-title {
        font-size: 18px;
        font-weight: bold;
        text-align: center;
        border-top: 1px solid #000;
        border-bottom: 1px solid #000;
        padding: 8px 0;
        margin-top: 10px;
    }

    .print-buttons {
        text-align: center;
        margin-top: 20px;
    }

    .no-print {
        display: inline-block;
    }

    @media print {

          table.table-bordered {
            border: 1px solid #000 !important;
        }
        table.table-bordered th,
        table.table-bordered td {
            border: 1px solid #000 !important;
        }
        thead.table-dark th {
            background-color: #000 !important;
            color: #fff !important;
            -webkit-print-color-adjust: exact; /* Ensures color appears in print */
            print-color-adjust: exact;
        }

        .no-print { display: none !important; }

        .invoice-box.slip {
            height: 60mm !important; /* 1/3 of A4 */
            overflow: hidden;
            font-size: 11px !important;
        }

        .invoice-box.slip * {
            font-size: 12px !important;
        }

        .invoice-box.half {
            height: 140.5mm !important; /* Half of A4 */
            overflow: hidden;
            font-size: 12px !important;
        }
        .invoice-title.half {
        font-size: 12px;
        font-weight: bold;
        text-align: center;
        border-top: 1px solid #000;
        border-bottom: 1px solid #000;
        padding: 8px 0;
        margin-top: 5px;
    }

        .invoice-box.halp * {
            font-size: 11px !important;
        }

        .invoice-box.full {
            height: auto !important;
            overflow: visible;
        }
    }
</style>

</head>
<body>

<div id="invoiceBox" class="invoice-box full">
    <div class="d-flex justify-content-between align-items-start invoice-header">
        <div>
            <?php if (!empty($bill['logo'])): ?>
                <img src="uploads/logos/<?php echo $bill['logo']; ?>" alt="Logo" style="height:60px;">
            <?php endif; ?>
        </div>
        <div class="text-center ">
            <h5 ><?php echo $bill['kk_name']; ?></h5>
            <small><?php echo $bill['address']; ?></small><br>
            <small>Contact: <?php echo $bill['kk_mobile']; ?></small>
        </div>
        <div class="text-end small">
            GST No: <?php echo $bill['gst_no']; ?><br>
            Seed Lic: <?php echo $bill['seed_lic']; ?><br>
            Fertilizer Lic: <?php echo $bill['fertilizer_lic']; ?><br>
            Pesticide Lic: <?php echo $bill['pestiside_lic']; ?><br>
            Coton Lic: <?php echo $bill['coton_lic']; ?>
        </div>
    </div>

    <div class="invoice-title">GST INVOICE: <?php echo strtoupper($bill['type']); ?></div>

    <div class="row mt-3">
        <div class="col-sm-6">
            <strong>To: <?php echo $bill['customer_name']; ?></strong><br>
            <?php echo $bill['customer_mobile']; ?>
        </div>
        <div class="col-sm-6 text-end">
            <strong>Invoice ID:</strong> <?php echo $bill['id']; ?><br>
<strong>Date:</strong> 
<?php
$created_at = $bill['created_at'];
$updated_at = $bill['updated_at'];
if (!empty($updated_at) && $updated_at !== '0000-00-00 00:00:00') {
    $use_date = $updated_at;
} else {
    $use_date = $created_at;
}
echo date('d-m-Y', strtotime($use_date));
?>

        </div>
    </div>

    <table class="table table-bordered table-sm mt-3 text-center" >
        <thead class="table-dark">
        <tr>
            <th>Sr.</th>
            <th>Product</th>
            <th>Company</th>
            <th>HSN</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th>Qty</th>
            <th>Rate</th>
            <th>GST %</th>
            <th>GST Inc.</th>
            <th>Total</th>
        </tr>
        </thead >
        <tbody>
        <?php
        $i = 1;
        $grand_total = 0;
        $gst_summary = [];

        foreach ($items as $item):
            $qty = $item['quantity'];
            $rate = $item['rate'];
            $gst_percent = $item['gst'];

            $base_rate = $rate / (1 + $gst_percent / 100);
            $base_total = $base_rate * $qty;
            $included_gst_amt = ($rate - $base_rate) * $qty;

            $grand_total += $rate * $qty;
            if (!isset($gst_summary[$gst_percent])) $gst_summary[$gst_percent] = 0;
            $gst_summary[$gst_percent] += $included_gst_amt;
        ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td class="text-start"><?php echo $item['product_name'] ?? 'N/A'; ?> (<?php echo $item['unit'] ?? '-'; ?>)</td>
            <td><?php echo $item['company'] ?? '-'; ?></td>
            <td><?php echo $item['hsn_code']; ?></td>
            <td><?php echo $item['batch_number']; ?></td>
            <td>
                <?php
                $expiry_raw = $item['expiry_date'];
                $expiry_ts = strtotime($expiry_raw);
                echo ($expiry_raw && $expiry_ts && $expiry_ts > 0)
                    ? date('d-m-Y', $expiry_ts)
                    : '-';
                ?>
            </td>
            <td><?php echo $qty; ?></td>
            <td><?php echo number_format($rate, 2); ?></td>
            <td><?php echo $gst_percent; ?>%</td>
            <td><?php echo number_format($included_gst_amt, 2); ?></td>
            <td><?php echo number_format($rate * $qty, 2); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- GST Summary & Total -->
<div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; margin: 0; padding: 0;">
    <!-- GST Summary Left -->
    <div style="flex: 1; padding: 0; margin: 0;">
        <strong>GST Included Summary:</strong><br>
        <?php foreach ($gst_summary as $percent => $amount): ?>
            <?= $percent; ?>% → ₹<?= number_format($amount, 2); ?>,
        <?php endforeach; ?>
    </div>

    <!-- Total Right -->
    <div style="flex: 0 0 auto; padding: 0; margin: 0;">
        <table style="border-collapse: collapse; font-size: 12px;">
            <tr>
                <th style="border: 1px solid #000; padding: 2px 6px;">Total Amount</th>
                <td style="border: 1px solid #000; padding: 2px 6px;">₹<?= number_format($grand_total, 2); ?></td>
            </tr>
        </table>
    </div>
</div>



<!-- QR + Notice -->
<div style="display: flex; align-items: flex-start; font-size: 8px; line-height: 1.4; gap: 20px; margin-top: 5px;">
    <!-- QR Code -->
    <div style="flex: 0 0 auto;">
        <img src="uploads/qr/<?= $bill['upi_id']; ?>" alt="QR Code" style="max-height: 80px;">
    </div>

    <!-- Notice -->
    <div style="flex: 1;">
        <strong>सूचना :</strong><br>
        1) कृपया मालाची योग्य रीतीने तपासणी करून घ्या. खरेदीनंतरच्या कोणत्याही तक्रारीला आम्ही जबाबदार राहणार नाही.खरेदीविषयक कोणतीही अडचण असल्यास 3 दिवसांच्या आत संपर्क साधावा.सर्व उत्पादने कृषी वापरासाठी आहेत. वापरापूर्वी लेबलवरील सर्व मार्गदर्शक सूचना काळजीपूर्वक वाचाव्यात.बी-बियाण्यांबाबत कंपनीच्या धोरणांनुसारच व्यवहार ग्राह्य धरला जाईल.
        2) हवामानातील बदलामुळे बियाण्यांची उगमक्षमता बदलू शकते.शिफारशीनुसार बियाण्यांचा वापर करावा. उगमाबाबत कोणतीही हमी उपलब्ध नाही.<br>
        3) उत्पादन क्षमता व प्रभाव यावर कोणताही ठोस हमी दिला जात नाही. ही खरेदी अंतिम असून, मालाची परतफेड किंवा बदल शक्य नाही.<br>
        4) माल हा उधारीवर घेतलेला असल्यास वेळेत उधारी भरणे आवश्यक आहे, अन्यथा आमच्या सेंट्रलाइज्ड सॉफ्टवेअर 
        (<a href="https://www.udharihub.online" target="_blank">www.udharihub.online</a>) वर ग्राहकास 'डिफॉल्टर' म्हणून नोंदवले जाईल.
    </div>
</div>

<!-- Signatures -->
<div style="margin-top: 10px; display: flex; justify-content: space-between; font-size: 8px;">
    <div>
        ________________<br>
        (Receiver Sign)
    </div>
    <div>
        ________________<br>
        (Authorized Sign)
    </div>
</div>


</div>

<?php
$customer_name = urlencode($bill['customer_name']);
$upi_id = $bill['upi_idd'];
$mobile_number = preg_replace('/[^0-9]/', '', $bill['customer_mobile']);
$grand_total_str = number_format($grand_total, 2);
$upi_link = "https://upi://pay?pa={$upi_id}&pn={$customer_name}&am={$grand_total}&cu=INR";

$message = "*Invoice from {$bill['kk_name']}*\n";
$message .= "Name: {$bill['customer_name']}\nItems:\n";
foreach ($items as $item) {
    $product = $item['product_name'] ?? 'N/A';
    $qty = $item['quantity'];
    $total = number_format($item['rate'] * $qty, 2);
    $message .= "- {$product} x {$qty} = ₹{$total}\n";
}
$message .= "-------------------------\n*Total: ₹{$grand_total_str}*\nPay Now: {$upi_link}\nScan QR if link fails.";
$encoded_message = urlencode($message);
$is_mobile = preg_match('/(android|iphone|ipad|mobile)/i', $_SERVER['HTTP_USER_AGENT']);
$base_url = $is_mobile ? 'https://wa.me/' : 'https://web.whatsapp.com/send';
$whatsapp_url = "{$base_url}?phone=91{$mobile_number}&text={$encoded_message}";
?>

<div class="text-center no-print mt-4" style="margin-left:200px;">
    <a href="dashboard.php?section=bill" class="btn btn-sm btn-dark"> <- Back</a>
    <a href="dashboard.php" class="btn btn-sm btn-primary">🏠 Home</a>
    <a href="<?php echo $whatsapp_url; ?>" target="_blank" class="btn btn-sm btn-success">📤 Send on WhatsApp</a>
</div>

<div class="print-buttons no-print">
    <button onclick="printInvoice('half')" class="btn btn-sm btn-danger">📄 Print Half Page</button>
    <button onclick="printInvoice('full')" class="btn btn-sm btn-warning">🖨️ Print Full A4</button>
</div>

<script>
    function printInvoice(type) {
        const box = document.getElementById('invoiceBox');
        box.classList.remove('slip', 'half', 'full');
        box.classList.add(type);
        window.print();
    }
</script>

</body>
</html>
