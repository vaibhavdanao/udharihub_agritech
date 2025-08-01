<?php
include("includes/db.php");
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$search = isset($_GET['searche']) ? trim($_GET['searche']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$records_per_page = 5;

// Fetch local records
$local_records = [];
$like = '%' . $search . '%';
$query = "SELECT u.*, k.name AS kendra_name 
          FROM udhari_records u
          LEFT JOIN krishikendra k ON u.krishikendra_id = k.id
          WHERE u.status_udhari = 3";

if ($search) {
    $query .= " AND (
        u.customer_name LIKE ? OR 
        u.customer_mobile LIKE ? OR 
        k.name LIKE ?
    )";
}

$stmt = $conn->prepare($query);
if ($search) {
    $stmt->bind_param("sss", $like, $like, $like);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $row['source'] = 'local';
    $local_records[] = $row;
}
$stmt->close();

// Fetch server-side results
$server_results = [];
if (!empty($search)) {
    $payload = json_encode(['search' => $search]);
    $ch = curl_init("https://udharihub.online/search_defaulters_server.php");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if (!empty($data['success']) && isset($data['data']) && is_array($data['data'])) {
        foreach ($data['data'] as $row) {
            $row['source'] = 'server';
            $server_results[] = $row;
        }
    }
}

// Combine and paginate results
$all_results = array_merge($local_records, $server_results);
$total_records = count($all_results);
$total_pages = max(1, ceil($total_records / $records_per_page));

// Slice array for current page
$offset = ($page - 1) * $records_per_page;
$results_to_display = array_slice($all_results, $offset, $records_per_page);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Defaulters</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        .heading {
            background: linear-gradient(90deg, #dc3545, #a71d2a);
            color: #fff;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            text-align: center;
        }

        .search-bar {
            margin: 20px auto;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .search-bar input {
            width: 300px;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        .search-bar button {
            padding: 10px 16px;
            border: none;
            background: #007bff;
            color: #fff;
            border-radius: 8px;
        }

        .table-container {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        table th {
            background-color: #9e0b0f;
            color: white;
        }

        table td, table th {
            vertical-align: middle;
            font-size: 15px;
        }

        .pagination a {
            padding: 8px 16px;
            margin: 5px;
            background-color: #007bff;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .pagination a.disabled {
            background-color: #ccc;
            pointer-events: none;
        }

        .pagination span {
            margin: 0 10px;
            align-self: center;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .search-bar {
                flex-direction: column;
                align-items: center;
            }

            .search-bar input {
                width: 90%;
            }

            table th, table td {
                font-size: 13px;
                padding: 8px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h4 class="heading">🔎 Search Defaulter Customers</h4>

    <form method="GET" action="dashboard.php" class="search-bar">
        <input type="hidden" name="section" value="search_defaulters">
        <input type="text" name="searche" placeholder="Search by name, mobile or kendra" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>

    <div class="table-container table-responsive">
        <table class="table table-bordered text-center">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Product</th>
                    <th>Amount (₹)</th>
                    <th>Udhari Date</th>
                    <th>Entry Date</th>
                    <th>Krishi Kendra</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (count($results_to_display) > 0) {
                    $i = $offset + 1;
                    foreach ($results_to_display as $row) {
                        $exactMatch = ($search && ($row['customer_name'] === $search || $row['customer_mobile'] === $search));
                        $border = $row['source'] === 'local' ? 'red' : 'green';

                        echo "<tr style='border-left: 5px solid $border;'>
                            <td>" . $i++ . "</td>
                            <td>" . htmlspecialchars($row['customer_name']) . "</td>
                            <td>" . ($exactMatch ? "<a href='tel:" . htmlspecialchars($row['customer_mobile']) . "'>" . htmlspecialchars($row['customer_mobile']) . "</a>" : "••••••••") . "</td>
                            <td>" . htmlspecialchars($row['product_name']) . "</td>
                            <td>" . ($exactMatch ? number_format($row['udhari_amount'], 2) : "•••••") . "</td>
                            <td>" . htmlspecialchars($row['date_of_udhari']) . "</td>
                            <td>" . htmlspecialchars($row['date_of_entry']) . "</td>
                            <td>" . htmlspecialchars($row['kendra_name']) . "</td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='8'>No records found</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- ✅ Fixed Pagination -->
        <div class="pagination d-flex justify-content-center mt-4">
            <?php
            $base_url = "dashboard.php?section=search_defaulters";
            if (!empty($search)) {
                $base_url .= "&searche=" . urlencode($search);
            }

            if ($page > 1) {
                echo '<a href="' . $base_url . '&page=' . ($page - 1) . '">⟵ Prev</a>';
            } else {
                echo '<a class="disabled">⟵ Prev</a>';
            }

            echo '<span>Page ' . $page . ' of ' . $total_pages . '</span>';

            if ($page < $total_pages) {
                echo '<a href="' . $base_url . '&page=' . ($page + 1) . '">Next ⟶</a>';
            } else {
                echo '<a class="disabled">Next ⟶</a>';
            }
            ?>
        </div>
    </div>
</div>

</body>
</html>
