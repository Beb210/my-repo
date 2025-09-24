class Cart {
    constructor() {
        this.loadCartCount();
    }
    
    loadCartCount() {
        fetch('api/cart.php')
            .then(response => response.json())
            .then(data => {
                const count = data.cart_items.reduce((sum, item) => sum + item.quantity, 0);
                document.querySelectorAll('.cart-count').forEach(el => el.textContent = count);
            })
            .catch(error => console.error('Ошибка загрузки корзины:', error));
    }
    
    addItem(product) {
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', product.id);
        
        fetch('api/cart.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.loadCartCount();
                alert(`Товар "${product.name}" добавлен в корзину`);
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
    
    removeItem(productId) {
        const formData = new FormData();
        formData.append('action', 'remove');
        formData.append('product_id', productId);
        
        fetch('api/cart.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.loadCart();
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
    
    updateQuantity(productId, quantity) {
        const formData = new FormData();
        formData.append('action', 'update');
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        fetch('api/cart.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.loadCart();
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
    
    loadCart() {
        fetch('api/cart.php')
            .then(response => response.json())
            .then(data => {
                this.renderCart(data.cart_items, data.total);
                this.loadCartCount();
            })
            .catch(error => console.error('Ошибка загрузки корзины:', error));
    }
    
    renderCart(items, total) {
        const cartContainer = document.getElementById('cart-items');
        if (!cartContainer) return;
        
        if (items.length === 0) {
            cartContainer.innerHTML = '<p>Ваша корзина пуста</p>';
            return;
        }
        
        let html = '<table class="cart-table"><thead><tr><th>Товар</th><th>Цена</th><th>Количество</th><th>Итого</th><th></th></tr></thead><tbody>';
        
        items.forEach(item => {
            html += `
                <tr>
                    <td>
                        <img src="${item.image}" alt="${item.name}" width="50">
                        ${item.name}
                    </td>
                    <td>${item.price} руб.</td>
                    <td>
                        <input type="number" min="1" value="${item.quantity}" 
                               onchange="window.cart.updateQuantity(${item.id}, this.value)">
                    </td>
                    <td>${item.subtotal} руб.</td>
                    <td>
                        <button onclick="window.cart.removeItem(${item.id})">Удалить</button>
                    </td>
                </tr>
            `;
        });
        
        html += `</tbody><tfoot><tr><td colspan="3">Общая сумма:</td><td colspan="2">${total} руб.</td></tr></tfoot></table>`;
        cartContainer.innerHTML = html;
    }
    
    checkout() {
        if (!confirm('Оформить заказ?')) return;
        
        fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=checkout'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Заказ #${data.order_id} успешно оформлен!`);
                this.loadCart();
                this.loadCartCount();
            } else {
                alert(data.message);
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
}

// Инициализация корзины при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    window.cart = new Cart();
    
    // Если на странице есть содержимое корзины, загружаем его
    if (document.getElementById('cart-items')) {
        window.cart.loadCart();
    }
});

// Глобальная функция для оформления заказа
function checkout() {
    if (window.cart) {
        window.cart.checkout();
    }
}