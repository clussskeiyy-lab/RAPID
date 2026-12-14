@extends('layout')
@section('title', 'Mapel & KKTP | RAPID')
@section('content')
@php $alamat = request()->attributes->get('mapel_url', '/mapel'); @endphp
<div class="page-heading">
    <div>
        <h1>Mata pelajaran &amp; KKTP</h1>
        <p>Atur mata pelajaran kelas {{ $sk['kelas'] }}, batas KKTP, dan gaya kalimat deskripsi rapor.</p>
        @if (request()->attributes->has('wali_mapel'))<p>Wali Kelas {{ \App\Services\Penugasan::labelKelas(kls(), $sk['rombel'] ?? '') }} · {{ request()->attributes->get('wali_mapel') }}</p>@endif
    </div>
    @if (request()->attributes->has('wali_mapel'))<a class="button button-secondary" href="{{ url('/operator/tugas') }}">Pembagian tugas</a>@endif
</div>

@if (!modeLihat())
<details id="pilihan" class="form-disclosure">
<summary>Seni dan muatan lokal dari Excel</summary>
<div class="disclosure-content">
<p>Tambahkan hanya mata pelajaran yang diajarkan. Nama Mulok dapat diubah di tabel. Mapel yang sudah ada dapat diaktifkan kembali melalui kolom Dipakai di kelas.</p>
<div class="toolbar">
@foreach (['Seni Musik','Seni Tari','Seni Rupa','Seni Teater','Mulok 1','Mulok 2','Mulok 3','Mulok 4','Mulok 5'] as $opsional)
<form method="post" action="{{ url($alamat) }}">@csrf
<input type="hidden" name="nama" value="{{ $opsional }}">
<input type="hidden" name="kelompok" value="{{ str_starts_with($opsional,'Seni') ? 'seni' : 'mulok' }}">
<button class="button button-secondary" @disabled(collect($mapel)->contains(fn($x)=>strcasecmp(trim($x['nama']),$opsional)===0))>{{ $opsional }}</button>
</form>
@endforeach
</div></div></details>
@endif
<form method="post" action="{{ url($alamat . '/simpan') }}" data-loading-form>
    @csrf
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Daftar mata pelajaran dan KKTP</caption>
            <thead><tr><th scope="col">No.</th><th scope="col">Mata pelajaran</th><th scope="col">Kelompok di rapor</th><th scope="col">KKTP</th><th scope="col">Dipakai di kelas</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
                @foreach ($mapel as $i => $m)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><input class="table-input" name="m[{{ $m['id'] }}][nama]" value="{{ $m['nama'] }}" aria-label="Nama mata pelajaran {{ $i + 1 }}"></td>
                        <td>
                            <select name="m[{{ $m['id'] }}][kelompok]" aria-label="Kelompok {{ $m['nama'] }}">
                                <option value="" {{ empty($m['kelompok']) ? 'selected' : '' }}>Mata pelajaran biasa</option>
                                <option value="seni" {{ ($m['kelompok'] ?? '') === 'seni' ? 'selected' : '' }}>Seni (pilihan)</option>
                                <option value="mulok" {{ ($m['kelompok'] ?? '') === 'mulok' ? 'selected' : '' }}>Muatan lokal</option>
                            </select>
                            @if (!empty($m['is_agama']))<span class="context-chip">Mapel agama</span>@endif
                        </td>
                        <td><input class="score-input" type="number" min="0" max="100" name="m[{{ $m['id'] }}][kktp]" value="{{ (int)$m['kktp'] }}" aria-label="KKTP {{ $m['nama'] }}"></td>
                        <td><input type="checkbox" name="m[{{ $m['id'] }}][aktif]" value="1" @checked($m['aktif']) aria-label="Gunakan {{ $m['nama'] }} dalam nilai dan rapor"></td>
                        <td><button class="button button-danger button-small" type="submit" formaction="{{ url($alamat . '/' . $m['id'] . '/hapus') }}" formmethod="post" onclick="return confirm('Hapus mata pelajaran ini beserta TP dan seluruh nilainya?')">Hapus</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="form-hint">Centang mata pelajaran yang dipakai di kelas ini, termasuk pilihan seni dan muatan lokal. Nilai mapel yang dinonaktifkan disimpan untuk digunakan kembali.</p>
    <div class="form-panel spaced-top">
        <h2 class="form-group-title">Deskripsi capaian di rapor</h2>
        <div class="form-grid">
            <div class="field">
                <label for="kata">Kalimat awal deskripsi</label>
                <select id="kata" name="kata_capaian">
                    <option value="penguasaan" {{ ($sk['kata_capaian'] ?? '') !== 'pemahaman' ? 'selected' : '' }}>“… menunjukkan penguasaan dalam …”</option>
                    <option value="pemahaman" {{ ($sk['kata_capaian'] ?? '') === 'pemahaman' ? 'selected' : '' }}>“… menunjukkan pemahaman dalam …”</option>
                </select>
            </div>
            <div class="field">
                <span class="field-label">Rentang predikat</span>
                <label class="check"><input type="checkbox" name="pakai_predikat" value="1" {{ !empty($sk['pakai_predikat']) ? 'checked' : '' }}> Sisipkan predikat (sangat baik / baik / cukup) pada kalimat</label>
            </div>
        </div>
        @php $opsi = opsiRapor($sk); @endphp
        <label class="check spaced-top"><input type="checkbox" name="panggilan" value="1" @checked($opsi['panggilan'])> Awali deskripsi dengan nama panggilan siswa</label>
        <h2 class="form-group-title">Batas bawah predikat</h2>
        <div class="form-grid">
            @foreach (['sangat_baik' => 'Sangat baik', 'baik' => 'Baik', 'cukup' => 'Cukup'] as $k => $label)
                <label class="field">{{ $label }}<input type="number" name="{{ $k }}" min="1" max="100" required value="{{ old($k, $opsi['batas'][$loop->index]) }}"></label>
            @endforeach
        </div>
        <p class="form-hint">Nilai di bawah batas Cukup mendapat predikat Perlu bimbingan.</p>
        <h2 class="form-group-title">Kolom KKTP saat dicetak</h2>
        <label class="check"><input type="checkbox" name="kktp" value="1" @checked($opsi['kktp'])> Rapor akhir semester</label>
        <h2 class="form-group-title">Projek P5</h2>
        <label class="check"><input type="checkbox" name="projek" value="1" @checked($opsi['projek'])> Tampilkan menu Projek P5 (skenario, penilaian, rapor projek)</label>
        <h2 class="form-group-title">Bobot nilai rapor</h2>
        <div class="form-grid">
            <div class="field"><label for="bf">Formatif (F)</label><input id="bf" type="number" min="0" max="10" name="bobot_f" value="{{ (int)($sk['bobot_f'] ?? 1) }}"></div>
            <div class="field"><label for="bs">Sumatif lingkup materi (S)</label><input id="bs" type="number" min="0" max="10" name="bobot_s" value="{{ (int)($sk['bobot_s'] ?? 1) }}"></div>
            <div class="field"><label for="ba">Sumatif akhir semester (AS)</label><input id="ba" type="number" min="0" max="10" name="bobot_as" value="{{ (int)($sk['bobot_as'] ?? 1) }}"></div>
        </div>
        <p class="grade-formula">Nilai rapor = (bobot F × F + bobot S × S + bobot AS × AS) ÷ jumlah bobot komponen dengan rata-rata yang terisi (termasuk nol). Jika ketiga komponen terisi dan bobotnya sama, <strong>NA = (1F + 1S + 1AS) / 3</strong></p>
        <h2 class="form-group-title">Catatan guru di rapor</h2>
        <div class="pilih-mode">
            @foreach (['saran' => ['Saran saja', 'Hanya catatan guru.'], 'ranking10' => ['Saran dan ranking 1–10', 'Ranking dicantumkan untuk peringkat 1 sampai 10.'], 'ranking' => ['Saran dan ranking semua', 'Contoh: (Ranking 7 dari 22 siswa).']] as $k => $t)
                <label class="tile-mode"><input type="radio" name="mode_catatan" value="{{ $k }}" {{ ($sk['mode_catatan'] ?? 'saran') === $k ? 'checked' : '' }}><span><strong>{{ $t[0] }}</strong><small>{{ $t[1] }}</small></span></label>
            @endforeach
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Simpan pengaturan</button></div>
    </div>
</form>

<details class="form-disclosure spaced" open>
    <summary>Tambah mata pelajaran</summary>
    <div class="disclosure-content">
        <form method="post" action="{{ url($alamat) }}" class="toolbar" data-loading-form>
            @csrf
            <div class="field grow"><label for="mp-nama">Nama mata pelajaran</label><input id="mp-nama" name="nama" required placeholder="Contoh: Seni Tari"></div>
            <div class="field compact"><label for="mp-kel">Kelompok</label>
                <select id="mp-kel" name="kelompok"><option value="umum">Biasa</option><option value="seni">Seni (pilihan)</option><option value="mulok">Muatan lokal</option></select></div>
            <label class="check"><input type="checkbox" name="is_agama" value="1"> Mapel agama</label>
            <button class="button button-primary" type="submit">Tambah</button>
        </form>
    </div>
</details>
@endsection
