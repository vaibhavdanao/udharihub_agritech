<?php
header('Content-Type: application/json');
require_once 'includes/db.php';

$logFile = 'log.txt';
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Request received\n", FILE_APPEND);

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Check if mobile is provided
if (!isset($data['mobile']) || trim($data['mobile']) === '') {
    echo json_encode(['error' => 'Missing field: mobile']);
    exit;
}
$mobile = $conn->real_escape_string($data['mobile']);

// Optional: verify password
// $password = isset($data['password']) ? $conn->real_escape_string($data['password']) : '';
// You can verify password from `krishikendra` if needed.

$result = $conn->query("SELECT id FROM krishikendra WHERE mobile = '$mobile' LIMIT 1");
if (!$result || $result->num_rows == 0) {
    echo json_encode(['error' => 'Mobile number not found']);
    exit;
}
$krishikendra = $result->fetch_assoc();
$krishikendra_id = intval($krishikendra['id']);

// Required fields (other than mobile)
$required_fields = [
    'local_id',
    'customer_name',
    'customer_mobile',
    'product_name',
    'amount',
    'date',
    'date_of_entry',
    'status_udhari'
];

foreach ($required_fields as $field) {
    if (!isset($data[$field]) || trim($data[$field]) === '') {
        echo json_encode(['error' => "Missing field: $field"]);
        exit;
    }
}

// Sanitize and prepare values
$local_id = intval($data['local_id']);
$customer_name = $conn->real_escape_string($data['customer_name']);
$customer_mobile = $conn->real_escape_string($data['customer_mobile']);
$product_name = $conn->real_escape_string($data['product_name']);
$amount = floatval($data['amount']);
$date = $conn->real_escape_string($data['date']);
$date_of_entry = $conn->real_escape_string($data['date_of_entry']);
$status_udhari = intval($data['status_udhari']);
$flag = 1;

$remainder_update_date = isset($data['remainder_update_date']) && $data['remainder_update_date'] !== ''
    ? "'" . $conn->real_escape_string($data['remainder_update_date']) . "'"
    : "NULL";

// Insert into udhari_records
$sql = "
INSERT INTO udhari_records (
    local_id,
    customer_name,
    customer_mobile,
    product_name,
    udhari_amount,
    date_of_udhari,
    krishikendra_id,
    date_of_entry,
    status_udhari,
    remainder_update_date,
    flag
) VALUES (
    '$local_id',
    '$customer_name',
    '$customer_mobile',
    '$product_name',
    $amount,
    '$date',
    $krishikendra_id,
    '$date_of_entry',
    $status_udhari,
    $remainder_update_date,
    $flag
)";

if ($conn->query($sql)) {
    echo json_encode(['success' => true, 'insert_id' => $conn->insert_id]);
} else {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - DB Error: " . $conn->error . "\n", FILE_APPEND);
    echo json_encode(['error' => $conn->error]);
}
