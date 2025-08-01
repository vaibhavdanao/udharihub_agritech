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

// Fetch profile data
$profile_sql = "SELECT name, owner_name, mobile, address, date_of_joining FROM krishikendra WHERE id = ?";
$profile_stmt = $conn->prepare($profile_sql);
$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();

if ($profile_result->num_rows === 0) {
    echo "User not found.";
    exit();
}

$user = $profile_result->fetch_assoc();

// Fetch license data
$license_sql = "SELECT gst_no, logo, district_lic, seed_lic, fertilizer_lic, pestiside_lic, coton_lic, upi_id, upi_idd 
                FROM license 
                WHERE krishikendra_id = ?";
$license_stmt = $conn->prepare($license_sql);
$license_stmt->bind_param("i", $user_id);
$license_stmt->execute();
$license_result = $license_stmt->get_result();

$license = ($license_result->num_rows > 0) ? $license_result->fetch_assoc() : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .profile-card {
      max-width: 600px;
      margin: auto;
      margin-top: 40px;
      border-radius: 15px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .profile-label {
      font-weight: bold;
    }
    .logo-img {
      max-width: 120px;
      max-height: 120px;
      object-fit: contain;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="card profile-card p-4">
    <h2 class="text-center mb-4">My Profile</h2>
    <div class="mb-2"><span class="profile-label">Business Name:</span> <?= htmlspecialchars($user['name']) ?></div>
    <div class="mb-2"><span class="profile-label">Owner Name:</span> <?= htmlspecialchars($user['owner_name']) ?></div>
    <div class="mb-2"><span class="profile-label">Mobile:</span> <?= htmlspecialchars($user['mobile']) ?></div>
    <div class="mb-2"><span class="profile-label">Address:</span> <?= nl2br(htmlspecialchars($user['address'])) ?></div>
    <div class="mb-3"><span class="profile-label">Date of Joining:</span> <?= htmlspecialchars($user['date_of_joining']) ?></div>

    <?php if ($license): ?>
      <hr>
      <h5 class="mb-3 text-center">License Information</h5>

      <?php if (!empty($license['logo'])): ?>
        <div class="text-center mb-3">
          <img src="uploads/logos/<?= htmlspecialchars($license['logo']) ?>" alt="Logo" class="logo-img rounded">
        </div>
      <?php endif; ?>

      <div class="mb-2"><span class="profile-label">GST No:</span> <?= htmlspecialchars($license['gst_no']) ?></div>
      <div class="mb-2"><span class="profile-label">Seed License:</span> <?= htmlspecialchars($license['seed_lic']) ?></div>
      <div class="mb-2"><span class="profile-label">Fertilizer License:</span> <?= htmlspecialchars($license['fertilizer_lic']) ?></div>
      <div class="mb-2"><span class="profile-label">Pesticide License:</span> <?= htmlspecialchars($license['pestiside_lic']) ?></div>
      <div class="mb-2"><span class="profile-label">Cotton License:</span> <?= htmlspecialchars($license['coton_lic']) ?></div>
      <div class="mb-2"><span class="profile-label">UPI ID (Text):</span> <?= htmlspecialchars($license['upi_idd']) ?></div>
      <div class="mb-2"><span class="profile-label">UPI QR Image:</span> 
        <?php if (!empty($license['upi_id'])): ?>
          <br><img src="uploads/qr/<?= htmlspecialchars($license['upi_id']) ?>" alt="QR Code" class="logo-img rounded">
        <?php else: ?>
          <span class="text-muted">No QR uploaded</span>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <hr>
      <div class="text-center my-4">
        <p class="text-muted">No license information found.</p>
        <a href="dashboard.php?section=add_license" class="btn btn-outline-success">+ Add License Details</a>
      </div>
    <?php endif; ?>

    <div class="text-center mt-4">
      <a href="dashboard.php?section=update_information" class="btn btn-primary">update information</a>
      <a href="logout.php" class="btn btn-secondary">Logout</a>
    </div>
  </div>
</div>
</body>
</html>
