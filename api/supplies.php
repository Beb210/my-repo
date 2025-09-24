<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Получение списка поставок
$supplies = [];
try {
    $stmt = $pdo->query("SELECT s.*, sp.name as supplier_name 
                         FROM supplies s
                         JOIN suppliers sp ON s.supplier_id = sp.supplier_id
                         ORDER BY s.expected_date DESC");
    $supplies = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении поставок: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление поставками - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-truck"></i> Управление поставками</h1>
            <a href="supply_add.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Новая поставка
            </a>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Номер</th>
                                <th>Поставщик</th>
                                <th>Ожидаемая дата</th>
                                <th>Статус</th>
                                <th>Дата создания</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($supplies as $supply): ?>
                            <tr>
                                <td>#<?= $supply['supply_id'] ?></td>
                                <td><?= htmlspecialchars($supply['supplier_name']) ?></td>
                                <td><?= date('d.m.Y', strtotime($supply['expected_date'])) ?></td>
                                <td>
                                    <?php 
                                    switch ($supply['status']) {
                                        case 'pending': echo 'Ожидается'; break;
                                        case 'delivered': echo 'Доставлена'; break;
                                        case 'cancelled': echo 'Отменена'; break;
                                        default: echo $supply['status'];
                                    }
                                    ?>
                                </td>
                                <td><?= date('d.m.Y', strtotime($supply['created_at'])) ?></td>
                                <td>
                                    <a href="supply_view.php?id=<?= $supply['supply_id'] ?>" class="btn btn-sm btn-info">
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