<?php
require_once 'includes/auth.php';

// Проверяем авторизацию
if (!isset($auth) || !$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getCurrentUser();
$isDemoMode = isset($user['demo_mode']) && $user['demo_mode'];

// Получаем ID поездки
$trip_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$trip_id) {
    header("Location: dashboard.php");
    exit();
}

$trip = null;
$places = [];
$routes = [];
$notes = [];

// Загружаем данные в зависимости от режима
if ($isDemoMode) {
    // Демо-режим: данные из сессии
    $demo_trips = isset($_SESSION['demo_trips']) ? $_SESSION['demo_trips'] : [];
    
    foreach ($demo_trips as $demo_trip) {
        if ($demo_trip['id'] == $trip_id) {
            $trip = $demo_trip;
            break;
        }
    }
    
    // Если поездка не найдена, создаем демо-поездку
    if (!$trip) {
        $trip = [
            'id' => $trip_id,
            'title' => 'Демо-поездка в Париж',
            'destination' => 'Париж, Франция',
            'start_date' => date('Y-m-d', strtotime('+1 month')),
            'end_date' => date('Y-m-d', strtotime('+1 month +6 days')),
            'description' => 'Пример поездки для демонстрации возможностей планировщика.',
            'status' => 'planning',
            'cover_image' => 'default-trip.jpg'
        ];
    }
    
    // Демо-места
    $places = [
        [
            'id' => 1,
            'name' => 'Эйфелева башня',
            'address' => 'Champ de Mars, 5 Avenue Anatole France, Paris',
            'visit_date' => date('Y-m-d', strtotime('+1 month')),
            'visit_time' => '10:00:00',
            'category' => 'attraction',
            'notes' => 'Купить билеты онлайн заранее'
        ],
        [
            'id' => 2,
            'name' => 'Лувр',
            'address' => 'Rue de Rivoli, Paris',
            'visit_date' => date('Y-m-d', strtotime('+1 month +1 day')),
            'visit_time' => '14:00:00',
            'category' => 'attraction',
            'notes' => 'Посетить Мону Лизу'
        ],
        [
            'id' => 3,
            'name' => 'Кафе de Flore',
            'address' => '172 Boulevard Saint-Germain, Paris',
            'visit_date' => date('Y-m-d', strtotime('+1 month +2 day')),
            'visit_time' => '12:00:00',
            'category' => 'restaurant',
            'notes' => 'Знаменитое историческое кафе'
        ]
    ];
    
    // Демо-маршруты
    $routes = [
        [
            'id' => 1,
            'day_number' => 1,
            'description' => 'Прилет в Париж, заселение в отель, прогулка по Монмартру'
        ],
        [
            'id' => 2,
            'day_number' => 2,
            'description' => 'Экскурсия по Лувру, прогулка по Сене, ужин в ресторане'
        ],
        [
            'id' => 3,
            'day_number' => 3,
            'description' => 'Посещение Эйфелевой башни, катание на кораблике по Сене'
        ]
    ];
    
    // Демо-заметки
    $notes = [
        [
            'id' => 1,
            'title' => 'Важная информация',
            'content' => 'Не забыть адаптер для розеток и взять с собой паспорт.',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'title' => 'Список покупок',
            'content' => 'Купить сувениры: магнитики, открытки, местные сладости.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ]
    ];
    
} elseif (isset($db) && $db->isConnected()) {
    // Реальный режим: данные из базы
    try {
        // Поездка
        $sql = "SELECT * FROM trips WHERE id = ? AND user_id = ?";
        $stmt = $db->query($sql, [$trip_id, $user['id']]);
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $trip = $result->fetch_assoc();
        }
        
        if ($trip) {
            // Места
            $sql = "SELECT * FROM places WHERE trip_id = ? ORDER BY visit_date, visit_time";
            $stmt = $db->query($sql, [$trip_id]);
            $places_result = $stmt->get_result();
            $places = [];
            while ($row = $places_result->fetch_assoc()) {
                $places[] = $row;
            }
            
            // Маршруты
            $sql = "SELECT * FROM routes WHERE trip_id = ? ORDER BY day_number";
            $stmt = $db->query($sql, [$trip_id]);
            $routes_result = $stmt->get_result();
            $routes = [];
            while ($row = $routes_result->fetch_assoc()) {
                $routes[] = $row;
            }
            
            // Заметки
            $sql = "SELECT * FROM notes WHERE trip_id = ? ORDER BY created_at DESC";
            $stmt = $db->query($sql, [$trip_id]);
            $notes_result = $stmt->get_result();
            $notes = [];
            while ($row = $notes_result->fetch_assoc()) {
                $notes[] = $row;
            }
        }
        
    } catch (Exception $e) {
        $error = "Ошибка загрузки данных: " . $e->getMessage();
    }
}

// Если поездка не найдена
if (!$trip) {
    header("Location: dashboard.php");
    exit();
}

// Рассчитываем длительность поездки
$start_date = new DateTime($trip['start_date']);
$end_date = new DateTime($trip['end_date']);
$duration = $start_date->diff($end_date)->days + 1;

// Статус поездки
$status_labels = [
    'planning' => 'Планируется',
    'ongoing' => 'В процессе',
    'completed' => 'Завершено'
];

$status_colors = [
    'planning' => 'warning',
    'ongoing' => 'success',
    'completed' => 'primary'
];

// Категории мест
$category_icons = [
    'attraction' => 'fa-landmark',
    'restaurant' => 'fa-utensils',
    'hotel' => 'fa-hotel',
    'transport' => 'fa-bus',
    'other' => 'fa-map-marker-alt'
];

$category_labels = [
    'attraction' => 'Достопримечательность',
    'restaurant' => 'Ресторан',
    'hotel' => 'Отель',
    'transport' => 'Транспорт',
    'other' => 'Другое'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($trip['title']); ?> - Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .trip-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 20px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            min-height: 200px;
        }
        
        .trip-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><circle cx="50" cy="50" r="40" fill="none" stroke="white" stroke-opacity="0.1" stroke-width="2"/></svg>');
            background-size: cover;
        }
        
        .trip-title {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .trip-destination {
            font-size: 1.5rem;
            opacity: 0.9;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        .trip-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
            position: relative;
            z-index: 1;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(5px);
        }
        
        .trip-actions {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 2;
        }
        
        .trip-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .trip-content {
                grid-template-columns: 1fr;
            }
        }
        
        .trip-section {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border: 1px solid var(--border-color);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.3rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .places-list, .routes-list, .notes-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .place-card, .route-card, .note-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 15px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .place-card:hover, .route-card:hover, .note-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .place-header, .note-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .place-category {
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            background: rgba(108, 99, 255, 0.2);
            color: var(--primary-color);
        }
        
        .place-time {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .route-day {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .day-number {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            flex-shrink: 0;
        }
        
        .note-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 0.9rem;
        }
        
        .trip-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border: 1px solid var(--border-color);
        }
        
        .stat-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .progress-ring {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
        }
        
        .progress-ring-circle {
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--border-color);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
            padding-bottom: 20px;
        }
        
        .timeline-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -25px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary-color);
            border: 2px solid var(--card-bg);
        }
        
        .timeline-date {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .add-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 15px;
            background: rgba(108, 99, 255, 0.1);
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            color: var(--text-color);
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            justify-content: center;
        }
        
        .add-btn:hover {
            background: rgba(108, 99, 255, 0.2);
            border-color: var(--primary-color);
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
    </style>
</head>
<body class="trip-page">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="container">
        <!-- Шапка поездки -->
        <div class="trip-header">
            <div class="trip-actions">
                <a href="dashboard.php" class="btn btn-secondary" style="background: rgba(255,255,255,0.2);">
                    <i class="fas fa-arrow-left"></i> Назад
                </a>
                <a href="create-trip.php?edit=<?php echo $trip_id; ?>" class="btn btn-secondary" style="background: rgba(255,255,255,0.2);">
                    <i class="fas fa-edit"></i> Редактировать
                </a>
            </div>
            
            <h1 class="trip-title"><?php echo htmlspecialchars($trip['title']); ?></h1>
            <p class="trip-destination">
                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($trip['destination']); ?>
            </p>
            
            <div class="trip-meta">
                <div class="meta-item">
                    <i class="fas fa-calendar-day"></i>
                    <span><?php echo date('d.m.Y', strtotime($trip['start_date'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar-check"></i>
                    <span><?php echo date('d.m.Y', strtotime($trip['end_date'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span><?php echo $duration; ?> дней</span>
                </div>
                <div class="meta-item">
                    <span class="status-badge status-<?php echo $trip['status']; ?>">
                        <?php echo $status_labels[$trip['status']]; ?>
                    </span>
                </div>
            </div>
        </div>
        
        <?php if ($isDemoMode): ?>
        <div class="alert alert-warning" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle"></i> 
            Работает демо-режим. Данные загружены из сессии.
        </div>
        <?php endif; ?>
        
        <!-- Статистика -->
        <div class="trip-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="stat-number"><?php echo count($places); ?></div>
                <div class="stat-label">Места для посещения</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-number"><?php echo count($routes); ?></div>
                <div class="stat-label">Дней маршрута</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="stat-number"><?php echo count($notes); ?></div>
                <div class="stat-label">Заметок</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-number">
                    <?php 
                    $total_days = $duration;
                    $planned_days = count($routes);
                    $progress = $total_days > 0 ? min(100, round(($planned_days / $total_days) * 100)) : 0;
                    echo $progress; 
                    ?>%
                </div>
                <div class="stat-label">Планирование</div>
            </div>
        </div>
        
        <!-- Основной контент -->
        <div class="trip-content">
            <!-- Левая колонка -->
            <div class="left-column">
                <!-- Описание -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-align-left"></i> Описание поездки
                        </h3>
                    </div>
                    <p><?php echo nl2br(htmlspecialchars($trip['description'] ?: 'Описание не добавлено')); ?></p>
                </div>
                
                <!-- Маршрут по дням -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-route"></i> Маршрут
                        </h3>
                        <button class="btn btn-small btn-primary" onclick="showAddRouteModal()">
                            <i class="fas fa-plus"></i> Добавить день
                        </button>
                    </div>
                    
                    <?php if (count($routes) > 0): ?>
                        <div class="routes-list">
                            <?php foreach ($routes as $route): ?>
                                <div class="route-card">
                                    <div class="route-day">
                                        <div class="day-number">День <?php echo $route['day_number']; ?></div>
                                        <div class="route-description">
                                            <?php echo nl2br(htmlspecialchars($route['description'])); ?>
                                        </div>
                                    </div>
                                    <div class="note-actions">
                                        <button class="btn btn-small btn-secondary" 
                                                onclick="editRoute(<?php echo $route['id']; ?>)">
                                            <i class="fas fa-edit"></i> Редактировать
                                        </button>
                                        <button class="btn btn-small btn-secondary" 
                                                onclick="deleteRoute(<?php echo $route['id']; ?>)">
                                            <i class="fas fa-trash"></i> Удалить
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-route"></i>
                            <p>Маршрут еще не составлен</p>
                            <button class="btn btn-primary" onclick="showAddRouteModal()">
                                <i class="fas fa-plus"></i> Создать первый день
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Заметки -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-sticky-note"></i> Заметки
                        </h3>
                        <button class="btn btn-small btn-primary" onclick="showAddNoteModal()">
                            <i class="fas fa-plus"></i> Новая заметка
                        </button>
                    </div>
                    
                    <?php if (count($notes) > 0): ?>
                        <div class="notes-list">
                            <?php foreach ($notes as $note): ?>
                                <div class="note-card">
                                    <div class="note-header">
                                        <h4><?php echo htmlspecialchars($note['title']); ?></h4>
                                        <span class="note-date">
                                            <?php echo date('d.m.Y', strtotime($note['created_at'])); ?>
                                        </span>
                                    </div>
                                    <p><?php echo nl2br(htmlspecialchars($note['content'])); ?></p>
                                    <div class="note-actions">
                                        <button class="btn btn-small btn-secondary" 
                                                onclick="editNote(<?php echo $note['id']; ?>)">
                                            <i class="fas fa-edit"></i> Редактировать
                                        </button>
                                        <button class="btn btn-small btn-secondary" 
                                                onclick="deleteNote(<?php echo $note['id']; ?>)">
                                            <i class="fas fa-trash"></i> Удалить
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-sticky-note"></i>
                            <p>Заметок пока нет</p>
                            <button class="btn btn-primary" onclick="showAddNoteModal()">
                                <i class="fas fa-plus"></i> Добавить первую заметку
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Правая колонка -->
            <div class="right-column">
                <!-- Места для посещения -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-map-marked-alt"></i> Места
                        </h3>
                        <button class="btn btn-small btn-primary" onclick="showAddPlaceModal()">
                            <i class="fas fa-plus"></i> Добавить
                        </button>
                    </div>
                    
                    <?php if (count($places) > 0): ?>
                        <div class="timeline">
                            <?php 
                            // Группируем места по датам
                            $places_by_date = [];
                            foreach ($places as $place) {
                                $date = $place['visit_date'];
                                if (!isset($places_by_date[$date])) {
                                    $places_by_date[$date] = [];
                                }
                                $places_by_date[$date][] = $place;
                            }
                            ksort($places_by_date);
                            ?>
                            
                            <?php foreach ($places_by_date as $date => $date_places): ?>
                                <div class="timeline-item">
                                    <div class="timeline-date">
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('d.m.Y', strtotime($date)); ?>
                                    </div>
                                    
                                    <?php foreach ($date_places as $place): ?>
                                        <div class="place-card" style="margin-bottom: 10px;">
                                            <div class="place-header">
                                                <h4 style="margin: 0;">
                                                    <i class="fas <?php echo $category_icons[$place['category']]; ?>"></i>
                                                    <?php echo htmlspecialchars($place['name']); ?>
                                                </h4>
                                                <span class="place-category">
                                                    <?php echo $category_labels[$place['category']]; ?>
                                                </span>
                                            </div>
                                            
                                            <?php if ($place['address']): ?>
                                            <p style="margin: 5px 0; font-size: 0.9rem; color: var(--text-muted);">
                                                <i class="fas fa-map-pin"></i> <?php echo htmlspecialchars($place['address']); ?>
                                            </p>
                                            <?php endif; ?>
                                            
                                            <?php if ($place['visit_time']): ?>
                                            <p class="place-time">
                                                <i class="far fa-clock"></i> 
                                                <?php echo substr($place['visit_time'], 0, 5); ?>
                                            </p>
                                            <?php endif; ?>
                                            
                                            <?php if ($place['notes']): ?>
                                            <p style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.1); border-radius: 5px; font-size: 0.9rem;">
                                                <?php echo nl2br(htmlspecialchars($place['notes'])); ?>
                                            </p>
                                            <?php endif; ?>
                                            
                                            <div class="note-actions">
                                                <button class="btn btn-small btn-secondary" 
                                                        onclick="editPlace(<?php echo $place['id']; ?>)">
                                                    <i class="fas fa-edit"></i> Редактировать
                                                </button>
                                                <button class="btn btn-small btn-secondary" 
                                                        onclick="deletePlace(<?php echo $place['id']; ?>)">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-map-marker-alt"></i>
                            <p>Места для посещения еще не добавлены</p>
                            <button class="btn btn-primary" onclick="showAddPlaceModal()">
                                <i class="fas fa-plus"></i> Добавить первое место
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Быстрые действия -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-bolt"></i> Быстрые действия
                        </h3>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="create-trip.php?edit=<?php echo $trip_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-edit"></i> Редактировать поездку
                        </a>
                        <button class="btn btn-secondary" onclick="printTrip()">
                            <i class="fas fa-print"></i> Распечатать план
                        </button>
                        <button class="btn btn-secondary" onclick="shareTrip()">
                            <i class="fas fa-share-alt"></i> Поделиться
                        </button>
                        <button class="btn btn-secondary" onclick="exportTrip()">
                            <i class="fas fa-download"></i> Экспорт
                        </button>
                    </div>
                </div>
                
                <!-- Информация о поездке -->
                <div class="trip-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-info-circle"></i> Информация
                        </h3>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div>
                            <strong>Статус:</strong>
                            <span class="status-badge status-<?php echo $trip['status']; ?>" style="margin-left: 10px;">
                                <?php echo $status_labels[$trip['status']]; ?>
                            </span>
                        </div>
                        
                        <div>
                            <strong>Дата создания:</strong><br>
                            <?php 
                            $created_at = isset($trip['created_at']) ? $trip['created_at'] : date('Y-m-d H:i:s');
                            echo date('d.m.Y H:i', strtotime($created_at)); 
                            ?>
                        </div>
                        
                        <div>
                            <strong>Дней до начала:</strong><br>
                            <?php 
                            $today = new DateTime();
                            $start = new DateTime($trip['start_date']);
                            $diff = $today->diff($start);
                            
                            if ($diff->invert) {
                                echo 'Поездка уже началась';
                            } elseif ($diff->days == 0) {
                                echo 'Поездка начинается сегодня!';
                            } else {
                                echo $diff->days . ' ' . getNumEnding($diff->days, ['день', 'дня', 'дней']);
                            }
                            
                            function getNumEnding($number, $endings) {
                                $cases = array(2, 0, 1, 1, 1, 2);
                                return $endings[($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)]];
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <footer class="cosmic-footer">
            <p>Cosmic Travel Planner &copy; 2023 | Поездка: <?php echo htmlspecialchars($trip['title']); ?></p>
        </footer>
    </div>
    
    <!-- Модальные окна -->
    <div id="addPlaceModal" class="modal" style="display: none;">
        <div class="modal-content cosmic-card" style="max-width: 500px;">
            <div class="modal-header">
                <h3><i class="fas fa-map-marker-alt"></i> Добавить место</h3>
                <button class="modal-close" onclick="closeModal('addPlaceModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="placeForm">
                    <input type="hidden" id="place_id" name="place_id" value="">
                    <input type="hidden" name="trip_id" value="<?php echo $trip_id; ?>">
                    
                    <div class="form-group">
                        <label for="place_name">Название места *</label>
                        <input type="text" id="place_name" name="name" required placeholder="Например: Эйфелева башня">
                    </div>
                    
                    <div class="form-group">
                        <label for="place_address">Адрес</label>
                        <input type="text" id="place_address" name="address" placeholder="Улица, дом, город">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="place_date">Дата посещения</label>
                            <input type="date" id="place_date" name="visit_date" value="<?php echo $trip['start_date']; ?>">
                        </div>
                        <div class="form-group">
                            <label for="place_time">Время</label>
                            <input type="time" id="place_time" name="visit_time">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="place_category">Категория</label>
                        <select id="place_category" name="category" class="form-select">
                            <option value="attraction">Достопримечательность</option>
                            <option value="restaurant">Ресторан/Кафе</option>
                            <option value="hotel">Отель/Жилье</option>
                            <option value="transport">Транспорт</option>
                            <option value="other">Другое</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="place_notes">Заметки</label>
                        <textarea id="place_notes" name="notes" rows="3" placeholder="Дополнительная информация..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addPlaceModal')">Отмена</button>
                <button class="btn btn-primary" onclick="savePlace()">Сохранить</button>
            </div>
        </div>
    </div>
    
    <div id="addRouteModal" class="modal" style="display: none;">
        <div class="modal-content cosmic-card" style="max-width: 500px;">
            <div class="modal-header">
                <h3><i class="fas fa-route"></i> Добавить день маршрута</h3>
                <button class="modal-close" onclick="closeModal('addRouteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="routeForm">
                    <input type="hidden" id="route_id" name="route_id" value="">
                    <input type="hidden" name="trip_id" value="<?php echo $trip_id; ?>">
                    
                    <div class="form-group">
                        <label for="route_day">День номер *</label>
                        <input type="number" id="route_day" name="day_number" required min="1" max="365" 
                               value="<?php echo count($routes) + 1; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="route_description">Описание дня *</label>
                        <textarea id="route_description" name="description" rows="5" required 
                                  placeholder="Опишите планы на этот день..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addRouteModal')">Отмена</button>
                <button class="btn btn-primary" onclick="saveRoute()">Сохранить</button>
            </div>
        </div>
    </div>
    
    <div id="addNoteModal" class="modal" style="display: none;">
        <div class="modal-content cosmic-card" style="max-width: 500px;">
            <div class="modal-header">
                <h3><i class="fas fa-sticky-note"></i> Новая заметка</h3>
                <button class="modal-close" onclick="closeModal('addNoteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="noteForm">
                    <input type="hidden" id="note_id" name="note_id" value="">
                    <input type="hidden" name="trip_id" value="<?php echo $trip_id; ?>">
                    
                    <div class="form-group">
                        <label for="note_title">Заголовок *</label>
                        <input type="text" id="note_title" name="title" required placeholder="Например: Важная информация">
                    </div>
                    
                    <div class="form-group">
                        <label for="note_content">Содержание *</label>
                        <textarea id="note_content" name="content" rows="6" required 
                                  placeholder="Напишите заметку..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addNoteModal')">Отмена</button>
                <button class="btn btn-primary" onclick="saveNote()">Сохранить</button>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
    <script>
        // Функции для работы с модальными окнами
        function showModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
                resetForm(modalId + 'Form');
            }
        }
        
        function resetForm(formId) {
            const form = document.getElementById(formId);
            if (form) {
                form.reset();
                const hiddenInputs = form.querySelectorAll('input[type="hidden"]');
                hiddenInputs.forEach(input => {
                    if (input.id.includes('_id')) {
                        input.value = '';
                    }
                });
            }
        }
        
        // Функции для работы с местами
        function showAddPlaceModal() {
            resetForm('placeForm');
            document.getElementById('placeForm').querySelector('h3').innerHTML = '<i class="fas fa-map-marker-alt"></i> Добавить место';
            showModal('addPlaceModal');
        }
        
        function editPlace(placeId) {
            // В реальном приложении здесь был бы AJAX запрос за данными места
            alert('В демо-режиме редактирование недоступно. В реальном приложении здесь будет форма редактирования.');
        }
        
        function deletePlace(placeId) {
            if (confirm('Вы уверены, что хотите удалить это место?')) {
                // В реальном приложении здесь был бы AJAX запрос на удаление
                alert('В демо-режиме удаление недоступно. В реальном приложении место будет удалено.');
            }
        }
        
        function savePlace() {
            const form = document.getElementById('placeForm');
            const formData = new FormData(form);
            
            // В реальном приложении здесь был бы AJAX запрос на сохранение
            alert('В демо-режиме сохранение недоступно. В реальном приложении данные будут сохранены.');
            closeModal('addPlaceModal');
        }
        
        // Функции для работы с маршрутами
        function showAddRouteModal() {
            resetForm('routeForm');
            document.getElementById('routeForm').querySelector('h3').innerHTML = '<i class="fas fa-route"></i> Добавить день маршрута';
            showModal('addRouteModal');
        }
        
        function editRoute(routeId) {
            alert('В демо-режиме редактирование недоступно. В реальном приложении здесь будет форма редактирования.');
        }
        
        function deleteRoute(routeId) {
            if (confirm('Вы уверены, что хотите удалить этот день маршрута?')) {
                alert('В демо-режиме удаление недоступно. В реальном приложении день будет удален.');
            }
        }
        
        function saveRoute() {
            alert('В демо-режиме сохранение недоступно. В реальном приложении данные будут сохранены.');
            closeModal('addRouteModal');
        }
        
        // Функции для работы с заметками
        function showAddNoteModal() {
            resetForm('noteForm');
            document.getElementById('noteForm').querySelector('h3').innerHTML = '<i class="fas fa-sticky-note"></i> Новая заметка';
            showModal('addNoteModal');
        }
        
        function editNote(noteId) {
            alert('В демо-режиме редактирование недоступно. В реальном приложении здесь будет форма редактирования.');
        }
        
        function deleteNote(noteId) {
            if (confirm('Вы уверены, что хотите удалить эту заметку?')) {
                alert('В демо-режиме удаление недоступно. В реальном приложении заметка будет удалена.');
            }
        }
        
        function saveNote() {
            alert('В демо-режиме сохранение недоступно. В реальном приложении данные будут сохранены.');
            closeModal('addNoteModal');
        }
        
        // Другие функции
        function printTrip() {
            window.print();
        }
        
        function shareTrip() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo htmlspecialchars($trip["title"]); ?>',
                    text: 'Посмотрите мою поездку в <?php echo htmlspecialchars($trip["destination"]); ?>',
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(window.location.href).then(() => {
                    alert('Ссылка на поездку скопирована в буфер обмена!');
                });
            }
        }
        
        function exportTrip() {
            const tripData = {
                title: '<?php echo addslashes($trip["title"]); ?>',
                destination: '<?php echo addslashes($trip["destination"]); ?>',
                dates: '<?php echo date("d.m.Y", strtotime($trip["start_date"])); ?> - <?php echo date("d.m.Y", strtotime($trip["end_date"])); ?>',
                description: '<?php echo addslashes($trip["description"]); ?>',
                places: <?php echo json_encode($places); ?>,
                routes: <?php echo json_encode($routes); ?>,
                notes: <?php echo json_encode($notes); ?>
            };
            
            const dataStr = JSON.stringify(tripData, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const exportFileDefaultName = 'поездка-<?php echo preg_replace("/[^a-zA-Z0-9]/", "-", $trip["title"]); ?>.json';
            
            const linkElement = document.createElement('a');
            linkElement.setAttribute('href', dataUri);
            linkElement.setAttribute('download', exportFileDefaultName);
            linkElement.click();
        }
        
        // Закрытие модальных окон при клике вне их
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    closeModal(modal.id);
                }
            });
        }
        
        // Добавляем стили для модальных окон
        const style = document.createElement('style');
        style.textContent = `
            .modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.8);
                justify-content: center;
                align-items: center;
            }
            
            .modal-content {
                background: var(--card-bg);
                padding: 0;
                max-width: 90%;
                max-height: 90%;
                overflow-y: auto;
            }
            
            .modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px;
                border-bottom: 1px solid var(--border-color);
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-footer {
                display: flex;
                justify-content: flex-end;
                gap: 10px;
                padding: 20px;
                border-top: 1px solid var(--border-color);
            }
            
            .modal-close {
                background: none;
                border: none;
                font-size: 1.5rem;
                color: var(--text-color);
                cursor: pointer;
                padding: 0;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .modal-close:hover {
                color: var(--primary-color);
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>