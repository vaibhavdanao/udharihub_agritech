<?php
require_once 'includes/db.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data['mobile'], $data['local_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$mobile = $data['mobile'];
$local_id = (int)$data['local_id'];

// Step 1: Get krishikendra_id from mobile
$stmt = $conn->prepare("SELECT id FROM krishikendra WHERE mobile = ?");
$stmt->bind_param("s", $mobile);
$stmt->execute();
$stmt->bind_result($krishikendra_id);
$stmt->fetch();
$stmt->close();

if (!$krishikendra_id) {
    echo json_encode(['success' => false, 'message' => 'Krishikendra not found']);
    exit;
}

// Step 2: Update status_udhari = 2 where krishikendra_id and local_id match
$stmt = $conn->prepare("UPDATE udhari_records SET status_udhari = 2 WHERE krishikendra_id = ? AND local_id = ?");
$stmt->bind_param("ii", $krishikendra_id, $local_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'No matching record found or already updated']);
}
$stmt->close();
?>
