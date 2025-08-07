<?php
include 'includes/db.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$query = "SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

while ($row = mysqli_fetch_assoc($result)) {
    echo '<div class="product-card">';
    echo '<a href="product.php?id=' . $row['product_id'] . '">';
    echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
    echo '</a>';
    echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
    echo '<p>₱' . number_format($row['price'], 2) . '</p>';
    if ($row['discount_percentage'] > 0) {
        echo '<p class="discount">-' . $row['discount_percentage'] . '% Off</p>';
    }
    echo '<a href="product.php?id=' . $row['product_id'] . '" class="view-btn">View</a>';
    echo '</div>';
}
?>
