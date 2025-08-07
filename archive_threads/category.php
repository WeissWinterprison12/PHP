<?php
include 'includes/db.php';

$category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($category); ?> - Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">

    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.5rem;
            padding: 1rem;
        }

        .product-card {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
            height: 100%;
            padding: 10px;
            box-sizing: border-box;
            min-height: 360px;
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .product-card h3 {
            font-size: 1rem;
            margin: 10px 0 5px;
            min-height: 40px;
        }

        .product-card h3 a {
            text-decoration: none;
            color: #111;
            transition: color 0.2s ease;
        }

        .product-card h3 a:hover {
            color: #555;
        }

        .product-card p {
            margin: 2px 0;
        }

        .discounted {
            color: red;
            font-weight: bold;
        }

        .discount {
            color: green;
            font-size: 0.85em;
        }

        @media (max-width: 1200px) {
            .product-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .product-grid {
                grid-template-columns: 1fr;
            }
        }
        .back-button {
                text-decoration: none;
                color: #fff;
                background-color: #6c757d;
                padding: 10px 18px;
                border-radius: 6px;
                margin: 10px 0;
                display: inline-block;
                transition: background-color 0.2s;
        }

        .back-button:hover {
                background-color: #5a6268;
        }

    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<main>
    <section>
        <h2><?php echo htmlspecialchars($category); ?></h2>
        <a href="index.php" class="back-button">← Back to Home</a>
        <?php
        if (!empty($category)) {
            $query = "SELECT * FROM products WHERE category = '$category' AND stock > 0 ORDER BY created_at DESC";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                echo '<div class="product-grid">';
                while ($row = mysqli_fetch_assoc($result)) {
                    $discounted_price = $row['price'] * (1 - $row['discount_percentage'] / 100);

                    echo '<div class="product-card">';
                    echo '<a href="product.php?id=' . $row['product_id'] . '">';
                    echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
                    echo '</a>';
                    echo '<h3><a href="product.php?id=' . $row['product_id'] . '">' . htmlspecialchars($row['name']) . '</a></h3>';

                    if ($row['discount_percentage'] > 0) {
                        echo '<p><s>₱' . number_format($row['price'], 2) . '</s></p>';
                        echo '<p class="discounted">₱' . number_format($discounted_price, 2) . '</p>';
                        echo '<p class="discount">-' . $row['discount_percentage'] . '% Off</p>';
                    } else {
                        echo '<p>₱' . number_format($row['price'], 2) . '</p>';
                    }

                    echo '</div>';
                }
                echo '</div>';
            } else {
                echo '<p>No products found in this category.</p>';
            }
        } else {
            echo '<p>Invalid category selected.</p>';
        }
        ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
