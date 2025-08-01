<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';

$user_id = $_SESSION['user'];
$message = "";

// Prevent adding multiple license entries
$check_sql = "SELECT id FROM license WHERE krishikendra_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    header("Location: myprofile.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $gst_no = $_POST['gst_no'];
    $seed_lic = $_POST['seed_lic'];
    $fertilizer_lic = $_POST['fertilizer_lic'];
    $pestiside_lic = $_POST['pestiside_lic'];
    $coton_lic = $_POST['coton_lic'];
    $upi_idd = isset($_POST['upi_idd']) ? $_POST['upi_idd'] : null;
    $qr_code = '';

    // Handle logo upload
    $logo = '';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/logos/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $ext = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
        $logo = "logo_" . time() . "_" . rand(100, 999) . "." . $ext;
        $target_file = $target_dir . $logo;
        move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file);
    }

    // Handle QR code upload (stored in upi_id column)
    if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/qr/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $ext = pathinfo($_FILES["qr_code"]["name"], PATHINFO_EXTENSION);
        $qr_code = "qr_" . time() . "_" . rand(100, 999) . "." . $ext;
        $target_file = $target_dir . $qr_code;
        move_uploaded_file($_FILES["qr_code"]["tmp_name"], $target_file);
    }

    // Insert into database
    $insert_sql = "INSERT INTO license (krishikendra_id, gst_no, logo, seed_lic, fertilizer_lic, pestiside_lic, coton_lic, upi_id, upi_idd)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("issssssss", $user_id, $gst_no, $logo, $seed_lic, $fertilizer_lic, $pestiside_lic, $coton_lic, $qr_code, $upi_idd);

    if ($stmt->execute()) {
        echo '<script>window.location.href = "dashboard.php?section=myprofile";</script>';
        exit();
    } else {
        $message = "Error saving license info: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add License Details</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .form-card {
      max-width: 600px;
      margin: auto;
      margin-top: 40px;
      padding: 20px;
      border-radius: 15px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
  </style>
</head>
<body>
<div class="container">
  <div class="card form-card">
    <h2 class="mb-4 text-center">Add License Details</h2>
    <?php if ($message): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form action="" method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">GST No</label>
        <input type="text" name="gst_no" class="form-control" >
      </div>
      <div class="mb-3">
        <label class="form-label">Seed License</label>
        <input type="text" name="seed_lic" class="form-control" >
      </div>
      <div class="mb-3">
        <label class="form-label">Fertilizer License</label>
        <input type="text" name="fertilizer_lic" class="form-control" >
      </div>
      <div class="mb-3">
        <label class="form-label">Pesticide License</label>
        <input type="text" name="pestiside_lic" class="form-control" >
      </div>
      <div class="mb-3">
        <label class="form-label">Cotton License</label>
        <input type="text" name="coton_lic" class="form-control" >
      </div>
      <div class="mb-3">
        <label class="form-label">UPI ID (Text)</label>
        <input type="text" name="upi_idd" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">QR Code (UPI Image)</label>
        <input type="file" name="qr_code" class="form-control" >
      </div>
      <div class="mb-4">
        <label class="form-label">Upload Logo</label>
        <input type="file" name="logo" class="form-control">
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-success">Save License</button>
      </div>
    </form>
    <div class="text-center mt-3">
      <a href="myprofile.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </div>
</div>
</body>
</html>
<?php ob_end_flush(); ?>
