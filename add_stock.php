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


$error = '';
$success = '';
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$action = isset($_GET['action']) && $_GET['action'] === 'out' ? 'out' : 'in';

// Form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $type = $_POST['type'] === 'out' ? 'out' : 'in';
    $note = trim($_POST['note']);

    if ($product_id <= 0 || $quantity <= 0) {
        $error = "Please select a product and enter a valid quantity.";
    } else {
        // Insert into stock table
        $stmt = $conn->prepare("INSERT INTO stock (krishikendra_id, product_id, quantity, type, note, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiiss", $krishikendra_id, $product_id, $quantity, $type, $note);
        if ($stmt->execute()) {
            // Update current_stock in products table
            $update_sql = $type === 'in' 
                ? "UPDATE products SET current_stock = current_stock + ? WHERE id = ?" 
                : "UPDATE products SET current_stock = current_stock - ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ii", $quantity, $product_id);
            $update_stmt->execute();

            $success = "Stock updated successfully!";
        } else {
            $error = "Error while updating stock.";
        }
    }
}

// Fetch product list
$product_result = $conn->query("SELECT id, name FROM products WHERE krishikendra_id = $krishikendra_id ORDER BY name");
$products = $product_result->fetch_all(MYSQLI_ASSOC);
?>

<h4 class="mb-3">➕ <?= $action === 'out' ? 'Remove' : 'Add' ?> Stock</h4>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php elseif ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<form method="POST" class="card p-4 shadow">
    <div class="mb-3">
        <label for="product_id" class="form-label">Select Product</label>
        <select name="product_id" id="product_id" class="form-select" required>
            <option value="">-- Select --</option>
            <?php foreach ($products as $product): ?>
                <option value="<?= $product['id'] ?>" <?= $product['id'] == $product_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($product['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label for="quantity" class="form-label">Quantity</label>
        <input type="number" name="quantity" id="quantity" class="form-control" required min="1">
    </div>

    <div class="mb-3">
        <label for="note" class="form-label">Note (Optional)</label>
        <textarea name="note" id="note" class="form-control" rows="2"></textarea>
    </div>

    <input type="hidden" name="type" value="<?= $action ?>">

    <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary"><?= $action === 'out' ? 'Remove Stock' : 'Add Stock' ?></button>
    <a href="dashboard.php?section=stock" class="btn btn-secondary">Back</a>
</div>

</form>
