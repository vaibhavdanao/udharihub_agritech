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

$user_id = $_SESSION['user']; // 👈 Get the current krishikendra_id
?>

<!-- ✅ Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .add-button {
        padding: 10px 20px;
        background:rgb(5, 190, 190);
        color: white;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }

    .form-popup {
        background: #f9f9f9;
        padding: 20px;
        margin-top: 20px;
        border: 1px solid #ccc;
        border-radius: 10px;
    }

    .form-popup input,
    .form-popup select {
        margin-bottom: 10px;
        padding: 8px;
        width: 100%;
    }

    .udhari-list {
        margin-top: 30px;
    }

    .udhari-item {
        padding: 15px;
        margin-bottom: 10px;
        background: white;
        border-left: 5px solid #3498db;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .pending-days {
        color: red;
        font-weight: bold;
    }

    .view-btn {
        background: #2980b9;
        color: white;
        border: none;
        padding: 5px 12px;
        border-radius: 5px;
        float: right;
    }

    @media (max-width: 576px) {
        .add-button {
            width: 100%;
            text-align: center;
        }

        .view-btn {
            float: none;
            display: block;
            width: 100%;
            margin-top: 10px;
        }
    }
</style>

<!-- ✅ Layout with button aligned right -->
<div class="container-fluid px-3 mt-3">
    <div class="row justify-content-end mb-3">
        <div class="col-auto">
            <a class="add-button" href="udhari1.php">+ Add Udhari</a>
        </div>
    </div>

    <!-- ✅ Udhari list will be included here -->
    <?php include("list_udhari.php"); ?>
</div>
