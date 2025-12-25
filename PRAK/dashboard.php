<?php
require_once 'includes/auth.php';

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getCurrentUser();

// Получение поездок пользователя
require_once 'includes/db.php';
$conn = $db->getConnection();

$user_id = $user['id'];
$sql = "SELECT * FROM trips WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$trips = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои путешествия - Cosmic Travel Planner</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard">
    <div class="stars"></div>
    <div class="twinkling"></div>
    
    <div class="container">
        <header class="dashboard-header">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-astronaut"></i>
                </div>
                <div>
                    <h2>Добро пожаловать, <?php echo htmlspecialchars($user['username']); ?>!</h2>
                    <p>Ваши космические путешествия</p>
                </div>
            </div>
            
            <nav class="main-nav">
                <a href="create-trip.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Новая поездка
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
            <div class="section-header">
                <h3>Мои путешествия</h3>
                <div class="trip-filters">
                    <button class="btn btn-small trip-filter active" data-filter="all">Все</button>
                    <button class="btn btn-small trip-filter" data-filter="planning">Планируемые</button>
                    <button class="btn btn-small trip-filter" data-filter="ongoing">Текущие</button>
                    <button class="btn btn-small trip-filter" data-filter="completed">Завершенные</button>
                </div>
            </div>
            
            <div class="trip-grid">
                <?php if ($trips->num_rows > 0): ?>
                    <?php while($trip = $trips->fetch_assoc()): ?>
                        <div class="trip-card cosmic-card">
                            <div class="trip-cover">
                                <span class="trip-status status-<?php echo $trip['status']; ?>">
                                    <?php 
                                    $statusLabels = [
                                        'planning' => 'Планируется',
                                        'ongoing' => 'В процессе',
                                        'completed' => 'Завершено'
                                    ];
                                    echo $statusLabels[$trip['status']];
                                    ?>
                                </span>
                            </div>
                            
                            <div class="trip-content">
                                <h4><?php echo htmlspecialchars($trip['title']); ?></h4>
                                <p><?php echo htmlspecialchars($trip['destination']); ?></p>
                                
                                <div class="trip-meta">
                                    <span>
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo date('d.m.Y', strtotime($trip['start_date'])); ?> - 
                                        <?php echo date('d.m.Y', strtotime($trip['end_date'])); ?>
                                    </span>
                                    <span>
                                        <i class="far fa-clock"></i>
                                        <?php 
                                        $start = new DateTime($trip['start_date']);
                                        $end = new DateTime($trip['end_date']);
                                        $interval = $start->diff($end);
                                        echo $interval->days + 1 . ' дн.';
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="trip-actions">
                                    <a href="view-trip.php?id=<?php echo $trip['id']; ?>" class="btn btn-small btn-primary">
                                        <i class="fas fa-eye"></i> Просмотр
                                    </a>
                                    <a href="create-trip.php?edit=<?php echo $trip['id']; ?>" class="btn btn-small btn-secondary">
                                        <i class="fas fa-edit"></i> Редактировать
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state cosmic-card">
                        <i class="fas fa-suitcase-rolling"></i>
                        <h3>У вас еще нет поездок</h3>
                        <p>Создайте свое первое космическое путешествие!</p>
                        <a href="create-trip.php" class="btn btn-primary btn-glow">
                            <i class="fas fa-rocket"></i> Создать поездку
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="quick-actions cosmic-card">
                <h3>Быстрые действия</h3>
                <div class="actions-grid">
                    <a href="create-trip.php" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Новая поездка</span>
                    </a>
                    <a href="#" class="action-card">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Мои маршруты</span>
                    </a>
                    <a href="#" class="action-card">
                        <i class="fas fa-landmark"></i>
                        <span>Избранные места</span>
                    </a>
                    <a href="#" class="action-card">
                        <i class="fas fa-share-alt"></i>
                        <span>Поделиться</span>
                    </a>
                </div>
            </div>
        </main>
        
        <footer class="cosmic-footer">
            <p>Cosmic Travel Planner &copy; 2023 | Вы вошли как <?php echo htmlspecialchars($user['username']); ?></p>
        </footer>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>