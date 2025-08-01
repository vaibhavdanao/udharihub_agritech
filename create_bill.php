<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$type = $_GET['type'] === 'udhari' ? 'udhari' : 'cash';
$krishikendra_id = $_SESSION['user'] ?? 1;
$error = '';
$success = '';

$sql = "SELECT customer_id, customer_name, customer_mobile FROM customers  WHERE krishikendra_id = $krishikendra_id AND status = 1 order by customer_id DESC";
$result = $conn->query($sql);

$customers = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}
$today = date('Y-m-d');
$product_stmt = $conn->prepare("
    SELECT id, name, current_stock, selling_price, udhari_selling_price, gst, hsn_code, batch_number, expiry_date
    FROM products
    WHERE krishikendra_id = ?
      AND current_stock > 0
      AND (
            expiry_date IS NULL
         OR expiry_date = '0000-00-00 00:00:00'
         OR expiry_date > ?
      )
    ORDER BY current_stock DESC
");



$product_stmt->bind_param("is", $krishikendra_id, $today);
$product_stmt->execute();
$products = $product_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$product_stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name   = trim($_POST['customer_name']);
    $customer_mobile = trim($_POST['customer_mobile']);
    $posted_products = $_POST['products'] ?? [];

    if (empty($posted_products)) {
        $error = "No products submitted.";
    } else {
        $product_ids = array_map(fn($p) => (int)$p['product_id'], $posted_products);
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $params = array_merge($product_ids, [$krishikendra_id]);

        $stmt = $conn->prepare("SELECT id, name, current_stock, selling_price, udhari_selling_price FROM products 
            WHERE id IN ($placeholders) AND krishikendra_id = ?");
        $types = str_repeat('i', count($product_ids)) . 'i';
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $product_map = [];
        while ($row = $result->fetch_assoc()) {
            $product_map[$row['id']] = $row;
        }

        $billed_items = [];
        $total = 0;
        $conn->begin_transaction();

        try {
            $update_stock_stmt = $conn->prepare("UPDATE products SET current_stock = ? WHERE id = ?");
            $insert_item_stmt = $conn->prepare("INSERT INTO bill_items 
                (bill_id, product_id, quantity, rate, gst, hsn_code, batch_number, expiry_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($posted_products as $item) {
                $product_id = (int)$item['product_id'];
                $quantity   = (int)$item['quantity'];

                if (!isset($product_map[$product_id]) || $product_map[$product_id]['current_stock'] < $quantity) {
                    throw new Exception("Product ID $product_id has insufficient stock.");
                }

                $product = $product_map[$product_id];
                $rate = ($type === 'udhari') ? $product['udhari_selling_price'] : $product['selling_price'];
                $subtotal = $rate * $quantity;
                $total += $subtotal;

                $new_stock = $product['current_stock'] - $quantity;
                $update_stock_stmt->bind_param("ii", $new_stock, $product_id);
                $update_stock_stmt->execute();

                $billed_items[] = [
                    'product_id'   => $product_id,
                    'product_name' => $product['name'],
                    'quantity'     => $quantity,
                    'rate'         => $rate,
                    'subtotal'     => $subtotal,
                    'gst'          => $item['gst'] ?? '',
                    'hsn_code'     => $item['hsn_code'] ?? '',
                    'batch_number' => $item['batch_number'] ?? '',
                    'expiry_date'  => $item['expiry_date'] ?? '',
                ];
            }

            $insert_bill = $conn->prepare("INSERT INTO bills 
                (krishikendra_id, type, customer_name, customer_mobile, total_amount, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())");
            $insert_bill->bind_param("isssd", $krishikendra_id, $type, $customer_name, $customer_mobile, $total);
            $insert_bill->execute();
            $bill_id = $conn->insert_id;

            foreach ($billed_items as $item) {
                $insert_item_stmt->bind_param(
                    "iiiddsss",
                    $bill_id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['rate'],
                    $item['gst'],
                    $item['hsn_code'],
                    $item['batch_number'],
                    $item['expiry_date']
                );
                $insert_item_stmt->execute();
            }

            if ($type === 'udhari') {
                $product_summary = array_map(function ($item) {
                    return "{$item['product_name']} ({$item['quantity']}x)";
                }, $billed_items);
                $product_summary_str = implode(", ", $product_summary);

                $insert_udhari_stmt = $conn->prepare("INSERT INTO udhari_records 
                    (krishikendra_id, customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari, date_of_entry, status_udhari, remainder_update_date) 
                    VALUES (?, ?, ?, ?, ?, CURDATE(), CURDATE(), 1, CURDATE())");

                $insert_udhari_stmt->bind_param(
                    "isssd",
                    $krishikendra_id,
                    $customer_name,
                    $customer_mobile,
                    $product_summary_str,
                    $total
                );
                $insert_udhari_stmt->execute();
            }

            $conn->commit();
            echo "<script>window.open('view_bill.php?id={$bill_id}', '_self');</script>";
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "❌ Failed to create bill: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Customer Select with Mobile Autofill</title>

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- Bootstrap CSS for styling (optional) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<!-- Billing Form -->
<div class="container mt-4">
    <a href="dashboard.php?section=add_customer" style="float:right;" class="btn  btn-warning">➕ Add Customer</a>
    <h4><?= ucfirst($type) ?> Bill</h4>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" class="row g-3">
    <div class="row g-3">
        <div class="col-md-6">
            <label for="customerSelect" class="form-label">Customer Name</label>
            <select name="customer_name" id="customerSelect" class="form-control" required>
                <option value="" data-mobile="">Select Customer</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= htmlspecialchars($customer['customer_name']) ?>"
                            data-mobile="<?= htmlspecialchars($customer['customer_mobile']) ?>">
                        <?= htmlspecialchars($customer['customer_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <label for="customerMobile" class="form-label">Customer Mobile</label>
            <input type="text" name="customer_mobile" id="customerMobile" class="form-control" readonly required>
        </div>
    </div>

    <div id="product-rows">
        <div class="product-row row g-3">
            <div class="col-md-3">
                <label class="form-label">Product</label>
                <select name="products[0][product_id]" class="form-select product-select" required onchange="fillDetails(this)">
                    <option value="">Select</option>
                    <?php foreach ($products as $p): ?>
                        <option 
                            value="<?= $p['id'] ?>" 
                            data-rate="<?= $p['selling_price'] ?>" 
                            data-udhari-rate="<?= $p['udhari_selling_price'] ?>" 
                            data-gst="<?= $p['gst'] ?>" 
                            data-hsn="<?= $p['hsn_code'] ?>" 
                            data-batch="<?= $p['batch_number'] ?>" 
                            data-expiry="<?= $p['expiry_date'] ?>"
                        >
                            <?= htmlspecialchars($p['name']) ?> (Stock: <?= $p['current_stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">Qty</label>
                <input type="number" name="products[0][quantity]" class="form-control" required min="1">
            </div>
            <div class="col-md-1">
                <label class="form-label">Rate</label>
                <input type="text" name="products[0][rate]" class="form-control rate" readonly>
            </div>
            <div class="col-md-1">
                <label class="form-label">GST %</label>
                <input type="text" name="products[0][gst]" class="form-control gst" readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">HSN Code</label>
                <input type="text" name="products[0][hsn_code]" class="form-control hsn" readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">Batch</label>
                <input type="text" name="products[0][batch_number]" class="form-control batch" readonly>
            </div>
            <div class="col-md-1">
                <label class="form-label">Expiry</label>
                <input type="text" name="products[0][expiry_date]" class="form-control expiry" readonly>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">❌</button>
            </div>
        </div>
    </div>

    <div class="col-12 mt-3">
        <button type="button" class="btn btn-secondary" onclick="addRow()">➕ Add Product</button>
    </div>

    <div class="col-12 text-end mt-2">
        <h5>Total: ₹<span id="total-amount">0.00</span></h5>
    </div>

    <div class="col-12 d-flex justify-content-between mt-3">
        <button type="submit" class="btn btn-primary">Submit Bill</button>
        <a href="dashboard.php?section=billing" class="btn btn-secondary">Back</a>
    </div>
</form>

</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    const billingType = "<?= $type ?>";
    let rowCount = 1;

    $(document).ready(function () {
        $('#customerSelect').select2({
            placeholder: "Select Customer",
            width: '100%'
        });

        $('.product-select').select2({
            placeholder: "Select Product",
            width: '100%'
        });

        $('#customerSelect').on('change', function () {
            const mobile = $(this).find('option:selected').data('mobile') || '';
            $('#customerMobile').val(mobile);
        });

        updateProductOptions();
    });

    function getSelectedProductIds() {
        let selected = [];
        document.querySelectorAll('.product-select').forEach(sel => {
            if (sel.value) selected.push(sel.value);
        });
        return selected;
    }

    function updateProductOptions() {
        const selectedIds = getSelectedProductIds();
        document.querySelectorAll('.product-select').forEach(select => {
            const currentVal = select.value;
            const options = select.querySelectorAll('option');

            options.forEach(option => {
                if (option.value === "" || option.value === currentVal) {
                    option.disabled = false;
                } else {
                    option.disabled = selectedIds.includes(option.value);
                }
            });

            $(select).trigger('change.select2');
        });
    }

   function addRow() {
    const container = document.getElementById('product-rows');
    const rows = document.querySelectorAll('.product-row');

    // Remove this limit check completely
    // if (rows.length >= 2) {
    //     alert("You can only add up to 2 products.");
    //     return;
    // }

    const newRow = rows[0].cloneNode(true);

    // Clear all input values
    newRow.querySelectorAll('input').forEach(input => {
        input.value = '';
    });

    // Reset selects and destroy old select2 before cloning
    newRow.querySelectorAll('select').forEach(select => {
        if ($(select).hasClass('select2-hidden-accessible')) {
            $(select).select2('destroy');
        }
        select.value = '';
    });

    // Update the name attributes for each input/select to use new index
    newRow.querySelectorAll('input, select').forEach(input => {
        if (input.name) {
            input.name = input.name.replace(/\[\d+\]/, `[${rowCount}]`);
        }
    });

    container.appendChild(newRow);

    // Reinitialize select2 on new select elements and bind onchange event
    $(newRow).find('.product-select').select2({
        placeholder: "Select Product",
        width: '100%'
    }).on('change', function() {
        fillDetails(this);
    });

    rowCount++;
    updateProductOptions();
}


    function removeRow(button) {
        const rows = document.querySelectorAll('.product-row');
        if (rows.length > 1) {
            button.closest('.product-row').remove();
            calculateTotal();
            updateProductOptions();
        }
    }

    function fillDetails(select) {
        const selected = select.options[select.selectedIndex];
        const row = select.closest('.product-row');

        const rate = billingType === 'udhari'
            ? selected.getAttribute('data-udhari-rate')
            : selected.getAttribute('data-rate');
        row.querySelector('.rate').value = rate || '';
        row.querySelector('.gst').value = selected.getAttribute('data-gst') || '';
        row.querySelector('.hsn').value = selected.getAttribute('data-hsn') || '';
        row.querySelector('.batch').value = selected.getAttribute('data-batch') || '';
        row.querySelector('.expiry').value = selected.getAttribute('data-expiry') || '';

        calculateTotal();
        updateProductOptions();
    }

    function calculateTotal() {
        let total = 0;
        document.querySelectorAll('.product-row').forEach(row => {
            const qty = parseFloat(row.querySelector('[name*="[quantity]"]').value) || 0;
            const rate = parseFloat(row.querySelector('.rate').value) || 0;
            total += qty * rate;
        });
        document.getElementById('total-amount').innerText = total.toFixed(2);
    }

    document.addEventListener('input', function (event) {
        if (event.target.matches('[name*="[quantity]"]')) {
            calculateTotal();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('.product-select')) {
            fillDetails(event.target);
        }
    });
</script>



</body>
</html>