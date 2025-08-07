<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: admin_orders.php");
    exit();
}

$order_id = (int)$_GET['id'];

$order_stmt = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "Order not found.";
    exit();
}

$items_stmt = $conn->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items = $items_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Order #<?= htmlspecialchars($order['reference_code']) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 40px;
            color: #333;
        }

        h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        nav a {
            text-decoration: none;
            color: #007bff;
            font-weight: 500;
        }

        section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            max-width: 1000px;
            margin-top: 30px;
        }

        h2 {
            font-size: 20px;
            margin-top: 30px;
            margin-bottom: 10px;
            border-bottom: 2px solid #ddd;
            padding-bottom: 5px;
        }

        p {
            line-height: 1.6;
            font-size: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 15px;
        }

        table th, table td {
            padding: 12px 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        table th {
            background: #f9f9f9;
            font-weight: 600;
        }

        table tr:hover {
            background: #f1f1f1;
        }

        .highlight {
            font-weight: bold;
            color: #222;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px;
            }

            section {
                padding: 20px;
            }

            h1 {
                font-size: 22px;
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

        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 70vh;
        }

    </style>
</head>
<body>
    <h1>Order Details - <?= htmlspecialchars($order['reference_code']) ?></h1>
    <nav><a href="admin_orders.php" class="back-button">← Back to Orders</a></nav>
    <div class="container">
    <section>
        <h2>Customer Info</h2>
        <p><span class="highlight">Name:</span> <?= htmlspecialchars($order['full_name']) ?><br>
           <span class="highlight">Email:</span> <?= htmlspecialchars($order['email']) ?></p>

        <h2>Order Info</h2>
        <p>
            <span class="highlight">Status:</span> <?= ucfirst($order['status']) ?><br>
            <span class="highlight">Total Amount:</span> ₱<?= number_format($order['total_amount'], 2) ?><br>
            <span class="highlight">Shipping Region:</span> <?= htmlspecialchars($order['shipping_region']) ?><br>
            <span class="highlight">Placed At:</span> <?= date("F j, Y g:i A", strtotime($order['placed_at'])) ?>
        </p>

        <h2>Items</h2>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Size</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($item['selected_size']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>₱<?= number_format($item['price_at_purchase'], 2) ?></td>
                        <td>₱<?= number_format($item['quantity'] * $item['price_at_purchase'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
    </div>
</body>
</html>
