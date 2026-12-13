(() => {
    const el = id => document.getElementById(id);
    const wali = el('wali-rombel'), tingkat = el('tingkat-rombel'), kode = el('kode-rombel');
    if (wali && tingkat && kode) {
        const daftar = () => JSON.parse(wali.selectedOptions[0]?.dataset.rombel || '{}');
        function isiKode() { kode.value = daftar()[tingkat.value] || ''; }
        wali.addEventListener('change', () => {
            const rombel = daftar();
            const levels = Object.keys(rombel);
            tingkat.value = levels.find(k => rombel[k]) || levels[0] || '1';
            isiKode();
        });
        const info = el('status-rombel');
        const pesanAwal = info?.textContent;
        const simpan = el('simpan-rombel');
        const berubah = () => kode.value.trim().toUpperCase() !== (daftar()[tingkat.value] || '').trim().toUpperCase();
        function status() {
            if (info) info.textContent = berubah()
                ? 'Rombel belum disimpan. Klik Simpan rombel terlebih dahulu.'
                : pesanAwal;
        }
        tingkat.addEventListener('change', () => { isiKode(); status(); });
        wali.addEventListener('change', status);
        kode.addEventListener('input', status);
        el('form-tugas')?.addEventListener('submit', e => {
            if (!berubah()) return;
            e.preventDefault();
            status();
            info?.scrollIntoView({block:'center'});
            simpan?.focus();
        });
        status();
    }
    const guru = el('daftar-guru');
    if (!guru) return;
    el('cari-guru').oninput = e => {
        const q = e.target.value.trim().toLowerCase();
        for (const opt of guru.options) opt.hidden = !opt.text.toLowerCase().includes(q);
        guru.value = [...guru.options].find(o => !o.hidden)?.value || '';
        guru.required = true;
    };
    const items = [...document.querySelectorAll('input[data-mapel]')];
    if (!items.length) return;
    const mapel = el('mapel-serentak');
    for (const m of [...new Set(items.map(x => x.dataset.mapel))].sort()) mapel.add(new Option(m,m));
    el('pilih-serentak').hidden = false;
    function count(note = '') {
        const n = items.filter(x => x.checked).length;
        el('jumlah-tugas').textContent = n + ' tugas dipilih. ' + note;
    }
    function range(state) {
        const a = +el('mulai').value, b = +el('akhir').value;
        if (a > b) return count('Kelas awal harus lebih kecil atau sama dengan kelas akhir.');
        let n = 0;
        for (const x of items) {
            if (!x.disabled && x.dataset.mapel === mapel.value && +x.dataset.level >= a && +x.dataset.level <= b) {
                x.checked = state;
                n++;
            }
        }
        count(n + ' rombel cocok dan tersedia. Periksa pilihan lalu simpan.');
    }
    el('centang-mapel').onclick = () => range(true);
    el('hapus-rentang').onclick = () => range(false);
    items.forEach(x => x.onchange = () => count());
    document.querySelectorAll('[data-salin]').forEach(btn => btn.onclick = () => {
        const keys = JSON.parse(btn.dataset.salin);
        let n = 0;
        for (const x of items) if (!x.disabled && keys.includes(x.value)) { x.checked = true; n++; }
        count(n + ' tugas cocok, ' + (keys.length-n) + ' tidak tersedia. Periksa lalu simpan.');
    });
    count();
})();
