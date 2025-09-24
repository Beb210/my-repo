<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Фильтрация заказов
$status_filter = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';

// Получение заказов
$orders = [];
try {
    $sql = "SELECT * FROM orders WHERE 1=1";
    $params = [];
    
    if ($status_filter) {
        $sql .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    if ($search_query) {
        $sql .= " AND (order_id LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)";
        $search_param = "%$search_query%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
    }
    
    $sql .= " ORDER BY order_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении заказов: " . $e->getMessage());
}

// Обновление статуса заказа
if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$new_status, $order_id]);
        header('Location: orders.php?success=Статус заказа обновлен');
        exit;
    } catch (PDOException $e) {
        die("Ошибка при обновлении статуса: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление заказами - FashionStore</title>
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
        <h1><i class="fas fa-shopping-bag"></i> Управление заказами</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>
        
        <div class="card mt-4">
            <div class="card-header">
                <form class="row g-3">
                    <div class="col-md-4">
                        <select class="form-select" name="status">
                            <option value="">Все статусы</option>
                            <option value="new" <?= $status_filter === 'new' ? 'selected' : '' ?>>Новые</option>
                            <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>В обработке</option>
                            <option value="shipped" <?= $status_filter === 'shipped' ? 'selected' : '' ?>>Отправленные</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Завершенные</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Отмененные</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" placeholder="Поиск по номеру или клиенту" 
                               value="<?= htmlspecialchars($search_query) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Применить</button>
                    </div>
                </form>
            </div>
            
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Номер</th>
                                <th>Клиент</th>
                                <th>Дата</th>
                                <th>Сумма</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?= $order['order_id'] ?></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= date('d.m.Y', strtotime($order['order_date'])) ?></td>
                                <td><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</td>
                                <td>
                                    <form method="POST" class="d-flex">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                        <select name="new_status" class="form-select form-select-sm me-2" 
                                                onchange="this.form.submit()">
                                            <option value="new" <?= $order['status'] === 'new' ? 'selected' : '' ?>>Новый</option>
                                            <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>В обработке</option>
                                            <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Отправлен</option>
                                            <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Завершен</option>
                                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Отменен</option>
                                        </select>
                                        <noscript>
                                            <button type="submit" name="update_status" class="btn btn-sm btn-primary">OK</button>
                                        </noscript>
                                    </form>
                                </td>
                                <td>
                                    <a href="order_view.php?id=<?= $order['order_id'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>