<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
include("includes/db.php");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE udhari_records SET status_udhari = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    include("delete_defaulter_server.php");
    
}

// Optional: redirect back to udhari page
header("Location:dashboard.php?section=udhari");
exit;
?>
