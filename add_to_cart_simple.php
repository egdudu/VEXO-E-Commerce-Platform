<?php
session_start();
require_once 'data.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;

if ($product_id <= 0) {
    $_SESSION['cart_error'] = "Invalid product";
    header("Location: index.php");
    exit();
}

if ($quantity < 1) $quantity = 1;

// Check if product exists in products table
$check_sql = "SELECT id, name, price FROM products WHERE id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "i", $product_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) === 0) {
    $_SESSION['cart_error'] = "Product not found";
    header("Location: index.php");
    exit();
}

$product = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check_stmt);

// Check if product already in cart
$check_cart_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
$check_cart_stmt = mysqli_prepare($conn, $check_cart_sql);
mysqli_stmt_bind_param($check_cart_stmt, "ii", $user_id, $product_id);
mysqli_stmt_execute($check_cart_stmt);
$check_cart_result = mysqli_stmt_get_result($check_cart_stmt);

if (mysqli_num_rows($check_cart_result) > 0) {
    // Update existing cart item quantity
    $cart_item = mysqli_fetch_assoc($check_cart_result);
    $new_quantity = $cart_item['quantity'] + $quantity;
    
    $update_sql = "UPDATE cart SET quantity = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "ii", $new_quantity, $cart_item['id']);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['cart_message'] = "Cart updated! Added " . $quantity . " more item(s).";
    } else {
        $_SESSION['cart_error'] = "Failed to update cart";
    }
    mysqli_stmt_close($update_stmt);
} else {
    // Insert new cart item with default empty values for other columns
    $insert_sql = "INSERT INTO cart (user_id, product_id, quantity, address, city, phone, payment_method, notes, payment_receipt) 
                   VALUES (?, ?, ?, '', '', '', '', '', '')";
    $insert_stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($insert_stmt, "iii", $user_id, $product_id, $quantity);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        $_SESSION['cart_message'] = "Product added to cart successfully!";
    } else {
        $_SESSION['cart_error'] = "Failed to add to cart: " . mysqli_error($conn);
        mysqli_stmt_close($insert_stmt);
        header("Location: index.php");
        exit();
    }
    mysqli_stmt_close($insert_stmt);
}

mysqli_stmt_close($check_cart_stmt);

// Redirect to cart page
header("Location: cart.php");
exit();
?>