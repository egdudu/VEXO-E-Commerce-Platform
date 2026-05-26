<?php
session_start();
require_once 'data.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get product ID
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header("Location: add_product.php");
    exit();
}

// Verify product belongs to this seller
$check_sql = "SELECT * FROM products WHERE id = $product_id AND seller_id = $user_id";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) == 0) {
    $error = "You can only edit your own products!";
}

$product = mysqli_fetch_assoc($check_result);

// Handle form submission for editing product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $name = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Handle image upload
    $image_path = $product['image']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $image_path = $image_name;
        move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
    }
    
    // Validation
    if (empty($name)) {
        $error = "Product name is required";
    } elseif (empty($price) || !is_numeric($price)) {
        $error = "Valid price is required";
    } else {
        // Update product
        $update_sql = "UPDATE products 
                       SET name = '$name', price = '$price', description = '$description', image = '$image_path' 
                       WHERE id = $product_id AND seller_id = $user_id";
        
        if (mysqli_query($conn, $update_sql)) {
            $success = "Product updated successfully!";
            // Refresh product data
            $check_result = mysqli_query($conn, $check_sql);
            $product = mysqli_fetch_assoc($check_result);
        } else {
            $error = "Failed to update product: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - VEXO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.2);
        }
        .card h2 {
            font-size: 28px;
            margin-bottom: 25px;
            color: #1e2a3e;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #2c3e66;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #6c5ce7;
        }
        .btn-submit {
            background: linear-gradient(95deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
        }
        .btn-cancel {
            background: #6c757d;
            margin-top: 10px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .current-image {
            margin: 10px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            padding: 10px 25px;
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
            display: inline-block;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2><i class="fas fa-edit"></i> Edit Product</h2>
        
        <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        
        <?php if ($product && !$error): ?>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="edit_product" value="1">
                
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($product['name']) ?>">
                </div>
                
                <div class="form-group">
                    <label>Price *</label>
                    <input type="number" step="0.01" name="price" required value="<?= $product['price'] ?>">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="5"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
                
                <?php if (!empty($product['image'])): ?>
                    <div class="current-image">
                        <label>Current Image:</label><br>
                        <img src="uploads/<?= htmlspecialchars($product['image']) ?>" style="max-width: 150px; margin-top: 10px;">
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Change Image (Optional)</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Update Product
                </button>
                <a href="add_product.php" class="btn-submit btn-cancel" style="text-align: center; text-decoration: none; display: block;">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </form>
        <?php endif; ?>
    </div>
    
    <div class="back-link">
        <a href="add_product.php"><i class="fas fa-arrow-left"></i> Back to My Products</a>
    </div>
</div>
</body>
</html>