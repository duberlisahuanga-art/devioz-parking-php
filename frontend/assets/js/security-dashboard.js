(() => {
    const init = () => {
        const dashboard = document.querySelector('[data-security-dashboard]');
        if (!dashboard) return;
        const filters = [...dashboard.querySelectorAll('[data-ops-filter]')];
        const spaces = [...dashboard.querySelectorAll('[data-ops-space]')];
        const detail = dashboard.querySelector('[data-ops-detail]');
        const defaultDetail = detail.textContent;
        let activeFilter = '';

        const filterMap = (state) => {
            activeFilter = state;
            let visible = 0;
            spaces.forEach((space) => {
                space.hidden = state !== '' && space.dataset.state !== state;
                if (!space.hidden) visible++;
                if (space.hidden && space.getAttribute('aria-pressed') === 'true') {
                    space.setAttribute('aria-pressed', 'false');
                    detail.textContent = defaultDetail;
                }
            });
            filters.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.opsFilter === state)));
            const label = filters.find(button => button.dataset.opsFilter === state)?.innerText.replace(/\s*\d+\s*$/, '').trim();
            dashboard.querySelector('[data-ops-map-count]').textContent = `${visible} ${visible === 1 ? 'plaza' : 'plazas'} · ${label || 'Todos los estados'}`;
            dashboard.querySelector('[data-ops-map-empty]').hidden = visible > 0;
        };
        filters.forEach(button => button.addEventListener('click', () => {
            filterMap(activeFilter === button.dataset.opsFilter ? '' : button.dataset.opsFilter);
        }));
        dashboard.querySelector('[data-ops-reset]').addEventListener('click', () => filterMap(''));
        spaces.forEach(space => space.addEventListener('click', () => {
            spaces.forEach(item => item.setAttribute('aria-pressed', String(item === space)));
            detail.textContent = `Plaza ${space.dataset.code} · ${space.dataset.stateLabel} · Piso ${space.dataset.floor}`;
        }));

        const rows = [...dashboard.querySelectorAll('[data-ops-movement]')];
        const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();
        const searchable = rows.map(row => normalize(row.textContent));
        dashboard.querySelector('[data-ops-search]').addEventListener('input', (event) => {
            const query = normalize(event.target.value);
            let visible = 0;
            rows.forEach((row, index) => {
                row.hidden = !searchable[index].includes(query);
                if (!row.hidden) visible++;
            });
            const empty = dashboard.querySelector('[data-ops-movements-empty]');
            empty.hidden = visible > 0;
            empty.textContent = rows.length ? 'No hay coincidencias en los movimientos recientes.' : 'No hay movimientos registrados hoy.';
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
