<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_GET['ref'])) {
    header("Location: login.php");
    exit();
}

$reference_code = $_GET['ref'];

$stmt = $conn->prepare("SELECT order_id FROM orders WHERE reference_code = ? AND user_id = ?");
$stmt->bind_param("si", $reference_code, $_SESSION['user']['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found or you don't have permission to refund it.");
}

$order = $result->fetch_assoc();
$order_id = $order['order_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Refund/Return Request - Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 50px 20px;
        }

        .refund-form-container {
            background: #fff;
            padding: 40px 30px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }

        .refund-form-container h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 10px;
        }

        textarea {
            width: 100%;
            padding: 12px;
            font-size: 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            resize: vertical;
        }

        button[type="submit"] {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            background-color: #6c757d;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        button[type="submit"]:hover {
            background-color: #5a6268;
        }

        @media (max-width: 600px) {
            .refund-form-container {
                padding: 25px 20px;
            }

            textarea {
                font-size: 14px;
            }

            button[type="submit"] {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<main>
    <div class="refund-form-container">
        <h2>Request Refund/Return</h2>
        <form method="post" action="request_refund.php">
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
            <label for="reason">Reason for refund/return:</label>
            <textarea name="reason" id="reason" rows="6" placeholder="Please explain your reason clearly..." required></textarea>
            <button type="submit">Submit Request</button>
        </form>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
