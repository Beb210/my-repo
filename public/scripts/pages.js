document.addEventListener('DOMContentLoaded', async () => {
    // Загрузка списка страниц
    try {
      const response = await fetch('/api/pages');
      const { pages } = await response.json();
      
      // Добавляем страницы в навигацию (пример)
      const nav = document.querySelector('nav ul');
      if (nav) {
        pages.forEach(page => {
          if (!nav.querySelector(`a[href="${page.path}"]`)) {
            const li = document.createElement('li');
            li.innerHTML = `<a href="${page.path}">${formatPageName(page.name)}</a>`;
            nav.appendChild(li);
          }
        });
      }
      
      // Динамическая загрузка контента
      const links = document.querySelectorAll('a[href^="/"]');
      links.forEach(link => {
        link.addEventListener('click', async (e) => {
          const path = link.getAttribute('href');
          if (path.startsWith('/api') || path.startsWith('#')) return;
          
          e.preventDefault();
          await loadPageContent(path);
        });
      });
    } catch (error) {
      console.error('Ошибка загрузки страниц:', error);
    }
  });
  
  async function loadPageContent(path) {
    try {
      const pageName = path.split('/').pop().replace('.html', '');
      const response = await fetch(`/api/page/${pageName}`);
      const { content } = await response.json();
      
      document.querySelector('main').innerHTML = content;
      history.pushState(null, '', path);
      
      // Инициализируем специфичные для страницы скрипты
      initPageScripts(pageName);
    } catch (error) {
      console.error('Ошибка загрузки контента:', error);
      window.location.href = path; // Fallback
    }
  }
  
  function formatPageName(name) {
    return name.split('-').map(word => 
      word.charAt(0).toUpperCase() + word.slice(1)
    ).join(' ');
  }
  
  function initPageScripts(pageName) {
    // Инициализация специфичных скриптов для каждой страницы
    switch(pageName) {
      case 'cart':
        renderCartItems();
        break;
      case 'catalog':
        initCatalog();
        break;
      // Добавьте другие страницы по необходимости
    }
  }