<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// cURL request to fetch news from remote API
$curl = curl_init();

// Optional: update the path if you download cacert.pem (recommended)
$cacertPath = __DIR__ . '/includes/cacert.pem'; // adjust path if needed

curl_setopt_array($curl, [
    CURLOPT_URL => "https://udharihub.online/news_api.php",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_CAINFO => $cacertPath,
]);

$response = curl_exec($curl);

if (curl_errno($curl)) {
    // Handle error gracefully
    $news = [["news_title" => "⚠️ Failed to load news: " . curl_error($curl)]];
} else {
    $news = json_decode($response, true);

    // Fallback if API returns no data
    if (!is_array($news) || empty($news)) {
        $news = [["news_title" => "📭 No news found."]];
    }
}

curl_close($curl);

// Send news as JSON
header('Content-Type: application/json');
echo json_encode($news);
?>
