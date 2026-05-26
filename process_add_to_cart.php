<?php
session_start();
require_once 'data.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || !isset($_POST['product_id'])) {
    header("Location: login.php");
    exit();
}

$user_id        = $_SESSION['user_id'];
$product_id     = intval($_POST['product_id']);
$address        = trim($_POST['address']);
$city           = trim($_POST['city']);
$phone          = trim($_POST['phone']);
$payment_method = trim($_POST['payment_method']);
$notes          = trim($_POST['notes'] ?? '');

// Handle Payment Receipt Upload
$payment_receipt = NULL;

if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] == 0) {
    
    $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (in_array($_FILES['payment_receipt']['type'], $allowed) && $_FILES['payment_receipt']['size'] <= $max_size) {
        
        $upload_dir = 'uploads/receipts/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_ext = pathinfo($_FILES['payment_receipt']['name'], PATHINFO_EXTENSION);
        $new_filename = 'receipt_' . $user_id . '_' . time() . '.' . $file_ext;
        $target_file = $upload_dir . $new_filename;

        if (move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $target_file)) {
            $payment_receipt = $new_filename;
        }
    } else {
        die("<h3 style='color:red'>❌ Invalid receipt file! Only JPG/PNG under 5MB allowed.</h3>");
    }
}

// Validation
if (empty($address) || empty($city) || empty($phone)) {
    die("<h3 style='color:red'>❌ Please fill all required fields!</h3>");
}

// ✅ FIXED: Correct number of types (8)
$stmt = $conn->prepare("INSERT INTO cart 
    (user_id, product_id, quantity, address, city, phone, payment_method, notes, payment_receipt) 
    VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

// Corrected bind_param - 8 types for 8 parameters
$stmt->bind_param("iissssss", 
    $user_id, 
    $product_id, 
    $address, 
    $city, 
    $phone, 
    $payment_method, 
    $notes, 
    $payment_receipt
);

if ($stmt->execute()) {
    echo "
    <div style='text-align:center; margin-top:80px; font-family:Poppins, sans-serif;'>
        <h2 style='color:#28a745;'>✅ Product Added to Cart Successfully!</h2>
        <p style='font-size:18px; margin:20px 0;'>Thank you for shopping with VEXO.</p>
        
        <a href='cart.php' style='background:#ff9900; color:black; padding:15px 35px; text-decoration:none; border-radius:50px; font-size:18px; margin:10px; display:inline-block;'>
            🛒 Go to Cart
        </a>
        
        <a href='index.php' style='background:#333; color:white; padding:15px 35px; text-decoration:none; border-radius:50px; font-size:18px; margin:10px; display:inline-block;'>
            Continue Shopping
        </a>
    </div>";
} else {
    echo "<h3 style='color:red'>❌ Insert Failed: " . $conn->error . "</h3>";
}
?>