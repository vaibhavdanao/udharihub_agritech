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

if (!isset($_GET['supplier_id']) || !is_numeric($_GET['supplier_id'])) {
    die("Invalid supplier ID.");
}

$supplier_id = intval($_GET['supplier_id']);

$sql = "
SELECT 
    p.name AS product_name,
    SUM(bi.quantity) AS total_quantity_sold,
    SUM(bi.quantity * bi.rate) AS total_sales_amount,
    SUM((bi.rate - p.purchase_price) * bi.quantity) AS profit,
    SUM(CASE WHEN bi.rate = p.udhari_selling_price THEN bi.quantity * bi.rate ELSE 0 END) AS udhari_amount,
    SUM(CASE WHEN bi.rate != p.udhari_selling_price THEN bi.quantity * bi.rate ELSE 0 END) AS cash_amount,
    DATEDIFF(CURDATE(), p.created_at) AS days_since_added,
    (
        SELECT 
            SUM(CASE 
                    WHEN s.type = 'in' THEN s.quantity 
                    WHEN s.type = 'out' THEN -s.quantity 
                    ELSE 0 
                END)
        FROM stock s
        WHERE s.product_id = p.id
    ) AS total_stock_quantity
FROM products p
LEFT JOIN bill_items bi ON p.id = bi.product_id
WHERE p.supplier_id = ?
GROUP BY p.id
ORDER BY total_sales_amount DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Supplier Purchase Report</title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 8px 12px; border: 1px solid #ccc; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Supplier Purchase Report</h2>
    <table>
        <tr>
            <th>Product Name</th>
            <th>Total Quantity Sold</th>
            <th>Current Stock (Total Quantity)</th>
            <th>Total Sales Amount</th>
            <th>Profit</th>
            <th>Udhari Amount</th>
            <th>Cash Amount</th>
            <th>Days Since Added</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    $total_quantity_sold = $row['total_quantity_sold'] ?? 0;
    $total_stock_quantity = $row['total_stock_quantity'] ?? 0;

    echo "<tr>
            <td>" . htmlspecialchars($row['product_name']) . "</td>
            <td>" . $total_quantity_sold . "</td>
            <td>" . $total_stock_quantity . "</td>
            <td>₹" . number_format($row['total_sales_amount'] ?? 0, 2) . "</td>
            <td>₹" . number_format($row['profit'] ?? 0, 2) . "</td>
            <td>₹" . number_format($row['udhari_amount'] ?? 0, 2) . "</td>
            <td>₹" . number_format($row['cash_amount'] ?? 0, 2) . "</td>
            <td>" . ($row['days_since_added'] ?? 'N/A') . " days</td>
          </tr>";
}

echo "  </table>
</body>
</html>";

$stmt->close();
$conn->close();
?>
