// Búsqueda global del panel (Ctrl+K / Cmd+K).
export function initQuickSearch(bootstrap) {
    const modalEl = document.getElementById('modalQuickSearch');
    const input = document.getElementById('quickSearchInput');
    const resultsEl = document.getElementById('quickSearchResults');
    if (!modalEl || !input || !resultsEl || !bootstrap?.Modal) return;

    const endpoint = modalEl.dataset.endpoint;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    let timer = null;
    let controller = null;
    let activeIndex = -1;

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const getItems = () => [...resultsEl.querySelectorAll('.ae-qsearch__item')];

    const setActive = (index) => {
        const items = getItems();
        items.forEach((el) => el.classList.remove('is-active'));
        if (!items.length) {
            activeIndex = -1;
            return;
        }
        activeIndex = (index + items.length) % items.length;
        const current = items[activeIndex];
        current.classList.add('is-active');
        current.scrollIntoView({ block: 'nearest' });
    };

    const render = (groups, q) => {
        activeIndex = -1;
        if (!groups || !groups.length) {
            resultsEl.innerHTML = `<div class="ae-qsearch__empty">
                <i class="fas fa-search mb-2" aria-hidden="true"></i>
                <div>Sin resultados para <strong>${escapeHtml(q)}</strong></div>
            </div>`;
            return;
        }

        resultsEl.innerHTML = groups.map((group) => `
            <div class="ae-qsearch__group">
                <div class="ae-qsearch__label">${escapeHtml(group.label)}</div>
                ${group.items.map((item) => `
                    <a href="${escapeHtml(item.url)}" class="ae-qsearch__item" role="option">
                        <span class="ae-qsearch__item-icon" aria-hidden="true">
                            <i class="fas ${escapeHtml(item.icon || 'fa-arrow-right')}"></i>
                        </span>
                        <span class="ae-qsearch__item-text">
                            <strong>${escapeHtml(item.title)}</strong>
                            ${item.meta ? `<small>${escapeHtml(item.meta)}</small>` : ''}
                        </span>
                        <i class="fas fa-chevron-right ae-qsearch__arrow" aria-hidden="true"></i>
                    </a>
                `).join('')}
            </div>
        `).join('');

        setActive(0);
    };

    const search = async (q) => {
        if (controller) controller.abort();
        controller = new AbortController();

        resultsEl.innerHTML = '<div class="ae-qsearch__hint"><i class="fas fa-spinner fa-spin me-2" aria-hidden="true"></i>Buscando…</div>';

        try {
            const url = `${endpoint}?q=${encodeURIComponent(q)}`;
            const res = await fetch(url, {
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            render(data.groups, q);
        } catch (err) {
            if (err.name === 'AbortError') return;
            resultsEl.innerHTML = '<div class="ae-qsearch__empty">No se pudo completar la búsqueda. Intenta de nuevo.</div>';
        }
    };

    document.querySelectorAll('[data-quick-search-open]').forEach((btn) => {
        btn.addEventListener('click', () => modal.show());
    });

    document.addEventListener('keydown', (e) => {
        const isShortcut = (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k';
        if (!isShortcut) return;
        e.preventDefault();
        if (modalEl.classList.contains('show')) {
            modal.hide();
        } else {
            modal.show();
        }
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        input.focus();
        input.select();
        search(input.value.trim());
    });

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        timer = setTimeout(() => search(q), 180);
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive(activeIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive(activeIndex - 1);
        } else if (e.key === 'Enter') {
            const items = getItems();
            const target = items[activeIndex] || items[0];
            if (target) {
                e.preventDefault();
                window.location.href = target.href;
            }
        }
    });
}
