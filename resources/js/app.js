import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Lightweight, dependency-free data tables used by the application pages.
 * Server-side filters and pagination remain available; this adds fast
 * sorting/filtering for the rows currently rendered in the browser.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-table]').forEach(initDataTable);
});

function initDataTable(table) {
    if (table.dataset.tableReady) return;
    table.dataset.tableReady = 'true';

    const tbody = table.tBodies[0];
    if (!tbody) return;

    const allRows = () => Array.from(tbody.rows).filter(row =>
        !row.dataset.tableEmpty && !(row.cells.length === 1 && row.cells[0].colSpan > 1)
    );
    const headers = Array.from(table.tHead?.rows[0]?.cells || []);
    const sortable = headers.map((cell, index) => ({
        cell,
        index,
        enabled: table.dataset.tableNoSort !== 'true' && cell.dataset.noSort !== 'true' && cell.textContent.trim() !== ''
    }));
    let sortIndex = null;
    let sortDirection = 'asc';
    let searchTerm = '';
    let pageSize = Number(table.dataset.pageSize || 25);
    let currentPage = 1;

    table.parentElement?.classList.add('data-table-scroll');
    const toolbar = document.createElement('div');
    toolbar.className = 'data-table-toolbar';
    toolbar.innerHTML = `
        <label class="data-table-search">
            <span>Search</span>
            <input type="search" placeholder="Search this table..." aria-label="Search this table">
        </label>
        <span class="data-table-result-count" aria-live="polite"></span>
        <label class="data-table-page-size">
            <span>Rows</span>
            <select aria-label="Rows per page">
                <option value="10">10</option><option value="25" selected>25</option>
                <option value="50">50</option><option value="all">All</option>
            </select>
        </label>`;
    table.parentElement?.insertBefore(toolbar, table);

    const search = toolbar.querySelector('input');
    const sizeSelect = toolbar.querySelector('select');
    if (Number.isFinite(pageSize) && !Array.from(sizeSelect.options).some(option => option.value === String(pageSize))) {
        sizeSelect.insertBefore(new Option(String(pageSize), String(pageSize)), sizeSelect.options[1]);
    }
    sizeSelect.value = table.dataset.pageSize === 'all' ? 'all' : String(pageSize);

    const pager = document.createElement('div');
    pager.className = 'data-table-pagination';
    table.parentElement?.appendChild(pager);

    sortable.forEach(({ cell, index, enabled }) => {
        if (!enabled) return;
        cell.classList.add('data-table-sortable');
        cell.setAttribute('role', 'button');
        cell.setAttribute('tabindex', '0');
        cell.setAttribute('aria-label', `Sort by ${cell.textContent.trim()}`);
        cell.addEventListener('click', () => {
            if (sortIndex === index) sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            else { sortIndex = index; sortDirection = 'asc'; }
            currentPage = 1;
            render();
        });
        cell.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); cell.click(); }
        });
    });

    search.addEventListener('input', () => { searchTerm = search.value.trim().toLowerCase(); currentPage = 1; render(); });
    sizeSelect.addEventListener('change', () => { pageSize = sizeSelect.value === 'all' ? Infinity : Number(sizeSelect.value); currentPage = 1; render(); });

    function getValue(row, index) {
        const cell = row.cells[index];
        if (!cell) return '';
        const raw = cell.dataset.sortValue ?? cell.textContent.trim();
        const parsedDate = Date.parse(raw);
        if (/[A-Za-z]{3,}/.test(raw) && !Number.isNaN(parsedDate)) return parsedDate;
        const normalized = raw.replace(/[^\d.-]/g, '');
        return normalized && /^-?\d+(\.\d+)?$/.test(normalized) ? Number(normalized) : raw.toLowerCase();
    }

    function render() {
        const rows = allRows();
        const filtered = rows.filter(row => !searchTerm || row.textContent.toLowerCase().includes(searchTerm));
        if (sortIndex !== null) {
            filtered.sort((a, b) => {
                const left = getValue(a, sortIndex), right = getValue(b, sortIndex);
                const result = typeof left === 'number' && typeof right === 'number'
                    ? left - right : String(left).localeCompare(String(right), undefined, { numeric: true, sensitivity: 'base' });
                return sortDirection === 'asc' ? result : -result;
            });
        }
        const totalPages = pageSize === Infinity ? 1 : Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, totalPages);
        const start = pageSize === Infinity ? 0 : (currentPage - 1) * pageSize;
        const visible = new Set(filtered.slice(start, pageSize === Infinity ? undefined : start + pageSize));
        rows.forEach(row => { row.hidden = !visible.has(row); });
        toolbar.querySelector('.data-table-result-count').textContent = `${filtered.length} result${filtered.length === 1 ? '' : 's'}`;
        sortable.forEach(({ cell, index, enabled }) => {
            if (enabled) cell.dataset.sortDirection = sortIndex === index ? sortDirection : '';
        });
        pager.innerHTML = '';
        if (totalPages > 1) {
            const label = document.createElement('span');
            label.textContent = `Page ${currentPage} of ${totalPages}`;
            const previous = makePagerButton('Previous', currentPage > 1, () => { currentPage--; render(); });
            const next = makePagerButton('Next', currentPage < totalPages, () => { currentPage++; render(); });
            pager.append(previous, label, next);
        }
    }

    function makePagerButton(text, enabled, action) {
        const button = document.createElement('button');
        button.type = 'button'; button.textContent = text; button.disabled = !enabled;
        button.addEventListener('click', action);
        return button;
    }

    render();
}
