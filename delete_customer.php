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

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $customer_id = (int) $_GET['id'];

    // Soft delete by setting status = 0
    $stmt = $conn->prepare("UPDATE customers SET status = 0 WHERE customer_id = ? AND krishikendra_id = ?");
    $stmt->bind_param("ii", $customer_id, $krishikendra_id);

    if ($stmt->execute()) {
        header("Location: dashboard.php?section=customer&deleted=1");
        exit();
    } else {
        echo "Error deleting customer. Please try again.";
    }

    $stmt->close();
} else {
    echo "Invalid request.";
}

$conn->close();
?>
