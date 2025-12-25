<?php
require_once 'includes/auth.php';

// Перенаправление если пользователь уже авторизован
if ($auth->isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Валидация
    if (empty($username) || empty($password)) {
        $error = "Все поля обязательны для заполнения";
    } else {
        $result = $auth->login($username, $password);
        
        if ($result['success']) {
            $success = $result['message'];
            header("Refresh: 1; url=dashboard.php");
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        .password-input-container {
            position: relative;
        }
        
        .forgot-password {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
        }
        
        .demo-credentials {
            background: rgba(108, 99, 255, 0.1);
            border: 1px solid var(--primary-color);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        
        .demo-credentials h4 {
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        
        .demo-credentials p {
            margin: 5px 0;
        }
        
        .demo-credentials strong {
            color: var(--accent-color);
        }
    </style>
</head>
<body class="auth-page">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="auth-container">
        <div class="auth-card cosmic-card">
            <div class="auth-header">
                <i class="fas fa-sign-in-alt auth-icon"></i>
                <h2>Вход в космический планировщик</h2>
                <p>Войдите в свой аккаунт для планирования путешествий</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <p>Перенаправление на дашборд...</p>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Имя пользователя или Email
                    </label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Введите имя пользователя или email" 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Пароль
                    </label>
                    <div class="password-input-container">
                        <input type="password" id="password" name="password" required 
                               placeholder="Введите пароль">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="forgot-password">
                    <a href="#" class="auth-link">Забыли пароль?</a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-glow">
                    <i class="fas fa-rocket"></i> Войти на борт
                </button>
                
                <div class="demo-credentials">
                    <h4><i class="fas fa-info-circle"></i> Тестовые данные:</h4>
                    <p><strong>Логин:</strong> admin</p>
                    <p><strong>Пароль:</strong> admin123</p>
                    <p style="font-size: 0.8em; color: var(--text-muted); margin-top: 10px;">
                        <i class="fas fa-exclamation-triangle"></i> Для демонстрации
                    </p>
                </div>
            </form>
            
            <div class="auth-footer">
                <p>Еще нет аккаунта? <a href="register.php" class="auth-link">Зарегистрироваться</a></p>
                <p><a href="index.php" class="auth-link"><i class="fas fa-home"></i> Вернуться на главную</a></p>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
    <script>
        // Функция переключения видимости пароля
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Автозаполнение тестовых данных
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('demo') === '1') {
                document.getElementById('username').value = 'admin';
                document.getElementById('password').value = 'admin123';
                
                // Показать уведомление
                const demoAlert = document.createElement('div');
                demoAlert.className = 'alert alert-success';
                demoAlert.innerHTML = `
                    <i class="fas fa-info-circle"></i> Тестовые данные загружены. Нажмите "Войти на борт"
                `;
                document.querySelector('.auth-form').insertBefore(demoAlert, document.querySelector('.auth-form button'));
                
                // Автоматическая отправка формы через 1 секунду
                setTimeout(() => {
                    document.querySelector('.auth-form').submit();
                }, 1000);
            }
        });
    </script>
</body>
</html>