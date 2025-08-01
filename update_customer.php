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

// Validate customer ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid customer ID.";
    exit();
}

$customer_id = intval($_GET['id']);

// Fetch customer details
$stmt = $conn->prepare("SELECT * FROM customers WHERE customer_id = ? AND krishikendra_id = ?");
$stmt->bind_param("ii", $customer_id, $krishikendra_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Customer not found or unauthorized access.";
    exit();
}

$customer = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name']);
    $mobile = trim($_POST['customer_mobile']);
    $adhar = trim($_POST['customer_adhar_no']);
    $address = trim($_POST['customer_address']);

    $update = $conn->prepare("UPDATE customers SET customer_name = ?, customer_mobile = ?, customer_adhar_no = ?, customer_address = ? WHERE customer_id = ? AND krishikendra_id = ?");
    $update->bind_param("ssssii", $name, $mobile, $adhar, $address, $customer_id, $krishikendra_id);

    if ($update->execute()) {
        echo '<script>window.location.href="dashboard.php?section=customer&success=1";</script>';
        exit();
    } else {
        $error = "Update failed. Please try again.";
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Update Customer</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label for="customer_name" class="form-label">Name</label>
            <input type="text" class="form-control" id="customer_name" name="customer_name" required value="<?= htmlspecialchars($customer['customer_name']) ?>">
        </div>
        <div class="mb-3">
            <label for="customer_mobile" class="form-label">Mobile</label>
            <input type="text" class="form-control" id="customer_mobile" name="customer_mobile" required value="<?= htmlspecialchars($customer['customer_mobile']) ?>">
        </div>
        <div class="mb-3">
            <label for="customer_adhar_no" class="form-label">Aadhar No</label>
            <input type="text" class="form-control" id="customer_adhar_no" name="customer_adhar_no" required value="<?= htmlspecialchars($customer['customer_adhar_no']) ?>">
        </div>
        <div class="mb-3">
            <label for="customer_address" class="form-label">Address</label>
            <input type="text" class="form-control" id="customer_address" name="customer_address" required value="<?= htmlspecialchars($customer['customer_address']) ?>" >
        </div>
        <button type="submit" class="btn btn-primary">Update Customer</button>
        <a href="dashboard.php?section=customer" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
