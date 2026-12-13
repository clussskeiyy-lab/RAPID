(() => {
    document.getElementById('filter-periode')?.addEventListener('change', e => {
        document.querySelectorAll('[data-periode]').forEach(p => {
            p.hidden = Boolean(e.target.value && e.target.value !== p.dataset.periode);
        });
    });
    const filters = [...document.querySelectorAll('[data-filter]')];
    const rows = [...document.querySelectorAll('[data-tugas]')];
    function refresh() {
        for (const row of rows) {
            row.hidden = filters.some(f => f.value && f.value !== row.dataset[f.dataset.filter]);
        }
        const kosong = document.querySelector('#kosong-guru');
        if (kosong) kosong.hidden = rows.some(r => !r.hidden);
    }
    filters.forEach(f => f.addEventListener('change', refresh));
    document.querySelector('#reset-guru')?.addEventListener('click', () => {
        filters.forEach(f => f.value = '');
        refresh();
    });
})();
