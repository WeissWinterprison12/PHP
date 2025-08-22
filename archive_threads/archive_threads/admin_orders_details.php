<?php
include 'includes/db.php';
include 'includes/auth.php';
checkAdmin();

if (!isset($_GET['order_id'])) {
    header("Location: admin_orders.php");
    exit();
}

$order_id = intval($_GET['order_id']);

$stmt = $conn->prepare("
    SELECT o.order_id, o.reference_code, o.status, o.total_amount, o.placed_at, 
           u.full_name, u.email, o.shipping_region, o.shipping_fee
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    WHERE o.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    echo "Order not found.";
    exit();
}

$order = $order_result->fetch_assoc();

$stmt3 = $conn->prepare("
    SELECT method, status, paid_at, transaction_id
    FROM payments
    WHERE payment_id = (
        SELECT payment_id FROM orders WHERE order_id = ?
    )
");
$stmt3->bind_param("i", $order_id);
$stmt3->execute();
$payment_result = $stmt3->get_result();
$payment = $payment_result->fetch_assoc();

$stmt2 = $conn->prepare("
    SELECT oi.quantity, oi.selected_size, oi.price_at_purchase, p.name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$stmt2->bind_param("i", $order_id);
$stmt2->execute();
$items_result = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Order Details - #<?php echo $order['reference_code']; ?></title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="admin-order-details">
    <section class="order-info">
        <h1>Order Details: #<?php echo htmlspecialchars($order['reference_code']); ?></h1>
        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?> (<?php echo $order['email']; ?>)</p>
        <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
        <p><strong>Placed at:</strong> <?php echo date("M j, Y, g:i A", strtotime($order['placed_at'])); ?></p>
        <p><strong>Shipping Region:</strong> <?php echo $order['shipping_region']; ?></p>
        <p><strong>Shipping Fee:</strong> ₱<?php echo number_format($order['shipping_fee'], 2); ?></p>
        <p><strong>Total Amount:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></p>
    </section>

    <?php if ($payment): ?>
        <section class="payment-info">
        <h2>Payment Information</h2>
            <p><strong>Method:</strong> <?php echo htmlspecialchars($payment['method']); ?></p>
            <p><strong>Status:</strong> <?php echo ucfirst($payment['status']); ?></p>
            <p><strong>Paid At:</strong> 
        <?php echo $payment['paid_at'] ? date("M j, Y, g:i A", strtotime($payment['paid_at'])) : 'N/A'; ?>
        </p>
        <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($payment['transaction_id']); ?></p>
        </section>
    <?php else: ?>
    <section class="payment-info">
        <h2>Payment Information</h2>
            <p>No payment information found for this order.</p>
    </section>
    <?php endif; ?>


    <section class="order-items">
        <h2>Items Ordered</h2>
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Quantity</th>
                    <th>Selected Size</th>
                    <th>Price at Purchase</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $items_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($item['selected_size']); ?></td>
                    <td>₱<?php echo number_format($item['price_at_purchase'], 2); ?></td>
                    <td>₱<?php echo number_format($item['quantity'] * $item['price_at_purchase'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>

    <p><a href="admin_orders.php">&larr; Back to Orders</a></p>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
