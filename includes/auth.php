<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkRole($role) {
    if (!isset($_SESSION['userID'])) {
        header("Location: /Giplait_Milk_factory/user/login.php");
        exit();
    }
    if ($_SESSION['role'] != $role) {
        header("Location: /Giplait_Milk_factory/index.php");
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['userID']);
}
?>