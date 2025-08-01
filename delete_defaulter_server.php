<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';
if ($conn->connect_error) die("DB connection failed: " . $conn->connect_error);

// Get mobile from krishikendra
$user_id = $_SESSION['user'];
$stmt = $conn->prepare("SELECT mobile FROM krishikendra WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($mobile);
$stmt->fetch();
$stmt->close();

if (!$mobile) {
    echo "❌ Mobile not found.";
    exit;
}

// Internet check
function isConnectedToInternet() {
    return @fsockopen("www.google.com", 80) ? true : false;
}

$cacertPath = __DIR__ . '/includes/cacert.pem';

$sql = "SELECT id FROM udhari_records WHERE status_udhari = 0";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data = [
            'mobile' => $mobile,
            'local_id' => $row['id']
        ];

        $json = json_encode($data);
        $ch = curl_init('https://udharihub.online/delete_record.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => $cacertPath,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $res = json_decode($response, true);
        if ($res && isset($res['success']) && $res['success']) {
            echo "✅ Synced record ID {$row['id']}\n";
        } else {
            echo "❌ Failed to sync ID {$row['id']}\n";
        }
    }

}
?>
