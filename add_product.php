<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

$krishikendra_id = $_SESSION['user'];

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim($_POST['name']);
    $company        = trim($_POST['company']);
    $category_id    = (int) $_POST['category_id'];
    $unit           = trim($_POST['unit']);
    $supplier_id    = (int) $_POST['supplier_id'];
    $purchase_price = floatval($_POST['purchase_price']);
    $selling_price  = floatval($_POST['selling_price']);
    $udhari_selling_price = floatval($_POST['udhari_selling_price']);
    $hsn_code       = trim($_POST['hsn_code']);
    $batch_number   = trim($_POST['batch_number']);
    $expiry_date    = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $gst            = is_numeric($_POST['gst']) ? (int) $_POST['gst'] : 0;

    // Validate required fields
    if (empty($name) || empty($company) || empty($unit) || $category_id <= 0 || $supplier_id <= 0) {
        $error = "Please fill in all required fields.";
    } else {
        // Validate supplier existence
        $check_stmt = $conn->prepare("SELECT id FROM suppliers WHERE id = ? AND krishikendra_id = ? AND status = 1");
        $check_stmt->bind_param("ii", $supplier_id, $krishikendra_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows === 0) {
            $error = "Selected supplier is invalid or inactive.";
        } else {
            // Prepare and insert
            $stmt = $conn->prepare("INSERT INTO products 
                (name, company, category_id, unit, supplier_id, purchase_price, selling_price, udhari_selling_price, hsn_code, batch_number, expiry_date, gst, krishikendra_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if ($stmt === false) {
                $error = "Database error: " . $conn->error;
            } else {
                $stmt->bind_param(
                    "ssissddsssiii",
                    $name, $company, $category_id, $unit, $supplier_id,
                    $purchase_price, $selling_price, $udhari_selling_price,
                    $hsn_code, $batch_number, $expiry_date, $gst, $krishikendra_id
                );

                if ($stmt->execute()) {
                    echo "<script>window.location.href = 'dashboard.php?section=stock';</script>";
                    exit();
                } else {
                    $error = "Failed to add product: " . $stmt->error;
                }
            }
        }
    }
}

// Fetch suppliers
$supplier_stmt = $conn->prepare("SELECT id, name FROM suppliers WHERE krishikendra_id = ? AND status = 1");
$supplier_stmt->bind_param("i", $krishikendra_id);
$supplier_stmt->execute();
$suppliers = $supplier_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch categories
$category_stmt = $conn->prepare("SELECT id, name FROM categories");
$category_stmt->execute();
$categories = $category_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- HTML Form to Add Product -->
<div class="container">
    <h4 class="mb-4">➕ Add New Product</h4>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="needs-validation" novalidate>
    <div class="mb-3">
        <label class="form-label">Product Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Company Name <span class="text-danger">*</span></label>
        <input type="text" name="company" class="form-control" required value="<?= htmlspecialchars($_POST['company'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Category <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Unit <span class="text-danger">*</span></label>
        <input type="text" name="unit" class="form-control" required value="<?= htmlspecialchars($_POST['unit'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Supplier <span class="text-danger">*</span></label>
        <select name="supplier_id" class="form-select" required>
            <option value="">Select Supplier</option>
            <?php foreach ($suppliers as $sup): ?>
                <option value="<?= $sup['id'] ?>" <?= (isset($_POST['supplier_id']) && $_POST['supplier_id'] == $sup['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sup['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Purchase Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="purchase_price" class="form-control" required value="<?= htmlspecialchars($_POST['purchase_price'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Selling Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="selling_price" class="form-control" required value="<?= htmlspecialchars($_POST['selling_price'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Udhari Selling Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="udhari_selling_price" class="form-control" required value="<?= htmlspecialchars($_POST['udhari_selling_price'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">HSN Code</label>
        <input type="text" name="hsn_code" class="form-control" value="<?= htmlspecialchars($_POST['hsn_code'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Batch Number</label>
        <input type="text" name="batch_number" class="form-control" value="<?= htmlspecialchars($_POST['batch_number'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Expiry Date</label>
        <input type="date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($_POST['expiry_date'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">GST (%)</label>
        <input type="number" name="gst" class="form-control" min="0" max="100" value="<?= htmlspecialchars($_POST['gst'] ?? '') ?>">
    </div>

    <button type="submit" class="btn btn-success w-100">Add Product</button>
</form>

</div>
