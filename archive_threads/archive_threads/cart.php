<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['user_id'];

$query = "SELECT cart.cart_id, cart.quantity, cart.selected_size, products.name, products.price, products.discount_percentage, products.image, products.stock
          FROM cart 
          JOIN products ON cart.product_id = products.product_id
          WHERE cart.user_id = $user_id";

$result = mysqli_query($conn, $query);
$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Cart | Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="cart-container">
    <h1 class="cart-title">Your Shopping Cart</h1>

    <?php if (mysqli_num_rows($result) == 0): ?>
        <p class="empty-cart-msg">Your cart is empty.</p>
        <div class="cart-actions-full">
            <!-- <a href="index.php" class="btn btn-continue">Continue Shopping</a> -->
        </div>
    <?php else: ?>
        <form action="update_cart.php" method="POST" class="cart-form">
            <div class="cart-items">
                <?php while ($row = mysqli_fetch_assoc($result)):
                    $price = $row['price'];
                    if ($row['discount_percentage'] > 0) {
                        $price = $price * (1 - $row['discount_percentage'] / 100);
                    }
                    $subtotal = $price * $row['quantity'];
                    $total += $subtotal;
                ?>
                <div class="cart-item">
                    <div class="cart-product-info">
                        <img src="uploads/<?php echo $row['image']; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="cart-img">
                        <div class="cart-details">
                            <h3 class="product-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                            <p class="product-size">Size: <?php echo htmlspecialchars($row['selected_size']); ?></p>
                        </div>
                    </div>

                    <div class="cart-controls">
                        <p class="price">₱<?php echo number_format($price, 2); ?></p>
                        <input type="number" name="quantities[<?php echo $row['cart_id']; ?>]" value="<?php echo $row['quantity']; ?>" min="1" max="<?php echo $row['stock']; ?>" class="quantity-input">
                        <p class="subtotal">₱<?php echo number_format($subtotal, 2); ?></p>
                        <label class="remove-checkbox">
                            <input type="checkbox" name="remove[]" value="<?php echo $row['cart_id']; ?>"> Remove
                        </label>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="cart-summary">
                <p class="total-amount"><strong>Total: ₱<?php echo number_format($total, 2); ?></strong></p>
                <div class="cart-actions-full">
                    <a href="index.php" class="btn btn-continue">Continue Shopping</a>
                    <button type="submit" class="btn btn-update">Update Cart</button>
                    <a href="checkout.php" class="btn btn-checkout">Proceed to Checkout</a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>


</body>
</html>
