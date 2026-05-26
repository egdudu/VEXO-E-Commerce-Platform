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

// Handle Delete Product - DIRECT DATABASE DELETION
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // First verify the product belongs to this seller
    $check_sql = "SELECT id, name FROM products WHERE id = $delete_id AND seller_id = $user_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $product = mysqli_fetch_assoc($check_result);
        
        // DIRECT DELETE FROM DATABASE - This will remove from products table
        $delete_sql = "DELETE FROM products WHERE id = $delete_id AND seller_id = $user_id";
        
        if (mysqli_query($conn, $delete_sql)) {
            // Check if deletion was successful
            if (mysqli_affected_rows($conn) > 0) {
                $success = "Product '{$product['name']}' has been permanently deleted from the database!";
            } else {
                $error = "Product could not be deleted. Please try again.";
            }
        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    } else {
        $error = "You can only delete your own products!";
    }
}

// Handle form submission for adding product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Handle image upload
    $image_path = '';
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
        // Insert product with seller_id = logged in user
        $insert_sql = "INSERT INTO products (seller_id, name, price, description, image, created_at) 
                       VALUES ($user_id, '$name', '$price', '$description', '$image_path', NOW())";
        
        if (mysqli_query($conn, $insert_sql)) {
            $success = "Product added successfully!";
            // Clear form
            $_POST = [];
        } else {
            $error = "Failed to add product: " . mysqli_error($conn);
        }
    }
}

// Get user's products to display (only their own products)
$products_sql = "SELECT * FROM products WHERE seller_id = $user_id ORDER BY created_at DESC";
$products_result = mysqli_query($conn, $products_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - VEXO</title>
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
        .container { max-width: 1200px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.2);
            margin-bottom: 30px;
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
        .products-list {
            background: white;
            border-radius: 24px;
            padding: 35px;
        }
        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }
        .product-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        .product-info {
            flex: 1;
        }
        .product-name {
            font-size: 18px;
            font-weight: 600;
            color: #1e2a3e;
        }
        .product-price {
            color: #28a745;
            font-weight: 700;
            font-size: 16px;
        }
        .product-actions {
            display: flex;
            gap: 10px;
        }
        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit {
            background: #ffc107;
            color: #856404;
        }
        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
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
            margin: 0 5px;
            display: inline-block;
            transition: all 0.3s;
        }
        .back-link a:hover {
            background: #ff9900;
            color: black;
        }
        .empty-products {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .debug-info {
            font-size: 12px;
            color: #666;
            margin-top: 20px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2><i class="fas fa-plus-circle"></i> Add New Product</h2>
        
        <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="add_product" value="1">
            
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Price *</label>
                <input type="number" step="0.01" name="price" required value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="5"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Product Image</label>
                <input type="file" name="image" accept="image/*">
            </div>
            
            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i> Add Product
            </button>
        </form>
    </div>
    
    <div class="products-list">
        <h2><i class="fas fa-box"></i> Your Products</h2>
        <?php if ($products_result && mysqli_num_rows($products_result) > 0): ?>
            <?php while($product = mysqli_fetch_assoc($products_result)): ?>
                <div class="product-item">
                    <div class="product-info">
                        <div class="product-name">
                            <?= htmlspecialchars($product['name']) ?>
                            <?php if (!empty($product['image'])): ?>
                                <i class="fas fa-image" style="color: #6c5ce7; font-size: 12px;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="product-price">$<?= number_format($product['price'], 2) ?></div>
                        <small style="color: #666;">Added: <?= date('M d, Y', strtotime($product['created_at'])) ?></small>
                    </div>
                    <div class="product-actions">
                        <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="add_product.php?delete=<?= $product['id'] ?>" class="btn-delete" 
                           onclick="return confirm('Are you sure you want to permanently delete this product from the database?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-products">
                <i class="fas fa-box-open" style="font-size: 48px; color: #999; margin-bottom: 15px;"></i>
                <p>You haven't added any products yet.</p>
                <p style="margin-top: 10px;">Add your first product to start selling!</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="back-link">
        <a href="index.php"><i class="fas fa-home"></i> Back to Home</a>
        <a href="admin_orders.php"><i class="fas fa-chart-line"></i> My Seller Dashboard</a>
    </div>
</div>
</body>
</html>