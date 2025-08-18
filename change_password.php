<?php
include 'includes/db.php';
$errors = [];
$success = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $security_question = $_POST['security_question'];
    $security_answer = trim($_POST['security_answer']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($security_question) || empty($security_answer) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "All fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    } elseif (!preg_match('/^[A-Za-z0-9]{8,}$/', $new_password)) {
        $errors[] = "Password must be at least 8 characters long and must contain only letters and numbers";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND security_question = ?");
        $stmt->bind_param("ss", $email, $security_question);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($security_answer, $user['security_answer'])) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                $update->bind_param("ss", $hashed, $email);
                $update->execute();

                $success = "Password changed successfully. You can now <a href='login.php'>login</a>.";
            } else {
                $errors[] = "Incorrect security answer.";
            }
        } else {
            $errors[] = "Incorrect email or security question.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password - Archive Threads</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Segoe UI', sans-serif;
        }

        .change-pass-container {
            max-width: 500px;
            margin: 70px auto;
            background: #ffffff;
            padding: 35px 30px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.6s ease-in-out;
        }

        .change-pass-title {
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 25px;
            text-align: center;
        }

        .form-control:focus {
            box-shadow: 0 0 10px rgba(33, 33, 33, 0.2);
        }

        .message-error {
            color: #d9534f;
            font-size: 15px;
            text-align: center;
        }

        .message-success {
            color: #28a745;
            font-size: 15px;
            text-align: center;
        }

        .back-login {
            margin: 10px 0;
            font-size: 14px;
            margin-top: 20px;
            text-align: center;
        }

        .back-login a {
            display: inline-block;
            font-weight: 500;
            color: #6c757d; 
            text-decoration: none;
            transition: color 0.3s ease, transform 0.2s ease;
        }

        .back-login a:hover {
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

<div class="change-pass-container">
    <div class="change-pass-title">Reset Your Password</div>

    <?php foreach ($errors as $error): ?>
        <div class="message-error mb-2"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="message-success mb-3"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <input type="email" class="form-control form-control-lg" name="email" placeholder="Email Address" required>
        </div>

        <div class="mb-3">
            <select class="form-select form-select-lg" name="security_question" required>
                <option value="">- Select your Security Question -</option>
                <option value="What is your mother’s maiden name?">What is your mother’s maiden name?</option>
                <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                <option value="What is your father’s middle name?">What is your father’s middle name?</option>
                <option value="In what city were you born?">In what city were you born?</option>
            </select>
        </div>

        <div class="mb-3">
            <input type="text" class="form-control form-control-lg" name="security_answer" placeholder="Your Answer" required>
        </div>

        <div class="mb-3">
            <input type="password" class="form-control form-control-lg" name="new_password" placeholder="New Password" required>
        </div>

        <div class="mb-3">
            <input type="password" class="form-control form-control-lg" name="confirm_password" placeholder="Confirm New Password" required>
        </div>

        <button type="submit" class="btn btn-dark btn-lg w-100">Update Password</button>
    </form>

    <div class="back-login">
        Remembered your password? <a href="login.php">Back to Login</a>
    </div>
</div>
<br>
<?php include 'includes/footer.php'; ?>

</body>
</html>
