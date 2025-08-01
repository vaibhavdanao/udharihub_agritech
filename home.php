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
$searchQuery = isset($_GET['searche']) ? trim($_GET['searche']) : "";
$typeFilter = isset($_GET['type']) ? $_GET['type'] : "";

$results = [];

if ($searchQuery != "") {
    $query = "
        SELECT u.*, k.name AS kendra_name, k.owner_name, k.mobile AS kendra_mobile
        FROM udhari_records u
        JOIN krishikendra k ON u.krishikendra_id = k.id
        WHERE status_udhari = 3 
            AND (u.customer_name LIKE ? OR u.customer_mobile LIKE ?)";
    
    $stmt = $conn->prepare($query);
    $likeQuery = "%$searchQuery%";
    $stmt->bind_param("ss", $likeQuery, $likeQuery);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // Udhari Summary
    $stmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN status_udhari IN (1,3) THEN udhari_amount ELSE 0 END) AS total_udhari,
            SUM(CASE WHEN status_udhari = 2 THEN udhari_amount ELSE 0 END) AS total_udhari_pay,
            SUM(CASE WHEN status_udhari IN (1,3) AND date_of_udhari >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN udhari_amount ELSE 0 END) AS total_udhari_30,
            SUM(CASE WHEN status_udhari IN (1,3) AND date_of_udhari >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN udhari_amount ELSE 0 END) AS total_udhari_7
        FROM udhari_records
        WHERE krishikendra_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($totalUdhari, $totalUdhari_pay, $totalUdhari_30, $totalUdhari_7);
    $stmt->fetch();
    $stmt->close();

    // Monthly Sales & Profit
    $query = "
        SELECT IFNULL(SUM(b.total_amount), 0) AS sales, 
               IFNULL(SUM(b.total_amount - (p.purchase_price * bi.quantity)), 0) AS profit
        FROM bills b
        JOIN bill_items bi ON b.id = bi.bill_id
        JOIN products p ON bi.product_id = p.id
        WHERE b.krishikendra_id = ?
            AND MONTH(b.created_at) = MONTH(CURDATE())
            AND YEAR(b.created_at) = YEAR(CURDATE())";

    if ($typeFilter == "cash" || $typeFilter == "udhari") {
        $query .= " AND b.type = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $user_id, $typeFilter);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
    }

    $stmt->execute();
    $stmt->bind_result($monthlySales, $monthlyProfit);
    $stmt->fetch();
    $stmt->close();

    // Daily Sales & Profit
    $query = "
        SELECT IFNULL(SUM(b.total_amount), 0) AS sales, 
               IFNULL(SUM(b.total_amount - (p.purchase_price * bi.quantity)), 0) AS profit
        FROM bills b
        JOIN bill_items bi ON b.id = bi.bill_id
        JOIN products p ON bi.product_id = p.id
        WHERE b.krishikendra_id = ?
            AND DATE(b.created_at) = CURDATE()";

    if ($typeFilter == "cash" || $typeFilter == "udhari") {
        $query .= " AND b.type = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $user_id, $typeFilter);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
    }

    $stmt->execute();
    $stmt->bind_result($dailySales, $dailyProfit);
    $stmt->fetch();
    $stmt->close();
}

$conn->close();
?>

<!-- HTML & CSS -->

<style>
body {
    font-family: sans-serif;
    margin: 0;
    padding: 0;
}

.top-bar {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    padding: 20px;
}

.search-input {
    padding: 10px;
    width: 450px;
    font-size: 16px;
    border: 1px solid #ccc;
    border-radius: 25px;
    outline: none;
}

.top-buttons a {
    display: inline-block;
    padding: 12px 25px;
    font-size: 18px;
    border-radius: 25px;
    color: white;
    text-decoration: none;
    transition: 0.3s;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    margin: 0 5px;
}

.btn-cash {
    background: #28a745;

}
.btn-udhari {
    background: #dc3545;
}
.btn-cash:hover, .btn-udhari:hover {
    opacity: 0.85;
}

.stats-row, .circle-container {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 20px;
    max-width: 1300px;
    margin: 20px auto;
}

.stat-card {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 20px;
    width: 250px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    text-align: center;
}

.stat-card h4 {
    margin-bottom: 8px;
    font-size: 16px;
}
.stat-card h3 {
    font-size: 22px;
    font-weight: bold;
}

.circle-amount {
    width: 250px;
    height: 250px;
    border-radius: 50%;
    background: radial-gradient(circle, #ff4d4d, #b30000);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
    text-align: center;
    border: 6px solid white;
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    transition: 0.3s;
}

.circle-amount:hover {
    transform: scale(1.05);
}

@media(max-width: 768px) {
    .circle-amount, .stat-card {
        width: 80%;
        max-width: 300px;
    }

    .top-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .search-input {
        width: 100%;
        max-width: 90%;
    }

    .top-buttons a {
        width: 100%;
        max-width: 90%;
        text-align: center;
    }
}
</style>


<div class="top-bar" style="display: flex; justify-content: space-between; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 20px;">
    <form method="GET" style="margin: 0;">
        <input type="text" class="search-input form-control" name="searche" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="🔍 Search name or mobile..." style="max-width: 350px;">
    </form>
    
    <div class="top-buttons" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="dashboard.php?section=add_customer" class="btn btn-warning">➕Customer</a>
        <a href="dashboard.php?section=create_bill&type=cash" class="btn btn-success">💰Cash Bill</a>
        <a href="dashboard.php?section=create_bill&type=udhari" class="btn btn-danger">📄Udhari Bill</a>
        <a href="udhari_agreement.php" class="btn btn-ex btn-dark">💹Udhari Agrement</a>
        <a href="dashboard.php?section=analysis" class="btn btn-info">📊 Analysis</a>
        <a href="dashboard.php?section=receipt" class="btn btn-primary">💰Receipt</a>
        
    </div>
</div>

<div class="stats-row" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
    <div class="stat-card card p-3 flex-fill">
        <h4>📅 Monthly Sales</h4>
        <h3>₹<?= number_format($monthlySales, 2) ?></h3>
    </div>
    <div class="stat-card card p-3 flex-fill">
        <h4>💹 Monthly Profit</h4>
        <h3>₹<?= number_format($monthlyProfit, 2) ?></h3>
    </div>
    <div class="stat-card card p-3 flex-fill">
        <h4>📆 Daily Sales</h4>
        <h3>₹<?= number_format($dailySales, 2) ?></h3>
    </div>
    <div class="stat-card card p-3 flex-fill">
       <a href="dashboard.php?section=profit_analysis"> <h4>💰 Daily Profit</h4>
        <h3>₹<?= number_format($dailyProfit, 2) ?></h3></a>
    </div>
</div>

<div class="circle-container d-flex flex-wrap justify-content-between gap-3">
    <div class="circle-amount text-white text-center" style="background: radial-gradient(circle, #ff6a00, #ff0000); flex: 1; min-width: 200px; padding: 20px; border-radius: 15px;">
        <a href="#" onclick="loadPage('udhari')" style="color: white; text-decoration: none;">
            <h2>Total Udhari<br><br>₹<?= number_format($totalUdhari ?? 0, 2) ?></h2>
        </a>
    </div>
    <div class="circle-amount text-white text-center" style="background: radial-gradient(circle, #80c00a, #169e53); flex: 1; min-width: 200px; padding: 20px; border-radius: 15px;">
        <a href="#" onclick="loadPage('paid_list')" style="color: white; text-decoration: none;">
            <h2>Paid Udhari<br><br>₹<?= number_format($totalUdhari_pay ?? 0, 2) ?></h2>
        </a>
    </div>
    <div class="circle-amount text-white text-center" style="background: radial-gradient(circle, #c0b4ec, #921377); flex: 1; min-width: 200px; padding: 20px; border-radius: 15px;">
        <h2>Last 30 days<br><br>₹<?= number_format($totalUdhari_30 ?? 0, 2) ?></h2>
    </div>
    <div class="circle-amount text-white text-center" style="background: radial-gradient(circle, #69ade6, #1166e6); flex: 1; min-width: 200px; padding: 20px; border-radius: 15px;">
        <h2>Last 7 days<br><br>₹<?= number_format($totalUdhari_7 ?? 0, 2) ?></h2>
    </div>
</div>

