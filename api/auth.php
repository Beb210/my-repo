<?php
require_once 'config/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'register') {
            // Регистрация
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $password]);
                
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                echo json_encode(['success' => true, 'message' => 'Регистрация успешна!']);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Ошибка регистрации: ' . $e->getMessage()]);
            }
            
        } elseif ($action === 'login') {
            // Вход
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                echo json_encode(['success' => true, 'message' => 'Вход выполнен успешно!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Неверный email или пароль']);
            }
        } elseif ($action === 'logout') {
            // Выход
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Вы вышли из системы']);
        }
    }
}
?>