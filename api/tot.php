<?php
// Параметры подключения к базе данных
$host = '127.0.0.1';
$dbname = 'fashionstore';
$username = 'root'; // Замените на реальное имя пользователя
$password = ''; // Замените на реальный пароль
$port = 3307; // Порт подключения

try {
    // Подключение к базе данных с указанием порта
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // SQL-запрос для получения данных о заказах с информацией о пользователе и товарах
    $sql = "
        SELECT 
            o.id as order_id,
            o.total_amount,
            o.status,
            o.created_at,
            u.username,
            u.email,
            u.phone,
            u.address,
            GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ' шт. - ', oi.price, ' руб.)')) as products,
            GROUP_CONCAT(p.name) as product_names,
            SUM(oi.quantity) as total_quantity
        FROM 
            orders o
        JOIN 
            users u ON o.user_id = u.id
        JOIN 
            order_items oi ON o.id = oi.order_id
        JOIN 
            products p ON oi.product_id = p.id
        GROUP BY 
            o.id
    ";
    
    $stmt = $pdo->query($sql);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Проверка наличия данных
    if (empty($orders)) {
        throw new Exception("Нет данных о заказах для экспорта");
    }

    // Преобразование данных в JSON
    $jsonData = json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    // Сохранение в файл
    $filename = 'orders_' . date('Y-m-d') . '.json';
    if (file_put_contents($filename, $jsonData) === false) {
        throw new Exception("Не удалось сохранить данные в файл");
    }
    
    echo "Данные о заказах успешно сохранены в файл $filename";
    
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
} catch (Exception $e) {
    die("Ошибка: " . $e->getMessage());
}
?>