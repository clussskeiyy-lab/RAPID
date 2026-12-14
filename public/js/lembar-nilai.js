(() => {
    const form = document.querySelector('[data-lembar-nilai]');
    if (!form) return;
    const aturan = JSON.parse(form.dataset.lembarNilai);
    const fmt = n => n == null ? '' : String(Math.round(n * 10) / 10);
    const baris = [...form.querySelectorAll('tr[data-siswa]')];

    function kalimat(tp, tinggi, nama) {
        if (!tp) return '';
        const kata = aturan.kata;
        let awal = tinggi ? 'menunjukkan ' + kata + ' dalam' : 'perlu bimbingan dalam';
        if (aturan.predikat) {
            const i = aturan.batas.findIndex(batas => tp.nilai >= batas);
            awal = i < 0 ? 'perlu bimbingan dalam' : 'menunjukkan ' + kata + ' yang ' + ['sangat baik', 'baik', 'cukup'][i] + ' dalam';
        }
        const isi = tp.nama.trim();
        const teks = [aturan.panggilan ? nama : '', awal, isi && !isi.endsWith('.') ? isi + '.' : isi].filter(Boolean).join(' ');
        return aturan.panggilan && nama ? teks : teks.charAt(0).toUpperCase() + teks.slice(1);
    }

    function hitung(row) {
        const grup = { F: [], S: [], AS: [] };
        let tinggi, rendah;
        for (const input of row.querySelectorAll('[data-jenis]')) {
            if (input.value === '' || !input.validity.valid) continue;
            const nilai = input.valueAsNumber;
            const jenis = input.dataset.jenis;
            grup[jenis].push(nilai);
            if (jenis === 'F') {
                const tp = { nilai, slot: input.dataset.slot, nama: input.dataset.nama };
                if (!tinggi || nilai > tinggi.nilai) tinggi = tp;
                if (!rendah || nilai < rendah.nilai) rendah = tp;
            }
        }
        const rerata = Object.values(grup).map(nums => nums.length ? nums.reduce((a,b) => a+b,0)/nums.length : null);
        let jumlah = 0, bobot = 0;
        rerata.forEach((v, i) => {
            if (v !== null && v !== undefined) { jumlah += v * aturan.bobot[i]; bobot += aturan.bobot[i]; }
        });
        const akhir = bobot ? Math.round(jumlah / bobot) : null;
        const hasil = [...rerata.map(fmt), fmt(akhir), fmt(tinggi?.nilai), tinggi?.slot, fmt(rendah?.nilai), rendah?.slot,
            akhir == null ? '' : kalimat(tinggi, true, row.dataset.nama), akhir == null ? '' : kalimat(rendah, false, row.dataset.nama)];
        row.querySelectorAll('[data-hasil]').forEach((cell,i) => { cell.textContent = hasil[i] ?? ''; });
        row.querySelector('[data-akhir]').classList.toggle('status-low', akhir != null && akhir < Number(form.elements.kktp.value));
    }

    const filter = form.querySelector('[data-grade-filter]');
    const status = form.querySelector('[data-status-nilai]');
    const berubah = new Set();
    if (filter) {
        filter.hidden = false;
        const cari = filter.querySelector('[data-cari-siswa]');
        const jumlah = filter.querySelector('[data-jumlah-siswa]');
        const rincian = filter.querySelector('[data-rincian]');
        const pilih = filter.querySelector('[data-pilih-kolom]');
        const tabel = form.querySelector('table.rekap');
        const header = tabel.querySelector('.kepala-fokus');
        function tampilKolom() {
            const fokus = pilih.value !== 'semua';
            tabel.classList.toggle('fokus', fokus);
            header.hidden = !fokus;
            rincian.closest('label').hidden = fokus;
            form.classList.toggle('nilai-ringkas', fokus || !rincian.checked);
            for (const row of baris) {
                row.querySelectorAll('[data-jenis]').forEach((input, i) => {
                    input.closest('td').hidden = fokus && i !== Number(pilih.value);
                });
            }
        }
        pilih.addEventListener('change', tampilKolom);
        tampilKolom();
        rincian.addEventListener('change', () => form.classList.toggle('nilai-ringkas', !rincian.checked));
        cari.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        form.addEventListener('invalid', event => {
            const row = event.target.closest('tr[data-siswa]');
            if (event.target.matches('[data-jenis]') && event.target.closest('td').hidden) {
                pilih.value = String([...row.querySelectorAll('[data-jenis]')].indexOf(event.target));
                tampilKolom();
            }
            if (row && row.hidden) {
                cari.value = '';
                cari.dispatchEvent(new Event('input'));
            }
        }, true);
        cari.addEventListener('input', () => {
            const teks = cari.value.trim().toLocaleLowerCase('id');
            let cocok = 0;
            for (const row of baris) {
                row.hidden = !row.dataset.lengkap.toLocaleLowerCase('id').includes(teks);
                if (!row.hidden) cocok++;
            }
            jumlah.textContent = cocok ? cocok + ' dari ' + baris.length + ' siswa' : 'Nama siswa tidak ditemukan.';
        });
    }
    form.addEventListener('input', event => {
        const input = event.target;
        if (input.matches('[data-jenis]') || input.name === 'kktp') {
            if (input.value !== input.defaultValue || input.validity.badInput) berubah.add(input);
            else berubah.delete(input);
            if (status) status.textContent = berubah.size ? berubah.size + ' isian belum disimpan.' : 'Belum ada perubahan.';
        }
        if (event.target.matches('[data-jenis]')) hitung(event.target.closest('tr'));
        else if (event.target.name === 'kktp') baris.forEach(hitung);
    });
    const arah = {Enter:[1,0],ArrowLeft:[0,-1],ArrowRight:[0,1],ArrowUp:[-1,0],ArrowDown:[1,0]};
    form.addEventListener('keydown', event => {
        if (!event.target.matches('[data-jenis]') || !arah[event.key]) return;
        const row = event.target.closest('tr');
        const i = [...row.querySelectorAll('[data-jenis]')].indexOf(event.target);
        const [dy,dx] = arah[event.key];
        const terlihat = baris.filter(r => !r.hidden);
        const tujuan = terlihat[terlihat.indexOf(row)+dy]?.querySelectorAll('[data-jenis]')[i+dx];
        event.preventDefault();
        if (tujuan && !tujuan.parentElement.hidden) { tujuan.focus(); tujuan.select(); }
    });
    // Kirim perubahan dalam satu bidang, termasuk pada kelas yang melebihi max_input_vars PHP.
    form.addEventListener('formdata', event => {
        const data = event.formData;
        const perubahan = {n:{}, sas:{}};
        form.querySelectorAll('[data-jenis]').forEach(input => {
            data.delete(input.name);
            if (input.value === input.defaultValue) return;
            const [, jenis, siswa, kolom] = input.name.match(/^(n|sas)\[(\d+)\]\[(\d+)\]$/);
            (perubahan[jenis][siswa] ||= {})[kolom] = input.value;
        });
        data.set('perubahan', JSON.stringify(perubahan));
    });
})();
