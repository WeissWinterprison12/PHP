<?php
include 'includes/db.php';
include 'includes/header.php';

$count_query = "SELECT COUNT(*) AS total FROM products WHERE stock > 0";
$count_result = mysqli_query($conn, $count_query);
$count_row = mysqli_fetch_assoc($count_result);
$total_products = $count_row['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads_backbone/images/favicon.ico">
    <script src="js/script.js" defer></script>
    <style>
        .hero {
            position: relative;
            height: 500px;
            width: 100%;
            overflow: hidden;
        }
        .hero-carousel img {
            width: 100%;
            height: 500px;
            object-fit: cover;
        }
        .hero-text {
            position: absolute;
            top: 20%;
            left: 5%;
            color: white;
            max-width: 40%;
        }
        .category-links, .product-list {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            padding: 20px;
        }
        .category-links a {
            text-decoration: none;
            font-weight: bold;
            color: black;
            padding: 10px 15px;
            border: 1px solid black;
        }
        .product-card {
            width: 18%;
            min-width: 200px;
            text-align: center;
        }
        .product-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        #showMoreBtn {
            display: none;
            margin: 20px auto;
            text-align: center;
            cursor: pointer;
            padding: 10px 20px;
            background-color: black;
            color: white;
            border: none;
        }

        .product-card h3 a {
            text-decoration: none;
            color: #111;
            transition: color 0.2s ease;
        }
        .product-card h3 a:hover {
            color: #555;
        }

        .discounted {
            color: red;
            font-weight: bold;
        }

        .discount {
            color: green;
            font-size: 0.9em;
        }

                    .hero-carousel {
            position: relative;
            width: 100%;
            height: 500px;
            overflow: hidden;
            }

            .carousel-slide {
            position: absolute; 
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            z-index: 0;
            }

            .carousel-slide.active {
            opacity: 1;
            z-index: 1;
            }


            .carousel-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            }

            .hero-carousel {
            position: relative;
            }

            .hero-text {
                position: absolute;
                top: 50%;
                left: 5%;
                transform: translateY(-50%);
                color: white;
                text-align: left;
                z-index: 2;
                padding: 1rem 2rem;
                background: rgba(0, 0, 0, 0.4); 
                border-radius: 8px;
                max-width: 40%;
                opacity: 0;
                animation: fadeInLeft 1.5s ease forwards;
            }

            @keyframes fadeInLeft {
                from {
                    transform: translate(-20%, -50%);
                    opacity: 0;
                }
                to {
                    transform: translateY(-50%);
                    opacity: 1;
                }
            }

            .search-suggestions {
            position: absolute;
            z-index: 1055; 
            background: white;
            width: 100%;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            }


    </style>
</head>
<body>


<main>
<section class="hero">

            <div class="hero-text">
                <h1>A world beyond trends. A name beyond seasons. Archive Threads.</h1>
                <p>Discover timeless pieces, handpicked for quality. Shop smarter, dress better — only here on this shop.</p>
            </div>    

            <div class="hero-carousel"> 
                <div class="carousel-slide active">
                    <img src="images/hero/hero1.jpg" alt="Image 1" />
                </div>
                <div class="carousel-slide">
                    <img src="images/hero/hero2.jpg" alt="Image 2" />
                </div>
                <div class="carousel-slide">
                    <img src="images/hero/hero4.jpg" alt="Image 3" />
                </div>
            </div>
        </section>

    <section>
        <h2 style="text-align: center;">Shop by Category</h2>
        <div class="category-links">
            <a href="category.php?category=Clothing">Clothing</a>
            <a href="category.php?category=Shoes">Shoes</a>
            <a href="category.php?category=Accessories">Accessories</a>
            <a href="category.php?category=Bags">Bags</a>
            <a href="category.php?category=Watches">Watches</a>
        </div>
    </section>

    <section>
        <h2 style="text-align:center">New Arrivals</h2>
        <div class="product-list">
            <?php
            $query = "SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC LIMIT 5";
            $result = mysqli_query($conn, $query);
            while ($row = mysqli_fetch_assoc($result)) {
                $discounted_price = $row['price'] * (1 - $row['discount_percentage'] / 100);
                echo '<div class="product-card">';
                echo '<a href="product.php?id=' . $row['product_id'] . '">';
                echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
                echo '</a>';
                echo '<h3><a href="product.php?id=' . $row['product_id'] . '">' . htmlspecialchars($row['name']) . '</a></h3>';
            if ($row['discount_percentage'] > 0) {
                echo '<p><s>₱' . number_format($row['price'], 2) . '</s></p>';
                echo '<p class="discounted">Now ₱' . number_format($discounted_price, 2) . '</p>';
                echo '<p class="discount">-' . $row['discount_percentage'] . '% Off</p>';
            } else {
                echo '<p>₱' . number_format($row['price'], 2) . '</p>';
            }
                //echo '<a href="product.php?id=' . $row['product_id'] . '" class="view-btn">View</a>';
                echo '</div>';
            }
            ?>
        </div>
    </section>

    <section>
        <h2 style="text-align:center">On Sale</h2>
        <div class="product-list">
            <?php
            $query = "SELECT * FROM products WHERE discount_percentage > 0 AND stock > 0 ORDER BY created_at DESC LIMIT 5";
            $result = mysqli_query($conn, $query);
            while ($row = mysqli_fetch_assoc($result)) {
                $discounted_price = $row['price'] * (1 - $row['discount_percentage'] / 100);
                echo '<div class="product-card">';
                echo '<a href="product.php?id=' . $row['product_id'] . '">';
                echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
                echo '</a>';
                echo '<h3><a href="product.php?id=' . $row['product_id'] . '">' . htmlspecialchars($row['name']) . '</a></h3>';
                echo '<p><s>₱' . number_format($row['price'], 2) . '</s></p>';
                echo '<p class="discounted">Now ₱' . number_format($discounted_price, 2) . '</p>';
                //echo '<a href="product.php?id=' . $row['product_id'] . '" class="view-btn">View</a>';
                echo '</div>';
            }
            ?>
        </div>
    </section>

    <section>
        <h2 style="text-align:center">Listed Products</h2>
        <div class="product-list" id="listedProducts">
            <?php
            $query = "SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC LIMIT 20";
            $result = mysqli_query($conn, $query);
            while ($row = mysqli_fetch_assoc($result)) {
                $discounted_price = $row['price'] * (1 - $row['discount_percentage'] / 100);
                echo '<div class="product-card">';
                echo '<a href="product.php?id=' . $row['product_id'] . '">';
                echo '<img src="uploads/' . $row['image'] . '" alt="' . htmlspecialchars($row['name']) . '">';
                echo '</a>';
                echo '<h3><a href="product.php?id=' . $row['product_id'] . '">' . htmlspecialchars($row['name']) . '</a></h3>';
            if ($row['discount_percentage'] > 0) {
                echo '<p><s>₱' . number_format($row['price'], 2) . '</s></p>';
                echo '<p class="discounted">Now ₱' . number_format($discounted_price, 2) . '</p>';
                echo '<p class="discount">-' . $row['discount_percentage'] . '% Off</p>';
            } else {
                echo '<p>₱' . number_format($row['price'], 2) . '</p>';
            }
                //echo '<a href="product.php?id=' . $row['product_id'] . '" class="view-btn">View</a>';
                echo '</div>';
            }
            ?>
        </div>
        <?php if ($total_products > 20): ?>
            <button id="showMoreBtn">Show More</button>
        <?php endif; ?>
    </section>

</main>

<script>
let showMoreBtn = document.getElementById("showMoreBtn");
let listedSection = document.getElementById("listedProducts");
let page = 1;

showMoreBtn?.addEventListener("click", () => {
    page++;
    fetch(`load_more_products.php?page=${page}`)
        .then(res => res.text())
        .then(data => {
            if (data.trim() === "") {
                showMoreBtn.style.display = "none";
            } else {
                listedSection.insertAdjacentHTML('beforeend', data);
            }
        });
});
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
    const slides = document.querySelectorAll('.carousel-slide');
    let currentIndex = 0;

    function showSlide(index) {
        slides.forEach((slide, i) => {
        slide.classList.toggle('active', i === index);
        });
    }

    function nextSlide() {
        currentIndex = (currentIndex + 1) % slides.length;
        showSlide(currentIndex);
    }

    setInterval(nextSlide, 4000);
    showSlide(currentIndex); 
    });

    </script>


<?php include 'includes/footer.php'; ?>

</body>
</html>
