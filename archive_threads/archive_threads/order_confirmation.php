<?php
include 'includes/db.php';
session_start();

if (!isset($_GET['ref']) || empty($_GET['ref'])) {
    header("Location: index.php");
    exit();
}

$ref = $_GET['ref'];

$stmt = $conn->prepare("
    SELECT o.order_id, o.status, o.total_amount, o.shipping_region, o.shipping_fee, o.placed_at, u.full_name, u.address, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    WHERE o.reference_code = ?
    LIMIT 1
");
$stmt->bind_param("s", $ref);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<h2>Order not found!</h2>";
    exit();
}

$order = $result->fetch_assoc();

$item_stmt = $conn->prepare("
    SELECT p.product_id, p.name, p.image, oi.quantity, oi.selected_size
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$item_stmt->bind_param("i", $order['order_id']);
$item_stmt->execute();
$item_result = $item_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation - Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        .confirmation-page {
            max-width: 800px;
            margin: 60px auto;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #222;
        }

        .confirmation-container {
            background: #fff;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }

        .confirmation-container h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #111;
        }

        .confirmation-container p {
            margin: 8px 0;
        }

        .order-summary-box,
        .shipping-details {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .shipping-details h3 {
            margin-bottom: 10px;
            color: #444;
        }

        .btn {
            display: inline-block;
            margin: 20px 10px 0 0;
            padding: 12px 24px;
            background-color: #000;
            color: #fff;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #333;
        }

        .btn.secondary {
            background-color: #e5e5e5;
            color: #000;
        }

        .btn.secondary:hover {
            background-color: #ccc;
        }

        @media (max-width: 600px) {
            .confirmation-container {
                padding: 25px;
            }

            .btn {
                width: 100%;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="confirmation-page">
    <section class="confirmation-container">
        <h1>Thank You for Your Order!</h1>
        <p>Your order has been placed successfully. Below are your order details:</p>

        <div class="order-summary-box">
            <p><strong>Reference Code:</strong> <?= htmlspecialchars($ref); ?></p>
            <p><strong>Status:</strong> <?= ucfirst($order['status']); ?></p>
            <p><strong>Total Amount:</strong> ₱<?= number_format($order['total_amount'], 2); ?></p>
            <p><strong>Shipping Region:</strong> <?= $order['shipping_region']; ?> (₱<?= number_format($order['shipping_fee'], 2); ?>)</p>
            <p><strong>Order Date:</strong> <?= date("F j, Y, g:i a", strtotime($order['placed_at'])); ?></p>
        </div>

        <div class="shipping-details">
            <h3>Shipping Details</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($order['full_name']); ?></p>
            <p><strong>Address:</strong> <?= htmlspecialchars($order['address']); ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']); ?></p>
        </div>

        <?php if ($item_result->num_rows > 0): ?>
            <div class="order-summary-box">
                <h3>Ordered Products</h3>
                <?php while ($item = $item_result->fetch_assoc()): ?>
                    <div style="display: flex; align-items: center; margin-bottom: 16px; gap: 16px;">
                        <img src="uploads/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                        <div>
                            <p><strong><?= htmlspecialchars($item['name']) ?></strong></p>
                            <p>Quantity: <?= $item['quantity'] ?> | Size: <?= htmlspecialchars($item['selected_size']) ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>


        <a href="index.php" class="btn">Continue Shopping</a>
        <a href="orders.php" class="btn secondary">Track My Order</a>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
