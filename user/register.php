<?php
session_start();
include '../includes/db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $tel      = trim($_POST['tel']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);
    $role     = $_POST['role'];

    
    if ($password !== $confirm) {
        $error = "the passwords do not match!";
    } else {
        
        $check = mysqli_query($conn, "SELECT * FROM user WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "this email is already in use!";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
           $sql = "INSERT INTO user (name, email, tel, password, role, status)
             VALUES ('$name', '$email', '$tel', '$hashed', '$role', 'pending')";

            if (mysqli_query($conn, $sql)) {
                $userID = mysqli_insert_id($conn);

                
                if ($role == 'breeder') {
                    mysqli_query($conn, "INSERT INTO breeder (userID) VALUES ('$userID')");
                } elseif ($role == 'collector') {
                    mysqli_query($conn, "INSERT INTO collector (userID) VALUES ('$userID')");
                } elseif ($role == 'admin') {
                    mysqli_query($conn, "INSERT INTO admin (userID) VALUES ('$userID')");
                }

                $success = "Account created successfully!";
            } else {
                $error = "Error occurred while creating the account!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Giplait</title>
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
            <h2>Welcome to the community</h2>
            <p class="subtitle">Fill in the form to join our community</p>
          
           
            <?php if ($error): ?>
                <div class="error-msg">
                    <i class="fa fa-circle-exclamation"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-msg">
                    <i class="fa fa-circle-check"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="input-group">
                    <label>Full Name</label>
                    <div class="input-icon">
                        <input type="text" name="name" 
                               placeholder="John Doe" required>
                        <i class="fa fa-user"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Email</label>
                    <div class="input-icon">
                        <input type="email" name="email" 
                               placeholder="mail@example.com" required>
                        <i class="fa fa-envelope"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Phone</label>
                    <div class="input-icon">
                        <input type="tel" name="tel" 
                               placeholder="0555123456" required>
                        <i class="fa fa-phone"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Role</label>
                    <div class="input-icon">
                        <select name="role" required>
                            <option value="">-- Select Role --</option>
                            <option value="admin">Admin</option>
                            <option value="collector">Collector</option>
                            <option value="breeder">Breeder</option>
                        </select>
                        <i class="fa fa-id-badge"></i>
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

                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="input-icon">
                        <input type="password" name="confirm" 
                               placeholder="********" required id="confirmInput">
                        <i class="fa fa-lock" id="toggleConfirm" 
                           style="cursor:pointer"></i>
                    </div>
                </div>

                <button type="submit" class="btn-signin">
                    <i class="fa fa-user-plus"></i> Create Account
                </button>

            </form>

            <div class="login-links">
                <a href="../index.php">Back to Home</a>
                <p>Already have an account? 
                   <a href="login.php">Sign In</a>
                </p>
            </div>

        </div>
    </div>

</div>

<script src="../assets/js/main.js"></script>
</body>
</html>