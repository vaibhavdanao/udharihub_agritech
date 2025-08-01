<?php
// Session check to ensure user is logged in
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

$user_id = $_SESSION['user']; // Get the current logged-in user

// Handle POST request to add supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    // Get supplier data from the POST request
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation: Check if the supplier already exists based on name or phone
    $check = $conn->prepare("SELECT id FROM suppliers WHERE status = 1 AND krishikendra_id = ? AND (name = ? OR phone = ?)");
    $check->bind_param("iss", $user_id, $name, $phone);
    $check->execute();
    $check->store_result();

    // If supplier exists, prevent adding the new supplier
    if ($check->num_rows > 0) {
        echo "Supplier already exists.";
        exit();
    }

    $check->close();

    // Validate required fields are not empty
    if (!empty($name) && !empty($phone)) {
        // Insert the new supplier into the database with status 1 (active)
        $stmt = $conn->prepare("INSERT INTO suppliers (krishikendra_id, name, phone, address, status) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("isss", $user_id, $name, $phone, $address);
        $stmt->execute();
        include("supplier_send_server.php");
       

        // Redirect to dashboard after adding the supplier
        header("Location: dashboard.php?section=supplier");
        exit();
    } else {
        echo "Please fill in all required fields!";
    }
}
?>

<!-- ✅ Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="container mt-4">
    <h4>Add New Supplier</h4>
    <form method="POST" action="add_supplier.php">
        <div class="mb-3">
            <label for="name" class="form-label">Supplier Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-success">Save Supplier</button>
        <a href="dashboard.php?section=supplier" class="btn btn-secondary ms-2">Cancel</a>
        <input type="hidden" name="action" value="add">
    </form>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
