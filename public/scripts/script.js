document.addEventListener('DOMContentLoaded', () => {
    // Общие элементы
    const apiBaseUrl = 'http://localhost:3000/api';
    const token = localStorage.getItem('token');
    const user = JSON.parse(localStorage.getItem('user'));
    
    // Инициализация корзины
    let cart = [];
    updateAuthUI();
    loadCart(); // Загружаем корзину с сервера при загрузке страницы

    // Обновление интерфейса в зависимости от авторизации
    function updateAuthUI() {
        const authElements = document.querySelectorAll('.auth-only');
        const unauthElements = document.querySelectorAll('.unauth-only');
        
        if (user) {
            authElements.forEach(el => el.style.display = 'block');
            unauthElements.forEach(el => el.style.display = 'none');
            
            const userInfoElement = document.getElementById('user-info');
            if (userInfoElement) {
                userInfoElement.innerHTML = `
                    <p>Добро пожаловать, ${user.username}!</p>
                    <button id="logout-btn" class="btn">Выйти</button>
                `;
            }
        } else {
            authElements.forEach(el => el.style.display = 'none');
            unauthElements.forEach(el => el.style.display = 'block');
        }
    }

    // Загрузка корзины с сервера
    async function loadCart() {
        try {
            if (!token) {
                cart = [];
                updateCartCount();
                return;
            }

            const response = await fetch(`${apiBaseUrl}/cart`, {
                headers: {
                    'Authorization': `Bearer ${token}`
                }
            });
            
            if (response.ok) {
                cart = await response.json();
                updateCartCount();
                if (window.location.pathname.includes('cart.html')) {
                    renderCart();
                }
            }
        } catch (error) {
            console.error('Ошибка загрузки корзины:', error);
        }
    }

    // Обновление счетчика корзины
    function updateCartCount() {
        const countElements = document.querySelectorAll('.cart-count');
        const total = cart.reduce((sum, item) => sum + item.quantity, 0);
        countElements.forEach(el => el.textContent = total);
    }

    // Показать/скрыть лоадер
    function showLoader(show = true) {
        const loader = document.getElementById('loader');
        if (loader) {
            loader.style.display = show ? 'block' : 'none';
        }
    }

    // Показать уведомление
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }

    // Обработка регистрации
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            showLoader();
            
            const formData = {
                username: registerForm.querySelector('#username').value.trim(),
                email: registerForm.querySelector('#email').value.trim(),
                password: registerForm.querySelector('#password').value
            };

            try {
                // Валидация формы
                if (!formData.username || !formData.email || !formData.password) {
                    throw new Error('Все поля обязательны для заполнения');
                }

                if (formData.password.length < 6) {
                    throw new Error('Пароль должен содержать минимум 6 символов');
                }

                const response = await fetch(`${apiBaseUrl}/register`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'Ошибка регистрации');
                }

                showNotification('Регистрация прошла успешно! Теперь вы можете войти.');
                setTimeout(() => window.location.href = 'login.html', 1500);
            } catch (error) {
                showNotification(error.message, 'error');
                console.error('Ошибка регистрации:', error);
            } finally {
                showLoader(false);
            }
        });
    }

    // Обработка входа
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            showLoader();
            
            const formData = {
                email: loginForm.querySelector('#email').value.trim(),
                password: loginForm.querySelector('#password').value
            };

            try {
                const response = await fetch(`${apiBaseUrl}/login`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'Неверный email или пароль');
                }

                localStorage.setItem('token', data.token);
                localStorage.setItem('user', JSON.stringify(data.user));
                showNotification('Вход выполнен успешно!');
                
                // После входа загружаем корзину пользователя
                await loadCart();
                
                setTimeout(() => {
                    window.location.href = 'index.html';
                }, 1500);
            } catch (error) {
                showNotification(error.message, 'error');
                console.error('Ошибка входа:', error);
            } finally {
                showLoader(false);
            }
        });
    }

    // Выход
    document.addEventListener('click', (e) => {
        if (e.target.id === 'logout-btn') {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            cart = [];
            updateCartCount();
            showNotification('Вы успешно вышли из системы');
            setTimeout(() => window.location.href = 'index.html', 1500);
        }
    });

    // Загрузка товаров
    const productsContainer = document.getElementById('products');
    if (productsContainer) {
        loadProducts();

        async function loadProducts() {
            showLoader();
            try {
                const response = await fetch(`${apiBaseUrl}/products`);
                const products = await response.json();

                if (!response.ok) {
                    throw new Error(products.error || 'Ошибка загрузки товаров');
                }

                renderProducts(products);
            } catch (error) {
                showNotification('Не удалось загрузить товары', 'error');
                console.error('Ошибка загрузки товаров:', error);
            } finally {
                showLoader(false);
            }
        }

        function renderProducts(products) {
            productsContainer.innerHTML = products.map(product => `
                <div class="product-card">
                    <img src="${product.image_path || '/images/default.jpg'}" 
                         alt="${product.name}" 
                         onerror="this.src='/images/default.jpg'">
                    <h3>${product.name}</h3>
                    <p>${product.description || 'Описание отсутствует'}</p>
                    <div class="product-footer">
                        <span>${product.price.toFixed(2)} ₽</span>
                        <button class="btn add-to-cart" data-id="${product.product_id}">
                            ${product.stock_quantity > 0 ? 'В корзину' : 'Нет в наличии'}
                        </button>
                    </div>
                </div>
            `).join('');

            // Обработка добавления в корзину
            document.querySelectorAll('.add-to-cart').forEach(button => {
                button.addEventListener('click', async (e) => {
                    if (button.textContent === 'Нет в наличии') return;
                    
                    const productId = parseInt(e.target.dataset.id);
                    
                    if (!user) {
                        showNotification('Для добавления в корзину необходимо войти', 'error');
                        setTimeout(() => window.location.href = 'login.html', 1500);
                        return;
                    }

                    try {
                        showLoader();
                        // Отправляем на сервер
                        const response = await fetch(`${apiBaseUrl}/cart/add`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Authorization': `Bearer ${token}`
                            },
                            body: JSON.stringify({
                                productId: productId,
                                quantity: 1
                            })
                        });

                        if (!response.ok) {
                            const error = await response.json();
                            throw new Error(error.error || 'Ошибка добавления в корзину');
                        }

                        // Обновляем локальную корзину
                        await loadCart();
                        showNotification('Товар добавлен в корзину');
                    } catch (error) {
                        showNotification(error.message, 'error');
                        console.error('Ошибка:', error);
                    } finally {
                        showLoader(false);
                    }
                });
            });
        }
    }

    // Отображение корзины
    const cartContainer = document.getElementById('cart-items');
    if (cartContainer) {
        renderCart();

        function renderCart() {
            if (cart.length === 0) {
                cartContainer.innerHTML = `
                    <div class="empty-cart">
                        <p>Ваша корзина пуста</p>
                        <a href="catalog.html" class="btn">Перейти в каталог</a>
                    </div>
                `;
                return;
            }

            cartContainer.innerHTML = `
                <div class="cart-header">
                    <h2>Ваша корзина</h2>
                </div>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Цена</th>
                            <th>Количество</th>
                            <th>Итого</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        ${cart.map(item => `
                            <tr>
                                <td>
                                    <div class="cart-item-info">
                                        <img src="${item.image || '/images/default.jpg'}" alt="${item.name}" 
                                             onerror="this.src='/images/default.jpg'">
                                        <span>${item.name}</span>
                                    </div>
                                </td>
                                <td>${item.price.toFixed(2)} ₽</td>
                                <td>
                                    <input type="number" min="1" value="${item.quantity}" 
                                           data-id="${item.id}" class="quantity-input">
                                </td>
                                <td>${(item.price * item.quantity).toFixed(2)} ₽</td>
                                <td>
                                    <button class="btn-icon remove-item" data-id="${item.id}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="total-label">Общая сумма:</td>
                            <td class="total-amount">${calculateTotal().toFixed(2)} ₽</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <div class="cart-actions">
                    <a href="catalog.html" class="btn btn-outline">Продолжить покупки</a>
                    <button id="checkout-btn" class="btn btn-primary">Оформить заказ</button>
                </div>
            `;

            // Обработка изменения количества
            document.querySelectorAll('.quantity-input').forEach(input => {
                input.addEventListener('change', async (e) => {
                    const productId = parseInt(e.target.dataset.id);
                    const quantity = parseInt(e.target.value);
                    
                    try {
                        showLoader();
                        const response = await fetch(`${apiBaseUrl}/cart/update`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Authorization': `Bearer ${token}`
                            },
                            body: JSON.stringify({
                                productId: productId,
                                quantity: quantity
                            })
                        });

                        if (!response.ok) {
                            const error = await response.json();
                            throw new Error(error.error || 'Ошибка обновления количества');
                        }

                        await loadCart();
                    } catch (error) {
                        showNotification(error.message, 'error');
                        console.error('Ошибка:', error);
                    } finally {
                        showLoader(false);
                    }
                });
            });

            // Обработка удаления товара
            document.querySelectorAll('.remove-item').forEach(button => {
                button.addEventListener('click', async (e) => {
                    const productId = parseInt(e.target.dataset.id);
                    const itemName = cart.find(item => item.id === productId)?.name;
                    
                    try {
                        showLoader();
                        const response = await fetch(`${apiBaseUrl}/cart/remove/${productId}`, {
                            method: 'DELETE',
                            headers: {
                                'Authorization': `Bearer ${token}`
                            }
                        });

                        if (!response.ok) {
                            const error = await response.json();
                            throw new Error(error.error || 'Ошибка удаления товара');
                        }

                        await loadCart();
                        showNotification(`${itemName} удален из корзины`);
                    } catch (error) {
                        showNotification(error.message, 'error');
                        console.error('Ошибка:', error);
                    } finally {
                        showLoader(false);
                    }
                });
            });

            // Оформление заказа
            const checkoutBtn = document.getElementById('checkout-btn');
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', async () => {
                    if (!user) {
                        showNotification('Для оформления заказа необходимо войти в систему', 'error');
                        setTimeout(() => window.location.href = 'login.html', 1500);
                        return;
                    }
                    
                    try {
                        showLoader();
                        // Отправляем заказ на сервер
                        const response = await fetch(`${apiBaseUrl}/orders`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Authorization': `Bearer ${token}`
                            },
                            body: JSON.stringify({
                                items: cart,
                                total: calculateTotal()
                            })
                        });

                        if (!response.ok) {
                            const error = await response.json();
                            throw new Error(error.error || 'Ошибка оформления заказа');
                        }

                        // Очищаем корзину после успешного заказа
                        await loadCart();
                        
                        showNotification('Заказ успешно оформлен! Спасибо за покупку!');
                        setTimeout(() => window.location.href = 'profile.html', 2000);
                    } catch (error) {
                        showNotification(error.message, 'error');
                        console.error('Ошибка оформления заказа:', error);
                    } finally {
                        showLoader(false);
                    }
                });
            }
        }

        function calculateTotal() {
            return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
        }
    }

    // Инициализация мобильного меню
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('show');
        });
    }
});