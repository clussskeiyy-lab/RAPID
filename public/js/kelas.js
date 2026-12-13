(() => {
    const panel = document.getElementById('panel-akun');
    const open = document.getElementById('buka-setelan');
    const close = document.getElementById('tutup-setelan');
    if (panel && open && close) {
        open.addEventListener('click', () => {
            panel.showModal();
            open.setAttribute('aria-expanded', 'true');
            document.documentElement.classList.add('panel-terbuka');
        });
        close.addEventListener('click', () => panel.close());
        panel.addEventListener('click', e => {
            if (e.target === panel && e.clientX < panel.getBoundingClientRect().left) panel.close();
        });
        panel.addEventListener('close', () => {
            document.documentElement.classList.remove('panel-terbuka');
            open.setAttribute('aria-expanded', 'false');
            open.focus();
        });
    }
    function tujuan() {
        const id = location.hash.substring(1);
        if (!['dimensi','impor-siswa','pilihan'].includes(id)) return;
        const item = document.getElementById(id);
        if (item) {
            item.open = true;
            item.scrollIntoView({block:'start'});
        }
    }
    window.addEventListener('hashchange', tujuan);
    tujuan();
})();
