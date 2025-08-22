<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['user_id'];

$stmt = $conn->prepare("
    SELECT o.order_id, o.reference_code, o.status, o.total_amount, o.shipping_region, o.shipping_fee, o.placed_at 
    FROM orders o
    WHERE o.user_id = ? 
    ORDER BY o.placed_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

$refund_stmt = $conn->prepare("
    SELECT o.reference_code, rr.status AS refund_status
    FROM refund_requests rr
    JOIN orders o ON rr.order_id = o.order_id
    WHERE rr.user_id = ?
");
$refund_stmt->bind_param("i", $user_id);
$refund_stmt->execute();
$refund_result = $refund_stmt->get_result();

$refund_requests = [];
while ($row = $refund_result->fetch_assoc()) {
    $refund_requests[$row['reference_code']] = strtolower($row['refund_status']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">

    <style>
        .product-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }

        .product-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            margin-right: 10px;
            border-radius: 6px;
            background-color: #f3f3f3;
            border: 1px solid #ddd;
            transition: transform 0.3s ease, opacity 0.3s ease;
            opacity: 0;
            transform: scale(0.95);
        }

        .product-item img.loaded {
            opacity: 1;
            transform: scale(1);
        }

        .product-item img:hover {
            transform: scale(1.08);
            z-index: 2;
        }

        .product-item div {
            max-width: 250px;
            word-wrap: break-word;
            font-size: 14px;
            line-height: 1.5;
        }

        .product-item .product-name {
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }

        .product-item .product-price {
            font-size: 13px;
            color: #555;
        }

        .action-cell {
            text-align: center;
        }

        .status-label {
            display: block;
            margin-top: 8px;
            font-size: 0.9em;
            color: gray;
        }

        .status-label.green { color: green; }
        .status-label.red { color: red; }
        .status-label.gray { color: gray; }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th, .orders-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
            text-align: left;
        }

        .orders-table th {
            background-color: #f5f5f5;
        }

        .btn {
            padding: 6px 12px;
            border: 1px solid #333; 
            background-color: #222;
            color: white;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            cursor: pointer;
            transition: background-color 0.2s, border-color 0.2s;
        }

        .btn-view {
            background-color: #999; 
            color: white;
            border: 1px solid #666;
        }

        .btn-view:hover {
            background-color: #777;
            border-color: #555;
        }

        .btn:hover {
            background-color: #444;
        }

        .btn-cancel {
            background-color: #b00020;
        }

        .btn-cancel:hover {
            background-color: #c8102e;
        }

        .btn-refund {
            background-color: #b00020;
        }

        .btn-refund:hover {
            background-color: #c8102e;
        }
        
    </style>

</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="orders-section">
    <section>
        <h1>My Orders</h1>

        <?php if ($order_result->num_rows > 0): ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Reference Code</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Shipping</th>
                        <th>Placed At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($order = $order_result->fetch_assoc()):
                    $ref_code = $order['reference_code'];
                    $status = strtolower($order['status']);

                    $items_stmt = $conn->prepare("
                        SELECT p.name, p.image, p.price, oi.quantity
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.product_id
                        JOIN orders o ON oi.order_id = o.order_id
                        WHERE o.reference_code = ?
                    ");
                    $items_stmt->bind_param("s", $ref_code);
                    $items_stmt->execute();
                    $items = $items_stmt->get_result();
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ref_code); ?></td>
                        <td>
                            <?php while ($item = $items->fetch_assoc()): ?>
                                <div class="product-item">
                                    <div>
                                        <span class="product-name"><?php echo htmlspecialchars($item['name']); ?></span>
                                        <span class="product-price">₱<?php echo number_format($item['price'], 2); ?> each</span><br>
                                        <small>Quantity: <?php echo $item['quantity']; ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </td>
                        <td><?php echo ucfirst($status); ?></td>
                        <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td><?php echo $order['shipping_region']; ?> (₱<?php echo number_format($order['shipping_fee'], 2); ?>)</td>
                        <td><?php echo date("M j, Y", strtotime($order['placed_at'])); ?></td>
                        <td class="action-cell">
                            <a class="btn btn-view" href="order_confirmation.php?ref=<?php echo urlencode($ref_code); ?>">View</a>

                            <?php if ($status === 'placed'): ?>
                                <form method="post" action="cancel_order.php">
                                    <input type="hidden" name="reference_code" value="<?php echo htmlspecialchars($ref_code); ?>">
                                    <button type="submit" name="cancel_order" class="btn btn-cancel" onclick="return confirm('Are you sure you want to cancel this order?');">Cancel Order</button>
                                </form>
                            <?php elseif ($status === 'completed'): ?>
                                <?php if (isset($refund_requests[$ref_code])): ?>
                                    <?php if ($refund_requests[$ref_code] === 'pending'): ?>
                                        <span class="status-label gray">Refund Requested</span>
                                    <?php elseif ($refund_requests[$ref_code] === 'approved'): ?>
                                        <span class="status-label green">Refund Approved</span>
                                    <?php elseif ($refund_requests[$ref_code] === 'rejected'): ?>
                                        <span class="status-label red">Refund Rejected</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <form method="get" action="refund_form.php">
                                        <input type="hidden" name="ref" value="<?php echo htmlspecialchars($ref_code); ?>">
                                        <button type="submit" class="btn btn-refund">Refund/Return</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($status === 'refunded'): ?>
                                <span class="status-label green">Refunded</span>
                            <?php elseif ($status === 'cancelled'): ?>
                                <span class="status-label red">Cancelled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align:center; margin-top: 2rem;">You haven't placed any orders yet.</p>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

<script>
document.querySelectorAll('.product-item img').forEach(img => {
    img.onload = () => img.classList.add('loaded');
});
</script>

</body>
</html>

