<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

// Validate receipt ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid receipt ID.";
    header("Location: receipts.php");
    exit();
}

$receipt_id = intval($_GET['id']);

// Optional: Check if the receipt exists
$check = mysqli_query($conn, "SELECT receipt_id FROM receipt WHERE receipt_id = $receipt_id LIMIT 1");
if (!$check || mysqli_num_rows($check) === 0) {
    $_SESSION['error'] = "Receipt not found.";
    header("Location: receipts.php");
    exit();
}

// Delete receipt
$delete = mysqli_query($conn, "DELETE FROM receipt WHERE receipt_id = $receipt_id");

if ($delete) {
    $_SESSION['success'] = "Receipt deleted successfully.";
} else {
    $_SESSION['error'] = "Failed to delete receipt.";
}

header("Location:dashboard.php?section=receipt");
exit();
