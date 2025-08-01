<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/db.php';

if (!isset($_GET['bill_id']) || !is_numeric($_GET['bill_id'])) {
    die("❌ Bill ID missing");
}
$bill_id = (int)$_GET['bill_id'];
$krishikendra_id = $_SESSION['user'] ?? 1;

// Fetch bill
$bill_stmt = $conn->prepare("SELECT * FROM bills WHERE id = ? AND krishikendra_id = ?");
$bill_stmt->bind_param("ii", $bill_id, $krishikendra_id);
$bill_stmt->execute();
$bill = $bill_stmt->get_result()->fetch_assoc();
if (!$bill) {
    die("❌ Bill not found.");
}
$type = $bill['type'];

// Fetch customers
$customers = $conn->query("SELECT customer_name, customer_mobile FROM customers WHERE krishikendra_id = $krishikendra_id AND status = 1")->fetch_all(MYSQLI_ASSOC);

// Fetch bill items
$items = $conn->query("SELECT * FROM bill_items WHERE bill_id = $bill_id")->fetch_all(MYSQLI_ASSOC);

// Fetch products
$today = date('Y-m-d');
$product_stmt = $conn->prepare("
    SELECT * FROM products 
    WHERE krishikendra_id = ? 
    AND (expiry_date IS NULL OR expiry_date > ? OR id IN (
        SELECT product_id FROM bill_items WHERE bill_id = ?
    ))
    ORDER BY current_stock DESC
");
$product_stmt->bind_param("isi", $krishikendra_id, $today, $bill_id);
$product_stmt->execute();
$products = $product_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$product_map = [];
foreach ($products as $p) {
    $product_map[$p['id']] = $p;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = $_POST['customer_name'];
    $customer_mobile = $_POST['customer_mobile'];
    $bill_date = $_POST['updated_at'];
    $posted_products = $_POST['products'] ?? [];

    if (empty($posted_products)) {
        $error = "No products submitted.";
    } else {
        try {
            $conn->begin_transaction();

            // Restore old stock
            foreach ($items as $item) {
                $conn->query("UPDATE products SET current_stock = current_stock + {$item['quantity']} WHERE id = {$item['product_id']}");
            }

            // Delete old items
            $conn->query("DELETE FROM bill_items WHERE bill_id = $bill_id");

            // Process new items
            $total = 0;
            foreach ($posted_products as $item) {
                $pid = (int)$item['product_id'];
                $qty = (int)$item['quantity'];
                $rate = (float)$item['rate'];
                $gst = $item['gst'] ?? '';
                $hsn = $item['hsn_code'] ?? '';
                $batch = $item['batch_number'] ?? '';
                $expiry = $item['expiry_date'] ?? '';

                $subtotal = $rate * $qty;
                $total += $subtotal;

                // Deduct stock
                $conn->query("UPDATE products SET current_stock = current_stock - $qty WHERE id = $pid");

                // Insert new bill item
                $stmt = $conn->prepare("INSERT INTO bill_items (bill_id, product_id, quantity, rate, gst, hsn_code, batch_number, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidssss", $bill_id, $pid, $qty, $rate, $gst, $hsn, $batch, $expiry);
                $stmt->execute();
            }

            // Update bill
            $stmt = $conn->prepare("UPDATE bills SET customer_name = ?, customer_mobile = ?, total_amount = ?, updated_at = ? WHERE id = ?");
            $stmt->bind_param("ssdsi", $customer_name, $customer_mobile, $total, $bill_date, $bill_id);
            $stmt->execute();

            $conn->commit();
            $success = "✅ Bill updated successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "❌ Update failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Bill</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h4>Edit <?= ucfirst($type) ?> Bill (ID: <?= $bill_id ?>)</h4>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row mb-3">
            <div class="col-md-4">
                <label>Customer Name</label>
                <select name="customer_name" class="form-select" required>
                    <option value="">Select</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['customer_name'] ?>" <?= $bill['customer_name'] == $c['customer_name'] ? 'selected' : '' ?>>
                            <?= $c['customer_name'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label>Customer Mobile</label>
                <input type="text" name="customer_mobile" value="<?= $bill['customer_mobile'] ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label>Bill Date</label>
                <input type="date" name="updated_at" value="<?= htmlspecialchars($bill['created_at'] ?: date('Y-m-d')) ?>" class="form-control" >
            </div>
        </div>

        <div id="product-rows">
            <?php foreach ($items as $index => $item): 
                $product = $product_map[$item['product_id']] ?? null;
                if (!$product) {
                    echo "<div class='alert alert-warning'>⚠️ Product not found for ID: {$item['product_id']}</div>";
                    continue;
                }
            ?>
            <div class="row mb-2 product-row border rounded p-2 position-relative">
                <div class="col-md-3">
                    <label>Product</label>
                    <select name="products[<?= $index ?>][product_id]" class="form-select" onchange="fillDetails(this)">
                        <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>" 
                                data-rate="<?= $p['selling_price'] ?>"
                                data-udhari-rate="<?= $p['udhari_selling_price'] ?>"
                                data-gst="<?= $p['gst'] ?>"
                                data-hsn="<?= $p['hsn_code'] ?>"
                                data-batch="<?= $p['batch_number'] ?>"
                                data-expiry="<?= $p['expiry_date'] ?>"
                                <?= $p['id'] == $item['product_id'] ? 'selected' : '' ?>>
                                <?= $p['name'] ?> (Stock: <?= $p['current_stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1"><label>Qty</label><input type="number" name="products[<?= $index ?>][quantity]" value="<?= $item['quantity'] ?>" class="form-control"></div>
                <div class="col-md-1"><label>Rate</label><input type="text" name="products[<?= $index ?>][rate]" value="<?= $item['rate'] ?>" class="form-control rate"></div>
                <div class="col-md-1"><label>Gst</label><input type="text" name="products[<?= $index ?>][gst]" value="<?= $item['gst'] ?>" class="form-control gst"></div>
                <div class="col-md-2"><label>Hsn code</label><input type="text" name="products[<?= $index ?>][hsn_code]" value="<?= $item['hsn_code'] ?>" class="form-control hsn" readonly></div>
                <div class="col-md-2"><label>Batch no</label><input type="text" name="products[<?= $index ?>][batch_number]" value="<?= $item['batch_number'] ?>" class="form-control batch" readonly></div>
                <div class="col-md-2"><label>Expiry</label><input type="text" name="products[<?= $index ?>][expiry_date]" value="<?= $item['expiry_date'] ?>" class="form-control expiry" readonly></div>
                <div class="col-md-2"><button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2" onclick="removeProductRow(this)">×</button> </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Update Bill</button>
            <a href="dashboard.php?section=billing" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
function fillDetails(select) {
    const selected = select.options[select.selectedIndex];
    const row = select.closest('.product-row');
    const rate = "<?= $type ?>" === 'udhari' ? selected.dataset.udhariRate : selected.dataset.rate;
    row.querySelector('.rate').value = rate || '';
    row.querySelector('.gst').value = selected.dataset.gst || '';
    row.querySelector('.hsn').value = selected.dataset.hsn || '';
    row.querySelector('.batch').value = selected.dataset.batch || '';
    row.querySelector('.expiry').value = selected.dataset.expiry || '';
}

function removeProductRow(button) {
    const row = button.closest('.product-row');
    row.remove();
}
</script>
</body>
</html>
