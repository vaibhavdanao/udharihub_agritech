<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "krishi"); // update if needed
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$kk_ids = [5, 6, 7, 8, 9];

function randomDate($start, $end) {
    return date('Y-m-d', rand(strtotime($start), strtotime($end)));
}

$conn->begin_transaction(); // For better performance

for ($i = 1; $i <= 100000; $i++) {
    $name = "Customer $i";
    $mobile = "84848" . str_pad($i % 100000, 5, "0", STR_PAD_LEFT);
    $product = "Product " . chr(65 + ($i % 26));
    $amount = rand(500, 50000);
    $date_udhari = randomDate('2024-12-01', '2025-04-01');
    $date_entry = randomDate($date_udhari, '2025-04-07');
    $kk_id = $kk_ids[array_rand($kk_ids)];
    $status = rand(1, 3);

    $sql = "INSERT INTO udhari_records 
        (customer_name, customer_mobile, product_name, udhari_amount, date_of_udhari, krishikendra_id, date_of_entry, status_udhari)
        VALUES ('$name', '$mobile', '$product', $amount, '$date_udhari', $kk_id, '$date_entry', $status)";
    
    if (!$conn->query($sql)) {
        echo "Error at record $i: " . $conn->error . "<br>";
    }

    if ($i % 1000 == 0) {
        echo "Inserted $i records<br>";
        flush();
    }
}

$conn->commit();
$conn->close();

echo "<br>✅ Done! Inserted 100,000 records into udhari_records.";
?>
