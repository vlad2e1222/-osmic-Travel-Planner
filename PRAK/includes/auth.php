<?php
require_once 'db.php';

class Auth {
    private $db;
    private $connected = false;
    
    public function __construct() {
        // Проверяем, создан ли объект базы данных
        global $db;
        
        if ($db && $db->isConnected()) {
            $this->db = $db;
            $this->connected = true;
        } else {
            $this->connected = false;
            // В режиме разработки выводим информацию
            if (defined('APP_URL') && strpos(APP_URL, 'localhost') !== false) {
                error_log("Auth: Database not connected. Working in demo mode.");
            }
        }
    }
    
    public function isConnected() {
        return $this->connected;
    }
    
    public function register($username, $email, $password) {
        if (!$this->connected) {
            // Режим демо: имитируем успешную регистрацию
            $_SESSION['user_id'] = 1;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['demo_mode'] = true;
            
            return ["success" => true, "message" => "Демо-регистрация успешна"];
        }
        
        try {
            // Проверка существования пользователя
            $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
            $check_stmt = $this->db->query($check_sql, [$username, $email]);
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                return ["success" => false, "message" => "Имя пользователя или email уже существуют"];
            }
            
            // Хеширование пароля
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Создание пользователя
            $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
            $stmt = $this->db->query($sql, [$username, $email, $hashed_password]);
            
            if ($stmt->affected_rows > 0) {
                // Автоматический вход после регистрации
                $_SESSION['user_id'] = $this->db->getLastInsertId();
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                return ["success" => true, "message" => "Регистрация успешна!"];
            }
            
            return ["success" => false, "message" => "Ошибка при регистрации"];
            
        } catch (Exception $e) {
            return ["success" => false, "message" => "Ошибка базы данных: " . $e->getMessage()];
        }
    }
    
    public function login($username, $password) {
        // Демо-аккаунт
        if ($username === 'admin' && $password === 'admin123') {
            $_SESSION['user_id'] = 1;
            $_SESSION['username'] = 'admin';
            $_SESSION['email'] = 'admin@example.com';
            $_SESSION['demo_mode'] = true;
            return ["success" => true, "message" => "Демо-вход выполнен"];
        }
        
        if (!$this->connected) {
            return ["success" => false, "message" => "База данных недоступна. Используйте демо-аккаунт: admin / admin123"];
        }
        
        try {
            $sql = "SELECT id, username, email, password FROM users WHERE username = ? OR email = ?";
            $stmt = $this->db->query($sql, [$username, $username]);
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    
                    return ["success" => true, "message" => "Вход выполнен успешно!"];
                }
            }
            
            return ["success" => false, "message" => "Неверные учетные данные"];
            
        } catch (Exception $e) {
            return ["success" => false, "message" => "Ошибка базы данных: " . $e->getMessage()];
        }
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function logout() {
        // Очищаем все переменные сессии
        $_SESSION = array();
        
        // Удаляем куки сессии
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Уничтожаем сессию
        session_destroy();
        
        // Перенаправляем на страницу входа
        header("Location: login.php");
        exit();
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email'],
                'demo_mode' => isset($_SESSION['demo_mode']) ? $_SESSION['demo_mode'] : false
            ];
        }
        return null;
    }
}

// Создаем глобальный объект аутентификации
$auth = new Auth();

// Для отладки
if (!$auth->isConnected()) {
    error_log("Auth object created in demo mode");
}
?>