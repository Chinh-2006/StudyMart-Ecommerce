<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: /auth/login.php?required=admin');
    exit;
}
