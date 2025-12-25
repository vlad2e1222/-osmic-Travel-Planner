<?php
// Настройки базы данных с портом 3307
define('DB_HOST', 'localhost');
define('DB_PORT', 3307);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'travel_planner');

// Настройки приложения
define('APP_NAME', 'Cosmic Travel Planner');
define('APP_URL', 'http://localhost/PRAK');

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Отображение ошибок (только для разработки)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>