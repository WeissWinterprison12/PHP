<?php
include 'includes/db.php';
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['user_id'];

$userQuery = $conn->prepare("SELECT email, phone, address FROM users WHERE user_id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$result = $userQuery->get_result();
$user = $result->fetch_assoc();

$cartQuery = $conn->prepare("SELECT c.cart_id, c.quantity, c.selected_size, p.product_id, p.name, p.price, p.discount_percentage 
                             FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ?");
$cartQuery->bind_param("i", $user_id);
$cartQuery->execute();
$cartResult = $cartQuery->get_result();
$cart_items = [];
$subtotal = 0;

while ($item = $cartResult->fetch_assoc()) {
    $price = $item['price'] * (1 - $item['discount_percentage'] / 100);
    $subtotal += $price * $item['quantity'];
    $cart_items[] = $item;
}

if (count($cart_items) === 0) {
    echo "<p>Your cart is empty.</p>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($cart_items as $item) {
        $stockCheck = $conn->prepare("SELECT stock FROM products WHERE product_id = ?");
        $stockCheck->bind_param("i", $item['product_id']);
        $stockCheck->execute();
        $result = $stockCheck->get_result();
        $row = $result->fetch_assoc();

        if ($item['quantity'] > $row['stock']) {
            echo "<p>Sorry, not enough stock for '{$item['name']}'. Please update your cart.</p>";
            exit();
        }
    }

    $shipping_region = $_POST['shipping_region'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment_method = $_POST['payment_method'];
    $bank_name = $_POST['bank_name'] ?? null;

    switch ($shipping_region) {
        case 'Luzon': $shipping_fee = 99; break;
        case 'Visayas':
        case 'Mindanao': $shipping_fee = 150; break;
        case 'International': $shipping_fee = 3000; break;
        default: $shipping_fee = 0;
    }

    $total = $subtotal + $shipping_fee;
    $reference_code = uniqid('REF');

    $paymentStmt = $conn->prepare("INSERT INTO payments (user_id, method, bank_name, amount) VALUES (?, ?, ?, ?)");
    $paymentStmt->bind_param("issd", $user_id, $payment_method, $bank_name, $total);
    $paymentStmt->execute();
    $payment_id = $conn->insert_id;

    $orderStmt = $conn->prepare("INSERT INTO orders (user_id, payment_id, shipping_region, shipping_fee, total_amount, reference_code) VALUES (?, ?, ?, ?, ?, ?)");
    $orderStmt->bind_param("iisdss", $user_id, $payment_id, $shipping_region, $shipping_fee, $total, $reference_code);
    $orderStmt->execute();
    $order_id = $conn->insert_id;

    foreach ($cart_items as $item) {
        $price = $item['price'] * (1 - $item['discount_percentage'] / 100);
        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, selected_size, price_at_purchase) VALUES (?, ?, ?, ?, ?)");
        $itemStmt->bind_param("iiisd", $order_id, $item['product_id'], $item['quantity'], $item['selected_size'], $price);
        $itemStmt->execute();

        $updateStockStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ?");
        $updateStockStmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $updateStockStmt->execute();
        
    }

    $deleteCartStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $deleteCartStmt->bind_param("i", $user_id);
    $deleteCartStmt->execute();

    $updateUserStmt = $conn->prepare("UPDATE users SET email = ?, phone = ?, address = ? WHERE user_id = ?");
    $updateUserStmt->bind_param("sssi", $email, $phone, $address, $user_id);
    $updateUserStmt->execute();

    header("Location: order_confirmation.php?ref=$reference_code");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="checkout fade-slide">
    <h2>Checkout</h2>
    <form action="" method="POST">
        <label>Email:
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </label>

        <label>Phone:
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
        </label>

        <label>Shipping Address:
            <textarea name="address" required><?= htmlspecialchars($user['address']) ?></textarea>
        </label>

        <label>Shipping Region:
            <select name="shipping_region" id="shipping_region" required>
                <option value="Luzon">Luzon - ₱99</option>
                <option value="Visayas">Visayas - ₱150</option>
                <option value="Mindanao">Mindanao - ₱150</option>
                <option value="International">International - ₱3000</option>
            </select>
        </label>

        <label>Payment Method:
            <select name="payment_method" required>
                <option value="PayPal">PayPal</option>
                <option value="GCash">GCash</option>
                <option value="Bank">Bank Transfer</option>
            </select>
        </label>

        <label>Bank Name (if applicable):
            <input type="text" name="bank_name">
        </label>

        <h3>Subtotal: <span id="subtotal">₱<?= number_format($subtotal, 2) ?></span></h3>
        <h3>Shipping Fee: <span id="shipping_fee">₱0.00</span></p>
        <h3>Total: <span id="total">₱<?= number_format($subtotal, 2) ?></span></h3>



        <button type="submitbutton">Place Order</button>
    </form>
</main>

<?php include 'includes/footer.php'; ?>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll('.fade-slide, form label, h2, h3, p, button[type="submit"]').forEach((el) => {
            el.style.animationPlayState = 'running';
        });
    });

    document.addEventListener("DOMContentLoaded", function () {
        const shippingSelect = document.getElementById("shipping_region");
        const subtotalElem = document.getElementById("subtotal");
        const shippingFeeElem = document.getElementById("shipping_fee");
        const totalElem = document.getElementById("total");

        const shippingFees = {
            "Luzon": 99,
            "Visayas": 150,
            "Mindanao": 150,
            "International": 3000
        };

        const rawSubtotal = parseFloat(<?= $subtotal ?>);

        function formatCurrency(amount) {
            return amount.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
        }

        function updateTotal() {
            const region = shippingSelect.value;
            const shippingFee = shippingFees[region] || 0;
            const total = rawSubtotal + shippingFee;

            shippingFeeElem.textContent = formatCurrency(shippingFee);
            totalElem.textContent = formatCurrency(total);
        }

        updateTotal();
        shippingSelect.addEventListener("change", updateTotal);
    });
</script>

</body>
</html>
