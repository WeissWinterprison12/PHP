<?php
session_start();
include 'includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $security_question = $_POST['security_question'];
    $security_answer_raw = trim($_POST['security_answer']);
    $role = $_POST['role'];


    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password) || empty($security_question) || empty($security_answer_raw)) {
        $errors[] = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    } elseif (!ctype_alnum($password)) {
        $errors[] = "Password must contain only letters and numbers no special characters";
    }

    if (empty($errors)) {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $hashedAnswer = password_hash($security_answer_raw, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, security_question, security_answer, role) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $full_name, $email, $hashedPassword, $security_question, $hashedAnswer, $role);


    try {
        $stmt->execute();
        $_SESSION['success'] = "Registration successful! You can now log in.";
        header("Location: login.php");
        exit;
    } catch (mysqli_sql_exception $e) { 
        if ($e->getCode() == 1062) {
            $errors[] = "There’s already an account with that email. Please use another email.";
        } else {
            $errors[] = "An unexpected error occurred. Please try again later.";
        }
    }
}
    if (!in_array($role, ['user', 'seller'])) {
    $errors[] = "Please select a valid account type.";
}


}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Archive Threads</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Segoe UI', sans-serif;
        }

        .register-container {
            max-width: 480px;
            margin: 70px auto;
            padding: 35px 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.6s ease-in-out;
        }

        .register-title {
            margin-bottom: 25px;
            font-size: 28px;
            font-weight: bold;
            text-align: center;
        }

        .form-control:focus {
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.2);
        }

        .form-select:focus {
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.2);
        }

        .error-message {
            color: #d9534f;
            font-size: 15px;
            margin-bottom: 15px;
            text-align: center;
        }

        .extra-links {
            margin: 10px 0;
            font-size: 14px;
            margin-top: 20px;
            text-align: center;
        }

        .extra-links a {
            display: inline-block;
            text-decoration: none;
            font-weight: 500;
            color: #6c757d; 
            transition: color 0.3s ease, transform 0.2s ease;
        }

        .extra-links a:hover {
            color: #5a6268;
            ransform: translateY(-2px);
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

<div class="register-container">
    <div class="register-title">Create Your Account</div>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <input type="text" name="full_name" class="form-control form-control-lg" placeholder="Full Name" required>
        </div>
        <div class="mb-3">
            <input type="email" name="email" class="form-control form-control-lg" placeholder="Email Address" required>
        </div>
        <div class="mb-3">
            <input type="password" name="password" class="form-control form-control-lg" placeholder="Password" required>
        </div>
        <div class="mb-3">
            <input type="password" name="confirm_password" class="form-control form-control-lg" placeholder="Confirm Password" required>
        </div>
        <div class="mb-3">
            <select name="security_question" class="form-select form-select-lg" required>
                <option value="">- Select a Security Question -</option>
                <option value="What is your mother’s maiden name?">What is your mother’s maiden name?</option>
                <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                <option value="What is your father’s middle name?">What is your father’s middle name?</option>
                <option value="In what city were you born?">In what city were you born?</option>
            </select>
        </div>
        <div class="mb-3">
            <input type="text" name="security_answer" class="form-control form-control-lg" placeholder="Your Answer" required>
        </div>

        <div class="mb-3">
    <select name="role" class="form-select form-select-lg" required>
        <option value="">- Select Account Type -</option>
        <option value="user">User</option>
        <option value="seller">Seller</option>
    </select>
</div>

        <button type="submit" class="btn btn-dark w-100 btn-lg">Register</button>
    </form>

    <div class="extra-links mt-3">
        <p>Already have an account? <a href="login.php">Login here</a>.</p>
    </div>
</div>
<br>
<?php include 'includes/footer.php'; ?>

</body>
</html>
