<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
?>
<?php
// DB connection
require_once 'includes/db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}



// --- Handle search ---
$searchQuery = $_GET['search'] ?? '';
$results = [];

if ($searchQuery !== '') {
    $stmt = $conn->prepare("
        SELECT u.*, k.name AS kendra_name
        FROM udhari_records u
        JOIN krishikendra k ON u.krishikendra_id = k.id
        WHERE u.customer_name LIKE ? OR u.customer_mobile LIKE ?
        ORDER BY u.date_of_udhari DESC
    ");
    $like = "%$searchQuery%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}


?>
<style>
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    .search-input {
        padding: 10px;
        border-radius: 25px;
        border: 1px solid #ccc;
        width: 300px;
        font-size: 16px;
    }
    .add-button {
        padding: 12px 24px;
        background: #2ecc71;
        color: white;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
    }
    .form-popup {
        background: #f9f9f9;
        padding: 20px;
        margin-top: 20px;
        border: 1px solid #ccc;
        border-radius: 10px;
    }
    .form-popup input, .form-popup select {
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
</style>

<div class="header">
    <form method="GET">
        <input type="text" class="search-input" name="search" placeholder="🔍 Search by name or number..." value="<?= htmlspecialchars($searchQuery) ?>">
    </form>

    <a class="add-button" href="udhari1.php" >+ Add Udhari</a>
</div>

<?php if ($searchQuery && count($results) > 0): ?>
    <div class="udhari-list">
        <?php foreach ($results as $r): 
            $daysPending = (new DateTime($r['date_of_udhari']))->diff(new DateTime())->days;
        ?>
            <div class="udhari-item">
                <strong><?= htmlspecialchars($r['customer_name']) ?></strong> (<?= $r['customer_mobile'] ?>)<br>
                ₹<?= number_format($r['udhari_amount'], 2) ?> - <span class="pending-days"><?= $daysPending ?> days pending</span><br>
                Krishi Kendra: <?= $r['kendra_name'] ?>
                <form method="GET" action="view_udhari.php" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="view-btn">View</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif ($searchQuery): ?>
    <p>No udhari found for <strong><?= htmlspecialchars($searchQuery) ?></strong>.</p>
<?php endif; ?>

<?php include("list_udhari.php"); ?>
