<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
function requireRole($allowedRoles = []){
    if(!empty($allowedRoles) && !in_array($_SESSION['position'], $allowedRoles)){
        header("location: dashboard.php?error=unauthorized");
        exit;
    }
}
?>