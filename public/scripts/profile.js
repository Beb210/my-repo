document.addEventListener('DOMContentLoaded', function() {
    // Проверяем, авторизован ли пользователь
    fetch('api/profile.php')
        .then(response => {
            if (!response.ok) {
                window.location.href = 'login.html';
                throw new Error('Необходима авторизация');
            }
            return response.json();
        })
        .then(data => {
            // Заполняем информацию о пользователе
            document.getElementById('profile-username').textContent = data.user.username;
            document.getElementById('profile-email').textContent = data.user.email;
            document.getElementById('profile-phone').textContent = data.user.phone || 'Не указан';
            document.getElementById('profile-address').textContent = data.user.address || 'Не указан';
            
            // Заполняем поля формы
            document.getElementById('edit-username').value = data.user.username;
            document.getElementById('edit-email').value = data.user.email;
            document.getElementById('edit-phone').value = data.user.phone || '';
            document.getElementById('edit-address').value = data.user.address || '';
            
            // Отображаем историю заказов
            const ordersList = document.getElementById('orders-list');
            if (ordersList) {
                if (data.orders.length === 0) {
                    ordersList.innerHTML = '<p>У вас пока нет заказов</p>';
                } else {
                    let html = '<table class="orders-table"><thead><tr><th>№ заказа</th><th>Дата</th><th>Товары</th><th>Сумма</th><th>Статус</th></tr></thead><tbody>';
                    
                    data.orders.forEach(order => {
                        html += `
                            <tr>
                                <td>${order.id}</td>
                                <td>${new Date(order.created_at).toLocaleDateString()}</td>
                                <td>${order.products}</td>
                                <td>${order.total_amount} руб.</td>
                                <td>${order.status}</td>
                            </tr>
                        `;
                    });
                    
                    html += '</tbody></table>';
                    ordersList.innerHTML = html;
                }
            }
        })
        .catch(error => console.error('Ошибка:', error));
    
    // Обработка формы редактирования профиля
    const profileForm = document.getElementById('profile-form');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Собираем данные формы в объект
            const formData = {
                username: document.getElementById('edit-username').value,
                email: document.getElementById('edit-email').value,
                phone: document.getElementById('edit-phone').value,
                address: document.getElementById('edit-address').value
            };
            
            fetch('api/profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => console.error('Ошибка:', error));
        });
    }
});