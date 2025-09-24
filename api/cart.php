<?php
require_once 'config/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add') {
            // Добавление товара в корзину
            $product_id = (int)$_POST['product_id'];
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
            
            echo json_encode(['success' => true, 'cart_count' => array_sum($_SESSION['cart'])]);
            
        } elseif ($action === 'remove') {
            // Удаление товара из корзины
            $product_id = (int)$_POST['product_id'];
            
            if (isset($_SESSION['cart'][$product_id])) {
                unset($_SESSION['cart'][$product_id]);
            }
            
            echo json_encode(['success' => true, 'cart_count' => isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0]);
            
        } elseif ($action === 'update') {
            // Обновление количества товара
            $product_id = (int)$_POST['product_id'];
            $quantity = (int)$_POST['quantity'];
            
            if ($quantity > 0) {
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
            
            echo json_encode(['success' => true]);
            
        } elseif ($action === 'checkout' && isset($_SESSION['user_id'])) {
            // Оформление заказа
            try {
                $pdo->beginTransaction();
                
                // Создаем заказ
                $total = 0;
                $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN (" . implode(',', array_keys($_SESSION['cart'])) . ")");
                $stmt->execute();
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($products as $product) {
                    $total += $product['price'] * $_SESSION['cart'][$product['id']];
                }
                
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], $total]);
                $order_id = $pdo->lastInsertId();
                
                // Добавляем товары в заказ
                foreach ($products as $product) {
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$order_id, $product['id'], $_SESSION['cart'][$product['id']], $product['price']]);
                }
                
                $pdo->commit();
                unset($_SESSION['cart']);
                
                echo json_encode(['success' => true, 'order_id' => $order_id]);
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Ошибка оформления заказа: ' . $e->getMessage()]);
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Получение содержимого корзины
    $cart_items = [];
    $total = 0;
    
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN (" . implode(',', array_keys($_SESSION['cart'])) . ")");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as $product) {
            $quantity = $_SESSION['cart'][$product['id']];
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => $quantity,
                'subtotal' => $product['price'] * $quantity
            ];
            $total += $product['price'] * $quantity;
        }
    }
    
    echo json_encode(['cart_items' => $cart_items, 'total' => $total]);
}
?>