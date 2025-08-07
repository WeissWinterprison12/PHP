<?php
include 'includes/db.php';

if (!isset($_GET['id'])) {
    echo "Product not found.";
    exit;
}

$product_id = intval($_GET['id']);
$query = "SELECT * FROM products WHERE product_id = $product_id";

$result = mysqli_query($conn, $query);

if (!$result) {
    echo "Error fetching product: " . mysqli_error($conn);
    exit;
}

if (mysqli_num_rows($result) == 0) {
    echo "Product not found.";
    exit;
}

$product = mysqli_fetch_assoc($result);

$has_discount = $product['discount_percentage'] > 0;
$discounted_price = $product['price'] * (1 - $product['discount_percentage'] / 100);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['name']); ?> | Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">

    <style>
        main {
            display: flex;
            gap: 40px;
            padding: 40px;
            flex-wrap: wrap;
        }

        .masonry-container {
            flex: 1;
            column-count: 2;
            column-gap: 1em;
            max-width: 50%;
        }

        .masonry-item {
            break-inside: avoid;
            margin-bottom: 1em;
            overflow: hidden;
            border-radius: 10px;
        }

        .masonry-item img {
            width: 100%;
            height: auto;
            transition: transform 0.3s ease;
            cursor: zoom-in;
            border-radius: 8px;
        }

        .masonry-item img:hover {
            transform: scale(1.05);
        }

        .product-info {
            flex: 1;
            max-width: 40%;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .lightbox {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 15, 15, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            overflow: hidden;
            cursor: grab;
        }

        .lightbox img {
            max-width: 90%;
            max-height: 90%;
            transition: transform 0.3s ease;
        }

        .nav-buttons {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 40px;
            transform: translateY(-50%);
        }

        .nav-buttons button {
            background: none;
            border: none;
            color: white;
            font-size: 2em;
            cursor: pointer;
        }

        .close-lightbox {
            position: absolute;
            top: 30px;
            right: 40px;
            font-size: 2em;
            color: white;
            cursor: pointer;
        }

        .add-cart-btn {
            background-color: #6c757d;
            color: #fff;
            padding: 10px 22px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .add-cart-btn:hover {
            background-color: #5a6268;
        }

    </style>

</head>
<body>

<?php include 'includes/header.php'; ?>

<main>
    <div class="masonry-container">
        <?php
        $images = [
            $product['image'],
            $product['image2'],
            $product['image3'],
            $product['image4'],
            $product['image5']
        ];

        foreach ($images as $img) {
            if (!empty($img)) {
                echo '<div class="masonry-item"><img src="uploads/' . htmlspecialchars($img) . '" alt="Product Image"></div>';
            }
        }
        ?>
    </div>

    <div class="product-info">
        <h1><?php echo htmlspecialchars($product['name']); ?></h1>

        <?php if ($has_discount): ?>
            <p><s>₱<?php echo number_format($product['price'], 2); ?></s></p>
            <p class="discounted">Now ₱<?php echo number_format($discounted_price, 2); ?></p>
            <p class="discount-tag">-<?php echo $product['discount_percentage']; ?>% Off</p>
        <?php else: ?>
            <p>₱<?php echo number_format($product['price'], 2); ?></p>
        <?php endif; ?>

        <p><strong>Condition:</strong> <?php echo ucfirst(str_replace('_', ' ', $product['condition'])); ?></p>
        <p><strong>Category:</strong> <?php echo $product['category']; ?></p>
        <p><strong>Stock:</strong> <?php echo $product['stock']; ?></p>
        <p><strong>Sizes Available:</strong> <?php echo $product['sizes']; ?></p>
        <p><strong>Description:</strong></p>
        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

        <form action="add_to_cart.php" method="POST">
            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
            <label for="size">Select Size:</label>
            <select name="selected_size" id="size" required>
                <?php 
                $sizes = explode(',', $product['sizes']);
                foreach ($sizes as $size) {
                    echo '<option value="' . trim($size) . '">' . trim($size) . '</option>';
                }
                ?>
            </select>
            <label for="quantity">Quantity:</label>
            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" required>
            <br>
            <br>
            <button type="submit" name="add_to_cart" class="btn add-cart-btn">Add to Cart</button>
        </form>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

    <div id="lightbox" class="lightbox" style="display: none;">
        <span class="close-lightbox">&times;</span>
        <img id="lightbox-img" src="" alt="Preview">
        <div class="nav-buttons">
            <button id="prev-btn">&#10094;</button>
            <button id="next-btn">&#10095;</button>
        </div>
    </div>

    <script>
        const lightbox = document.getElementById('lightbox');
        const lightboxImg = document.getElementById('lightbox-img');
        const closeBtn = document.querySelector('.close-lightbox');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        let currentImageIndex = 0;
        let isDragging = false;
        let startX, startY, scrollLeft, scrollTop;

        const imageElements = Array.from(document.querySelectorAll('.masonry-item img'));
        const imageSources = imageElements.map(img => img.src);

        imageElements.forEach((img, index) => {
            img.addEventListener('click', () => {
                currentImageIndex = index;
                openLightbox(imageSources[currentImageIndex]);
            });
        });

        function openLightbox(src) {
            lightbox.style.display = 'flex';
            lightboxImg.src = src;
            lightboxImg.style.transform = 'scale(1)';
            lightboxImg.style.cursor = 'zoom-in';
        }

        function closeLightbox() {
            lightbox.style.display = 'none';
        }

        function showNextImage() {
            currentImageIndex = (currentImageIndex + 1) % imageSources.length;
            openLightbox(imageSources[currentImageIndex]);
        }

        function showPrevImage() {
            currentImageIndex = (currentImageIndex - 1 + imageSources.length) % imageSources.length;
            openLightbox(imageSources[currentImageIndex]);
        }

        lightboxImg.addEventListener('click', () => {
            const isZoomed = lightboxImg.style.transform === 'scale(2)';
            lightboxImg.style.transform = isZoomed ? 'scale(1)' : 'scale(2)';
            lightboxImg.style.cursor = isZoomed ? 'zoom-in' : 'zoom-out';
        });

        lightboxImg.addEventListener('mousedown', (e) => {
            if (lightboxImg.style.transform === 'scale(2)') {
                isDragging = true;
                startX = e.pageX - lightboxImg.offsetLeft;
                startY = e.pageY - lightboxImg.offsetTop;
                lightboxImg.style.cursor = 'grabbing';
            }
        });

        window.addEventListener('mouseup', () => {
            isDragging = false;
            lightboxImg.style.cursor = 'zoom-out';
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            e.preventDefault();
            const x = e.pageX - startX;
            const y = e.pageY - startY;
            lightboxImg.style.transform = `scale(2) translate(${x}px, ${y}px)`;
        });

        closeBtn.addEventListener('click', closeLightbox);
        nextBtn.addEventListener('click', showNextImage);
        prevBtn.addEventListener('click', showPrevImage);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowRight') showNextImage();
            if (e.key === 'ArrowLeft') showPrevImage();
        });

        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) closeLightbox();
        });
    </script>

</body>
</html>
