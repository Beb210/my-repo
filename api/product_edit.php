<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$product = null;
$categories = ['Футболки', 'Джинсы', 'Верхняя одежда', 'Обувь', 'Шорты', 'Свитера', 'Рубашки'];

// Редактирование существующего товара
if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            header('Location: products.php');
            exit;
        }
    } catch (PDOException $e) {
        die("Ошибка при получении товара: " . $e->getMessage());
    }
}

// Сохранение товара
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float)str_replace(' ', '', $_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $stock = (int)$_POST['stock'] ?? 0;
    
    // Валидация
    if (empty($name) || empty($category) || $price <= 0) {
        $error = 'Заполните обязательные поля (название, категория, цена)';
    } else {
        try {
            // Обработка загрузки изображения
            $image = $product['image'] ?? '';
            if (!empty($_FILES['image']['name'])) {
                $uploadDir = '../uploads/';
                $uploadFile = $uploadDir . basename($_FILES['image']['name']);
                
                // Проверка и перемещение файла
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                    $image = basename($_FILES['image']['name']);
                } else {
                    $error = 'Ошибка загрузки изображения';
                }
            }
            
            if (!isset($error)) {
                if ($product) {
                    // Обновление существующего товара
                    $stmt = $pdo->prepare("UPDATE products SET 
                                          name = ?, category = ?, price = ?, description = ?, 
                                          stock_quantity = ?, image = ? 
                                          WHERE product_id = ?");
                    $stmt->execute([$name, $category, $price, $description, $stock, $image, $product['product_id']]);
                    $message = 'Товар успешно обновлен';
                } else {
                    // Добавление нового товара
                    $stmt = $pdo->prepare("INSERT INTO products 
                                          (name, category, price, description, stock_quantity, image) 
                                          VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $category, $price, $description, $stock, $image]);
                    $message = 'Товар успешно добавлен';
                }
                
                header('Location: products.php?success=' . urlencode($message));
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Ошибка при сохранении товара: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $product ? 'Редактирование' : 'Добавление' ?> товара - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h1><i class="fas fa-tshirt"></i> <?= $product ? 'Редактирование товара' : 'Добавление нового товара' ?></h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="mt-4">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="name" class="form-label">Название товара *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category" class="form-label">Категория *</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="">Выберите категорию</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat ?>" 
                                    <?= isset($product['category']) && $product['category'] === $cat ? 'selected' : '' ?>>
                                    <?= $cat ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price" class="form-label">Цена (₽) *</label>
                        <input type="text" class="form-control" id="price" name="price" 
                               value="<?= isset($product['price']) ? number_format($product['price'], 0, '', ' ') : '' ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Описание</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="stock" class="form-label">Количество на складе</label>
                        <input type="number" class="form-control" id="stock" name="stock" 
                               value="<?= $product['stock_quantity'] ?? 0 ?>" min="0">
                    </div>
                    
                    <div class="mb-3">
                        <label for="image" class="form-label">Изображение</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        
                        <?php if (isset($product['image']) && $product['image']): ?>
                            <div class="mt-2">
                                <img src="../uploads/<?= htmlspecialchars($product['image']) ?>" width="100" class="img-thumbnail">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="delete_image" id="delete_image">
                                    <label class="form-check-label" for="delete_image">Удалить изображение</label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="products.php" class="btn btn-secondary">Отмена</a>
        </form>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Форматирование цены при вводе
        document.getElementById('price').addEventListener('input', function(e) {
            let value = this.value.replace(/\s/g, '');
            if (value.length > 0) {
                this.value = parseInt(value).toLocaleString('ru-RU');
            }
        });
    </script>
</body>
</html>