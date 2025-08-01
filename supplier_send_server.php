<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

$user_id = $_SESSION['user'];

// Get mobile of krishikendra
$stmt = $conn->prepare("SELECT mobile FROM krishikendra WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($mobile);
$stmt->fetch();
$stmt->close();

if (!$mobile) {
    echo "Failed to get Krishi Kendra mobile.";
    exit;
}

// Path to your SSL certificate (optional, but recommended)
$cacertPath = __DIR__ . '/includes/cacert.pem';

$sql = "SELECT * FROM suppliers WHERE flag = 0";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data = [
            'mobile' => $mobile,
            'krishikendra_id' => $row['krishikendra_id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'address' => $row['address'],
            'product_type' => $row['product_type'],
            'status' => $row['status']
        ];

        $json_data = json_encode($data);

        $ch = curl_init('https://udharihub.online/add_supplier_server.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $json_data,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => $cacertPath
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $response_data = json_decode($response, true);

        if ($response && isset($response_data['success']) && $response_data['success'] === true) {
            $update = $conn->prepare("UPDATE suppliers SET flag = 1 WHERE id = ?");
            $update->bind_param("i", $row['id']);
            $update->execute();
            $update->close();
        } else {
            error_log("❌ Failed to sync supplier ID {$row['id']}: " . ($error ?: json_encode($response_data)));
        }
    }
}
?>
