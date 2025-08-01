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

// Optional internet connection check
function isConnectedToInternet() {
    $connected = @fsockopen("www.google.com", 80);
    return $connected ? true : false;
}


// Path to your SSL cert file
$cacertPath = __DIR__ . '/includes/cacert.pem'; // Ensure this path is correct

$sql = "SELECT * FROM udhari_records WHERE flag = 0 AND status_udhari = 3";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data = [
            'mobile' => $mobile,
            'local_id'=>$row['id'],
            'customer_name' => $row['customer_name'],
            'customer_mobile' => $row['customer_mobile'],
            'product_name' => $row['product_name'],
            'amount' => $row['udhari_amount'],
            'date' => $row['date_of_udhari'],
            'date_of_entry' => $row['date_of_entry'],
            'status_udhari' => $row['status_udhari'],
            'remainder_update_date' => $row['remainder_update_date'] ?? ''
        ];

        $json_data = json_encode($data);
        $ch = curl_init('https://udharihub.online/add_record.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $json_data,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => $cacertPath,
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $response_data = json_decode($response, true);

        if ($response && isset($response_data['success']) && $response_data['success'] === true) {
            $update = $conn->prepare("UPDATE udhari_records SET flag = 1 WHERE id = ?");
            $update->bind_param("i", $row['id']);
            $update->execute();
            $update->close();
        } else {
            error_log("❌ Sync failed for record ID {$row['id']}: " . ($error ?: json_encode($response_data)));
        }
    }
}
?>
