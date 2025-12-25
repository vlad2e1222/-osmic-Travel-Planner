<?php
require_once 'includes/auth.php';

// Проверяем, создан ли объект auth
if (!isset($auth) || $auth === null) {
    // Если объект не создан, просто показываем страницу без проверки авторизации
    $isLoggedIn = false;
} else {
    $isLoggedIn = $auth->isLoggedIn();
}

// Перенаправление на дашборд если пользователь авторизован
if ($isLoggedIn) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="home-page">
    <!-- Анимированный звездный фон -->
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="container">
        <header class="cosmic-header">
            <div class="logo">
                <i class="fas fa-rocket"></i>
                <h1>Cosmic Travel Planner</h1>
            </div>
            <p class="tagline">Планируйте свои путешествия как настоящий космический исследователь</p>
        </header>
        
        <main class="hero-section">
            <div class="hero-content">
                <h2>Откройте для себя Вселенную <span class="highlight">приключений</span></h2>
                <p>Создавайте маршруты, сохраняйте места для посещения, добавляйте заметки и делитесь своими космическими путешествиями</p>
                
                <div class="cta-buttons">
                    <a href="register.php" class="btn btn-primary btn-glow">
                        <i class="fas fa-user-astronaut"></i> Начать путешествие
                    </a>
                    <a href="login.php" class="btn btn-secondary">
                        <i class="fas fa-sign-in-alt"></i> Войти на борт
                    </a>
                    <a href="login.php?demo=1" class="btn btn-secondary" 
                       style="background: linear-gradient(90deg, #ff6b9d, #ffa502);">
                        <i class="fas fa-vial"></i> Тестовый вход
                    </a>
                </div>
                
                <?php if (isset($auth) && !$auth->isConnected()): ?>
                <div class="alert alert-warning" style="margin-top: 20px; background: rgba(255, 165, 2, 0.1); border-color: #ffa502; color: #ffa502;">
                    <i class="fas fa-exclamation-triangle"></i> 
                    База данных не подключена. Работает демо-режим.
                </div>
                <?php endif; ?>
            </div>
            
            <div class="hero-image">
                <div class="planet-animation">
                    <div class="planet"></div>
                    <div class="orbit"></div>
                    <div class="satellite"></div>
                </div>
            </div>
        </main>
        
        <section class="features">
            <h2>Возможности космического планировщика</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <h3>Маршруты</h3>
                    <p>Создавайте детальные маршруты путешествий по дням</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-landmark"></i>
                    </div>
                    <h3>Места</h3>
                    <p>Сохраняйте интересные места для посещения</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-sticky-note"></i>
                    </div>
                    <h3>Заметки</h3>
                    <p>Добавляйте заметки и впечатления о поездках</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3>Календарь</h3>
                    <p>Планируйте поездки по датам</p>
                </div>
            </div>
        </section>
        
        <footer class="cosmic-footer">
            <p>Cosmic Travel Planner &copy; 2025 | Отправляйтесь в свое следующее космическое путешествие</p>
            <div class="footer-stars">
                <i class="fas fa-star"></i>
                <i class="fas fa-star"></i>
                <i class="fas fa-star"></i>
            </div>
        </footer>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>