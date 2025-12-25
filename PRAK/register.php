<?php
require_once 'includes/auth.php';

// Проверяем, создан ли объект auth
if (isset($auth) && $auth->isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']) ? $_POST['terms'] : '';
    
    // Валидация
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Все поля обязательны для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Введите корректный email адрес";
    } elseif ($password !== $confirm_password) {
        $error = "Пароли не совпадают";
    } elseif (strlen($password) < 6) {
        $error = "Пароль должен содержать минимум 6 символов";
    } elseif (strlen($username) < 3) {
        $error = "Имя пользователя должно содержать минимум 3 символа";
    } elseif ($terms !== 'on') {
        $error = "Необходимо принять условия использования";
    } else {
        if (isset($auth)) {
            $result = $auth->register($username, $email, $password);
            
            if ($result['success']) {
                $success = $result['message'];
                header("Refresh: 2; url=dashboard.php");
            } else {
                $error = $result['message'];
            }
        } else {
            $error = "Системная ошибка. Пожалуйста, попробуйте позже.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Cosmic Travel Planner</title>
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
            z-index: 2;
        }
        
        .password-input-container {
            position: relative;
        }
        
        .requirements {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-top: 5px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 3px 0;
        }
        
        .requirement i {
            font-size: 0.8rem;
        }
        
        .requirement.valid {
            color: var(--success-color);
        }
        
        .requirement.invalid {
            color: var(--text-muted);
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: auto;
        }
    </style>
</head>
<body class="auth-page">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="auth-container">
        <div class="auth-card cosmic-card">
            <div class="auth-header">
                <i class="fas fa-user-astronaut auth-icon"></i>
                <h2>Регистрация в космическом планировщике</h2>
                <p>Создайте аккаунт для начала путешествия</p>
            </div>
            
            <?php if (isset($auth) && !$auth->isConnected()): ?>
            <div class="alert alert-warning" style="background: rgba(255, 165, 2, 0.1); border-color: #ffa502; color: #ffa502;">
                <i class="fas fa-exclamation-triangle"></i> 
                Работает демо-режим. Ваши данные будут сохранены только в сессии.
            </div>
            <?php endif; ?>
            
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
            
            <form method="POST" action="" class="auth-form" id="registerForm">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Имя пользователя
                    </label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Введите имя пользователя (мин. 3 символа)" 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           minlength="3">
                    <div class="requirements">
                        <div class="requirement" id="username-length">
                            <i class="fas fa-circle"></i> Минимум 3 символа
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input type="email" id="email" name="email" required 
                           placeholder="Введите email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Пароль
                    </label>
                    <div class="password-input-container">
                        <input type="password" id="password" name="password" required 
                               placeholder="Введите пароль (минимум 6 символов)"
                               minlength="6">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="requirements">
                        <div class="requirement" id="password-length">
                            <i class="fas fa-circle"></i> Минимум 6 символов
                        </div>
                        <div class="requirement" id="password-strength-indicator">
                            <i class="fas fa-circle"></i> Сила пароля: <span id="strength-text">Слабый</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Подтвердите пароль
                    </label>
                    <div class="password-input-container">
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Повторите пароль">
                        <button type="button" class="password-toggle" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="requirements">
                        <div class="requirement" id="password-match">
                            <i class="fas fa-circle"></i> Пароли совпадают
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms" required id="terms">
                        <span>Я принимаю <a href="#" class="auth-link">условия использования</a> и <a href="#" class="auth-link">политику конфиденциальности</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-glow" id="submitBtn">
                    <i class="fas fa-rocket"></i> Зарегистрироваться
                </button>
            </form>
            
            <div class="demo-note" style="margin-top: 20px; padding: 15px; background: rgba(108, 99, 255, 0.1); border-radius: 10px; font-size: 0.9rem;">
                <p><i class="fas fa-info-circle"></i> Для тестирования можно использовать:</p>
                <p><strong>Логин:</strong> admin</p>
                <p><strong>Пароль:</strong> admin123</p>
                <p style="margin-top: 10px; color: var(--text-muted);">
                    <i class="fas fa-exclamation-triangle"></i> После регистрации вы автоматически войдете в систему.
                </p>
            </div>
            
            <div class="auth-footer">
                <p>Уже есть аккаунт? <a href="login.php" class="auth-link">Войти на борт</a></p>
                <p><a href="index.php" class="auth-link"><i class="fas fa-home"></i> Вернуться на главную</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Функция переключения видимости пароля
        document.getElementById('togglePassword')?.addEventListener('click', function() {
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
        
        document.getElementById('toggleConfirmPassword')?.addEventListener('click', function() {
            const passwordInput = document.getElementById('confirm_password');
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
        
        // Валидация формы в реальном времени
        document.addEventListener('DOMContentLoaded', function() {
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const termsCheckbox = document.getElementById('terms');
            const usernameLength = document.getElementById('username-length');
            const passwordLength = document.getElementById('password-length');
            const passwordMatch = document.getElementById('password-match');
            const strengthText = document.getElementById('strength-text');
            const submitBtn = document.getElementById('submitBtn');
            
            if (!usernameInput || !submitBtn) return;
            
            function updateUsernameValidation() {
                if (!usernameLength) return false;
                const isValid = usernameInput.value.length >= 3;
                usernameLength.classList.toggle('valid', isValid);
                usernameLength.classList.toggle('invalid', !isValid);
                usernameLength.querySelector('i').className = isValid ? 'fas fa-check-circle' : 'fas fa-circle';
                return isValid;
            }
            
            function updatePasswordValidation() {
                if (!passwordLength) return false;
                // Длина пароля
                const isValidLength = passwordInput.value.length >= 6;
                passwordLength.classList.toggle('valid', isValidLength);
                passwordLength.classList.toggle('invalid', !isValidLength);
                passwordLength.querySelector('i').className = isValidLength ? 'fas fa-check-circle' : 'fas fa-circle';
                
                // Сила пароля
                const strength = checkPasswordStrength(passwordInput.value);
                const strengthLabels = ['Очень слабый', 'Слабый', 'Средний', 'Хороший', 'Отличный'];
                const strengthColors = ['#ff4757', '#ff6348', '#ffa502', '#2ed573', '#1e90ff'];
                
                if (strengthText) {
                    strengthText.textContent = strengthLabels[strength - 1] || 'Слабый';
                    strengthText.style.color = strengthColors[strength - 1] || '#ff4757';
                }
                
                return isValidLength;
            }
            
            function updatePasswordMatchValidation() {
                if (!passwordMatch) return false;
                const passwordsMatch = passwordInput.value === confirmPasswordInput.value && passwordInput.value !== '';
                passwordMatch.classList.toggle('valid', passwordsMatch);
                passwordMatch.classList.toggle('invalid', !passwordsMatch);
                passwordMatch.querySelector('i').className = passwordsMatch ? 'fas fa-check-circle' : 'fas fa-circle';
                return passwordsMatch;
            }
            
            function checkPasswordStrength(password) {
                let strength = 0;
                
                if (password.length >= 6) strength++;
                if (password.length >= 8) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                return Math.min(strength, 5);
            }
            
            function updateSubmitButton() {
                const isFormValid = updateUsernameValidation() && 
                                  updatePasswordValidation() && 
                                  updatePasswordMatchValidation() &&
                                  termsCheckbox.checked;
                
                submitBtn.disabled = !isFormValid;
                submitBtn.style.opacity = isFormValid ? '1' : '0.6';
                submitBtn.style.cursor = isFormValid ? 'pointer' : 'not-allowed';
            }
            
            // Слушатели событий
            usernameInput.addEventListener('input', updateSubmitButton);
            passwordInput.addEventListener('input', updateSubmitButton);
            confirmPasswordInput.addEventListener('input', updateSubmitButton);
            termsCheckbox.addEventListener('change', updateSubmitButton);
            
            // Инициализация
            updateSubmitButton();
            
            // Предотвращение отправки формы если она невалидна
            const form = document.getElementById('registerForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (submitBtn.disabled) {
                        e.preventDefault();
                        alert('Пожалуйста, заполните все поля правильно и примите условия использования');
                    }
                });
            }
        });
    </script>
</body>
</html>