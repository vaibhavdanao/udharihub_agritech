<?php
// PHP Start
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mobile']) && isset($_POST['password'])) {
        $mobile = trim($_POST['mobile']);
        $password = trim($_POST['password']);

        $stmt = $conn->prepare("SELECT id, password FROM krishikendra WHERE mobile = ? AND status = 1");
        $stmt->bind_param("s", $mobile);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row['password'])) {
                $_SESSION['user'] = $row['id'];
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Mobile number not registered or inactive.";
        }
    } elseif (isset($_POST['forgot_submit'])) {
        $name = trim($_POST['name']);
        $number = trim($_POST['number']);
        $kendra_name = trim($_POST['kendra_name']);
        $last_password = trim($_POST['last_password']);

        $to = 'vaibhavdanao07@gmail.com';
        $subject = 'Forgot Password Request';
        $message = "Name: $name\nMobile Number: $number\nKrishi Kendra Name: $kendra_name\nLast Remembered Password: $last_password";
        $headers = 'From: no-reply@yourdomain.com' . "\r\n" .
                   'Reply-To: no-reply@yourdomain.com' . "\r\n" .
                   'X-Mailer: PHP/' . phpversion();

        if (mail($to, $subject, $message, $headers)) {
            $success = "Your details have been submitted. We'll contact you soon.";
        } else {
            $error = "Failed to send email. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Krishi Kendra Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .wrapper {
            display: flex;
            width: 100%;
            max-width: 1200px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        .news-panel {
            width: 40%;
            background: #f1f1f1;
            padding: 20px;
            border-radius: 16px 0 0 16px;
            overflow: hidden;
            height: auto;
        }
        .news-panel h2 {
            font-size: 20px;
            color: #05445E;
            text-align: center;
            margin-bottom: 15px;
        }
        .news-ticker {
            position: relative;
            height: 250px;
            overflow: hidden;
        }
        .news-ticker ul {
            list-style: none;
            animation: scrollUp 15s linear infinite;
            padding-left: 0;
        }
        .news-ticker ul li {
            padding: 10px 0;
            font-size: 16px;
            color: #333;
            border-bottom: 1px solid #ddd;
        }
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-100%); }
        }
        .login-container {
            width: 70%;
            padding: 40px;
            position: relative;
            max-width: 450px;
            box-sizing: border-box;
        }
        .login-container img {
            height: 70px;
            width: 70px;
            position: absolute;
            top: -35px;
            left: calc(50% - 35px);
            background: #fff;
            border-radius: 50%;
            padding: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #2d6a4f;
            margin-bottom: 25px;
            margin-top: 40px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
            transition: border 0.3s;
            box-sizing: border-box;
        }
        input:focus {
            border-color: #2d6a4f;
            outline: none;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #2d6a4f;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        button:hover {
            background-color: #1b4332;
        }
        .error, .success {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
        }
        .error {
            color: #d32f2f;
            background: #ffebee;
            border: 1px solid #f44336;
        }
        .success {
            color: #2e7d32;
            background: #e8f5e9;
            border: 1px solid #43a047;
        }
        .input-with-icon {
            position: relative;
            width: 100%;
        }
        .input-with-icon input {
            width: 100%;
            padding-right: 40px;
            box-sizing: border-box;
        }
        .toggle-password-btn {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            font-size: 14px;
            color: #666;
            cursor: pointer;
            user-select: none;
        }
        .forgot-link, .signup-link {
            text-align: center;
            font-size: 14px;
            margin-top: 10px;
        }
        .forgot-link a, .signup-link a {
            color: #1b4332;
            text-decoration: none;
        }
        .forgot-link a:hover, .signup-link a:hover {
            text-decoration: underline;
        }
        .forgot-form {
            display: none;
            margin-top: 20px;
        }
        /* Mobile-friendly */
        @media(max-width: 768px) {
            .wrapper {
                flex-direction: column;
                align-items: center;
                padding: 20px;
            }
            .news-panel {
                width: 100%;
                margin-bottom: 20px;
                height: 250px;
            }
            .login-container {
                width: 100%;
                padding: 20px;
            }
            .service-logo-box
            {
                display :none;
            }
        }

        .service-logo-box {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 18px;
            color: #fff;
            font-weight: bold;
            text-align: center;
        }

        .right-service-box {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: #2d6a4f;
            display: flex;
            justify-content: center;
            align-items: center;
            position: absolute;
            top: 50px;
            right: 5%;
            cursor: pointer;
        }
        .right-service-box img {
            width: 60%;
            height: auto;
            border-radius: 50%;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <!-- News Box -->
    <div class="news-panel">
        <h2>📢 Latest News</h2>
        <div class="news-ticker">
            <ul>
                <?php
$api_url = "https://udharihub.online/news_api.php";

// Optional: Path to your downloaded cacert.pem file
$cacertPath = __DIR__ . '/includes/cacert.pem'; // Change this if needed

$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true, // Set to false only for local testing
    CURLOPT_CAINFO => $cacertPath,  // Comment out this line if you don't have cacert.pem
]);

$response = curl_exec($curl);

if (curl_errno($curl)) {
    echo "<li>⚠️ Error fetching news: " . curl_error($curl) . "</li>";
    $news = [];
} else {
    $news = json_decode($response, true);
}

curl_close($curl);

// Display news items
if (!empty($news)) {
    foreach ($news as $item) {
        echo "<li>" . htmlspecialchars($item['news_title']) . "</li>";
    }
} else {
    echo "<li>📭 No news found.</li>";
}
?>

            </ul>
        </div>
    </div>

    <!-- Login Box -->
    <div class="login-container">
        <img src="includes/logo.png" alt="Logo">
        <h2>Krishi Kendra Login</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" id="login-form">
            <input type="text" name="mobile" placeholder="Mobile Number" required pattern="[0-9]{10}">
            <div class="input-with-icon">
                <input type="password" name="password" placeholder="Password" id="password" required>
                <span class="toggle-password-btn" onclick="togglePassword()">👁️</span>
            </div>
            <button type="submit">Log In</button>
        </form>

        <div class="forgot-link">
            <a href="javascript:void(0)" onclick="showForgotForm()">Forgot Password?</a>
        </div>

        <form method="POST" class="forgot-form" id="forgot-form">
            <input type="text" name="name" placeholder="Your Name" required>
            <input type="text" name="number" placeholder="Mobile Number" required pattern="[0-9]{10}">
            <input type="text" name="kendra_name" placeholder="Krishi Kendra Name" required>
            <input type="text" name="last_password" placeholder="Last Password Remembered" required>
            <button type="submit" name="forgot_submit">Submit</button>
        </form>

        <div class="signup-link">
            Don't have an account? <a href="signup.php">Sign Up</a>
        </div>
    </div>

    <!-- Right Side Service Logo Box -->
    <div class="service-logo-box">
        <p>Our Other Service</p>
        <div class="right-service-box" onclick="window.location='https://tourexpert.in';">
            <img src="includes/tourexpertlogo.png" alt="Tourexpert">
        </div>
    </div>
</div>

<script>
function togglePassword() {
    var passwordInput = document.getElementById('password');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
    } else {
        passwordInput.type = 'password';
    }
}

function showForgotForm() {
    document.getElementById('login-form').style.display = 'none';
    document.getElementById('forgot-form').style.display = 'block';
}
</script>

</body>
</html>
