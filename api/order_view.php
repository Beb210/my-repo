<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit;
}

$order_id = (int)$_GET['id'];

// Получение информации о заказе
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: orders.php');
        exit;
    }
    
    // Получение товаров в заказе
    $stmt = $pdo->prepare("SELECT oi.*, p.name, p.image 
                           FROM order_items oi 
                           JOIN products p ON oi.product_id = p.product_id 
                           WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении заказа: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заказ #<?= $order_id ?> - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .status-new { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-completed { background: #e2e3e5; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-shopping-bag"></i> Заказ #<?= $order_id ?></h1>
            <a href="orders.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Назад к заказам
            </a>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Информация о заказе</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Дата заказа:</strong> <?= date('d.m.Y H:i', strtotime($order['order_date'])) ?></p>
                        <p><strong>Статус:</strong> 
                            <span class="status status-<?= $order['status'] ?>">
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
                            </span>
                        </p>
                        <p><strong>Способ оплаты:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                        <p><strong>Способ доставки:</strong> <?= htmlspecialchars($order['shipping_method']) ?></p>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Информация о клиенте</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Имя:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email']) ?></p>
                        <p><strong>Телефон:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
                        <p><strong>Адрес:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Состав заказа</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Товар</th>
                                        <th>Цена</th>
                                        <th>Кол-во</th>
                                        <th>Сумма</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_items as $item): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($item['name']) ?>
                                            <?php if ($item['image']): ?>
                                                <div>
                                                    <img src="../uploads/<?= htmlspecialchars($item['image']) ?>" width="50">
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= number_format($item['price'], 0, '', ' ') ?> ₽</td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <div class="d-flex justify-content-between">
                                <span>Товары:</span>
                                <span><?= number_format($order['total_amount'] - $order['shipping_cost'], 0, '', ' ') ?> ₽</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Доставка:</span>
                                <span><?= number_format($order['shipping_cost'], 0, '', ' ') ?> ₽</span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                                <span>Итого:</span>
                                <span><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>