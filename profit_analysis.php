<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daily Profit Analysis</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial; padding: 20px; background-color: #f9f9f9; }
        .summary { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; }
        .summary div { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #007bff; color: white; }
        .high-profit { background-color: #d4edda; }
        .medium-profit { background-color: #fff3cd; }
        .low-profit { background-color: #f8d7da; }
        canvas { background-color: white; border-radius: 10px; padding: 20px; margin-top: 30px; }
    </style>
</head>
<body>
    <h2>Profit Analysis</h2>

    <?php
    // Initialize variables
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    $selected_type = $_POST['type'] ?? 'all';
    ?>

    <form method="POST">
        <label>
            Start Date: 
            <input type="date" name="start_date" value="<?= htmlspecialchars($start) ?>" required>
        </label>
        <label>
            End Date: 
            <input type="date" name="end_date" value="<?= htmlspecialchars($end) ?>" required>
        </label>
        <label>
            Type:
            <select name="type">
                <option value="all" <?= $selected_type == 'all' ? 'selected' : '' ?>>All</option>
                <option value="cash" <?= $selected_type == 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="udhari" <?= $selected_type == 'udhari' ? 'selected' : '' ?>>Udhari</option>
            </select>
        </label>
        <button type="submit">Submit</button>
    </form>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $query = "
            SELECT 
                b.id AS bill_id,
                DATE(b.created_at) as bill_date,
                b.type,
                bi.product_id,
                bi.quantity,
                p.selling_price,
                p.udhari_selling_price,
                p.purchase_price
            FROM bills b
            JOIN bill_items bi ON b.id = bi.bill_id
            JOIN products p ON bi.product_id = p.id
            WHERE DATE(b.created_at) BETWEEN ? AND ?
        ";

        $params = [$start, $end];

        if ($selected_type !== 'all') {
            $query .= " AND b.type = ?";
            $params[] = $selected_type;
        }

        $stmt = $conn->prepare($query);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $profits = [];
        $typesByDate = [];
        $total_profit = 0;

        while ($row = $result->fetch_assoc()) {
            $date = $row['bill_date'];
            $bill_type = $row['type'];
            $sp = $bill_type === 'cash' ? $row['selling_price'] : $row['udhari_selling_price'];
            $profit = ($sp - $row['purchase_price']) * $row['quantity'];

            if (!isset($profits[$date])) {
                $profits[$date] = 0;
                $typesByDate[$date] = [];
            }

            $profits[$date] += $profit;
            $typesByDate[$date][$bill_type] = true;
            $total_profit += $profit;
        }

        ksort($profits);

        $labels = json_encode(array_keys($profits));
        $data = json_encode(array_values($profits));
        $total_profit = number_format($total_profit, 2);

        echo "<div class='summary'>
                <div><strong>Date Range:</strong> $start to $end</div>
                <div><strong>Type:</strong> " . ucfirst($selected_type) . "</div>
                <div><strong>Total Profit:</strong> ₹ $total_profit</div>
              </div>
              <canvas id='profitChart' height='100'></canvas>
              <script>
                const ctx = document.getElementById('profitChart').getContext('2d');
                const chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: $labels,
                        datasets: [{
                            label: 'Daily Profit (₹)',
                            data: $data,
                            fill: true,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            tension: 0.3
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
              </script>";

        echo "<h3>Profit Breakdown Table</h3>";
        echo "<table>
                <thead>
                    <tr><th>Date</th><th>Profit (₹)</th><th>Type(s)</th></tr>
                </thead><tbody>";
        foreach ($profits as $date => $profit) {
            $formatted = number_format($profit, 2);
            $type_label = implode(", ", array_map('ucfirst', array_keys($typesByDate[$date])));

            if ($profit >= 1000) $class = 'high-profit';
            elseif ($profit >= 500) $class = 'medium-profit';
            else $class = 'low-profit';

            echo "<tr class='$class'>
                    <td>$date</td>
                    <td>₹ $formatted</td>
                    <td>$type_label</td>
                  </tr>";
        }
        echo "</tbody></table>";
    }
    ?>
</body>
</html>
