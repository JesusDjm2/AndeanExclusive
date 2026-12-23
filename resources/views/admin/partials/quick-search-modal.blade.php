<div class="modal fade ae-qsearch" id="modalQuickSearch" tabindex="-1" aria-labelledby="quickSearchLabel" aria-hidden="true" data-endpoint="{{ route('buscar.global') }}">
    <div class="modal-dialog modal-dialog-scrollable ae-qsearch__dialog">
        <div class="modal-content ae-qsearch__content">
            <div class="ae-qsearch__head">
                <i class="fas fa-search ae-qsearch__icon" aria-hidden="true"></i>
                <label for="quickSearchInput" id="quickSearchLabel" class="visually-hidden">Búsqueda rápida</label>
                <input
                    type="search"
                    id="quickSearchInput"
                    class="ae-qsearch__input"
                    placeholder="Buscar programas, clientes, proveedores, tours…"
                    autocomplete="off"
                    spellcheck="false"
                >
                <kbd class="ae-qsearch__esc d-none d-sm-inline">Esc</kbd>
                <button type="button" class="btn-close ms-2 d-sm-none" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body ae-qsearch__body" id="quickSearchResults" role="listbox" aria-label="Resultados de búsqueda">
                <div class="ae-qsearch__hint">Escribe al menos 2 caracteres para buscar en todo el panel.</div>
            </div>
            <div class="ae-qsearch__foot d-none d-sm-flex">
                <span><kbd>↑</kbd><kbd>↓</kbd> navegar</span>
                <span><kbd>Enter</kbd> abrir</span>
                <span><kbd>Ctrl</kbd><kbd>K</kbd> abrir / cerrar</span>
            </div>
        </div>
    </div>
</div>
