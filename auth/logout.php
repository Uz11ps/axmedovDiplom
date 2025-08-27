<?php
require_once '../includes/functions.php';

if (isLoggedIn()) {
    logActivity('user_logout');
    
    // Удаляем все данные сессии
    session_unset();
    session_destroy();
    
    // Удаляем cookie "Запомнить меня"
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
    }
}

redirect('../auth/login.php?message=logged_out');