<?php
require_once 'includes/functions.php';

// Если пользователь авторизован, перенаправляем на дашборд
if (isLoggedIn()) {
    redirect('dashboard.php');
} else {
    // Иначе на страницу входа
    redirect('auth/login.php');
}