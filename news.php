<?php
// Function to fetch real-time data from the API
function fetch_api_data($api_url) {
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url); // Set API URL
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); // Return the response as a string

    // Set headers (e.g., API key if needed)
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",  // Ensure Content-Type is set to application/json
        "Accept: application/json"         // Accept JSON format
    ]);

    // Execute the cURL request
    $response = curl_exec($ch);
    
    // Check if the request was successful
    if(curl_errno($ch)) {
        echo 'Error:' . curl_error($ch);
    }
    curl_close($ch);

    // Decode JSON response
    $data = json_decode($response, true);

    return $data;
}

// API URL - Replace this with the actual API URL (use your API key if needed)
$api_url = "https://api.data.gov.in/resource/9ef84268-d588-465a-a308-a864a43d0070?api_key=579b464db66ec23bdd000001280803efd97b4ff67ec066a3afbed226";

// Fetch real-time data from API
$data = fetch_api_data($api_url);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Commodity Prices</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            display: flex;
            justify-content: flex-start;
            align-items: flex-start;
            height: 100vh;
            padding: 10px;
        }
        .left-section {
            width: 300px;
            background-color: #fff;
            padding: 20px;
            border-right: 2px solid #ccc;
            overflow-y: scroll;
            max-height: 100vh;
        }
        .news-item {
            background-color: #f9f9f9;
            margin: 10px 0;
            padding: 10px;
            border: 1px solid #ddd;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .news-item:hover {
            background-color: #e0e0e0;
        }
        .popup {
            display: none;
            position: fixed;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            background-color: white;
            padding: 20px;
            border: 2px solid #333;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
            width: 300px;
            max-width: 90%;
            z-index: 1000;
        }
        .popup .close-btn {
            background-color: #ff4c4c;
            color: white;
            padding: 5px 10px;
            border: none;
            cursor: pointer;
            float: right;
            border-radius: 5px;
        }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="left-section">
        <h3>Commodity Prices</h3>
        <?php
        // Check if the data was successfully loaded
        if ($data && isset($data['records']) && count($data['records']) > 0) {
            foreach ($data['records'] as $row) {
                // Example: $row['commodity'] = Commodity Name, $row['price'] = Price, $row['market'] = Market
                echo "<div class='news-item' onclick='showPopup(\"" . htmlspecialchars($row['commodity']) . "\", \"" . htmlspecialchars($row['price']) . "\", \"" . htmlspecialchars($row['market']) . "\")'>" . htmlspecialchars($row['commodity']) . " - " . htmlspecialchars($row['price']) . "</div>";
            }
        } else {
            echo "<p>No data available or failed to fetch data.</p>";
        }
        ?>
    </div>
</div>

<!-- Popup and Overlay -->
<div class="overlay" id="overlay" onclick="closePopup()"></div>
<div class="popup" id="popup">
    <button class="close-btn" onclick="closePopup()">X</button>
    <div class="popup-content" id="popup-content"></div>
</div>

<script>
    // Function to show the popup with more details
    function showPopup(commodity, price, market) {
        document.getElementById("overlay").style.display = "block";
        document.getElementById("popup").style.display = "block";
        document.getElementById("popup-content").innerHTML = "<strong>" + commodity + "</strong><p>Price: " + price + "</p><p>Market: " + market + "</p>";
    }

    // Function to close the popup
    function closePopup() {
        document.getElementById("overlay").style.display = "none";
        document.getElementById("popup").style.display = "none";
    }

    // Automatically refresh the page every 60 seconds (60000 milliseconds)
    setInterval(function() {
        location.reload();
    }, 60000); // 1 minute
</script>

</body>
</html>
