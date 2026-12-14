/* kelas.js */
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
;
/* sandi-toggle.js */
(() => {
    const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4.2-.9M10 10a3 3 0 0 0 4 4"/></svg>';
    document.querySelectorAll('input[type="password"]').forEach(input => {
        const wrapper = document.createElement('span');
        wrapper.className = 'rapid-password';
        input.before(wrapper);
        wrapper.append(input);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rapid-password-toggle';
        if (input.id) button.setAttribute('aria-controls', input.id);
        wrapper.append(button);
        function tampil(visible) {
            input.type = visible ? 'text' : 'password';
            const label = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            button.setAttribute('aria-label', label);
            button.title = label;
            button.innerHTML = visible ? eyeOff : eye;
        }
        button.addEventListener('click', () => tampil(input.type === 'password'));
        input.form?.addEventListener('reset', () => tampil(false));
        input.form?.addEventListener('submit', () => tampil(false));
        window.addEventListener('pagehide', () => tampil(false));
        tampil(false);
    });
})();
;
/* media-sekolah.js */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-school-media]').forEach(input => {
        const key = input.dataset.schoolMedia;
        const preview = document.querySelector('[data-media-preview="' + key + '"]');
        if (!preview) return;
        const img = preview.querySelector('img'), label = preview.querySelector('span');
        const original = img.getAttribute('src');
        const remove = input.form.elements['hapus_' + key];
        let blob = null;
        const reset = () => { if (blob) URL.revokeObjectURL(blob); blob = null; };
        const render = src => { if (src) img.src = src; else img.removeAttribute('src'); img.hidden = !src; label.hidden = !!src; };
        input.addEventListener('change', () => {
            reset(); input.setCustomValidity('');
            const f = input.files[0];
            if (!f) { render(remove?.checked ? null : original); return; }
            const allowed = key === 'ttd_kepsek' ? ['image/png'] : ['image/png','image/jpeg'];
            if (!allowed.includes(f.type) || f.size > 1048576) {
                input.setCustomValidity('Format gambar tidak sesuai atau ukuran melebihi 1 MB.');
                input.reportValidity(); render(remove?.checked ? null : original); return;
            }
            if (remove) remove.checked = false;
            blob = URL.createObjectURL(f); render(blob);
        });
        remove?.addEventListener('change', () => {
            if (remove.checked) { input.value = ''; input.setCustomValidity(''); reset(); render(null); }
            else render(original);
        });
    });
});
;
/* morph-dasbor.js */
/* RAPID — penunjang morph dasbor. Tanpa JS, halaman tetap berfungsi normal. */
(() => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const KUNCI = 'rapid-kartu';
    const lepas = () => document.querySelectorAll('[data-vt-kartu]').forEach(el => { el.style.viewTransitionName = ''; el.removeAttribute('data-vt-kartu'); });

    // Halaman lama: kartu yang diklik diberi nama transisi "kartu".
    document.addEventListener('click', e => {
        const a = e.target.closest('.kelas-actions a, .hub-grid a');
        if (!a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target === '_blank') return;
        lepas();
        a.style.viewTransitionName = 'kartu';
        a.setAttribute('data-vt-kartu', '1');
        try { sessionStorage.setItem(KUNCI, '1'); } catch (_) {}
    });

    // Halaman baru: elemen pertama isi halaman menjadi tujuan morph kartu.
    addEventListener('pagereveal', e => {
        if (!e.viewTransition) return;
        let ada = false;
        try { ada = sessionStorage.getItem(KUNCI) === '1'; sessionStorage.removeItem(KUNCI); } catch (_) {}
        if (!ada) return;
        const sasaran = [...document.querySelectorAll('.page-content > *')]
            .find(el => !el.matches('.flash, .banner-kelola, .banner-peran, script, style, template'));
        if (sasaran) sasaran.style.viewTransitionName = 'kartu';
    });

    // Kembali lewat tombol Back (bfcache): bersihkan nama sisa.
    addEventListener('pageshow', e => { if (e.persisted) lepas(); });
})();
