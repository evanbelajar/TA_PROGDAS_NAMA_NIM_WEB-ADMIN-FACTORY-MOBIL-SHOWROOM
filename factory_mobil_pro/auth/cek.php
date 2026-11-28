<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['login'])) {
    if (file_exists('auth/login.php')) {
        header("Location: auth/login.php");
    } else {
        header("Location: ../auth/login.php");
    }
    exit;
}
