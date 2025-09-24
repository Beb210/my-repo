<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Поиск клиентов
$search_query = $_GET['search'] ?? '';

// Получение клиентов
$customers = [];
try {
    $sql = "SELECT * FROM customers";
    $params = [];
    
    if ($search_query) {
        $sql .= " WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?";
        $search_param = "%$search_query%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении клиентов: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление клиентами - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h1><i class="fas fa-users"></i> Управление клиентами</h1>
        
        <div class="card mt-4">
            <div class="card-header">
                <form class="row g-3">
                    <div class="col-md-10">
                        <input type="text" class="form-control" name="search" placeholder="Поиск по имени, email или телефону" 
                               value="<?= htmlspecialchars($search_query) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Найти</button> 
                        </div>
                </form>
            </div>
            
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Email</th>
                                <th>Телефон</th>
                                <th>Дата регистрации</th>
                                <th>Заказов</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?= $customer['customer_id'] ?></td>
                                <td><?= htmlspecialchars($customer['name']) ?></td>
                                <td><?= htmlspecialchars($customer['email']) ?></td>
                                <td><?= htmlspecialchars($customer['phone']) ?></td>
                                <td><?= date('d.m.Y', strtotime($customer['created_at'])) ?></td>
                                <td>
                                    <?php
                                    try {
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
                                        $stmt->execute([$customer['customer_id']]);
                                        echo $stmt->fetchColumn();
                                    } catch (PDOException $e) {
                                        echo '0';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="customer_view.php?id=<?= $customer['customer_id'] ?>" class="btn btn-sm btn-info">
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