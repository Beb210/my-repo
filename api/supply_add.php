<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Получение списка поставщиков
$suppliers = [];
try {
    $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name");
    $suppliers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении поставщиков: " . $e->getMessage());
}

// Получение списка товаров
$products = [];
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка при получении товаров: " . $e->getMessage());
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = (int)$_POST['supplier_id'];
    $expected_date = $_POST['expected_date'];
    $items = $_POST['items'] ?? [];
    
    // Валидация
    if (empty($supplier_id) {
        $error = 'Выберите поставщика';
    } elseif (empty($expected_date)) {
        $error = 'Укажите ожидаемую дату поставки';
    } elseif (empty($items)) {
        $error = 'Добавьте хотя бы один товар в поставку';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Создание поставки
            $stmt = $pdo->prepare("INSERT INTO supplies (supplier_id, expected_date, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$supplier_id, $expected_date]);
            $supply_id = $pdo->lastInsertId();
            
            // Добавление товаров в поставку
            $stmt = $pdo->prepare("INSERT INTO supply_items (supply_id, product_id, quantity) VALUES (?, ?, ?)");
            
            foreach ($items as $item) {
                if (!empty($item['product_id']) && !empty($item['quantity'])) {
                    $stmt->execute([$supply_id, $item['product_id'], $item['quantity']]);
                }
            }
            
            $pdo->commit();
            header('Location: supplies.php?success=Поставка успешно создана');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Ошибка при создании поставки: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая поставка - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h1><i class="fas fa-truck"></i> Новая поставка</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" class="mt-4">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="supplier_id" class="form-label">Поставщик *</label>
                        <select class="form-select" id="supplier_id" name="supplier_id" required>
                            <option value="">Выберите поставщика</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= $supplier['supplier_id'] ?>" 
                                    <?= isset($_POST['supplier_id']) && $_POST['supplier_id'] == $supplier['supplier_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($supplier['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="expected_date" class="form-label">Ожидаемая дата поставки *</label>
                        <input type="date" class="form-control" id="expected_date" name="expected_date" 
                               value="<?= htmlspecialchars($_POST['expected_date'] ?? '') ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="mb-4">
                <h5>Товары в поставке</h5>
                <div id="items-container">
                    <?php if (isset($_POST['items'])): ?>
                        <?php foreach ($_POST['items'] as $index => $item): ?>
                            <div class="row mb-2 item-row">
                                <div class="col-md-6">
                                    <select class="form-select" name="items[<?= $index ?>][product_id]" required>
                                        <option value="">Выберите товар</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?= $product['product_id'] ?>" 
                                                <?= $item['product_id'] == $product['product_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($product['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" class="form-control" name="items[<?= $index ?>][quantity]" 
                                           value="<?= htmlspecialchars($item['quantity'] ?? 1) ?>" min="1" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-danger remove-item">
                                        <i class="fas fa-trash"></i> Удалить
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="row mb-2 item-row">
                            <div class="col-md-6">
                                <select class="form-select" name="items[0][product_id]" required>
                                    <option value="">Выберите товар</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['product_id'] ?>">
                                            <?= htmlspecialchars($product['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" class="form-control" name="items[0][quantity]" value="1" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <button type="button" class="btn btn-danger remove-item">
                                    <i class="fas fa-trash"></i> Удалить
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <button type="button" id="add-item" class="btn btn-secondary mt-2">
                    <i class="fas fa-plus"></i> Добавить товар
                </button>
            </div>
            
            <button type="submit" class="btn btn-primary">Создать поставку</button>
            <a href="supplies.php" class="btn btn-secondary">Отмена</a>
        </form>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Добавление нового товара
            document.getElementById('add-item').addEventListener('click', function() {
                const container = document.getElementById('items-container');
                const index = container.querySelectorAll('.item-row').length;
                
                const newRow = document.createElement('div');
                newRow.className = 'row mb-2 item-row';
                newRow.innerHTML = `
                    <div class="col-md-6">
                        <select class="form-select" name="items[${index}][product_id]" required>
                            <option value="">Выберите товар</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= $product['product_id'] ?>">
                                    <?= htmlspecialchars($product['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="items[${index}][quantity]" value="1" min="1" required>
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-danger remove-item">
                            <i class="fas fa-trash"></i> Удалить
                        </button>
                    </div>
                `;
                
                container.appendChild(newRow);
            });
            
            // Удаление товара
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-item')) {
                    const row = e.target.closest('.item-row');
                    if (document.querySelectorAll('.item-row').length > 1) {
                        row.remove();
                    } else {
                        alert('Должен остаться хотя бы один товар');
                    }
                }
            });
        });
    </script>
</body>
</html>