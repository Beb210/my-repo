// Инициализация карты
ymaps.ready(function() {
    // Проверяем, существует ли элемент карты на странице
    if (!document.getElementById('map')) return;
    
    // Создаем карту
    const map = new ymaps.Map('map', {
        center: [59.934280, 30.335099], // Координаты магазина
        zoom: 16,
        controls: ['zoomControl', 'typeSelector', 'fullscreenControl']
    });

    // Создаем метку с кастомной иконкой
    const placemark = new ymaps.Placemark([59.934280, 30.335099], {
        hintContent: 'FashionStore',
        balloonContent: `
            <div style="padding: 10px;">
                <strong>FashionStore</strong><br>
                Адрес: г. Санкт-Петербург,<br>
                ул. Васильевская, д. 10<br>
                <small>Часы работы: Пн-Пт 10:00-19:00</small>
            </div>
        `
    }, {
        // Опции метки
        iconLayout: 'default#image',
        iconImageHref: 'https://cdn-icons-png.flaticon.com/512/2776/2776067.png', // Иконка магазина
        iconImageSize: [40, 40],
        iconImageOffset: [-20, -40]
    });

    // Добавляем метку на карту
    map.geoObjects.add(placemark);
    
    // Открываем балун при загрузке
    placemark.balloon.open();
    
    // Адаптация карты при изменении размера окна
    window.addEventListener('resize', function() {
        map.container.fitToViewport();
    });
});