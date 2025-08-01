<?php
header("Content-Type: application/json");

require_once 'includes/db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

// Validate required: mobile
if (!isset($data['mobile']) || trim($data['mobile']) === '') {
    echo json_encode(['success' => false, 'message' => 'Missing field: mobile']);
    exit;
}

$mobile = $conn->real_escape_string($data['mobile']);

// Get krishikendra_id from mobile
$result = $conn->query("SELECT id FROM krishikendra WHERE mobile = '$mobile' LIMIT 1");

if (!$result || $result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Mobile number not found']);
    exit;
}

$krishi = $result->fetch_assoc();
$krishikendra_id = intval($krishi['id']);

// Validate required supplier fields
if (
    empty($data['name']) ||
    empty($data['phone']) ||
    !isset($data['status'])
) {
    echo json_encode(['success' => false, 'message' => 'Missing required supplier fields']);
    exit;
}

// Optional fields
$address = $data['address'] ?? '';
$product_type = $data['product_type'] ?? '';

// Insert supplier
$stmt = $conn->prepare("INSERT INTO suppliers (name, phone, address, product_type, krishikendra_id, status, flag) 
    VALUES (?, ?, ?, ?, ?, ?, 1)");

$stmt->bind_param(
    "ssssii",
    $data['name'],
    $data['phone'],
    $address,
    $product_type,
    $krishikendra_id,
    $data['status']
);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}

$stmt->close();
?>
