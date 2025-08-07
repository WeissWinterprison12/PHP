<?php

session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];
    $target = $_POST['target'];
    $discount = $_POST['discount'];
    $sizes = $_POST['sizes'];
    $condition = $_POST['condition'];

    $upload_path = 'uploads/';
    $images = [];

    for ($i = 1; $i <= 5; $i++) {
        $field = $i == 1 ? 'image' : 'image' . $i;
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] == 0) {
            $img_name = time() . "_" . basename($_FILES[$field]['name']);
            $img_tmp = $_FILES[$field]['tmp_name'];
            move_uploaded_file($img_tmp, $upload_path . $img_name);
            $images[] = $img_name;
        } else {
            $images[] = null; 
        }
    }

    $stmt = $conn->prepare("INSERT INTO products (name, description, `condition`, price, stock, category, target, discount_percentage, sizes, image, image2, image3, image4, image5)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("sssdisdsssssss",
        $name,
        $desc,
        $condition,
        $price,
        $stock,
        $category,
        $target,
        $discount,
        $sizes,
        $images[0],
        $images[1],
        $images[2],
        $images[3],
        $images[4]
    );

    $stmt->execute();

    header("Location: admin_products.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Add Product - Admin</title>
  <link rel="stylesheet" href="css/style.css" />
  <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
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
      color: #dc3545;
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
      background-color:  #c82333;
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
        background-color: #6c757d; 
        color: white;
        padding: 10px 18px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 15px;
        transition: background-color 0.3s ease;
    }

    .back-button:hover {
        background-color: #5a6268; 
    }

  </style>
</head>

<body>

<h1>Add New Product</h1>
<nav><a href="admin_products.php" class="back-button">← Back to Products</a></nav>

<div class="form-container">
    <form method="POST" enctype="multipart/form-data">
    <label class="full-width">Name:
        <input type="text" name="name" required />
    </label>

    <label class="full-width">Description:
        <textarea name="description" rows="4" required></textarea>
    </label>

    <label>Price:
        <input type="number" name="price" step="0.01" required />
    </label>

    <label>Stock:
        <input type="number" name="stock" required />
    </label>

    <label>Category:
        <select name="category" required>
        <option value="Clothing">Clothing</option>
        <option value="Shoes">Shoes</option>
        <option value="Accessories">Accessories</option>
        <option value="Bags">Bags</option>
        <option value="Watches">Watches</option>
        </select>
    </label>

    <label>Target:
        <select name="target" required>
        <option value="Womenswear">Womenswear</option>
        <option value="Menswear">Menswear</option>
        <option value="Kidswear">Kidswear</option>
        <option value="Unisex">Unisex</option>
        </select>
    </label>

    <label>Discount (%):
        <input type="number" name="discount" min="0" max="100" value="0" />
    </label>

    <label>Condition:
        <select name="condition" required>
        <option value="brand_new">Brand New</option>
        <option value="preloved">Pre-Loved</option>
        </select>
    </label>

    <label class="full-width">Available Sizes (comma-separated):
        <input type="text" name="sizes" placeholder="e.g., S,M,L or 6,7,8,9" required />
    </label>

    <label>Image 1 (Main):
    <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'preview1')" required />
    <img id="preview1" class="image-preview" src="#" alt="Preview" style="display: none;" />
    </label>

    <label>Image 2:
    <input type="file" name="image2" accept="image/*" onchange="previewImage(this, 'preview2')" />
    <img id="preview2" class="image-preview" src="#" alt="Preview" style="display: none;" />
    </label>

    <label>Image 3:
    <input type="file" name="image3" accept="image/*" onchange="previewImage(this, 'preview3')" />
    <img id="preview3" class="image-preview" src="#" alt="Preview" style="display: none;" />
    </label>

    <label>Image 4:
    <input type="file" name="image4" accept="image/*" onchange="previewImage(this, 'preview4')" />
    <img id="preview4" class="image-preview" src="#" alt="Preview" style="display: none;" />
    </label>

    <label>Image 5:
    <input type="file" name="image5" accept="image/*" onchange="previewImage(this, 'preview5')" />
    <img id="preview5" class="image-preview" src="#" alt="Preview" style="display: none;" />
    </label>


    <button type="submit">Add Product</button>
    </form>

</div>

<script>
  function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
      const reader = new FileReader();
      reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = 'block';
      }
      reader.readAsDataURL(input.files[0]);
    } else {
      preview.src = '#';
      preview.style.display = 'none';
    }
  }
</script>

</body>
</html>
