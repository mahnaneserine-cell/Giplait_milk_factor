<?php
session_start();
session_destroy();
header("Location: /Giplait_Milk_factory/user/login.php");
exit();
?>