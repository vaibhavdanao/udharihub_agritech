<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo '<script>window.location.href="login.php";</script>';
    exit();
}

require_once 'includes/db.php';

$user_id = $_SESSION['user'];
$message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $owner_name = $_POST['owner_name'];
    $address = $_POST['address'];
    $gst_no = $_POST['gst_no'];
    $upi_idd = $_POST['upi_idd'];

    // Handle logo upload
    $logo = '';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/logos/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $ext = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
        $logo = "logo_" . time() . "_" . rand(100, 999) . "." . $ext;
        move_uploaded_file($_FILES["logo"]["tmp_name"], $target_dir . $logo);
    }

    // Handle QR code upload (for UPI)
    $upi_qr = '';
    if (isset($_FILES['upi_qr']) && $_FILES['upi_qr']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/qr/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $ext = pathinfo($_FILES["upi_qr"]["name"], PATHINFO_EXTENSION);
        $upi_qr = "qr_" . time() . "_" . rand(100, 999) . "." . $ext;
        move_uploaded_file($_FILES["upi_qr"]["tmp_name"], $target_dir . $upi_qr);
    }

    $seed_lic = $_POST['seed_lic'];
    $fertilizer_lic = $_POST['fertilizer_lic'];
    $pestiside_lic = $_POST['pestiside_lic'];
    $coton_lic = $_POST['coton_lic'];

    // Update krishikendra
    $update_krishi = $conn->prepare("UPDATE krishikendra SET name=?, owner_name=?, address=? WHERE id=?");
    $update_krishi->bind_param("sssi", $name, $owner_name, $address, $user_id);
    $update_krishi->execute();

    // Check if license exists
    $check_license = $conn->prepare("SELECT id FROM license WHERE krishikendra_id=?");
    $check_license->bind_param("i", $user_id);
    $check_license->execute();
    $license_result = $check_license->get_result();

    if ($license_result->num_rows > 0) {
        // Update license
        $update_license = $conn->prepare("UPDATE license SET gst_no=?, logo=?, seed_lic=?, fertilizer_lic=?, pestiside_lic=?, coton_lic=?, upi_id=?, upi_idd=? WHERE krishikendra_id=?");
        $update_license->bind_param("ssssssssi", $gst_no, $logo, $seed_lic, $fertilizer_lic, $pestiside_lic, $coton_lic, $upi_qr, $upi_idd, $user_id);
        $update_license->execute();
    } else {
        // Insert license
        $insert_license = $conn->prepare("INSERT INTO license (krishikendra_id, gst_no, logo, seed_lic, fertilizer_lic, pestiside_lic, coton_lic, upi_id, upi_idd) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert_license->bind_param("iisssssss", $user_id, $gst_no, $logo, $seed_lic, $fertilizer_lic, $pestiside_lic, $coton_lic, $upi_qr, $upi_idd);
        $insert_license->execute();
    }

    $message = "Information updated successfully.";
}

// Fetch user data
$stmt = $conn->prepare("SELECT name, owner_name, mobile, address FROM krishikendra WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch license data
$license = [
    'gst_no' => '', 'logo' => '', 'seed_lic' => '', 'fertilizer_lic' => '',
    'pestiside_lic' => '', 'coton_lic' => '', 'upi_id' => '', 'upi_idd' => ''
];
$stmt2 = $conn->prepare("SELECT * FROM license WHERE krishikendra_id=?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$license_result = $stmt2->get_result();
if ($license_result->num_rows > 0) {
    $license = $license_result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Information</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .form-card {
            max-width: 700px;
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
        <h2 class="mb-4 text-center">Edit Your Information</h2>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <h5>Krishi Kendra Information</h5>
            <div class="mb-3">
                <label class="form-label">Shop Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" >
            </div>
            <div class="mb-3">
                <label class="form-label">Owner Name</label>
                <input type="text" name="owner_name" class="form-control" value="<?= htmlspecialchars($user['owner_name']) ?>" >
            </div>
            <div class="mb-3">
                <label class="form-label">Mobile Number</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['mobile']) ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($user['address']) ?></textarea>
            </div>

            <hr>
            <h5>License Information</h5>
            <div class="mb-3">
                <label class="form-label">GST No</label>
                <input type="text" name="gst_no" class="form-control" value="<?= htmlspecialchars($license['gst_no']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Upload Logo</label>
                <input type="file" name="logo" class="form-control">
                <?php if ($license['logo']): ?>
                    <img src="uploads/logos/<?= htmlspecialchars($license['logo']) ?>" height="50" class="mt-2">
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Seed License</label>
                <input type="text" name="seed_lic" class="form-control" value="<?= htmlspecialchars($license['seed_lic']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Fertilizer License</label>
                <input type="text" name="fertilizer_lic" class="form-control" value="<?= htmlspecialchars($license['fertilizer_lic']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Pesticide License</label>
                <input type="text" name="pestiside_lic" class="form-control" value="<?= htmlspecialchars($license['pestiside_lic']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Cotton License</label>
                <input type="text" name="coton_lic" class="form-control" value="<?= htmlspecialchars($license['coton_lic']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Upload UPI QR Code</label>
                <input type="file" name="upi_qr" class="form-control">
                <?php if ($license['upi_id']): ?>
                    <img src="uploads/qr/<?= htmlspecialchars($license['upi_id']) ?>" height="50" class="mt-2">
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">UPI ID</label>
                <input type="text" name="upi_idd" class="form-control" value="<?= htmlspecialchars($license['upi_idd'] ?? '') ?>">
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary">Update All Information</button>
            </div>
        </form>
        <div class="text-center mt-3">
            <a href="dashboard.php?section=myprofile" class="btn btn-outline-secondary">Back to Profile</a>
        </div>
    </div>
</div>
</body>
</html>
<?php ob_end_flush(); ?>
