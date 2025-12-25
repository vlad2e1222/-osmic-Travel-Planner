<?php
require_once 'config.php';

class Database {
    private $conn;

    public function __construct() {
        try {
            // Подключение к MySQL на порту 3307
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            
            if ($this->conn->connect_error) {
                // Более информативное сообщение об ошибке
                $error_msg = "Ошибка подключения к базе данных: " . $this->conn->connect_error . "\n";
                $error_msg .= "Проверьте:\n";
                $error_msg .= "- Хост: " . DB_HOST . ":" . DB_PORT . "\n";
                $error_msg .= "- Пользователь: " . DB_USER . "\n";
                $error_msg .= "- База данных: " . DB_NAME . "\n";
                
                throw new Exception($error_msg);
            }
            
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            // Записываем ошибку в лог
            error_log($e->getMessage());
            
            // Создаем заглушку для разработки
            $this->conn = null;
        }
    }

    public function getConnection() {
        return $this->conn;
    }

    public function isConnected() {
        return $this->conn !== null && !$this->conn->connect_error;
    }

    public function query($sql, $params = []) {
        if (!$this->isConnected()) {
            throw new Exception("База данных не подключена");
        }
        
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса: " . $this->conn->error);
        }
        
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Ошибка выполнения запроса: " . $stmt->error);
        }
        
        return $stmt;
    }

    public function getLastInsertId() {
        return $this->conn ? $this->conn->insert_id : null;
    }
}

// Создаем глобальный объект базы данных
$db = new Database();

// Проверяем подключение и выводим сообщение в режиме разработки
if (!$db->isConnected()) {
    // В режиме разработки показываем предупреждение
    echo "<!-- Внимание: База данных не подключена. Проверьте настройки в config.php -->";
}
?>