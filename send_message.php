<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$sender_id = $_SESSION['user'];
$receiver_id = $_POST['receiver_id'];
$message = trim($_POST['message']);
$is_read = 0;

if ($message !== '') {
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read, timestamp) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iisi", $sender_id, $receiver_id, $message, $is_read);
    $stmt->execute();
}
