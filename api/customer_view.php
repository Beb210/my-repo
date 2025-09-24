<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: customers.php');
    exit;
}

$customer_id = (int)$_GET['id'];

// Получение информации о клиенте
try {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        header('Location: customers.php');
        exit;
    }
    
    // Получение заказов клиента
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC");
    $stmt->execute([$customer_id]);
    $orders = $stmt->fetchAll();
    
    // Получение общей суммы заказов
    $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE customer_id = ? AND status = 'completed'");
    $stmt->execute([$customer_id]);
    $total_spent = $stmt->fetchColumn() ?? 0;
} catch (PDOException $e) {
    die("Ошибка при получении данных клиента: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Клиент #<?= $customer_id ?> - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-user"></i> Клиент #<?= $customer_id ?></h1>
            <a href="customers.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Назад к клиентам
            </a>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Основная информация</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Имя:</strong> <?= htmlspecialchars($customer['name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($customer['email']) ?></p>
                        <p><strong>Телефон:</strong> <?= htmlspecialchars($customer['phone']) ?></p>
                        <p><strong>Адрес:</strong> <?= htmlspecialchars($customer['address']) ?></p>
                        <p><strong>Дата регистрации:</strong> <?= date('d.m.Y', strtotime($customer['created_at'])) ?></p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Статистика</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Всего заказов:</strong> <?= count($orders) ?></p>
                        <p><strong>Завершенных заказов:</strong> 
                            <?= count(array_filter($orders, fn($o) => $o['status'] === 'completed')) ?>
                        </p>
                        <p><strong>Общая сумма покупок:</strong> <?= number_format($total_spent, 0, '', ' ') ?> ₽</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">История заказов</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($orders)): ?>
                            <p>У клиента пока нет заказов</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Номер</th>
                                            <th>Дата</th>
                                            <th>Сумма</th>
                                            <th>Статус</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><a href="order_view.php?id=<?= $order['order_id'] ?>">#<?= $order['order_id'] ?></a></td>
                                            <td><?= date('d.m.Y', strtotime($order['order_date'])) ?></td>
                                            <td><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</td>
                                            <td>
                                                <?php 
                                                switch ($order['status']) {
                                                    case 'new': echo 'Новый'; break;
                                                    case 'processing': echo 'В обработке'; break;
                                                    case 'shipped': echo 'Отправлен'; break;
                                                    case 'completed': echo 'Завершен'; break;
                                                    case 'cancelled': echo 'Отменен'; break;
                                                    default: echo $order['status'];
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>