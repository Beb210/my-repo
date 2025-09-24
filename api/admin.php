<?php
// admin.php - Админ-панель интернет-магазина FashionStore

// Проверка авторизации администратора
session_start();
if (!isset($_SESSION['admin_logged_in']) {
    header('Location: login.php');
    exit;
}

// Подключение к базе данных
require_once 'config/db.php';

// Получение статистики для дашборда
$orders_today = 0;
$total_revenue = 0;
$new_customers = 0;
$low_stock_products = 0;

try {
    // Количество заказов за сегодня
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(order_date) = CURDATE()");
    $orders_today = $stmt->fetchColumn();
    
    // Общая выручка
    $stmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'");
    $total_revenue = $stmt->fetchColumn();
    
    // Новые клиенты за последнюю неделю
    $stmt = $pdo->query("SELECT COUNT(*) FROM customers WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $new_customers = $stmt->fetchColumn();
    
    // Товары с низким остатком
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity < 5");
    $low_stock_products = $stmt->fetchColumn();
} catch (PDOException $e) {
    // В случае ошибки просто продолжаем с нулевыми значениями
}

// Получение последних заказов
$recent_orders = [];
try {
    $stmt = $pdo->query("SELECT o.order_id, o.customer_name, o.total_amount, o.status, o.order_date 
                         FROM orders o 
                         ORDER BY o.order_date DESC 
                         LIMIT 5");
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Пропускаем ошибку
}

// Получение популярных товаров
$popular_products = [];
try {
    $stmt = $pdo->query("SELECT p.product_id, p.name, COUNT(oi.order_id) as sales 
                         FROM products p 
                         LEFT JOIN order_items oi ON p.product_id = oi.product_id 
                         GROUP BY p.product_id 
                         ORDER BY sales DESC 
                         LIMIT 5");
    $popular_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Пропускаем ошибку
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - FashionStore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a1a1a;
            --secondary: #f8f8f8;
            --accent: #e63946;
            --highlight: #457b9d;
            --text: #333333;
            --light-text: #777777;
            --border: #e0e0e0;
            --sidebar: #2b2d42;
            --sidebar-hover: #3a3d5d;
            --sidebar-active: #e63946;
            --success: #2a9d8f;
            --warning: #ffd166;
            --danger: #e63946;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--secondary);
            color: var(--text);
        }

        .sidebar {
            background: var(--sidebar);
            color: white;
            height: 100vh;
            position: fixed;
            width: 280px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .menu-item {
            padding: 12px 20px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .menu-item:hover {
            background: var(--sidebar-hover);
        }

        .menu-item.active {
            background: var(--sidebar-active);
        }

        .main-content {
            margin-left: 280px;
            padding: 20px;
        }

        .metric-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .metric-value {
            font-size: 24px;
            font-weight: 700;
        }

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-new { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-completed { background: #e2e3e5; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .alert-item {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 8px;
            border-left: 3px solid;
        }

        .alert-item.warning {
            background: rgba(255, 193, 7, 0.1);
            border-color: var(--warning);
        }

        .alert-item.danger {
            background: rgba(230, 57, 70, 0.1);
            border-color: var(--danger);
        }
    </style>
</head>
<body>
    <!-- Сайдбар -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>FashionStore</h2>
            <small>Админ-панель</small>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-item active">
                <i class="fas fa-tachometer-alt"></i> Дашборд
            </div>
            <div class="menu-item">
                <i class="fas fa-tshirt"></i> Товары
            </div>
            <div class="menu-item">
                <i class="fas fa-shopping-bag"></i> Заказы
            </div>
            <div class="menu-item">
                <i class="fas fa-truck"></i> Поставки
            </div>
            <div class="menu-item">
                <i class="fas fa-users"></i> Клиенты
            </div>
            <div class="menu-item">
                <i class="fas fa-sign-out-alt"></i> Выход
            </div>
        </div>
    </div>
    
    <!-- Основное содержимое -->
    <div class="main-content">
        <h1 class="mb-4"><i class="fas fa-tachometer-alt"></i> Дашборд</h1>
        
        <!-- Карточки с метриками -->
        <div class="row">
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?= number_format($total_revenue, 0, '', ' ') ?> ₽</div>
                    <div class="metric-label">Общая выручка</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?= $orders_today ?></div>
                    <div class="metric-label">Заказов сегодня</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?= $new_customers ?></div>
                    <div class="metric-label">Новых клиентов</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?= $low_stock_products ?></div>
                    <div class="metric-label">Товаров мало</div>
                </div>
            </div>
        </div>
        
        <!-- Последние заказы и оповещения -->
        <div class="row mt-4">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-clock"></i> Последние заказы</h5>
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
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars($order['order_id']) ?></td>
                                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                        <td><?= date('d.m.Y', strtotime($order['order_date'])) ?></td>
                                        <td><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</td>
                                        <td>
                                            <span class="status status-<?= $order['status'] ?>">
                                                <?= $this->getStatusText($order['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-star"></i> Популярные товары</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php foreach ($popular_products as $product): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($product['name']) ?>
                                <span class="badge bg-primary rounded-pill"><?= $product['sales'] ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-bell"></i> Оповещения</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert-item warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="alert-text"><?= $low_stock_products ?> товаров с низким остатком</div>
                        </div>
                        <?php if ($orders_today > 20): ?>
                        <div class="alert-item warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="alert-text">Высокая нагрузка - <?= $orders_today ?> заказов сегодня</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Функция для переключения между разделами
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function() {
                if (this.querySelector('.fa-sign-out-alt')) {
                    // Выход из системы
                    window.location.href = 'logout.php';
                    return;
                }
                
                // Удаляем активный класс у всех элементов
                document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                // Добавляем активный класс текущему элементу
                this.classList.add('active');
                
                // Здесь должна быть логика загрузки контента для выбранного раздела
                // В реальном приложении это может быть AJAX-запрос или перезагрузка страницы
            });
        });
    </script>
</body>
</html>

<?php
// Вспомогательная функция для получения текста статуса
function getStatusText($status) {
    switch ($status) {
        case 'new': return 'Новый';
        case 'processing': return 'В обработке';
        case 'shipped': return 'Отправлен';
        case 'completed': return 'Завершен';
        case 'cancelled': return 'Отменен';
        default: return $status;
    }
}
?>