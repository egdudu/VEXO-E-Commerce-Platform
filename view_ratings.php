<?php
session_start();
require_once 'data.php';

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    header("Location: index.php");
    exit();
}

// Get product info
$product_sql = "SELECT * FROM products WHERE id = $product_id";
$product_result = mysqli_query($conn, $product_sql);
$product = mysqli_fetch_assoc($product_result);

// Get ratings
$ratings_sql = "SELECT r.*, u.full_name 
                FROM ratings r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = $product_id 
                ORDER BY r.created_at DESC";
$ratings_result = mysqli_query($conn, $ratings_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Ratings - <?= htmlspecialchars($product['name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            padding: 40px 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            margin-bottom: 25px;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.2);
        }
        .product-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 20px;
        }
        .rating-summary {
            text-align: center;
            margin-bottom: 30px;
        }
        .stars {
            color: #ffc107;
            font-size: 24px;
        }
        .review-card {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .reviewer-name {
            font-weight: 600;
            color: #1e2a3e;
        }
        .review-date {
            font-size: 12px;
            color: #999;
        }
        .review-text {
            color: #666;
            margin-top: 10px;
        }
        .back-link {
            text-align: center;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            padding: 10px 25px;
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="product-header">
            <h1><?= htmlspecialchars($product['name']) ?></h1>
            <?php if ($product['avg_rating'] > 0): ?>
                <div class="rating-summary">
                    <div class="stars">
                        <?php 
                        $full = floor($product['avg_rating']);
                        for($i=0; $i<$full; $i++) echo '<i class="fas fa-star"></i>';
                        if($product['avg_rating'] - $full >= 0.5) echo '<i class="fas fa-star-half-alt"></i>';
                        ?>
                        <span style="margin-left: 10px;">
                            <?= number_format($product['avg_rating'], 1) ?>/5 (<?= $product['total_ratings'] ?> ratings)
                        </span>
                    </div>
                </div>
            <?php else: ?>
                <p>No ratings yet</p>
            <?php endif; ?>
        </div>

        <h3><i class="fas fa-comments"></i> Customer Reviews (<?= mysqli_num_rows($ratings_result) ?>)</h3>
        
        <?php if (mysqli_num_rows($ratings_result) > 0): ?>
            <?php while($rating = mysqli_fetch_assoc($ratings_result)): ?>
                <div class="review-card">
                    <div class="review-header">
                        <span class="reviewer-name"><i class="fas fa-user"></i> <?= htmlspecialchars($rating['full_name']) ?></span>
                        <span class="review-date"><?= date('M d, Y', strtotime($rating['created_at'])) ?></span>
                    </div>
                    <div class="stars" style="font-size: 14px;">
                        <?php for($i=0; $i<$rating['rating']; $i++) echo '<i class="fas fa-star"></i>'; ?>
                        <?php for($i=$rating['rating']; $i<5; $i++) echo '<i class="far fa-star"></i>'; ?>
                    </div>
                    <?php if (!empty($rating['review'])): ?>
                        <div class="review-text">
                            "<?= htmlspecialchars($rating['review']) ?>"
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; padding: 40px; color: #999;">No reviews yet. Be the first to review!</p>
        <?php endif; ?>
    </div>

    <div class="back-link">
        <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Store</a>
    </div>
</div>
</body>
</html>