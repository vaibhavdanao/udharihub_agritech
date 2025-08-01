<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit(); // Ensure redirection happens only once
}

require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Get product ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid product ID.");
}
$product_id = (int)$_GET['id'];

// Fetch existing product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND krishikendra_id = ?");
$stmt->bind_param("ii", $product_id, $krishikendra_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die("Product not found or unauthorized.");
}

// Fetch categories
$cat_stmt = $conn->prepare("SELECT id, name FROM categories");
$cat_stmt->execute();
$categories = $cat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch suppliers
$sup_stmt = $conn->prepare("SELECT id, name FROM suppliers WHERE krishikendra_id = ? AND status = 1");
$sup_stmt->bind_param("i", $krishikendra_id);
$sup_stmt->execute();
$suppliers = $sup_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = $_POST['name'];
    $category_id    = $_POST['category_id'];
    $unit           = $_POST['unit'];
    $supplier_id    = $_POST['supplier_id'];
    $purchase_price = $_POST['purchase_price'];
    $selling_price  = $_POST['selling_price'];
    $udhari_selling_price  = $_POST['udhari_selling_price'];
    $hsn_code       = $_POST['hsn_code'];
    $batch_number   = $_POST['batch_number'];
    $expiry_date    = $_POST['expiry_date'];
    $gst            = $_POST['gst'];

    $update_stmt = $conn->prepare("UPDATE products SET name = ?, category_id = ?, unit = ?, supplier_id = ?, purchase_price = ?, selling_price = ?, udhari_selling_price = ?, hsn_code = ?, batch_number = ?, expiry_date = ?, gst = ? WHERE id = ? AND krishikendra_id = ?");
    $update_stmt->bind_param("sssidddsssiii", $name, $category_id, $unit, $supplier_id, $purchase_price, $selling_price, $udhari_selling_price, $hsn_code, $batch_number, $expiry_date, $gst, $product_id, $krishikendra_id);

    if ($update_stmt->execute()) {
        echo "<script>window.location.href = 'dashboard.php?section=stock';</script>";
        exit();
    } else {
        $error = "❌ Failed to update product.";
    }
}
?>

<div class="container">
    <h4 class="mb-4">✏️ Edit Product</h4>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($product['name']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Unit</label>
            <input type="text" name="unit" class="form-control" required value="<?= htmlspecialchars($product['unit']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-select" required>
                <option value="">Select Supplier</option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= $sup['id'] ?>" <?= $sup['id'] == $product['supplier_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sup['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Purchase Price</label>
            <input type="number" step="0.01" name="purchase_price" class="form-control" required value="<?= htmlspecialchars($product['purchase_price']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Selling Price</label>
            <input type="number" step="0.01" name="selling_price" class="form-control" required value="<?= htmlspecialchars($product['selling_price']) ?>">
        </div>

         <div class="mb-3">
            <label class="form-label">Udhari Selling Price</label>
            <input type="number" step="0.01" name="udhari_selling_price" class="form-control" required value="<?= htmlspecialchars($product['udhari_selling_price']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">HSN Code</label>
            <input type="text" name="hsn_code" class="form-control" value="<?= htmlspecialchars($product['hsn_code']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Batch Number</label>
            <input type="text" name="batch_number" class="form-control" value="<?= htmlspecialchars($product['batch_number']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" value="<?= date('Y-m-d', strtotime($product['expiry_date'])) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">GST (%)</label>
            <input type="number" name="gst" class="form-control" value="<?= htmlspecialchars($product['gst']) ?>">
        </div>

        <button type="submit" class="btn btn-primary w-100">Update Product</button>
    </form>
</div>
