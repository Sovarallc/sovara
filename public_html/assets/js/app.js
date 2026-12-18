'use strict';
const toggle = document.getElementById('menu-toggle');
const sidebar = document.getElementById('sidebar');
if (toggle && sidebar) {
  toggle.addEventListener('click', () => {
    const open = sidebar.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  sidebar.addEventListener('click', (event) => {
    if (event.target.closest('a')) {sidebar.classList.remove('open');toggle.setAttribute('aria-expanded', 'false');}
  });
}
