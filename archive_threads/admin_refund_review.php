<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    die("Invalid request.");
}

$stmt = $conn->prepare("
    SELECT r.refund_id, r.reason, r.status, u.full_name, u.email, o.total_amount, o.status AS order_status
    FROM refund_requests r
    JOIN users u ON r.user_id = u.user_id
    JOIN orders o ON r.order_id = o.order_id
    WHERE r.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$refund = $stmt->get_result()->fetch_assoc();

if (!$refund) {
    die("Refund request not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        $mode = $_POST['mode'];
        $conn->begin_transaction();

        try {
            $stmt1 = $conn->prepare("UPDATE refund_requests SET status = 'approved', refund_mode = ? WHERE order_id = ?");
            if (!$stmt1) {
                throw new Exception("Prepare failed (stmt1): " . $conn->error);
            }
            $stmt1->bind_param("si", $mode, $order_id);
            $stmt1->execute();

            $stmt2 = $conn->prepare("UPDATE orders SET status = 'refunded' WHERE order_id = ?");
            if (!$stmt2) {
                throw new Exception("Prepare failed (stmt2): " . $conn->error);
            }
            $stmt2->bind_param("i", $order_id);
            $stmt2->execute();

            $conn->commit();
            header("Location: admin_orders.php");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            die("Failed to approve refund: " . $e->getMessage());
        }
    } elseif (isset($_POST['reject'])) {
        $reason = $_POST['reject_reason'];
        $stmt = $conn->prepare("UPDATE refund_requests SET status = 'rejected', reject_reason = ? WHERE order_id = ?");
        $stmt->bind_param("si", $reason, $order_id);
        $stmt->execute();
        header("Location: admin_orders.php");
        exit();
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Review Refund Request</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            background-color: #fff;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            max-width: 800px;
            width: 100%;
        }

        h1 {
            font-size: 26px;
            margin-bottom: 25px;
            text-align: center;
            color: #333;
        }

        .info p {
            font-size: 16px;
            line-height: 1.6;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 20px;
            margin-left: 5px;
        }

        .badge.pending {
            background-color: #ffe082;
            color: #8d6e63;
        }

        .badge.approved {
            background-color: #c8e6c9;
            color: #388e3c;
        }

        .badge.rejected {
            background-color: #ffcdd2;
            color: #c62828;
        }

        form {
            margin-top: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background: #fafafa;
        }

        form h3 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            margin-top: 15px;
            padding: 10px 18px;
            background-color:rgb(46, 120, 71);
            border: none;
            color: #fff;
            font-size: 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        button:hover {
            background-color:rgb(25, 69, 40);
        }

        .reject-btn {
            background-color: #dc3545;
        }

        .reject-btn:hover {
            background-color:rgb(75, 17, 23);
        }

        a.back-link {
            display: inline-block;
            margin-top: 25px;
            color: #6c757d;
            text-decoration: none;
            font-size: 14px;
        }

        a.back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px;
            }

            .container {
                padding: 20px;
            }
        }

        .back-button {
            display: inline-block;
            background-color: #6c757d; 
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 15px;
            transition: background-color 0.3s ease;
        }

        .back-button:hover {
            background-color: #5a6268; 
        }  
    </style>
</head>
<body>
    <div class="container">
        <h1>Review Refund Request</h1>
        <a href="admin_orders.php" class="back-link">← Back to Orders</a>
        <br>
        <br>
        <div class="info">
            <p><strong>Customer:</strong> <?= htmlspecialchars($refund['full_name']) ?> (<?= htmlspecialchars($refund['email']) ?>)</p>
            <p><strong>Reason:</strong> <?= nl2br(htmlspecialchars($refund['reason'])) ?></p>
            <p><strong>Order Total:</strong> ₱<?= number_format($refund['total_amount'], 2) ?></p>
            <p>
                <strong>Refund Status:</strong>
                <span class="badge <?= $refund['status'] ?>"><?= ucfirst($refund['status']) ?></span>
            </p>
            <p>
                <strong>Order Status:</strong>
                <span class="badge"><?= ucfirst($refund['order_status']) ?></span>
            </p>
        </div>

        <?php if ($refund['status'] === 'pending'): ?>
            <form method="POST" onsubmit="return confirm('Are you sure you want to approve this refund?')">
                <h3>Approve Refund</h3>
                <label for="mode">Return Mode:</label>
                <select name="mode" id="mode" required>
                    <option value="">--Select Mode--</option>
                    <option value="paypal">PayPal</option>
                    <option value="gcash">GCash</option>
                    <option value="bank">Bank Transfer</option>
                </select>
                <button type="submit" name="approve">Approve</button>
            </form>

            <form method="POST" class="reject-form" onsubmit="return confirm('Are you sure you want to reject this refund?')">
                <h3>Reject Refund</h3>
                <label for="reject_reason">Reason for Rejection:</label>
                <select name="reject_reason" id="reject_reason" required>
                    <option value="">--Select Reason--</option>
                    <option value="Refund/cancellation not allowed for specific items">Refund/cancellation not allowed for specific items</option>
                    <option value="Order already processed and cannot be changed">Order already processed and cannot be changed</option>
                    <option value="Refund request made after allowed period">Refund request made after allowed period</option>
                    <option value="Product packaging no longer intact">Product packaging no longer intact</option>
                    <option value="Item already consumed or worn">Item already consumed or worn</option>
                    <option value="Item not eligible for return or refund">Item not eligible for return or refund</option>
                    <option value="Suspected fraudulent activity">Suspected fraudulent activity</option>
                </select>
                <button type="submit" name="reject" class="reject-btn">Reject</button>
            </form>
        <?php else: ?>
            <p>This request has already been <strong><?= ucfirst($refund['status']) ?></strong>.</p>
        <?php endif; ?>

    </div>
</body>
</html>
