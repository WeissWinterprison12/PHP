<?php
include 'includes/db.php';
session_start();

/* if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
} */

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$email = $_POST['email'];
$phone = $_POST['phone_number'];
$address = $_POST['shipping_address'];
$region = $_POST['shipping_region'];
$payment_method = $_POST['payment_method'];
$bank_name = $_POST['bank_name'] ?? '';

$shipping_fees = [
    'Luzon' => 99,
    'Visayas' => 150,
    'Mindanao' => 150,
    'International' => 3000
];

$shipping_fee = $shipping_fees[$region] ?? 0;

$stmt = $conn->prepare("SELECT c.*, p.price, p.discount_percentage FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;

while ($item = $result->fetch_assoc()) {
    $discounted_price = $item['price'] * (1 - $item['discount_percentage'] / 100);
    $subtotal = $discounted_price * $item['quantity'];
    $total += $subtotal;

    $cart_items[] = [
        'product_id' => $item['product_id'],
        'quantity' => $item['quantity'],
        'selected_size' => $item['selected_size'],
        'price' => $discounted_price
    ];
}

$total_amount = $total + $shipping_fee;

$stmt = $conn->prepare("INSERT INTO payments (user_id, method, bank_name, amount, status) VALUES (?, ?, ?, ?, 'pending')");
$stmt->bind_param("issd", $user_id, $payment_method, $bank_name, $total_amount);
$stmt->execute();
$payment_id = $stmt->insert_id;

$reference_code = strtoupper(uniqid('AT'));

$stmt = $conn->prepare("INSERT INTO orders (user_id, payment_id, shipping_region, shipping_fee, total_amount, reference_code) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iisdss", $user_id, $payment_id, $region, $shipping_fee, $total_amount, $reference_code);
$stmt->execute();
$order_id = $stmt->insert_id;

$stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, selected_size, price_at_purchase) VALUES (?, ?, ?, ?, ?)");
foreach ($cart_items as $item) {
    $stmt->bind_param("iiisd", $order_id, $item['product_id'], $item['quantity'], $item['selected_size'], $item['price']);
    $stmt->execute();
}

$stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$stmt = $conn->prepare("UPDATE users SET email = ?, phone_number = ?, shipping_address = ? WHERE user_id = ?");
$stmt->bind_param("sssi", $email, $phone, $address, $user_id);
$stmt->execute();

echo "<script>alert('Order placed successfully! Reference Code: $reference_code'); window.location.href='orders.php';</script>";
exit;
?>
