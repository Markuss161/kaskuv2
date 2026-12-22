import './bootstrap';

document.querySelectorAll('.page-main table').forEach((table) => {
    if (table.closest('.table-wrap, .table-scroll')) {
        return;
    }

    const scrollRegion = document.createElement('div');
    scrollRegion.className = 'table-scroll';
    scrollRegion.tabIndex = 0;
    scrollRegion.setAttribute('role', 'region');
    scrollRegion.setAttribute('aria-label', 'Tabel; gulir horizontal untuk melihat seluruh kolom');
    table.parentNode.insertBefore(scrollRegion, table);
    scrollRegion.appendChild(table);
});

const menuToggle = document.querySelector('#mobile-menu-toggle');
const sidebar = document.querySelector('#app-sidebar');
const sidebarBackdrop = document.querySelector('#sidebar-backdrop');

if (menuToggle instanceof HTMLButtonElement && sidebar instanceof HTMLElement) {
    const setMenuOpen = (isOpen) => {
        sidebar.classList.toggle('is-open', isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
        document.body.classList.toggle('mobile-nav-open', isOpen);

        if (sidebarBackdrop instanceof HTMLButtonElement) {
            sidebarBackdrop.hidden = !isOpen;
        }
    };

    menuToggle.addEventListener('click', () => {
        setMenuOpen(!sidebar.classList.contains('is-open'));
    });

    sidebar.querySelectorAll('[data-menu-item]').forEach((item) => {
        item.addEventListener('click', () => setMenuOpen(false));
    });

    sidebarBackdrop?.addEventListener('click', () => setMenuOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) {
            setMenuOpen(false);
        }
    });
}

const menuSearch = document.querySelector('[data-menu-search]');
const menuItems = Array.from(document.querySelectorAll('[data-menu-item]'));
const emptyMenuMessage = document.querySelector('[data-menu-empty]');

if (menuSearch instanceof HTMLInputElement && emptyMenuMessage instanceof HTMLElement) {
    menuSearch.addEventListener('input', () => {
        const query = menuSearch.value.trim().toLocaleLowerCase();
        let visibleItems = 0;

        menuItems.forEach((item) => {
            const matches = item.textContent?.toLocaleLowerCase().includes(query) ?? false;
            item.toggleAttribute('hidden', !matches);
            visibleItems += Number(matches);
        });

        emptyMenuMessage.hidden = visibleItems > 0;
    });
}
