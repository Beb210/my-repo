<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: supplies.php');
    exit;
}

$supply_id = (int)$_GET['id'];

// Получение информации о поставке
try {
    $stmt = $pdo->prepare("SELECT s.*, sp.name as supplier_name 
                           FROM supplies s
                           JOIN suppliers sp ON s.supplier_id = sp.supplier_id
                           WHERE s.supply_id = ?");
    $stmt->execute([$supply_id]);
    $supply = $stmt->fetch();
    
    if (!$supply) {
        header('Location: supplies.php');
        exit;
    }
    
    // Получение товаров в поставке
    $stmt = $pdo->prepare("SELECT si.*, p.name, p.price 
                           FROM supply_items si
                           JOIN products p ON si.product_id = p.product_id
                           WHERE si.supply_id = ?");
    $stmt->execute([$supply_id]);
    $items = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении поставки: " . $e->getMessage());
}

// Обновление статуса поставки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['new_status'];
    
    try {
        $pdo->beginTransaction();
        
        // Обновление статуса поставки
        $stmt = $pdo->prepare("UPDATE supplies SET status = ? WHERE supply_id = ?");
        $stmt->execute([$new_status, $supply_id]);
        
        // Если поставка доставлена, обновляем остатки товаров
        if ($new_status === 'delivered') {
            foreach ($items as $item) {
                $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
        }
        
        $pdo->commit();
        header('Location: supply_view.php?id=' . $supply_id . '&success=Статус поставки обновлен');
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Ошибка при обновлении статуса: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поставка #<?= $supply_id ?> - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-truck"></i> Поставка #<?= $supply_id ?></h1>
            <a href="supplies.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Назад к поставкам
            </a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Информация о поставке</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Поставщик:</strong> <?= htmlspecialchars($supply['supplier_name']) ?></p>
                        <p><strong>Ожидаемая дата:</strong> <?= date('d.m.Y', strtotime($supply['expected_date'])) ?></p>
                        <p><strong>Дата создания:</strong> <?= date('d.m.Y', strtotime($supply['created_at'])) ?></p>
                        
                        <form method="POST" class="mt-3">
                            <div class="d-flex align-items-center">
                                <label class="me-2"><strong>Статус:</strong></label>
                                <select name="new_status" class="form-select me-2" style="width: auto;">
                                    <option value="pending" <?= $supply['status'] === 'pending' ? 'selected' : '' ?>>Ожидается</option>
                                    <option value="delivered" <?= $supply['status'] === 'delivered' ? 'selected' : '' ?>>Доставлена</option>
                                    <option value="cancelled" <?= $supply['status'] === 'cancelled' ? 'selected' : '' ?>>Отменена</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-primary btn-sm">Обновить</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Состав поставки</h5>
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
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['name']) ?></td>
                                        <td><?= number_format($item['price'], 0, '', ' ') ?> ₽</td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽</td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr class="fw-bold">
                                        <td colspan="3">Итого:</td>
                                        <td>
                                            <?= number_format(array_reduce($items, function($sum, $item) {
                                                return $sum + ($item['price'] * $item['quantity']);
                                            }, 0), 0, '', ' ') ?> ₽
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>