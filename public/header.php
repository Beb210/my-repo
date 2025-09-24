<?php if (!isset($_SESSION['admin_logged_in'])) return; ?>

<header class="bg-dark text-white p-3">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <h4>Админ-панель FashionStore</h4>
            <div>
                <span class="me-3">Вы вошли как: <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Администратор') ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </div>
        </div>
    </div>
</header>

<nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
    <div class="container">
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="admin.php"><i class="fas fa-tachometer-alt"></i> Дашборд</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php"><i class="fas fa-tshirt"></i> Товары</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="orders.php"><i class="fas fa-shopping-bag"></i> Заказы</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="customers.php"><i class="fas fa-users"></i> Клиенты</a>
                </li>
            </ul>
        </div>
    </div>
</nav>