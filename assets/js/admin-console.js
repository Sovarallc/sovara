'use strict';
(() => {
  const menu = document.getElementById('scc-sidebar');
  const toggle = document.getElementById('scc-menu-toggle');
  const input = document.getElementById('scc-search-input');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
    menu.addEventListener('click', event => {
      if (event.target.closest('a')) {
        menu.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        menu.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
  if (input && menu) {
    const links = [...menu.querySelectorAll('.scc-link')];
    const groups = [...menu.querySelectorAll('.scc-group')];
    input.addEventListener('input', () => {
      const term = input.value.trim().toLowerCase();
      for (const link of links) {
        link.hidden = !link.textContent.toLowerCase().includes(term);
      }
      for (const group of groups) {
        group.hidden = !group.querySelector('.scc-link:not([hidden])');
      }
    });
  }
})();
