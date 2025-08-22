<?php
session_start();
include 'includes/db.php';

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
    if (password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'user_id' => $user['user_id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'role' => $user['role']
        ];

        if ($user['role'] === 'admin') {
            header("Location: admin.php");
            exit;
        } elseif ($user['role'] === 'seller') {
            header("Location: admin.php");
            exit;
        } else {
            header("Location: index.php");
            exit;
        }

    }
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Archive Threads</title>
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f7f7f7;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-container {
            max-width: 420px;
            margin: 70px auto;
            padding: 35px 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.6s ease-in-out;
        }

        .login-title {
            margin-bottom: 25px;
            font-size: 28px;
            font-weight: bold;
            text-align: center;
        }

        .form-control:focus {
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.2);
        }

        .error-message {
            color: #d9534f;
            font-size: 15px;
            margin-bottom: 15px;
            text-align: center;
        }

        .extra-links p {
            margin: 10px 0;
            font-size: 14px;
            margin-top: 20px;
            text-align: center;
        }

        .extra-links a {
            display: inline-block;
            font-weight: 500;
            color: #6c757d; 
            text-decoration: none;
            transition: color 0.3s ease, transform 0.2s ease;
        }

        .extra-links a:hover {
            color: #5a6268;
            transform: translateY(-2px);
            text-decoration: none;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="login-container">
    <div class="login-title">Login to Archive Threads</div>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <input type="email" class="form-control form-control-lg" name="email" placeholder="Email Address" required>
        </div>
        <div class="mb-3">
            <input type="password" class="form-control form-control-lg" name="password" placeholder="Password" required>
        </div>
        <button type="submit" class="btn btn-dark w-100 btn-lg">Login</button>
    </form>

    <div class="extra-links mt-4">
        <p>No account? <a href="register.php">Register here</a></p>
        <p>Forgot Password? <a href="change_password.php">Change it here</a></p>
    </div>
</div>
<br>
<?php include 'includes/footer.php'; ?>

</body>
</html>