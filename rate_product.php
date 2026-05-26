<?php
session_start();
require_once 'data.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : '';

if (empty($order_id)) {
    header("Location: orders.php");
    exit();
}

// Verify order belongs to user and is delivered
$verify_sql = "SELECT status FROM orders WHERE order_id = '$order_id' AND user_id = $user_id";
$verify_result = mysqli_query($conn, $verify_sql);
$order_data = mysqli_fetch_assoc($verify_result);

if (!$order_data || $order_data['status'] != 'delivered') {
    $_SESSION['error_msg'] = "You can only rate delivered orders.";
    header("Location: orders.php");
    exit();
}

// Get unrated products in this order
$unrated_sql = "SELECT oi.product_id, oi.product_name, oi.price, oi.quantity
                FROM order_items oi
                LEFT JOIN ratings r ON oi.order_id = r.order_id AND oi.product_id = r.product_id AND r.user_id = $user_id
                WHERE oi.order_id = '$order_id' AND r.id IS NULL";
$unrated_result = mysqli_query($conn, $unrated_sql);
$unrated_products = [];

while ($row = mysqli_fetch_assoc($unrated_result)) {
    $unrated_products[] = $row;
}

// If no unrated products, redirect back
if (empty($unrated_products)) {
    $_SESSION['success_msg'] = "You have already rated all products in this order!";
    header("Location: orders.php");
    exit();
}

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $review = mysqli_real_escape_string($conn, trim($_POST['review']));
    
    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating";
    } else {
        // Get seller_id from product
        $seller_sql = "SELECT seller_id FROM products WHERE id = $product_id";
        $seller_result = mysqli_query($conn, $seller_sql);
        $seller = mysqli_fetch_assoc($seller_result);
        $seller_id = $seller['seller_id'];
        
        // Insert rating
        $insert_sql = "INSERT INTO ratings (order_id, product_id, user_id, seller_id, rating, review) 
                       VALUES ('$order_id', $product_id, $user_id, $seller_id, $rating, '$review')";
        
        if (mysqli_query($conn, $insert_sql)) {
            // Update product average rating
            $update_product_sql = "UPDATE products 
                                   SET avg_rating = (SELECT AVG(rating) FROM ratings WHERE product_id = $product_id),
                                       total_ratings = (SELECT COUNT(*) FROM ratings WHERE product_id = $product_id)
                                   WHERE id = $product_id";
            mysqli_query($conn, $update_product_sql);
            
            $success = "Thank you for your rating!";
            
            // Refresh unrated products
            $unrated_sql = "SELECT oi.product_id, oi.product_name, oi.price, oi.quantity
                            FROM order_items oi
                            LEFT JOIN ratings r ON oi.order_id = r.order_id AND oi.product_id = r.product_id AND r.user_id = $user_id
                            WHERE oi.order_id = '$order_id' AND r.id IS NULL";
            $unrated_result = mysqli_query($conn, $unrated_sql);
            $unrated_products = [];
            while ($row = mysqli_fetch_assoc($unrated_result)) {
                $unrated_products[] = $row;
            }
            
            if (empty($unrated_products)) {
                // All products rated, redirect to orders page
                $_SESSION['success_msg'] = "Thank you for rating all products!";
                header("Location: orders.php");
                exit();
            }
        } else {
            $error = "Failed to submit rating: " . mysqli_error($conn);
        }
    }
}

// Get current product to rate (first unrated)
$current_product = $unrated_products[0];
$current_index = 1;
$total_products = count($unrated_products);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Your Purchase - VEXO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(145deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        .rating-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 32px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .progress {
            background: #f0f0f0;
            border-radius: 20px;
            margin-bottom: 30px;
            overflow: hidden;
        }
        .progress-bar {
            background: linear-gradient(95deg, #ff9900, #ffc107);
            height: 8px;
            transition: width 0.5s;
            width: <?= ($current_index / $total_products) * 100 ?>%;
        }
        .rating-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .rating-header h1 {
            font-size: 28px;
            color: #1e2a3e;
            margin-bottom: 10px;
        }
        .rating-header p {
            color: #666;
        }
        .product-info {
            background: linear-gradient(135deg, #f8f9fa, #f0f0f0);
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        .product-info h3 {
            font-size: 20px;
            color: #1e2a3e;
            margin-bottom: 10px;
        }
        .product-info .product-price {
            color: #28a745;
            font-weight: 700;
            font-size: 18px;
        }
        .stars {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
            direction: rtl;
        }
        .stars input {
            display: none;
        }
        .stars label {
            font-size: 48px;
            color: #ddd;
            cursor: pointer;
            transition: all 0.2s;
        }
        .stars label:hover,
        .stars label:hover ~ label,
        .stars input:checked ~ label {
            color: #ffc107;
        }
        .rating-text {
            text-align: center;
            margin-bottom: 20px;
            font-size: 16px;
            color: #666;
        }
        .review-box {
            margin: 20px 0;
        }
        .review-box label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2c3e66;
        }
        .review-box textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            resize: vertical;
            min-height: 120px;
        }
        .review-box textarea:focus {
            outline: none;
            border-color: #6c5ce7;
        }
        .submit-btn {
            width: 100%;
            background: linear-gradient(95deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40,167,69,0.3);
        }
        .skip-btn {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #999;
            text-decoration: none;
            font-size: 14px;
        }
        .skip-btn:hover {
            color: #666;
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .progress-text {
            text-align: center;
            margin-top: 10px;
            font-size: 13px;
            color: #666;
        }
    </style>
</head>
<body>
<div class="rating-container">
    <div class="progress">
        <div class="progress-bar"></div>
    </div>
    <div class="progress-text">
        Product <?= $current_index ?> of <?= $total_products ?>
    </div>

    <div class="rating-header">
        <h1><i class="fas fa-star"></i> Rate Your Purchase</h1>
        <p>Your feedback helps other buyers make better decisions</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="success-message"><i class="fas fa-check-circle"></i> <?= $success ?></div>
    <?php endif; ?>

    <div class="product-info">
        <h3><?= htmlspecialchars($current_product['product_name']) ?></h3>
        <div class="product-price">$<?= number_format($current_product['price'], 2) ?> × <?= $current_product['quantity'] ?></div>
        <p style="font-size: 13px; color: #666; margin-top: 10px;">Order #<?= htmlspecialchars($order_id) ?></p>
    </div>

    <form method="POST" action="">
        <input type="hidden" name="product_id" value="<?= $current_product['product_id'] ?>">
        
        <div class="stars">
            <input type="radio" name="rating" id="star5" value="5" required>
            <label for="star5" class="fas fa-star"></label>
            <input type="radio" name="rating" id="star4" value="4">
            <label for="star4" class="fas fa-star"></label>
            <input type="radio" name="rating" id="star3" value="3">
            <label for="star3" class="fas fa-star"></label>
            <input type="radio" name="rating" id="star2" value="2">
            <label for="star2" class="fas fa-star"></label>
            <input type="radio" name="rating" id="star1" value="1">
            <label for="star1" class="fas fa-star"></label>
        </div>
        
        <div class="rating-text" id="ratingText">
            Click a star to rate this product
        </div>

        <div class="review-box">
            <label><i class="fas fa-comment"></i> Write a Review (Optional)</label>
            <textarea name="review" placeholder="Share your experience with this product... What did you like? What could be improved?"></textarea>
        </div>

        <button type="submit" name="submit_rating" class="submit-btn">
            <i class="fas fa-paper-plane"></i> Submit Rating
        </button>
    </form>

    <a href="orders.php" class="skip-btn">Skip for now</a>
</div>

<script>
    // Update rating text based on selection
    const stars = document.querySelectorAll('input[name="rating"]');
    const ratingText = document.getElementById('ratingText');
    
    stars.forEach(star => {
        star.addEventListener('change', function() {
            const value = this.value;
            switch(value) {
                case '5': ratingText.innerHTML = '🌟 Excellent! Love this product!'; break;
                case '4': ratingText.innerHTML = '😊 Very Good! Happy with purchase'; break;
                case '3': ratingText.innerHTML = '👍 Average - It\'s okay'; break;
                case '2': ratingText.innerHTML = '😕 Not great - Could be better'; break;
                case '1': ratingText.innerHTML = '😡 Poor - Very disappointed'; break;
                default: ratingText.innerHTML = 'Click a star to rate';
            }
        });
    });
</script>
</body>
</html>