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

// Check if a supplier ID is provided
if (isset($_GET['supplier_id']) && is_numeric($_GET['supplier_id'])) {
    $supplier_id = $_GET['supplier_id'];

    // Prepare the query to mark the supplier as removed (status = 0)
    $stmt = $conn->prepare("UPDATE suppliers SET status = 0 WHERE id = ? AND krishikendra_id = ?");
    $stmt->bind_param("ii", $supplier_id, $user_id);

    if ($stmt->execute()) {
        // Redirect to the dashboard after removal
        header("Location: dashboard.php?section=supplier");
        exit();
    } else {
        echo "Error removing supplier.";
    }

    $stmt->close();
} else {
    echo "Invalid supplier ID.";
}

$conn->close();
?>
