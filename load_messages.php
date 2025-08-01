<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$current_user = $_SESSION['user'];
$other_user = $_GET['receiver_id'];

$stmt = $conn->prepare("SELECT * FROM messages WHERE 
    (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
    ORDER BY timestamp ASC");
$stmt->bind_param("iiii", $current_user, $other_user, $other_user, $current_user);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $align = $row['sender_id'] == $current_user ? "right" : "left";
    echo "<div style='text-align:$align; margin:5px 0;'><span style='background:#eee;padding:6px 10px;border-radius:6px;display:inline-block;max-width:70%;'>" . htmlspecialchars($row['message']) . "</span></div>";
}

// Mark messages as read
$conn->query("UPDATE messages SET is_read = 1 WHERE receiver_id = $current_user AND sender_id = $other_user");
