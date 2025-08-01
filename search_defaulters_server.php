<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$search = isset($input['search']) ? '%' . $input['search'] . '%' : '';

if (!$search) {
    echo json_encode(['success' => false, 'message' => 'Search is empty']);
    exit;
}

$query = "SELECT u.*, k.name AS kendra_name 
          FROM udhari_records u
          LEFT JOIN krishikendra k ON u.krishikendra_id = k.id
          WHERE u.status_udhari = 3 AND (
              u.customer_name LIKE ? OR 
              u.customer_mobile LIKE ? OR 
              k.name LIKE ?
          )
          ORDER BY u.date_of_udhari DESC LIMIT 50";

$stmt = $conn->prepare($query);
$stmt->bind_param("sss", $search, $search, $search);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode(['success' => true, 'data' => $data]);
?>
