@extends('layout')
@section('title', 'Input Nilai | RAPID')
@section('content')
@php
$tugas = request()->attributes->get('tugas');
$waliNilai = (int)($tugas->wali_id ?? (session('kelola_akun_id') ?: session('akun_id')));
$periodeNilai = \App\Services\Penugasan::periode($skol);
$terkunciNilai = modeLihat() || \App\Services\AlurRapor::status($waliNilai,kls(),$periodeNilai)!=='draf' || \App\Services\AkunService::pusat()->table('penyerahan_mapel')->where('periode',$periodeNilai)->whereIn('tugas_id',\App\Services\Penugasan::aktif()->where('t.wali_id',$waliNilai)->where('t.kelas',kls())->where('t.mapel_id',$cur['id'])->pluck('t.id'))->exists();
@endphp
@if($terkunciNilai)<div class="notice"><strong>Mode lihat — nilai terkunci.</strong> Penyerahan harus dikembalikan melalui Finalisasi sebelum nilai diubah. Rapor final hanya dapat dibuka kembali sesuai hak akses.</div>@endif
<div class="page-heading">
    <div>
        <h1>{{ $tugas ? $cur['nama'] : 'Isi nilai' }}</h1>
        @if ($tugas)<strong>Kelas {{ $skol['kelas'] }} · Wali kelas {{ $tugas->wali }}</strong>@endif
        <p>Pilih penilaian, lalu ketik nilai siswa. Tekan Enter untuk lanjut ke siswa berikutnya.</p>
    </div>
    @if ($tugas)<div class="page-heading-actions"><a class="button button-secondary" href="{{ url('/kurikulum/tugas/'.$tugas->id) }}">Kurikulum &amp; TP</a><a class="button button-secondary" href="{{ url('/') }}">Kelas mengajar saya</a></div>@else
    <div class="page-heading-actions"><a class="button button-secondary" href="{{ url('/nilai/materi?' . http_build_query(['mapel' => $cur['id'] ?? null, 'agama' => $agamaPilih ?? null])) }}">Input LM dan TP</a><a class="button button-secondary" href="{{ url('/nilai/unggah?' . http_build_query(['mapel' => $cur['id'], 'agama' => $agamaPilih])) }}">Unggah nilai dari Excel</a></div>
    @endif
</div>

<form method="get" action="{{ url($tugas ? '/mengajar/'.$tugas->id : '/nilai') }}" class="toolbar">
    @unless ($tugas)<div class="field grow">
        <label for="mapel-select">Mata pelajaran</label>
        <select id="mapel-select" name="mapel" onchange="this.form.submit()">
            @foreach ($mapel as $m)
                <option value="{{ $m['id'] }}" {{ $m['id'] == $cur['id'] ? 'selected' : '' }}>{{ $m['nama'] }}</option>
            @endforeach
        </select>
    </div>
    @endunless
    @if (!empty($cur['is_agama']))
        <div class="field compact">
            <label for="agama-select">Agama</label>
            <select id="agama-select" name="agama" onchange="this.form.submit()">
                @foreach ($agamaList as $ag)
                    <option value="{{ $ag }}" {{ $ag === $agamaPilih ? 'selected' : '' }}>{{ $ag }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <span class="context-chip">KKTP saat ini: {{ (int)$cur['kktp'] }}</span>
</form>
@if (!empty($cur['is_agama']))
    <div class="notice">Mapel agama: setiap agama punya TP sendiri. Anda sedang mengisi nilai siswa beragama <strong>{{ $agamaPilih ?: '-' }}</strong>; pilih agama lain di atas untuk berpindah.</div>
@endif

@if (!$tugas && !$terkunciNilai)
<details class="form-disclosure spaced">
    <summary>Tambah tujuan pembelajaran</summary>
    <div class="disclosure-content">
        <form method="post" action="{{ url('/nilai/tp') }}" class="toolbar" data-loading-form>
            @csrf
            <input type="hidden" name="mapel" value="{{ $cur['id'] }}">
            @if (!empty($cur['is_agama']))<input type="hidden" name="agama" value="{{ $agamaPilih }}">@endif
            <div class="field compact">
                <label for="tp-jenis">Jenis penilaian</label>
                <select id="tp-jenis" name="jenis">
                    <option value="F">Formatif</option>
                    <option value="S">Sumatif lingkup materi</option>
                </select>
            </div>
            <div class="field compact">
                <label for="tp-kode">Kode TP</label>
                <input id="tp-kode" name="kode" placeholder="TP1" maxlength="12">
            </div>
            <div class="field grow">
                <label for="tp-lingkup">Lingkup materi</label>
                <input id="tp-lingkup" name="lingkup" placeholder="Contoh: Aku cinta lingkungan sekitar">
            </div>
            <div class="field grow">
                <label for="tp-nama">Nama tujuan pembelajaran / lingkup sumatif</label>
                <input id="tp-nama" name="nama" required placeholder="Contoh: Mengukur luas bangun datar">
            </div>
            <button class="button button-primary" type="submit">Tambah TP</button>
        </form>
    </div>
</details>
@endif

@php
    $aturan = opsiRapor($skol) + [
        'kata' => ($skol['kata_capaian'] ?? '') === 'pemahaman' ? 'pemahaman' : 'penguasaan',
        'predikat' => (bool)$skol['pakai_predikat'], 'bobot' => bobotNilai(),
    ];
@endphp
<form data-lembar-nilai="{{ json_encode($aturan) }}" method="post" action="{{ url($tugas ? '/mengajar/'.$tugas->id : '/nilai/simpan') }}" data-loading-form>
    @csrf
    <input type="hidden" name="mapel" value="{{ $cur['id'] }}">
    @if (!empty($cur['is_agama']))<input type="hidden" name="agama" value="{{ $agamaPilih }}">@endif
    <details class="opsional"><summary>KKTP dan rumus nilai akhir</summary><div class="grade-tools">
        <div class="field kktp-field">
            <label for="kktp">KKTP</label>
            <input @readonly($tugas || $terkunciNilai) id="kktp" type="number" name="kktp" min="0" max="100" value="{{ (int)$cur['kktp'] }}">
        </div>
        <p class="grade-formula">Nilai akhir (rapor) = <strong>(F × {{ (int)$skol['bobot_f'] }} + S × {{ (int)$skol['bobot_s'] }} + AS × {{ (int)$skol['bobot_as'] }}) ÷ jumlah bobot komponen dengan rata-rata yang terisi (termasuk nol)</strong>. Bobot diatur di Mapel &amp; KKTP.</p>
    </div>

    </details>
    @if (!count($tp))
        <div class="notice">Belum ada tujuan pembelajaran untuk mata pelajaran ini. {{ $tugas ? 'Buka menu Kurikulum & Pembelajaran untuk menambahkan TP. Nilai akhir semester sudah bisa diisi.' : 'Tambahkan TP untuk mengisi formatif dan sumatif lingkup materi.' }}</div>
    @endif

    @if (count($siswa))
        <div class="grade-filter" data-grade-filter hidden>
            <label class="field">Penilaian<select data-pilih-kolom>
                @foreach (array_merge($tpF, $tpS) as $i => $t)
                    <option value="{{ $i }}">{{ $t['jenis'] === 'F' ? 'Formatif' : 'Sumatif' }} {{ $t['slot'] }} · {{ $t['nama'] }}</option>
                @endforeach
                <option value="{{ count($tpF) + count($tpS) }}">Sumatif akhir · SAS</option>
                <option value="{{ count($tpF) + count($tpS) + 1 }}">Sumatif akhir · SAT</option>
                <option value="semua">Semua kolom</option>
            </select></label>
            <label class="field">Cari siswa<input type="search" data-cari-siswa placeholder="Ketik nama siswa" autocomplete="off"></label>
            <span data-jumlah-siswa role="status">{{ count($siswa) }} siswa</span>
            <label class="check"><input type="checkbox" data-rincian> Tampilkan rincian capaian</label>
        </div>
        <div class="table-wrap rekap-wrap">
            <table class="rekap">
                <caption class="sr-only">Rekap nilai {{ $cur['nama'] }}</caption>
                <thead>
                    <tr>
                        <th rowspan="3" scope="col" class="s1">NO</th>
                        <th rowspan="3" scope="col" class="s2">NAMA SISWA</th>
                        @if (count($tpF))<th colspan="{{ count($tpF) }}" scope="colgroup" class="g-f">FORMATIF</th>@endif
                        @if (count($tpS))<th colspan="{{ count($tpS) }}" scope="colgroup" class="g-s">SUMATIF LINGKUP MATERI</th>@endif
                        <th colspan="2" scope="colgroup" class="g-as">SUMATIF AKHIR SEMESTER</th>
                        <th rowspan="3" scope="col" class="hasil">NA FORMATIF (F)</th>
                        <th rowspan="3" scope="col" class="hasil">NA SUMATIF (S)</th>
                        <th rowspan="3" scope="col" class="hasil">NA SUMATIF AKHIR SEMESTER (AS)</th>
                        <th rowspan="3" scope="col" class="hasil akhir">NILAI AKHIR (RAPOR)</th>
                        <th colspan="2" scope="colgroup" class="hasil">Menonjol</th>
                        <th colspan="2" scope="colgroup" class="hasil">Perlu ditingkatkan</th>
                        <th colspan="2" rowspan="2" scope="colgroup" class="hasil">DESKRIPSI RAPOR</th>
                    </tr>
                    <tr>
                        @foreach ($tpF as $t)<th scope="col" class="no-kol">{{ $t['slot'] }}</th>@endforeach
                        @foreach ($tpS as $t)<th scope="col" class="no-kol">{{ $t['slot'] }}</th>@endforeach
                        <th scope="col" class="no-kol">1</th><th scope="col" class="no-kol">2</th>
                        <th scope="col" class="hasil">Nilai</th><th scope="col" class="hasil">TP</th>
                        <th scope="col" class="hasil">Nilai</th><th scope="col" class="hasil">TP</th>
                    </tr>
                    <tr>
                        @foreach ($tpF as $t)
                            <th scope="col" class="kode-kol" title="{{ $t['nama'] }}">
                                <abbr title="{{ $t['nama'] }}">{{ $t['kode'] }}</abbr>
                                @unless ($tugas || $terkunciNilai)<button class="hapus-kol" type="submit" formaction="{{ url('/nilai/tp/' . $t['id'] . '/hapus') }}" formmethod="post" aria-label="Hapus TP {{ $t['kode'] }}: {{ $t['nama'] }}" onclick="return confirm('Hapus TP ini beserta seluruh nilainya?')">×</button>@endunless
                            </th>
                        @endforeach
                        @foreach ($tpS as $t)
                            <th scope="col" class="kode-kol lingkup" title="{{ $t['nama'] }}">
                                <abbr title="{{ $t['nama'] }}">{{ \Illuminate\Support\Str::limit($t['nama'], 22) }}</abbr>
                                @unless ($tugas || $terkunciNilai)<button class="hapus-kol" type="submit" formaction="{{ url('/nilai/tp/' . $t['id'] . '/hapus') }}" formmethod="post" aria-label="Hapus sumatif {{ $t['nama'] }}" onclick="return confirm('Hapus sumatif ini beserta seluruh nilainya?')">×</button>@endunless
                            </th>
                        @endforeach
                        <th scope="col" class="kode-kol">SAS</th><th scope="col" class="kode-kol">SAT</th>
                        <th scope="col" class="hasil">Teratas</th><th scope="col" class="hasil">Terbawah</th>
                    </tr>
                    <tr class="kepala-fokus" hidden><th scope="col">No.</th><th scope="col">Nama siswa</th><th scope="col">Nilai</th><th scope="col">Nilai akhir</th></tr>
                </thead>
                <tbody>
                    @foreach ($siswa as $i => $s)
                        @php $h = $hit[$s['id']]; $dk = $desk[$s['id']]; @endphp
                        <tr data-siswa="{{ $s['id'] }}" data-lengkap="{{ $s['nama'] }}" data-nama="{{ panggilan($s) }}">
                            <td class="s1">{{ $i + 1 }}</td>
                            <td class="s2"><strong>{{ $s['nama'] }}</strong></td>
                            @foreach (array_merge($tpF, $tpS) as $t)
                                <td><input @readonly($terkunciNilai) class="score-input" type="number" inputmode="decimal" step="any" min="0" max="100" data-jenis="{{ $t['jenis'] }}" data-slot="{{ $t['slot'] }}" data-nama="{{ $t['nama'] }}" name="n[{{ $s['id'] }}][{{ $t['id'] }}]" value="{{ $nilai[$s['id']][$t['id']] ?? '' }}" aria-label="{{ $t['jenis'] === 'F' ? 'Formatif ' . $t['kode'] : 'Sumatif ' . $t['nama'] }} untuk {{ $s['nama'] }}"></td>
                            @endforeach
                            @foreach ([1, 2] as $sl)
                                <td><input @readonly($terkunciNilai) class="score-input" type="number" inputmode="decimal" step="any" min="0" max="100" data-jenis="AS" name="sas[{{ $s['id'] }}][{{ $sl }}]" value="{{ $sas[$s['id']][$sl] ?? '' }}" aria-label="Sumatif akhir semester {{ $sl }} untuk {{ $s['nama'] }}"></td>
                            @endforeach
                            <td class="hasil" data-hasil>{{ $h['F'] === null ? '' : fmt($h['F']) }}</td>
                            <td class="hasil" data-hasil>{{ $h['S'] === null ? '' : fmt($h['S']) }}</td>
                            <td class="hasil" data-hasil>{{ $h['AS'] === null ? '' : fmt($h['AS']) }}</td>
                            <td class="hasil akhir"><strong data-hasil data-akhir class="{{ ($h['na'] !== null && $h['na'] < $cur['kktp']) ? 'status-low' : '' }}">{{ $h['na'] === null ? '' : fmt($h['na']) }}</strong></td>
                            <td class="hasil" data-hasil>{{ $h['tinggi'] ? fmt($h['tinggi']['nilai']) : '' }}</td>
                            <td class="hasil" data-hasil>{{ $h['tinggi'] ? $h['tinggi']['k'] : '' }}</td>
                            <td class="hasil" data-hasil>{{ $h['rendah'] ? fmt($h['rendah']['nilai']) : '' }}</td>
                            <td class="hasil" data-hasil>{{ $h['rendah'] ? $h['rendah']['k'] : '' }}</td>
                            <td class="hasil desk" data-hasil>{{ ($dk[0] ?? '-') !== '-' ? $dk[0] : '' }}</td>
                            <td class="hasil desk" data-hasil>{{ ($dk[1] ?? '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="form-hint">Isi satu per satu langsung di kolomnya: formatif per TP, sumatif per lingkup materi, dan dua kolom sumatif akhir semester. Pindah antar kolom dengan Tab atau panah. Hasil dihitung saat mengetik. Simpan untuk memperbarui leger dan rapor.</p>

        @if (count($tp))
            <details class="form-disclosure spaced">
                <summary>Daftar tujuan pembelajaran (sama dengan lembar INPUT LM TP)</summary>
                <div class="disclosure-content">
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th scope="col">Jenis</th><th scope="col">No.</th><th scope="col">Kode</th><th scope="col">Lingkup materi</th><th scope="col">Tujuan pembelajaran</th></tr></thead>
                            <tbody>
                                @foreach ($tp as $t)
                                    <tr><td>{{ $t['jenis'] === 'F' ? 'Formatif' : 'Sumatif' }}</td><td>{{ $t['slot'] }}</td><td>{{ $t['kode'] ?: '-' }}</td><td>{{ $t['lingkup'] ?: '-' }}</td><td>{{ $t['nama'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </details>
        @endif
        <div class="form-actions sticky-aksi">
            <span class="muted" role="status" data-status-nilai>Belum ada perubahan.</span>
            @if(!$terkunciNilai)<button class="button button-primary" type="submit">Simpan nilai</button>@endif
        </div>
    @else
        <div class="empty-state">
            <strong>Belum ada siswa di kelas ini</strong>
            @if ($tugas)<p>Daftar siswa akan tampil setelah wali kelas menambahkan siswa.</p>@else
            <p>Tambahkan siswa terlebih dahulu agar tabel input nilai dapat digunakan.</p>
            <a class="button button-primary" href="{{ url('/siswa') }}">Buka data siswa</a>@endif
        </div>
    @endif
</form>
<script src="{{ asset('js/lembar-nilai.js') }}" defer></script>
@endsection
