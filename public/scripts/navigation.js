document.addEventListener('DOMContentLoaded', () => {
    const links = document.querySelectorAll('a');

    links.forEach(link => {
        link.addEventListener('click', (e) => {
            if (link.getAttribute('href').startsWith('#')) {
                return; // Пропускаем якорные ссылки
            }

            e.preventDefault(); // Отменяем стандартное поведение ссылки
            const href = link.getAttribute('href');
            loadPage(href); // Загружаем страницу динамически
        });
    });
});

function loadPage(url) {
    fetch(url)
        .then(response => response.text())
        .then(html => {
            document.querySelector('main').innerHTML = html;
            history.pushState(null, null, url); // Обновляем URL в браузере
        })
        .catch(err => console.error('Ошибка загрузки страницы:', err));
}