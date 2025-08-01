<?php
header('Content-Type: application/json');
require_once 'includes/db.php';

$logFile = 'logcust.txt';
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Customer request received\n", FILE_APPEND);

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Check required top-level field
if (!isset($data['mobile']) || trim($data['mobile']) === '') {
    echo json_encode(['error' => 'Missing field: mobile']);
    exit;
}

$mobile = $conn->real_escape_string($data['mobile']);

// Get krishikendra_id from mobile
$result = $conn->query("SELECT id FROM krishikendra WHERE mobile = '$mobile' LIMIT 1");
if (!$result || $result->num_rows === 0) {
    echo json_encode(['error' => 'Mobile number not found']);
    exit;
}
$krishi = $result->fetch_assoc();
$krishikendra_id = intval($krishi['id']);

// Required fields
$required_fields = [
    'customer_name',
    'customer_mobile',
    'customer_adhar_no',
    'customer_address'
];

foreach ($required_fields as $field) {
    if (!isset($data[$field]) || trim($data[$field]) === '') {
        echo json_encode(['error' => "Missing field: $field"]);
        exit;
    }
}

// Sanitize and assign
$customer_name = $conn->real_escape_string($data['customer_name']);
$customer_mobile = $conn->real_escape_string($data['customer_mobile']);
$customer_adhar_no = $conn->real_escape_string($data['customer_adhar_no']);
$customer_address = $conn->real_escape_string($data['customer_address']);
$flag = 1;
$status = 1;

// Insert customer
$sql = "
INSERT INTO customers (
    krishikendra_id,
    customer_name,
    customer_mobile,
    customer_adhar_no,
    customer_address,
    status,
    flag
) VALUES (
    $krishikendra_id,
    '$customer_name',
    '$customer_mobile',
    '$customer_adhar_no',
    '$customer_address',
    $status,
    $flag
)";

if ($conn->query($sql)) {
    echo json_encode(['success' => true, 'insert_id' => $conn->insert_id]);
} else {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - DB Error: " . $conn->error . "\n", FILE_APPEND);
    echo json_encode(['error' => $conn->error]);
}
?>
