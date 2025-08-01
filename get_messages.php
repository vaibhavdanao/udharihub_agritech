<?php
session_start();
include 'includes/db.php'; // should define $conn as mysqli connection

$my_id = $_SESSION['user'] ?? null;
$user_id = $_GET['user_id'] ?? null;

if ($my_id && $user_id) {
    $stmt = $conn->prepare("SELECT * FROM messages WHERE 
        (sender_id = ? AND receiver_id = ?) OR 
        (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at ASC");

    $stmt->bind_param("iiii", $my_id, $user_id, $user_id, $my_id);
    $stmt->execute();

    $result = $stmt->get_result(); // ✅ necessary to fetch rows

    while ($row = $result->fetch_assoc()) {
        $isMine = $row['sender_id'] == $my_id;
        $sender = $isMine ? "You" : "Them";
        $align = $isMine ? "right" : "left";
        echo "<div style='text-align: $align;'><strong>$sender:</strong> " . htmlspecialchars($row['message']) . "</div>";
    }
}
?>
