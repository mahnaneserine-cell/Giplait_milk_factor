<?php
session_start();
include '../includes/db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    $sql    = "SELECT * FROM user WHERE email='$email'";
    $result = mysqli_query($conn, $sql);
    $user   = mysqli_fetch_assoc($result);

  if ($user && password_verify($password, $user['password'])) {
    if ($user['status'] == 'pending') {
        $error = "Your account is pending admin approval!";
     } 
    elseif ($user['status'] == 'banned') {
        $error = "Your account has been banned!";
     } 
    else {
        $_SESSION['userID'] = $user['userID'];
        $_SESSION['name']   = $user['name'];
        $_SESSION['role']   = $user['role'];

        
        if ($user['role'] == 'admin')
            header("Location: ../admin/dashboard.php");
        elseif ($user['role'] == 'collector')
            header("Location: ../collector/dashboard.php");
        elseif ($user['role'] == 'breeder')
            header("Location: ../breeder/dashboard.php");
        exit();
     }                         
    } 
     else {
    $error = "Email ou mot de passe incorrect!";
      }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>login | Giplait</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="login-container">

    
    <div class="login-left">
        <div class="login-logo">
            <a href="../index.php">
                <img src="../assets/images/gpl.jpg" alt="Giplait Logo">
            </a>
        </div>
        <h1>Giplait<br>community</h1>
        <p>Milk Collection Management of Giplait</p>
    </div>

    
    <div class="login-right">
        <div class="login-form-box">
            <h2>Hello again to our community</h2>
            <p class="subtitle">Sign in to access your dashboard</p>

            <?php if ($error): ?>
                <div class="error-msg">
                    <i class="fa fa-circle-exclamation"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="input-group">
                    <label>Email</label>
                    <div class="input-icon">
                        <input type="email" name="email" 
                               placeholder="mail@example.com" required>
                        <i class="fa fa-envelope"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="input-icon">
                        <input type="password" name="password" 
                               placeholder="********" required id="passInput">
                        <i class="fa fa-lock" id="togglePass" 
                           style="cursor:pointer"></i>
                    </div>
                </div>

                <div class="forgot">
                    <a href="#">Forgot your password?</a>
                </div>

                <button type="submit" class="btn-signin">
                    <i class="fa fa-right-to-bracket"></i> Sign In
                </button>

            </form>

            <div class="login-links">
                <a href="../index.php">Back to Home</a>
                <p>Don't have an account? 
                   <a href="register.php">Create a new account</a>
                </p>
            </div>

        </div>
    </div>

</div>

<script src="../assets/js/main.js"></script>
</body>
</html>