<?php
if (!isset($_SESSION)) session_start();
require_once 'includes/db.php';

// Fetch all categories
$categories = [];
$result = $conn->query("SELECT id, name FROM categories");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Get user input from GET
$category_id = $_GET['category_id'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// If category selected, fetch product-wise data
$product_data = [];

if ($category_id && is_numeric($category_id)) {
    $sql = "
        SELECT 
            p.id as product_id,
            p.name as product_name,
            DATE(b.created_at) as sale_date,
            SUM(bi.quantity) as total_quantity,
            SUM(bi.quantity * bi.rate) as total_sales,
            SUM(bi.quantity * p.purchase_price) as total_purchase,
            (SUM(bi.quantity * bi.rate) - SUM(bi.quantity * p.purchase_price)) as profit
        FROM products p
        JOIN bill_items bi ON p.id = bi.product_id
        JOIN bills b ON bi.bill_id = b.id
        WHERE p.category_id = ?
          AND DATE(b.created_at) BETWEEN ? AND ?
        GROUP BY p.id, DATE(b.created_at)
        ORDER BY p.name, sale_date
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $category_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $pid = $row['product_id'];
        $product_data[$pid]['name'] = $row['product_name'];
        $product_data[$pid]['data'][] = $row;
    }
}
?>

<!-- ✅ Filter Form -->
<h2>📊 Category-wise Product Profit & Sales</h2>
<form method="GET" action="">
    <input type="hidden" name="section" value="analysis">
    <label>📂 Select Category:</label>
    <select name="category_id" required>
        <option value="">-- Select --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($cat['id'] == $category_id) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>📅 Start Date:</label>
    <input type="date" name="start_date" value="<?= $start_date ?>">

    <label>📅 End Date:</label>
    <input type="date" name="end_date" value="<?= $end_date ?>">

    <button type="submit">🔍 Analyze</button>
</form>

<!-- ✅ Charts -->
<?php if (!empty($product_data)): ?>
    <?php foreach ($product_data as $pid => $pdata): ?>
        <hr>
        <h3>📦 <?= htmlspecialchars($pdata['name']) ?></h3>
        <canvas id="chart_<?= $pid ?>" width="800" height="300"></canvas>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        new Chart(document.getElementById('chart_<?= $pid ?>'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($pdata['data'], 'sale_date')) ?>,
                datasets: [
                    {
                        label: 'Sales (₹)',
                        borderColor: 'blue',
                        data: <?= json_encode(array_column($pdata['data'], 'total_sales')) ?>,
                        fill: false
                    },
                    {
                        label: 'Quantity',
                        borderColor: 'orange',
                        data: <?= json_encode(array_column($pdata['data'], 'total_quantity')) ?>,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Sales & Profit Overview'
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
        </script>
    <?php endforeach; ?>
<?php elseif ($category_id): ?>
    <p>No sales found for this category in selected date range.</p>
<?php endif; ?>
