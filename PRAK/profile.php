<?php
require_once 'includes/auth.php';

// Проверяем авторизацию
if (!isset($auth) || !$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getCurrentUser();
$isDemoMode = isset($user['demo_mode']) && $user['demo_mode'];

$error = '';
$success = '';
$user_stats = [];

// Загрузка статистики пользователя
if (!$isDemoMode && isset($db) && $db->isConnected()) {
    try {
        $user_id = $user['id'];
        
        // Статистика поездок
        $sql = "SELECT 
                COUNT(*) as total_trips,
                SUM(CASE WHEN status = 'planning' THEN 1 ELSE 0 END) as planning_trips,
                SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing_trips,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_trips,
                MIN(created_at) as first_trip_date
                FROM trips WHERE user_id = ?";
        $stmt = $db->query($sql, [$user_id]);
        $user_stats = $stmt->get_result()->fetch_assoc();
        
        // Статистика мест
        $sql = "SELECT COUNT(*) as total_places FROM places WHERE trip_id IN (SELECT id FROM trips WHERE user_id = ?)";
        $stmt = $db->query($sql, [$user_id]);
        $places_stats = $stmt->get_result()->fetch_assoc();
        $user_stats['total_places'] = $places_stats['total_places'] ?? 0;
        
        // Статистика заметок
        $sql = "SELECT COUNT(*) as total_notes FROM notes WHERE trip_id IN (SELECT id FROM trips WHERE user_id = ?)";
        $stmt = $db->query($sql, [$user_id]);
        $notes_stats = $stmt->get_result()->fetch_assoc();
        $user_stats['total_notes'] = $notes_stats['total_notes'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Error loading user stats: " . $e->getMessage());
    }
} else {
    // Демо-статистика
    $user_stats = [
        'total_trips' => 3,
        'planning_trips' => 2,
        'ongoing_trips' => 0,
        'completed_trips' => 1,
        'total_places' => 8,
        'total_notes' => 5,
        'first_trip_date' => date('Y-m-d H:i:s', strtotime('-2 months'))
    ];
}

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Валидация
    if (empty($username) || empty($email)) {
        $error = "Имя пользователя и email обязательны";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Введите корректный email адрес";
    } elseif (strlen($username) < 3) {
        $error = "Имя пользователя должно содержать минимум 3 символа";
    } else {
        // Проверка смены пароля
        $password_change = false;
        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                $error = "Новые пароли не совпадают";
            } elseif (strlen($new_password) < 6) {
                $error = "Новый пароль должен содержать минимум 6 символов";
            } else {
                $password_change = true;
            }
        }
        
        if (!$error) {
            if ($isDemoMode) {
                // Обновление в демо-режиме
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                if ($password_change) {
                    $success = "Профиль обновлен (демо-режим). В реальном приложении пароль был бы изменен.";
                } else {
                    $success = "Профиль обновлен (демо-режим)";
                }
            } else {
                // Обновление в базе данных
                try {
                    // Проверка уникальности username и email
                    $sql = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
                    $stmt = $db->query($sql, [$username, $email, $user['id']]);
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $error = "Имя пользователя или email уже заняты";
                    } else {
                        if ($password_change) {
                            // Проверка текущего пароля
                            $sql = "SELECT password FROM users WHERE id = ?";
                            $stmt = $db->query($sql, [$user['id']]);
                            $result = $stmt->get_result();
                            $db_user = $result->fetch_assoc();
                            
                            if (!password_verify($current_password, $db_user['password'])) {
                                $error = "Текущий пароль указан неверно";
                            } else {
                                // Обновление с новым паролем
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                $sql = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
                                $stmt = $db->query($sql, [$username, $email, $hashed_password, $user['id']]);
                                
                                if ($stmt->affected_rows > 0) {
                                    $_SESSION['username'] = $username;
                                    $_SESSION['email'] = $email;
                                    $success = "Профиль и пароль успешно обновлены";
                                } else {
                                    $error = "Не удалось обновить профиль";
                                }
                            }
                        } else {
                            // Обновление без смены пароля
                            $sql = "UPDATE users SET username = ?, email = ? WHERE id = ?";
                            $stmt = $db->query($sql, [$username, $email, $user['id']]);
                            
                            if ($stmt->affected_rows > 0) {
                                $_SESSION['username'] = $username;
                                $_SESSION['email'] = $email;
                                $success = "Профиль успешно обновлен";
                            } else {
                                $error = "Не удалось обновить профиль";
                            }
                        }
                    }
                } catch (Exception $e) {
                    $error = "Ошибка базы данных: " . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
        
        .profile-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .profile-card, .stats-card, .settings-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid var(--border-color);
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            position: relative;
        }
        
        .avatar-circle {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            border: 5px solid var(--card-bg);
            box-shadow: 0 0 20px rgba(108, 99, 255, 0.3);
        }
        
        .avatar-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--accent-color);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 3px solid var(--card-bg);
        }
        
        .avatar-upload input {
            display: none;
        }
        
        .profile-name {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .profile-email {
            color: var(--text-muted);
            margin-bottom: 15px;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .settings-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .danger-zone {
            background: rgba(255, 71, 87, 0.1);
            border: 1px solid var(--error-color);
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .danger-zone .section-title {
            color: var(--error-color);
            border-bottom-color: rgba(255, 71, 87, 0.3);
        }
        
        .form-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
        }
        
        .form-tab {
            padding: 10px 20px;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .form-tab.active {
            background: rgba(108, 99, 255, 0.2);
            color: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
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
        
        .member-since {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-align: center;
            margin-top: 10px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .badge-demo {
            background: rgba(255, 165, 2, 0.2);
            color: var(--warning-color);
        }
        
        .badge-premium {
            background: linear-gradient(135deg, #ffd700, #ffa500);
            color: #000;
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #ff4757, #ff6b81);
            color: white;
        }
        
        .recent-activity {
            margin-top: 30px;
        }
        
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            background: rgba(108, 99, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            flex-shrink: 0;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .activity-time {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .preferences-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .preference-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--border-color);
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--primary-color);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        .export-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }
    </style>
</head>
<body class="profile-page">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="container">
        <header class="dashboard-header">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-astronaut"></i>
                </div>
                <div>
                    <h2>Мой профиль</h2>
                    <p>Управление аккаунтом и настройками</p>
                </div>
            </div>
            
            <nav class="main-nav">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-arrow-left"></i> К поездкам
                </a>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </nav>
        </header>
        
        <?php if ($isDemoMode): ?>
        <div class="alert alert-warning" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle"></i> 
            Работает демо-режим. Изменения сохранятся только в сессии.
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
        </div>
        <?php endif; ?>
        
        <div class="profile-container">
            <!-- Левая колонка -->
            <div class="profile-sidebar">
                <div class="profile-card cosmic-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <div class="avatar-circle">
                                <i class="fas fa-user-astronaut"></i>
                            </div>
                            <label class="avatar-upload" title="Изменить аватар">
                                <i class="fas fa-camera"></i>
                                <input type="file" id="avatar-upload" accept="image/*">
                            </label>
                        </div>
                        <h3 class="profile-name">
                            <?php echo htmlspecialchars($user['username']); ?>
                            <?php if ($isDemoMode): ?>
                            <span class="badge badge-demo">Демо</span>
                            <?php endif; ?>
                        </h3>
                        <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                        
                        <div class="member-since">
                            <i class="far fa-calendar"></i> 
                            <?php 
                            if (isset($user_stats['first_trip_date'])) {
                                echo 'Путешествует с ' . date('d.m.Y', strtotime($user_stats['first_trip_date']));
                            } else {
                                echo 'Присоединился недавно';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $user_stats['total_trips'] ?? 0; ?></div>
                            <div class="stat-label">Поездок</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $user_stats['total_places'] ?? 0; ?></div>
                            <div class="stat-label">Мест</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $user_stats['planning_trips'] ?? 0; ?></div>
                            <div class="stat-label">Планируются</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $user_stats['completed_trips'] ?? 0; ?></div>
                            <div class="stat-label">Завершено</div>
                        </div>
                    </div>
                </div>
                
                <div class="stats-card cosmic-card">
                    <h3><i class="fas fa-chart-line"></i> Активность</h3>
                    
                    <div class="recent-activity">
                        <div class="activity-list">
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-plane"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Создана новая поездка</div>
                                    <div class="activity-time">2 дня назад</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Добавлено 5 новых мест</div>
                                    <div class="activity-time">Неделю назад</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-sticky-note"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Записано 3 заметки</div>
                                    <div class="activity-time">2 недели назад</div>
                                </div>
                            </div>
                            
                            <?php if ($user_stats['completed_trips'] > 0): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Завершена поездка</div>
                                    <div class="activity-time">Месяц назад</div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Правая колонка -->
            <div class="profile-content">
                <div class="settings-card cosmic-card">
                    <div class="form-tabs">
                        <button class="form-tab active" data-tab="profile">Профиль</button>
                        <button class="form-tab" data-tab="password">Безопасность</button>
                        <button class="form-tab" data-tab="preferences">Настройки</button>
                    </div>
                    
                    <!-- Вкладка профиля -->
                    <div id="profile-tab" class="tab-content active">
                        <form method="POST" action="" id="profileForm">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-group">
                                <label for="username">
                                    <i class="fas fa-user"></i> Имя пользователя
                                </label>
                                <input type="text" id="username" name="username" required 
                                       value="<?php echo htmlspecialchars($user['username']); ?>"
                                       minlength="3" maxlength="50">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">
                                    <i class="fas fa-envelope"></i> Email
                                </label>
                                <input type="email" id="email" name="email" required 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">
                                    <i class="fas fa-align-left"></i> О себе
                                </label>
                                <textarea id="bio" name="bio" rows="4" 
                                          placeholder="Расскажите немного о себе...">Люблю путешествовать и открывать новые места!</textarea>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-globe"></i> Часовой пояс
                                </label>
                                <select class="form-select" name="timezone">
                                    <option value="Europe/Moscow" selected>Москва (UTC+3)</option>
                                    <option value="Europe/Kaliningrad">Калининград (UTC+2)</option>
                                    <option value="Asia/Yekaterinburg">Екатеринбург (UTC+5)</option>
                                    <option value="Asia/Novosibirsk">Новосибирск (UTC+7)</option>
                                    <option value="Asia/Vladivostok">Владивосток (UTC+10)</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-glow">
                                <i class="fas fa-save"></i> Сохранить изменения
                            </button>
                        </form>
                    </div>
                    
                    <!-- Вкладка безопасности -->
                    <div id="password-tab" class="tab-content">
                        <form method="POST" action="" id="passwordForm">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-group">
                                <label for="current_password">
                                    <i class="fas fa-lock"></i> Текущий пароль
                                </label>
                                <div class="password-input-container">
                                    <input type="password" id="current_password" name="current_password" 
                                           placeholder="Введите текущий пароль">
                                    <button type="button" class="password-toggle" data-target="current_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">
                                    <i class="fas fa-key"></i> Новый пароль
                                </label>
                                <div class="password-input-container">
                                    <input type="password" id="new_password" name="new_password" 
                                           placeholder="Введите новый пароль (минимум 6 символов)">
                                    <button type="button" class="password-toggle" data-target="new_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="requirements" style="font-size: 0.9rem; color: var(--text-muted); margin-top: 5px;">
                                    Пароль должен содержать минимум 6 символов
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">
                                    <i class="fas fa-key"></i> Подтвердите новый пароль
                                </label>
                                <div class="password-input-container">
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="Повторите новый пароль">
                                    <button type="button" class="password-toggle" data-target="confirm_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-glow">
                                <i class="fas fa-sync-alt"></i> Сменить пароль
                            </button>
                        </form>
                    </div>
                    
                    <!-- Вкладка настроек -->
                    <div id="preferences-tab" class="tab-content">
                        <div class="preferences-grid">
                            <div class="preference-item">
                                <div>
                                    <strong>Темная тема</strong>
                                    <p style="margin: 5px 0 0; font-size: 0.9rem; color: var(--text-muted);">
                                        Использовать темный интерфейс
                                    </p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="preference-item">
                                <div>
                                    <strong>Уведомления по email</strong>
                                    <p style="margin: 5px 0 0; font-size: 0.9rem; color: var(--text-muted);">
                                        Получать напоминания о поездках
                                    </p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="preference-item">
                                <div>
                                    <strong>Публичный профиль</strong>
                                    <p style="margin: 5px 0 0; font-size: 0.9rem; color: var(--text-muted);">
                                        Разрешить другим видеть мои поездки
                                    </p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox">
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="preference-item">
                                <div>
                                    <strong>Автосохранение</strong>
                                    <p style="margin: 5px 0 0; font-size: 0.9rem; color: var(--text-muted);">
                                        Сохранять изменения автоматически
                                    </p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="export-options" style="margin-top: 30px;">
                            <h4><i class="fas fa-download"></i> Экспорт данных</h4>
                            <p style="color: var(--text-muted); margin: 10px 0;">Скачайте все ваши данные</p>
                            
                            <button type="button" class="btn btn-secondary" onclick="exportData('json')">
                                <i class="fas fa-file-code"></i> JSON
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="exportData('csv')">
                                <i class="fas fa-file-csv"></i> CSV
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="exportData('pdf')">
                                <i class="fas fa-file-pdf"></i> PDF
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Опасная зона -->
                <div class="danger-zone cosmic-card">
                    <div class="section-title">
                        <i class="fas fa-skull-crossbones"></i>
                        <h3>Опасная зона</h3>
                    </div>
                    
                    <p style="margin-bottom: 20px; color: var(--text-muted);">
                        Эти действия нельзя отменить. Будьте осторожны.
                    </p>
                    
                    <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                        <button type="button" class="btn btn-secondary" onclick="clearAllData()" 
                                style="background: rgba(255, 165, 2, 0.2); border-color: var(--warning-color); color: var(--warning-color);">
                            <i class="fas fa-trash"></i> Очистить все данные
                        </button>
                        
                        <button type="button" class="btn btn-secondary" onclick="exportBeforeDelete()" 
                                style="background: rgba(255, 71, 87, 0.2); border-color: var(--error-color); color: var(--error-color);">
                            <i class="fas fa-user-slash"></i> Удалить аккаунт
                        </button>
                    </div>
                    
                    <div id="deleteConfirm" style="display: none; margin-top: 20px; padding: 20px; background: rgba(255, 71, 87, 0.1); border-radius: 10px;">
                        <p style="color: var(--error-color); margin-bottom: 15px;">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Вы уверены, что хотите удалить аккаунт? Это действие необратимо!
                        </p>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="btn btn-secondary" onclick="cancelDelete()">
                                Отмена
                            </button>
                            <button type="button" class="btn" onclick="deleteAccount()" 
                                    style="background: var(--error-color); color: white;">
                                Да, удалить аккаунт
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <footer class="cosmic-footer">
            <p>Cosmic Travel Planner &copy; 2023 | Профиль пользователя</p>
        </footer>
    </div>
    
    <script src="js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Переключение вкладок
            const tabs = document.querySelectorAll('.form-tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Убираем активный класс у всех вкладок
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Добавляем активный класс текущей вкладке
                    this.classList.add('active');
                    document.getElementById(tabId + '-tab').classList.add('active');
                });
            });
            
            // Переключение видимости пароля
            document.querySelectorAll('.password-toggle').forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const passwordInput = document.getElementById(targetId);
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
            });
            
            // Загрузка аватара
            document.getElementById('avatar-upload').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 5 * 1024 * 1024) {
                        alert('Файл слишком большой. Максимальный размер: 5MB');
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const avatarCircle = document.querySelector('.avatar-circle');
                        avatarCircle.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;
                        
                        // Показываем уведомление
                        showNotification('Аватар обновлен! В реальном приложении он был бы сохранен на сервере.');
                    };
                    reader.readAsDataURL(file);
                }
            });
            
            // Валидация форм
            const profileForm = document.getElementById('profileForm');
            if (profileForm) {
                profileForm.addEventListener('submit', function(e) {
                    const username = document.getElementById('username').value;
                    if (username.length < 3) {
                        e.preventDefault();
                        alert('Имя пользователя должно содержать минимум 3 символа');
                        return false;
                    }
                });
            }
            
            const passwordForm = document.getElementById('passwordForm');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword && newPassword.length < 6) {
                        e.preventDefault();
                        alert('Новый пароль должен содержать минимум 6 символов');
                        return false;
                    }
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('Новые пароли не совпадают');
                        return false;
                    }
                });
            }
        });
        
        // Функции для опасной зоны
        function clearAllData() {
            if (confirm('Вы уверены, что хотите удалить все ваши поездки, места и заметки? Это действие нельзя отменить.')) {
                // В реальном приложении здесь был бы AJAX запрос
                showNotification('В демо-режиме данные не удаляются. В реальном приложении все данные были бы очищены.');
            }
        }
        
        function exportBeforeDelete() {
            document.getElementById('deleteConfirm').style.display = 'block';
        }
        
        function cancelDelete() {
            document.getElementById('deleteConfirm').style.display = 'none';
        }
        
        function deleteAccount() {
            if (confirm('ТОЧНО УДАЛИТЬ АККАУНТ? Все ваши данные будут безвозвратно удалены!')) {
                // В реальном приложении здесь был бы AJAX запрос
                showNotification('В демо-режиме аккаунт не удаляется. В реальном приложении аккаунт был бы удален.');
                document.getElementById('deleteConfirm').style.display = 'none';
            }
        }
        
        // Функция экспорта данных
        function exportData(format) {
            const data = {
                user: {
                    username: '<?php echo addslashes($user["username"]); ?>',
                    email: '<?php echo addslashes($user["email"]); ?>',
                    stats: <?php echo json_encode($user_stats); ?>
                },
                exported_at: new Date().toISOString()
            };
            
            let dataStr, mimeType, fileName;
            
            if (format === 'json') {
                dataStr = JSON.stringify(data, null, 2);
                mimeType = 'application/json';
                fileName = 'profile-data.json';
            } else if (format === 'csv') {
                dataStr = `Пользователь,Email,Всего поездок,Завершено поездок,Мест,Заметок\n`;
                dataStr += `${data.user.username},${data.user.email},${data.user.stats.total_trips},${data.user.stats.completed_trips},${data.user.stats.total_places},${data.user.stats.total_notes}`;
                mimeType = 'text/csv';
                fileName = 'profile-data.csv';
            } else {
                // Для PDF просто показываем уведомление
                showNotification('Экспорт в PDF доступен в премиум версии!');
                return;
            }
            
            const blob = new Blob([dataStr], { type: mimeType });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            showNotification(`Данные экспортированы в формате ${format.toUpperCase()}`);
        }
        
        // Функция показа уведомления
        function showNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.innerHTML = `
                <i class="fas fa-check-circle"></i> ${message}
            `;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: var(--success-color);
                color: white;
                padding: 15px 20px;
                border-radius: 10px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                z-index: 1000;
                animation: slideIn 0.3s ease-out;
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out forwards';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
            
            // Добавляем стили анимации
            if (!document.querySelector('#notification-styles')) {
                const style = document.createElement('style');
                style.id = 'notification-styles';
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes slideOut {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            }
        }
    </script>
</body>
</html>