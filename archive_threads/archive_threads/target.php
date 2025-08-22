<?php
include 'includes/db.php';

$allowed_targets = ['Womenswear', 'Menswear', 'Kidswear', 'Unisex'];

$target = isset($_GET['wear']) ? ucfirst(strtolower($_GET['wear'])) : '';
if (!in_array($target, $allowed_targets)) {
    echo "Invalid target selection.";
    exit;
}

$query = "SELECT * FROM products WHERE target = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 's', $target);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($target); ?> | Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main>
    <section    >
        <h2><?php echo htmlspecialchars($target); ?></h2>

        <div class="product-grid">
            <?php
            if (mysqli_num_rows($result) === 0) {
                echo "<p>No products available for this target group.</p>";
            } else {
                while ($row = mysqli_fetch_assoc($result)) {
                    $has_discount = $row['discount_percentage'] > 0;
                    $discounted_price = $row['price'] * (1 - $row['discount_percentage'] / 100);

                    echo '<div class="product-card">';
                    echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
                    echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';

                    if ($has_discount) {
                        echo '<p><s>₱' . number_format($row['price'], 2) . '</s></p>';
                        echo '<p class="discounted">Now ₱' . number_format($discounted_price, 2) . '</p>';
                        echo '<p class="discount">-' . $row['discount_percentage'] . '% Off</p>';
                    } else {
                        echo '<p>₱' . number_format($row['price'], 2) . '</p>';
                    }

                    echo '<a href="product.php?id=' . $row['product_id'] . '" class="view-btn">View</a>';
                    echo '</div>';
                }
            }
            ?>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
