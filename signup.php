<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $owner_name = trim($_POST['owner_name']);
    $mobile = trim($_POST['mobile']);
    $password = trim($_POST['password']);
    $address = trim($_POST['address']);
    $status = 1;
    $date_of_joining = date("Y-m-d");

    $stmt = $conn->prepare("SELECT id FROM krishikendra WHERE mobile = ?");
    $stmt->bind_param("s", $mobile);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $error = "Mobile number already registered.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO krishikendra (name, owner_name, mobile, password, pass_text, address, status, date_of_joining)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssis", $name, $owner_name, $mobile, $hashed, $password, $address, $status, $date_of_joining);

        if ($stmt->execute()) {
            $_SESSION["user"] = $stmt->insert_id;
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Krishi Kendra Sign Up</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .signup-container {
            background: #ffffff;
            padding: 30px 25px;
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            position: relative;
        }

        .signup-container h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #2d6a4f;
            font-size: 26px;
        }

        .bouncing-logo {
            height: 110px;
            width: 110px;
            animation: bounce 2s infinite;
            position: absolute;
            top: -55px;
            left: calc(50% - 55px);
        }

        form input, form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s ease;
        }

        form input:focus, form textarea:focus {
            border-color: #2d6a4f;
            outline: none;
        }

        form button {
            width: 100%;
            padding: 12px;
            background: #2d6a4f;
            border: none;
            color: white;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        form button:hover {
            background: #1b4332;
        }

        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }

        .login-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .login-link a {
            color: #2d6a4f;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            color: #1b4332;
            text-decoration: underline;
        }

        label {
            font-size: 14px;
            color: #333;
        }

        label a {
            color: #1b4332;
            text-decoration: underline;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @media (max-width: 480px) {
            .signup-container {
                padding: 25px 20px;
            }

            .signup-container h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>

<div class="signup-container">
    <img class="bouncing-logo" src="includes/logo.png" alt="Logo">
    <h2>Sign Up</h2>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Shop Name" required>
        <input type="text" name="owner_name" placeholder="Owner Name" required>
        <input type="text" name="mobile" placeholder="Mobile Number" required pattern="[0-9]{10}">
        <input type="password" name="password" placeholder="Password" required>
        <textarea name="address" placeholder="Address" required></textarea>

        <label>
            <input type="checkbox" name="agree" required>
            I agree to the <a href="privacypolicy.html" target="_blank">Privacy Policy</a>
        </label>

        <button type="submit">Sign Up</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Log In</a>
    </div>
</div>

</body>
</html>
