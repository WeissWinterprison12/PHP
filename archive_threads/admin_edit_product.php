<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'];
$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $new_stock = (int)$_POST['stock'];
    $current_stock = (int)$product['stock'];
    $stock = $current_stock + $new_stock;
    $category = $_POST['category'];
    $target = $_POST['target'];
    $discount = $_POST['discount'];
    $sizes = $_POST['sizes'];
    $condition = $_POST['condition'];

    $image_fields = ['image', 'image2', 'image3', 'image4', 'image5'];
    $image_names = [];

    foreach ($image_fields as $field) {
        if (isset($_FILES[$field]['name']) && $_FILES[$field]['name']) {
            $img_name = basename($_FILES[$field]['name']);
            $img_tmp = $_FILES[$field]['tmp_name'];
            move_uploaded_file($img_tmp, 'uploads/' . $img_name);
            $image_names[$field] = $img_name;
        } else {
            $image_names[$field] = $product[$field];
        }
    }

    $stmt = $conn->prepare("UPDATE products SET name=?, description=?, `condition`=?, price=?, stock=?, category=?, target=?, discount_percentage=?, sizes=?, image=?, image2=?, image3=?, image4=?, image5=? WHERE product_id=?");
    $stmt->bind_param(
        "sssdissssssssdi", 
        $name, $desc, $condition, $price, $stock, $category, $target, $discount, $sizes,
        $image_names['image'], $image_names['image2'], $image_names['image3'], $image_names['image4'], $image_names['image5'],
        $id
    );

    $stmt->execute();

    header("Location: admin_products.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product - Admin</title>
    <link rel="icon" type="image/x-icon" href="/archive_threads_backbone/images/favicon.ico">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
        font-family: Arial, sans-serif;
        background: #f4f4f4;
        margin: 0;
        padding: 40px;
        }

        h1 {
        text-align: center;
        font-size: 32px;
        margin-bottom: 10px;
        }

        nav {
        text-align: center;
        margin-bottom: 30px;
        }

        nav a {
        color: #007bff;
        text-decoration: none;
        font-size: 16px;
        }

        form {
        max-width: 900px;
        margin: auto;
        background: #fff;
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        }

        form label {
        display: flex;
        flex-direction: column;
        font-weight: bold;
        font-size: 15px;
        }

        form input,
        form select,
        form textarea {
        margin-top: 6px;
        padding: 10px;
        font-size: 15px;
        border-radius: 6px;
        border: 1px solid #ccc;
        width: 100%;
        }

        form textarea {
        resize: vertical;
        }

        .full-width {
        grid-column: 1 / -1;
        }

        button {
        grid-column: 1 / -1;
        padding: 14px;
        background-color: #dc3545;
        color: white;
        font-size: 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.3s ease;
        }

        button:hover {
        background-color: #c82333;
        }


        .image-preview {
            width: 150px;
            height: 150px;
            object-fit: contain;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-top: 8px;
            background: #f9f9f9;
        }

        .back-button {
            display: inline-block;
            background-color: #6c757d; /* grey button */
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 15px;
            transition: background-color 0.3s ease;
        }

        .back-button:hover {
            background-color: #5a6268; /* darker grey on hover */
        }
    </style>
    <script>
        function previewImage(input, imgId) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = e => {
                    document.getElementById(imgId).src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        }
    </script>
</head>
<body>
    <h1>Edit Product</h1>
    <nav><a href="admin_products.php" class="back-button">← Back to Products</a></nav>

    <div class="form-container">
    <form method="POST" enctype="multipart/form-data">
        <label class="full-width">Name:
            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
        </label>

        <label class="full-width">Description:
            <textarea name="description" rows="4" required><?= htmlspecialchars($product['description']) ?></textarea>
        </label>

        <label>Price:
            <input type="number" name="price" step="0.01" value="<?= $product['price'] ?>" required>
        </label>

        <!-- label>Stock:
            <input type="number" name="stock" value="<?= $product['stock'] ?>" required>
        </label> -->

        <label>Category:
            <select name="category" required>
                <?php foreach (['Clothing', 'Shoes', 'Accessories', 'Bags', 'Watches'] as $cat): ?>
                    <option value="<?= $cat ?>" <?= $product['category'] == $cat ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Target:
            <select name="target" required>
                <?php foreach (['Womenswear', 'Menswear', 'Kidswear', 'Unisex'] as $target): ?>
                    <option value="<?= $target ?>" <?= $product['target'] == $target ? 'selected' : '' ?>><?= $target ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Discount (%):
            <input type="number" name="discount" min="0" max="100" value="<?= $product['discount_percentage'] ?>">
        </label>

        <label>Condition:
            <select name="condition" required>
                <option value="brand_new" <?= $product['condition'] === 'brand_new' ? 'selected' : '' ?>>Brand New</option>
                <option value="preloved" <?= $product['condition'] === 'preloved' ? 'selected' : '' ?>>Pre-Loved</option>
            </select>
        </label>

        <label class="full-width">Available Sizes (comma-separated): 
            <input type="text" name="sizes" value="<?= htmlspecialchars($product['sizes']) ?>" required>
        </label>

        <!-- Image Inputs with Previews -->
        <?php foreach (['image', 'image2', 'image3', 'image4', 'image5'] as $i): ?>
            <label><?= ucfirst($i) ?>:
                <input type="file" name="<?= $i ?>" accept="image/*" onchange="previewImage(this, 'preview_<?= $i ?>')">
                <br>(Current: <?= htmlspecialchars($product[$i]) ?>)
                <br><img id="preview_<?= $i ?>" src="uploads/<?= htmlspecialchars($product[$i]) ?>" class="image-preview">
            </label>
        <?php endforeach; ?>

        <button type="submit">Update Product</button>
    </form>
    </div>
</body>
</html>
