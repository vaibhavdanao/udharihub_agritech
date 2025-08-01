<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user'];

// Get mobile number from krishikendra table
$stmt = $conn->prepare("SELECT mobile FROM krishikendra WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($mobile);
$stmt->fetch();
$stmt->close();

if (!$mobile) {
    echo "Failed to retrieve mobile number for current user.\n";
    exit;
}

// Fetch unsynced customers (flag = 0)
$sql = "SELECT * FROM customers WHERE flag = 0";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // Path to cacert.pem
    $cacertPath = __DIR__ . '/includes/cacert.pem'; // Adjust if needed

    while ($row = $result->fetch_assoc()) {
        $data = [
            'mobile' => $mobile,
            'krishikendra_id' => $row['krishikendra_id'],
            'customer_name' => $row['customer_name'],
            'customer_mobile' => $row['customer_mobile'],
            'customer_adhar_no' => $row['customer_adhar_no'],
            'customer_address' => $row['customer_address']
        ];

        $json_data = json_encode($data);

        $ch = curl_init('https://udharihub.online/add_customer_server.php');

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $json_data,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => $cacertPath, // Use this if cacert.pem is available
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $response_data = json_decode($response, true);

        if ($response && isset($response_data['success']) && $response_data['success'] === true) {
            // Mark customer as synced
            $update = $conn->prepare("UPDATE customers SET flag = 1 WHERE customer_id = ?");
            $update->bind_param("i", $row['customer_id']);
            $update->execute();
            $update->close();
        } else {
            // Optional: log error or display
            error_log("Failed to sync customer ID {$row['customer_id']}: " . ($error ?: json_encode($response_data)));
        }
    }
 
}
?>
