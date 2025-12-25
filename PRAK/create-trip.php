<?php
require_once 'includes/auth.php';

// Проверяем авторизацию
if (!isset($auth) || !$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getCurrentUser();
$isDemoMode = isset($user['demo_mode']) && $user['demo_mode'];

// Инициализация переменных
$error = '';
$success = '';
$trip_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$is_edit = $trip_id > 0;
$trip = null;

// Если редактируем существующую поездку
if ($is_edit && !$isDemoMode && isset($db) && $db->isConnected()) {
    try {
        $sql = "SELECT * FROM trips WHERE id = ? AND user_id = ?";
        $stmt = $db->query($sql, [$trip_id, $user['id']]);
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $trip = $result->fetch_assoc();
        } else {
            $error = "Поездка не найдена или у вас нет прав для ее редактирования";
            $is_edit = false;
        }
    } catch (Exception $e) {
        $error = "Ошибка загрузки данных: " . $e->getMessage();
    }
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $destination = trim($_POST['destination']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    
    // Валидация
    if (empty($title) || empty($destination) || empty($start_date) || empty($end_date)) {
        $error = "Заполните все обязательные поля";
    } elseif ($start_date > $end_date) {
        $error = "Дата начала не может быть позже даты окончания";
    } else {
        if ($isDemoMode) {
            // Демо-режим: сохраняем в сессии
            $demo_trips = isset($_SESSION['demo_trips']) ? $_SESSION['demo_trips'] : [];
            
            if ($is_edit) {
                // Обновляем существующую
                foreach ($demo_trips as &$demo_trip) {
                    if ($demo_trip['id'] == $trip_id) {
                        $demo_trip = [
                            'id' => $trip_id,
                            'title' => $title,
                            'destination' => $destination,
                            'start_date' => $start_date,
                            'end_date' => $end_date,
                            'description' => $description,
                            'status' => $status,
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        break;
                    }
                }
            } else {
                // Создаем новую
                $new_id = count($demo_trips) + 1;
                $demo_trips[] = [
                    'id' => $new_id,
                    'user_id' => $user['id'],
                    'title' => $title,
                    'destination' => $destination,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'description' => $description,
                    'status' => $status,
                    'cover_image' => 'default-trip.jpg',
                    'created_at' => date('Y-m-d H:i:s')
                ];
            }
            
            $_SESSION['demo_trips'] = $demo_trips;
            $success = $is_edit ? "Поездка обновлена!" : "Поездка создана!";
            header("Refresh: 1; url=dashboard.php");
            
        } elseif (isset($db) && $db->isConnected()) {
            try {
                if ($is_edit) {
                    // Обновление существующей поездки
                    $sql = "UPDATE trips SET 
                            title = ?, destination = ?, start_date = ?, end_date = ?, 
                            description = ?, status = ? 
                            WHERE id = ? AND user_id = ?";
                    $stmt = $db->query($sql, [
                        $title, $destination, $start_date, $end_date, 
                        $description, $status, $trip_id, $user['id']
                    ]);
                    
                    if ($stmt->affected_rows > 0) {
                        $success = "Поездка обновлена!";
                    } else {
                        $error = "Не удалось обновить поездку";
                    }
                } else {
                    // Создание новой поездки
                    $sql = "INSERT INTO trips (user_id, title, destination, start_date, end_date, description, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $db->query($sql, [
                        $user['id'], $title, $destination, $start_date, $end_date, 
                        $description, $status
                    ]);
                    
                    if ($stmt->affected_rows > 0) {
                        $success = "Поездка создана!";
                        $trip_id = $db->getLastInsertId();
                        $is_edit = true;
                    } else {
                        $error = "Не удалось создать поездку";
                    }
                }
                
                if ($success) {
                    header("Refresh: 1; url=view-trip.php?id=" . $trip_id);
                }
                
            } catch (Exception $e) {
                $error = "Ошибка базы данных: " . $e->getMessage();
            }
        } else {
            $error = "База данных недоступна. Работайте в демо-режиме.";
        }
    }
}

// Установка значений по умолчанию
$default_title = $trip ? $trip['title'] : '';
$default_destination = $trip ? $trip['destination'] : '';
$default_start_date = $trip ? $trip['start_date'] : date('Y-m-d');
$default_end_date = $trip ? $trip['end_date'] : date('Y-m-d', strtotime('+3 days'));
$default_description = $trip ? $trip['description'] : '';
$default_status = $trip ? $trip['status'] : 'planning';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Редактировать поездку' : 'Создать поездку'; ?> - Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .date-inputs {
            display: flex;
            gap: 20px;
        }
        
        .date-inputs .form-group {
            flex: 1;
        }
        
        .trip-preview {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
            border: 1px solid var(--border-color);
        }
        
        .trip-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .status-planning {
            background: rgba(255, 165, 2, 0.2);
            color: var(--warning-color);
        }
        
        .status-ongoing {
            background: rgba(76, 217, 100, 0.2);
            color: var(--success-color);
        }
        
        .status-completed {
            background: rgba(108, 99, 255, 0.2);
            color: var(--primary-color);
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }
        
        .char-counter {
            text-align: right;
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-top: 5px;
        }
        
        .location-suggestions {
            position: absolute;
            background: var(--darker-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            max-height: 200px;
            overflow-y: auto;
            width: 100%;
            z-index: 100;
            margin-top: 5px;
            display: none;
        }
        
        .location-suggestion {
            padding: 10px 15px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .location-suggestion:hover {
            background-color: rgba(108, 99, 255, 0.1);
        }
        
        .trip-duration {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="create-trip-page">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="container">
        <header class="dashboard-header">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-astronaut"></i>
                </div>
                <div>
                    <h2><?php echo $is_edit ? 'Редактировать поездку' : 'Создать новую поездку'; ?></h2>
                    <p>Заполните информацию о вашем путешествии</p>
                </div>
            </div>
            
            <nav class="main-nav">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-arrow-left"></i> Назад к поездкам
                </a>
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user"></i> Профиль
                </a>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </nav>
        </header>
        
        <main>
            <?php if ($isDemoMode): ?>
            <div class="alert alert-warning" style="margin-bottom: 20px; background: rgba(255, 165, 2, 0.1); border-color: #ffa502; color: #ffa502;">
                <i class="fas fa-exclamation-triangle"></i> 
                Работает демо-режим. Данные будут сохранены только в сессии.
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
                <p>Перенаправление...</p>
            </div>
            <?php endif; ?>
            
            <div class="cosmic-card">
                <form method="POST" action="" id="tripForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title">
                                <i class="fas fa-route"></i> Название поездки *
                            </label>
                            <input type="text" id="title" name="title" required 
                                   placeholder="Например: Отпуск в горах или Городское приключение"
                                   value="<?php echo htmlspecialchars($default_title); ?>"
                                   maxlength="100">
                            <div class="char-counter">
                                <span id="title-counter">0</span>/100 символов
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="destination">
                                <i class="fas fa-map-marker-alt"></i> Направление *
                            </label>
                            <input type="text" id="destination" name="destination" required 
                                   placeholder="Куда отправляемся? (город, страна, регион)"
                                   value="<?php echo htmlspecialchars($default_destination); ?>">
                            <div id="location-suggestions" class="location-suggestions"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">
                                <i class="fas fa-calendar-day"></i> Дата начала *
                            </label>
                            <input type="date" id="start_date" name="start_date" required 
                                   value="<?php echo $default_start_date; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">
                                <i class="fas fa-calendar-check"></i> Дата окончания *
                            </label>
                            <input type="date" id="end_date" name="end_date" required 
                                   value="<?php echo $default_end_date; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="trip-duration">
                        <i class="fas fa-clock"></i>
                        <span id="duration-display">Длительность: 0 дней</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">
                            <i class="fas fa-tasks"></i> Статус поездки
                        </label>
                        <select id="status" name="status" class="form-select">
                            <option value="planning" <?php echo $default_status == 'planning' ? 'selected' : ''; ?>>Планируется</option>
                            <option value="ongoing" <?php echo $default_status == 'ongoing' ? 'selected' : ''; ?>>В процессе</option>
                            <option value="completed" <?php echo $default_status == 'completed' ? 'selected' : ''; ?>>Завершено</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">
                            <i class="fas fa-align-left"></i> Описание поездки
                        </label>
                        <textarea id="description" name="description" rows="6" 
                                  placeholder="Расскажите о ваших планах, целях поездки, что хотите увидеть..."
                                  maxlength="2000"><?php echo htmlspecialchars($default_description); ?></textarea>
                        <div class="char-counter">
                            <span id="description-counter">0</span>/2000 символов
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-glow">
                            <i class="fas fa-save"></i> <?php echo $is_edit ? 'Сохранить изменения' : 'Создать поездку'; ?>
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Отмена
                        </a>
                        <?php if ($is_edit): ?>
                        <a href="view-trip.php?id=<?php echo $trip_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-eye"></i> Просмотр
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Предпросмотр поездки -->
            <div class="trip-preview cosmic-card" id="tripPreview">
                <div class="trip-preview-header">
                    <h3>Предпросмотр поездки</h3>
                    <span id="preview-status" class="status-badge status-planning">Планируется</span>
                </div>
                
                <div class="preview-content">
                    <h4 id="preview-title">Название поездки</h4>
                    <p><i class="fas fa-map-marker-alt"></i> <span id="preview-destination">Не указано</span></p>
                    <p><i class="fas fa-calendar-alt"></i> <span id="preview-dates">Даты не указаны</span></p>
                    <p><i class="fas fa-clock"></i> <span id="preview-duration">Длительность: 0 дней</span></p>
                    <div class="preview-description">
                        <p id="preview-description">Описание не добавлено</p>
                    </div>
                </div>
            </div>
            
            <!-- Быстрые шаблоны -->
            <div class="cosmic-card" style="margin-top: 30px;">
                <h3><i class="fas fa-magic"></i> Быстрые шаблоны</h3>
                <p class="text-muted">Используйте готовые шаблоны для быстрого создания поездки</p>
                
                <div class="templates-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary template-btn" data-template="beach">
                        <i class="fas fa-umbrella-beach"></i> Пляжный отдых
                    </button>
                    <button type="button" class="btn btn-secondary template-btn" data-template="city">
                        <i class="fas fa-city"></i> Городское приключение
                    </button>
                    <button type="button" class="btn btn-secondary template-btn" data-template="mountains">
                        <i class="fas fa-mountain"></i> Горный поход
                    </button>
                    <button type="button" class="btn btn-secondary template-btn" data-template="roadtrip">
                        <i class="fas fa-road"></i> Автопутешествие
                    </button>
                    <button type="button" class="btn btn-secondary template-btn" data-template="cultural">
                        <i class="fas fa-landmark"></i> Культурный тур
                    </button>
                </div>
            </div>
        </main>
        
        <footer class="cosmic-footer">
            <p>Cosmic Travel Planner &copy; 2023 | Создание удивительных путешествий</p>
        </footer>
    </div>
    
    <script src="js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Элементы формы
            const titleInput = document.getElementById('title');
            const destinationInput = document.getElementById('destination');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const statusSelect = document.getElementById('status');
            const descriptionInput = document.getElementById('description');
            const locationSuggestions = document.getElementById('location-suggestions');
            
            // Элементы предпросмотра
            const previewTitle = document.getElementById('preview-title');
            const previewDestination = document.getElementById('preview-destination');
            const previewDates = document.getElementById('preview-dates');
            const previewDuration = document.getElementById('preview-duration');
            const previewDescription = document.getElementById('preview-description');
            const previewStatus = document.getElementById('preview-status');
            const durationDisplay = document.getElementById('duration-display');
            
            // Счетчики символов
            const titleCounter = document.getElementById('title-counter');
            const descriptionCounter = document.getElementById('description-counter');
            
            // Популярные направления для подсказок
            const popularDestinations = [
                'Париж, Франция', 'Лондон, Великобритания', 'Нью-Йорк, США', 'Токио, Япония',
                'Бали, Индонезия', 'Барселона, Испания', 'Рим, Италия', 'Прага, Чехия',
                'Стамбул, Турция', 'Дубай, ОАЭ', 'Киев, Украина', 'Москва, Россия',
                'Санкт-Петербург, Россия', 'Алматы, Казахстан', 'Минск, Беларусь',
                'Сочи, Россия', 'Крым, Россия', 'Алтай, Россия', 'Байкал, Россия',
                'Казань, Россия', 'Владивосток, Россия', 'Калининград, Россия'
            ];
            
            // Инициализация счетчиков
            titleCounter.textContent = titleInput.value.length;
            descriptionCounter.textContent = descriptionInput.value.length;
            
            // Обновление предпросмотра
            function updatePreview() {
                // Название
                previewTitle.textContent = titleInput.value || 'Название поездки';
                
                // Направление
                previewDestination.textContent = destinationInput.value || 'Не указано';
                
                // Даты
                if (startDateInput.value && endDateInput.value) {
                    const startDate = new Date(startDateInput.value);
                    const endDate = new Date(endDateInput.value);
                    
                    const formatDate = (date) => {
                        return date.toLocaleDateString('ru-RU', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        });
                    };
                    
                    previewDates.textContent = formatDate(startDate) + ' - ' + formatDate(endDate);
                    
                    // Длительность
                    const timeDiff = endDate.getTime() - startDate.getTime();
                    const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                    previewDuration.textContent = `Длительность: ${daysDiff} дней`;
                    durationDisplay.textContent = `Длительность: ${daysDiff} дней`;
                } else {
                    previewDates.textContent = 'Даты не указаны';
                    previewDuration.textContent = 'Длительность: 0 дней';
                    durationDisplay.textContent = 'Длительность: 0 дней';
                }
                
                // Статус
                const status = statusSelect.value;
                const statusText = {
                    'planning': 'Планируется',
                    'ongoing': 'В процессе',
                    'completed': 'Завершено'
                };
                
                previewStatus.textContent = statusText[status];
                previewStatus.className = `status-badge status-${status}`;
                
                // Описание
                previewDescription.textContent = descriptionInput.value || 'Описание не добавлено';
                
                // Счетчики
                titleCounter.textContent = titleInput.value.length;
                descriptionCounter.textContent = descriptionInput.value.length;
            }
            
            // Показ подсказок для направления
            function showLocationSuggestions() {
                const value = destinationInput.value.toLowerCase();
                
                if (!value) {
                    locationSuggestions.style.display = 'none';
                    return;
                }
                
                const filtered = popularDestinations.filter(dest => 
                    dest.toLowerCase().includes(value)
                );
                
                if (filtered.length === 0) {
                    locationSuggestions.style.display = 'none';
                    return;
                }
                
                locationSuggestions.innerHTML = filtered.map(dest => 
                    `<div class="location-suggestion" data-destination="${dest}">${dest}</div>`
                ).join('');
                
                locationSuggestions.style.display = 'block';
                
                // Добавляем обработчики для подсказок
                const suggestions = locationSuggestions.querySelectorAll('.location-suggestion');
                suggestions.forEach(suggestion => {
                    suggestion.addEventListener('click', function() {
                        destinationInput.value = this.getAttribute('data-destination');
                        locationSuggestions.style.display = 'none';
                        updatePreview();
                    });
                });
            }
            
            // Шаблоны поездок
            const templates = {
                beach: {
                    title: 'Отпуск на море',
                    destination: 'Бали, Индонезия',
                    description: 'Расслабляющий отдых на пляже, серфинг, сноркелинг и красивые закаты.',
                    status: 'planning'
                },
                city: {
                    title: 'Городское приключение',
                    destination: 'Париж, Франция',
                    description: 'Исследование музеев, достопримечательностей, кафе и шоппинг в городе любви.',
                    status: 'planning'
                },
                mountains: {
                    title: 'Горный поход',
                    destination: 'Алтай, Россия',
                    description: 'Походы по горным тропам, палаточный лагерь, созерцание природы и звездного неба.',
                    status: 'planning'
                },
                roadtrip: {
                    title: 'Автопутешествие',
                    destination: 'Крым, Россия',
                    description: 'Путешествие на машине вдоль побережья, посещение разных городов и пляжей.',
                    status: 'planning'
                },
                cultural: {
                    title: 'Культурный тур',
                    destination: 'Санкт-Петербург, Россия',
                    description: 'Посещение музеев, театров, исторических мест и архитектурных достопримечательностей.',
                    status: 'planning'
                }
            };
            
            // Обработчики событий
            titleInput.addEventListener('input', updatePreview);
            destinationInput.addEventListener('input', function() {
                updatePreview();
                showLocationSuggestions();
            });
            startDateInput.addEventListener('change', updatePreview);
            endDateInput.addEventListener('change', updatePreview);
            statusSelect.addEventListener('change', updatePreview);
            descriptionInput.addEventListener('input', updatePreview);
            
            // Закрытие подсказок при клике вне
            document.addEventListener('click', function(e) {
                if (!destinationInput.contains(e.target) && !locationSuggestions.contains(e.target)) {
                    locationSuggestions.style.display = 'none';
                }
            });
            
            // Обработчики для шаблонов
            document.querySelectorAll('.template-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const template = templates[this.getAttribute('data-template')];
                    
                    if (template) {
                        titleInput.value = template.title;
                        destinationInput.value = template.destination;
                        descriptionInput.value = template.description;
                        statusSelect.value = template.status;
                        
                        // Устанавливаем даты: через месяц на 7 дней
                        const startDate = new Date();
                        startDate.setMonth(startDate.getMonth() + 1);
                        const endDate = new Date(startDate);
                        endDate.setDate(endDate.getDate() + 6);
                        
                        startDateInput.value = startDate.toISOString().split('T')[0];
                        endDateInput.value = endDate.toISOString().split('T')[0];
                        
                        updatePreview();
                        
                        // Прокрутка к верху формы
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        
                        // Показываем уведомление
                        showNotification('Шаблон применен! Настройте даты и другие параметры по своему вкусу.');
                    }
                });
            });
            
            // Проверка дат при отправке формы
            document.getElementById('tripForm').addEventListener('submit', function(e) {
                if (startDateInput.value > endDateInput.value) {
                    e.preventDefault();
                    alert('Дата начала не может быть позже даты окончания!');
                    startDateInput.focus();
                }
            });
            
            // Инициализация предпросмотра
            updatePreview();
            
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
                const style = document.createElement('style');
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
            
            // Автозаполнение для быстрого создания
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('quick') === 'true') {
                // Устанавливаем значения для быстрого создания
                const today = new Date();
                const nextWeek = new Date(today);
                nextWeek.setDate(nextWeek.getDate() + 7);
                
                startDateInput.value = today.toISOString().split('T')[0];
                endDateInput.value = nextWeek.toISOString().split('T')[0];
                
                updatePreview();
                
                // Показываем подсказку
                setTimeout(() => {
                    showNotification('Быстрая форма создана! Заполните название и направление.');
                }, 500);
            }
        });
    </script>
</body>
</html>