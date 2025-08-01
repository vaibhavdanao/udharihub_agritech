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

// Get product_id from URL
if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    die("Invalid product ID.");
}
$product_id = (int)$_GET['product_id'];

// Fetch product name
$product_stmt = $conn->prepare("SELECT name FROM products WHERE id = ? AND krishikendra_id = ?");
$product_stmt->bind_param("ii", $product_id, $krishikendra_id);
$product_stmt->execute();
$product_result = $product_stmt->get_result();
$product = $product_result->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Fetch stock history
$stock_stmt = $conn->prepare("
    SELECT quantity, type, note, created_at 
    FROM stock 
    WHERE product_id = ? AND krishikendra_id = ? 
    ORDER BY created_at DESC
");
$stock_stmt->bind_param("ii", $product_id, $krishikendra_id);
$stock_stmt->execute();
$history = $stock_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="container">
    <h4 class="mb-4">📜 Stock History: <?= htmlspecialchars($product['name']) ?></h4>

    <a href="dashboard.php?section=stock" class="btn btn-secondary btn-sm mb-3">← Back to Stock</a>

    <?php if (empty($history)): ?>
        <div class="alert alert-info">No stock history available for this product.</div>
    <?php else: ?>
        <div class="table-responsive shadow rounded">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $entry): ?>
                        <tr class="text-center">
                            <td><?= date('d M Y, h:i A', strtotime($entry['created_at'])) ?></td>
                            <td>
                                <span class="badge <?= $entry['type'] === 'in' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= strtoupper($entry['type']) ?>
                                </span>
                            </td>
                            <td><strong><?= (int)$entry['quantity'] ?></strong></td>
                            <td><?= htmlspecialchars($entry['note']) ?: '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
