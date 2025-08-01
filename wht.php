<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php'; // Make sure this sets up $conn and does NOT close it early

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user']; // Current logged-in user's ID
$randomNumber = null;

$sql = "SELECT id, customer_number 
        FROM udhari_recordes 
        WHERE user_id = ? 
          AND (remainder_update_date IS NULL 
               OR remainder_update_date <= DATE_SUB(CURDATE(), INTERVAL 30 DAY))
        ORDER BY RAND() 
        LIMIT 1";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        $randomNumber = $row['customer_number'];
        $id = $row['id'];

        // Update the reminder date
        $updateSql = "UPDATE udhari_recordes SET remainder_update_date = CURDATE() WHERE id = ?";
        if ($updateStmt = $conn->prepare($updateSql)) {
            $updateStmt->bind_param("i", $id);
            $updateStmt->execute();
            $updateStmt->close();
        }
    }

    $stmt->close();
}

$conn->close();
?>
