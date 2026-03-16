const toggleButton = document.getElementById('toggle-btn');
const sidebar = document.getElementById('sidebar');

/* =========================
   SIDEBAR TOGGLE
========================= */
function toggleSidebar() {
  sidebar.classList.toggle('close');
  toggleButton.classList.toggle('rotate');

  closeAllSubMenus();

  // 🔧 FIX: Resize DataTable after sidebar animation
  if (window.productTable) {
    setTimeout(() => {
      productTable.columns.adjust().responsive.recalc();
    }, 300); // must match CSS transition time
  }
}

/* =========================
   SUBMENU TOGGLE
========================= */
function toggleSubMenu(button) {

  if (!button.nextElementSibling.classList.contains('show')) {
    closeAllSubMenus();
  }

  button.nextElementSibling.classList.toggle('show');
  button.classList.toggle('rotate');

  if (sidebar.classList.contains('close')) {
    sidebar.classList.remove('close');
    toggleButton.classList.remove('rotate');
  }

  // Resize table if sidebar expands
  if (window.productTable) {
    setTimeout(() => {
      productTable.columns.adjust().responsive.recalc();
    }, 300);
  }
}

/* =========================
   CLOSE ALL SUBMENUS
========================= */
function closeAllSubMenus() {
  Array.from(sidebar.getElementsByClassName('show')).forEach(ul => {
    ul.classList.remove('show');
    ul.previousElementSibling.classList.remove('rotate');
  });
}

/* =========================
   SIDEBAR LINK HIGHLIGHT
========================= */
document.addEventListener('DOMContentLoaded', () => {

  // Clear previous states
  document.querySelectorAll('#sidebar > ul > li').forEach(li => li.classList.remove('active'));
  document.querySelectorAll('#sidebar .sub-menu a').forEach(a => a.classList.remove('current'));

  const links = document.querySelectorAll('#sidebar a[href]');
  const current = (location.pathname.split('/').pop() || 'index.html').toLowerCase();

  let matched = null;
  links.forEach(a => {
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('http')) return;
    const file = href.split('/').pop().toLowerCase();
    if (file === current) matched = a;
  });

  if (matched) {
    const subMenu = matched.closest('.sub-menu');
    if (subMenu) {
      const parentLi = subMenu.closest('li');
      parentLi?.classList.add('active');
      matched.classList.add('current');
      subMenu.classList.add('show');
      const btn = subMenu.previousElementSibling;
      btn?.classList.add('rotate');
    } else {
      matched.closest('li')?.classList.add('active');
    }
  }

  // Click highlight
  document.querySelectorAll('#sidebar a, #sidebar .dropdown-btn').forEach(el => {
    el.addEventListener('click', () => {

      document.querySelectorAll('#sidebar > ul > li').forEach(li => li.classList.remove('active'));
      document.querySelectorAll('#sidebar .sub-menu a').forEach(a => a.classList.remove('current'));

      const sub = el.closest('.sub-menu');
      if (sub) {
        sub.closest('li')?.classList.add('active');
        el.tagName === 'A' && el.classList.add('current');
      } else {
        el.closest('li')?.classList.add('active');
      }
    });
  });
});

/* =========================
   SAFETY: WINDOW RESIZE
========================= */
window.addEventListener('resize', () => {
  if (window.productTable) {
    productTable.columns.adjust().responsive.recalc();
  }
});
