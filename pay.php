<?php
// pay.php — This redirects to the actual UPI link
if (!empty($_GET['link'])) {
    $upi = urldecode($_GET['link']);

    // Optional security: allow only valid UPI links
    if (strpos($upi, 'upi://pay') === 0) {
        header("Location: $upi");
        exit;
    }
}

echo "Invalid or missing UPI link.";
?>
