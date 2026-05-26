<?php
// Start session at the very top
session_start();

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "shope";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed");
}

// Create table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table);

$login_error = "";
$signup_error = "";
$signup_success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email']);
        $pass = $_POST['password'];

        $stmt = $conn->prepare("SELECT id, full_name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $full_name, $hashed_password);
            $stmt->fetch();

            if (password_verify($pass, $hashed_password)) {
                $_SESSION['user_id'] = $id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                
                echo "<script>alert('Login Successful! Welcome to VEXO.'); window.location.href='index.php';</script>";
                exit;
            } else {
                $login_error = "Invalid email or password.";
            }
        } else {
            $login_error = "Invalid email or password.";
        }
        $stmt->close();
    } 
    elseif ($action === 'signup') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if ($password !== $confirm_password) {
            $signup_error = "Passwords do not match.";
        } else {
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check_email->bind_param("s", $email);
            $check_email->execute();
            $check_email->store_result();

            if ($check_email->num_rows > 0) {
                $signup_error = "Email already exists.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $full_name, $email, $hashed);
                
                if ($stmt->execute()) {
                    $user_id = $stmt->insert_id;
                    
                    // Auto login after successful signup
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $full_name;
                    $_SESSION['user_email'] = $email;

                    echo "<script>
                        alert('Account created successfully! Welcome to VEXO.');
                        window.location.href='index.php';
                    </script>";
                    exit;
                } else {
                    $signup_error = "Error creating account.";
                }
                $stmt->close();
            }
            $check_email->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VEXO Animated Login</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}
body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
    background:linear-gradient(-45deg,#4f46e5,#7c3aed,#5b4df2,#9333ea);
    background-size:400% 400%;
    animation:gradientBG 10s ease infinite;
    position:relative;
}
@keyframes gradientBG{
    0%{background-position:0% 50%;}
    50%{background-position:100% 50%;}
    100%{background-position:0% 50%;}
}
.circle{
    position:absolute;
    border-radius:50%;
    background:rgba(255,255,255,0.08);
    animation:float 8s infinite ease-in-out;
}
.circle:nth-child(1){width:250px;height:250px;top:-70px;left:-70px;}
.circle:nth-child(2){width:180px;height:180px;bottom:-60px;right:100px;animation-delay:2s;}
.circle:nth-child(3){width:120px;height:120px;top:120px;right:-40px;animation-delay:4s;}
@keyframes float{
    0%{transform:translateY(0px);}
    50%{transform:translateY(-25px);}
    100%{transform:translateY(0px);}
}
.container{
    width:950px;
    height:600px;
    background:rgba(255,255,255,0.15);
    backdrop-filter:blur(15px);
    border:1px solid rgba(255,255,255,0.2);
    border-radius:25px;
    overflow:hidden;
    display:flex;
    box-shadow:0 20px 50px rgba(0,0,0,0.3);
    position:relative;
    z-index:5;
    animation:fadeIn 1s ease;
}
@keyframes fadeIn{
    from{opacity:0;transform:scale(0.9);}
    to{opacity:1;transform:scale(1);}
}
.left-side{
    width:50%;
    color:#fff;
    padding:60px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    position:relative;
}
.logo{
    font-size:45px;
    font-weight:700;
    letter-spacing:3px;
    margin-bottom:25px;
    animation:glow 2s infinite alternate;
}
.logo span{color:#ffd700;}
@keyframes glow{
    from{text-shadow:0 0 10px rgba(255,255,255,0.4);}
    to{text-shadow:0 0 25px rgba(255,255,255,1);}
}
.left-side h1{font-size:48px;line-height:1.2;margin-bottom:20px;}
.left-side p{font-size:16px;line-height:1.8;color:#f1f1f1;}
.features{margin-top:35px;}
.features div{margin-bottom:15px;font-size:15px;opacity:0;animation:slideIn 0.7s forwards;}
.features div:nth-child(1){animation-delay:0.2s;}
.features div:nth-child(2){animation-delay:0.4s;}
.features div:nth-child(3){animation-delay:0.6s;}
.features div:nth-child(4){animation-delay:0.8s;}
@keyframes slideIn{
    from{opacity:0;transform:translateX(-30px);}
    to{opacity:1;transform:translateX(0);}
}
.features i{margin-right:10px;color:#ffd700;}

/* Right Side Styles (same as before) */
.right-side{
    width:50%;
    background:#fff;
    padding:50px 45px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}
.form-title{font-size:34px;font-weight:700;color:#111827;margin-bottom:10px;}
.form-subtitle{color:#777;margin-bottom:30px;}
.social-login{display:flex;gap:15px;margin-bottom:25px;}
.social-btn{flex:1;padding:13px;border:1px solid #ddd;border-radius:12px;background:#fff;cursor:pointer;display:flex;justify-content:center;align-items:center;gap:10px;transition:0.3s;}
.social-btn:hover{transform:translateY(-5px) scale(1.03);box-shadow:0 10px 20px rgba(0,0,0,0.1);}
.divider{display:flex;align-items:center;margin:25px 0;color:#888;font-size:14px;}
.divider::before,.divider::after{content:'';flex:1;border-bottom:1px solid #ddd;}
.divider span{margin:0 12px;}
.input-box{position:relative;margin-bottom:20px;}
.input-box input{width:100%;padding:15px 50px;border:1px solid #ddd;border-radius:12px;font-size:15px;outline:none;transition:0.3s;}
.input-box input:focus{border-color:#7c3aed;transform:scale(1.02);box-shadow:0 0 15px rgba(124,58,237,0.2);}
.input-box i{position:absolute;top:50%;left:18px;transform:translateY(-50%);color:#777;}
.options{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;font-size:14px;}
.options a{text-decoration:none;color:#5b4df2;font-weight:500;}
.btn{width:100%;padding:15px;border:none;border-radius:12px;background:linear-gradient(135deg,#5b4df2,#9333ea);color:#fff;font-size:17px;font-weight:600;cursor:pointer;transition:0.3s;position:relative;overflow:hidden;}
.btn::before{content:'';position:absolute;width:40px;height:200%;background:rgba(255,255,255,0.4);top:-50%;left:-60px;transform:rotate(25deg);transition:0.6s;}
.btn:hover::before{left:120%;}
.btn:hover{transform:translateY(-4px);box-shadow:0 15px 30px rgba(91,77,242,0.3);}
.bottom-text{margin-top:25px;text-align:center;color:#666;}
.bottom-text a{color:#5b4df2;text-decoration:none;font-weight:600;}
.signup-form{display:none;animation:fadeSwitch 0.6s ease;}
.login-form{animation:fadeSwitch 0.6s ease;}
@keyframes fadeSwitch{
    from{opacity:0;transform:translateY(20px);}
    to{opacity:1;transform:translateY(0);}
}
.show-signup .login-form{display:none;}
.show-signup .signup-form{display:block;}

@media(max-width:900px){
    .container{width:95%;height:auto;flex-direction:column;}
    .left-side,.right-side{width:100%;}
    .left-side{padding:40px;}
    .right-side{padding:40px 25px;}
    .left-side h1{font-size:36px;}
}
</style>
</head>
<body>
<div class="circle"></div>
<div class="circle"></div>
<div class="circle"></div>

<div class="container" id="form-container">
    <!-- LEFT SIDE -->
    <div class="left-side">
        <div class="logo">VEX<span>O</span></div>
        <h1>Future of<br>Online Shopping</h1>
        <p>Explore premium products, secure checkout, lightning-fast delivery, and the best shopping experience with VEXO.</p>
        <div class="features">
            <div><i class="fa-solid fa-check"></i> Secure Payment System</div>
            <div><i class="fa-solid fa-check"></i> Fast Product Delivery</div>
            <div><i class="fa-solid fa-check"></i> Premium Electronics & Fashion</div>
            <div><i class="fa-solid fa-check"></i> 24/7 Customer Support</div>
        </div>
    </div>

    <!-- RIGHT SIDE -->
    <div class="right-side">
        <!-- LOGIN FORM -->
        <div class="login-form">
            <div class="form-title">Welcome Back</div>
            <div class="form-subtitle">Login to your VEXO account</div>
            
            <?php if(!empty($login_error)): ?>
                <p style="color:red; text-align:center; margin-bottom:15px;"><?php echo $login_error; ?></p>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                <div class="social-login">
                    <button type="button" class="social-btn"><i class="fab fa-google" style="color:#db4437;"></i> Google</button>
                    <button type="button" class="social-btn"><i class="fab fa-apple"></i> Apple</button>
                </div>
                <div class="divider"><span>OR</span></div>
                
                <div class="input-box">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <div class="options">
                    <label><input type="checkbox" name="remember"> Remember me</label>
                    <a href="#">Forgot Password?</a>
                </div>
                <button type="submit" class="btn">Log In</button>
            </form>
            <div class="bottom-text">
                Don't have an account? 
                <a href="#" onclick="showSignup()">Create Account</a>
            </div>
        </div>

        <!-- SIGNUP FORM -->
        <div class="signup-form">
            <div class="form-title">Create Account</div>
            <div class="form-subtitle">Join VEXO and start shopping</div>
            
            <?php if(!empty($signup_error)): ?>
                <p style="color:red; text-align:center; margin-bottom:15px;"><?php echo $signup_error; ?></p>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="signup">
                <div class="input-box">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" name="full_name" placeholder="Full Name" required>
                </div>
                <div class="input-box">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Create Password" required>
                </div>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                </div>
                <button type="submit" class="btn">Create Account</button>
            </form>
            <div class="bottom-text">
                Already have an account? 
                <a href="#" onclick="showLogin()">Log In</a>
            </div>
        </div>
    </div>
</div>

<script>
function showSignup(){
    document.getElementById("form-container").classList.add("show-signup");
}
function showLogin(){
    document.getElementById("form-container").classList.remove("show-signup");
}
</script>
</body>
</html>