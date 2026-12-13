@php
    $bagianGuru = $bagianGuru ?? 'semua';
    $rom = $tugas->unique(fn($t)=>$t->wali_id.'-'.$t->kelas);
    $total = $tugas->sum('jumlah');
    $persen = $total ? round(100*$tugas->sum('dinilai')/$total) : 0;
    $riwayat = \App\Services\AkunService::pusat()->table('arsip_tugas')
        ->where('sekolah_id',akun()['sekolah_pusat_id'])->where('guru_id',session('akun_id'))->latest('id')->get();
@endphp
@if (in_array($bagianGuru,['kelas','input','semua'],true))
<section id="kelas-saya" class="panel spaced">
<div class="panel-header"><h2>{{ \App\Services\Penugasan::periode(sekolah()) }}</h2><span class="badge-peran">Semester aktif</span></div>
<div class="panel-body">
@if ($bagianGuru !== 'input')
<div class="angka-guru">
@foreach (['Rombel'=>$rom->count(),'Mata pelajaran'=>$tugas->pluck('mapel')->unique()->count(),'Siswa'=>$rom->sum('jumlah'),'Sudah dinilai'=>$persen.'%'] as $label=>$angka)
<div><strong>{{ $angka }}</strong>{{ $label }}</div>
@endforeach
</div>
<p class="form-hint">Progres dihitung dari jumlah siswa yang sudah memiliki nilai akhir per mata pelajaran.</p>
@endif
@if ($tugas->isNotEmpty())
<div class="toolbar">
@foreach (['mapel'=>'Mata pelajaran','kelas'=>'Tingkat','rombel'=>'Rombel'] as $kol=>$judul)
<label class="field grow">{{ $judul }}<select data-filter="{{ $kol }}"><option value="">Semua</option>
@foreach ($tugas->pluck($kol)->unique()->sort() as $isi)
@if (strlen((string)$isi))<option value="{{ $isi }}">{{ $isi }}</option>@endif
@endforeach
</select></label>
@endforeach
<button class="button button-secondary" type="button" id="reset-guru">Atur ulang</button></div>
<div id="input-nilai" class="table-wrap"><table>
<thead><tr><th>Kelas</th><th>Mata pelajaran</th><th>Wali kelas</th><th>Dinilai / siswa</th><th>Progres</th><th>Tindakan</th></tr></thead>
<tbody>
@foreach ($tugas as $t)
<tr data-tugas data-mapel="{{ $t->mapel }}" data-kelas="{{ $t->kelas }}" data-rombel="{{ $t->rombel }}">
<td><strong>{{ $t->kelas }}{{ $t->rombel }}</strong></td><td>{{ $t->mapel }}</td><td>{{ $t->wali }}</td>
<td>{{ $t->dinilai }} / {{ $t->jumlah }}</td><td><progress value="{{ $t->persen }}" max="100"></progress> {{ $t->persen }}%</td>
<td>@if ($bagianGuru === 'kelas')<a class="button button-secondary button-small" href="{{ url('/').'?bagian=input' }}">Buka input nilai</a>@else<a class="button button-primary button-small" href="{{ url('/mengajar/'.$t->id) }}">Isi nilai</a>@endif</td></tr>
@endforeach
</tbody></table></div>
<p id="kosong-guru" hidden>Tidak ada tugas yang cocok. Coba atur ulang filter.</p>
@else
<p>Belum ada tugas mengajar. Hubungi operator sekolah untuk menambahkan kelas.</p>
@endif
</div></section>
@endif
@if (in_array($bagianGuru,['rekap','semua'],true))
<section id="rekap-guru" class="panel spaced"><div class="panel-header"><h2>Rekap nilai</h2></div><div class="panel-body">
@php
    $aktifGuru = \App\Services\Penugasan::periode(sekolah());
    $pilihGuru = request('periode',$aktifGuru);
    if (!is_string($pilihGuru) || ($pilihGuru !== $aktifGuru && !$riwayat->contains('periode',$pilihGuru))) $pilihGuru = $aktifGuru;
@endphp
<form method="get" action="{{ url('/') }}" class="toolbar no-print">
@if ($bagianGuru !== 'semua')<input type="hidden" name="bagian" value="rekap">@endif
<label class="field grow">Tahun ajaran dan semester<select name="periode"><option value="{{ $aktifGuru }}">{{ $aktifGuru }} (aktif)</option>
@foreach ($riwayat->pluck('periode')->unique()->reject(fn($p)=>$p===$aktifGuru) as $p)<option value="{{ $p }}" @selected($p===$pilihGuru)>{{ $p }}</option>@endforeach</select></label><button class="button button-secondary">Tampilkan</button></form>
@if ($pilihGuru === $aktifGuru)
@foreach ($tugas as $t)
<details class="rekap-item" data-tugas data-mapel="{{ $t->mapel }}" data-kelas="{{ $t->kelas }}" data-rombel="{{ $t->rombel }}">
<summary>{{ $t->kelas }}{{ $t->rombel }} · {{ $t->mapel }} · {{ $t->wali }}</summary>
<table><thead><tr><th>Nama siswa</th><th>Nilai akhir</th></tr></thead><tbody>
@forelse ($t->rekap as $baris)
<tr><td>{{ $baris['nama'] }}</td><td>{{ $baris['na'] ?? 'Belum dinilai' }}</td></tr>
@empty
<tr><td colspan="2">Belum ada siswa.</td></tr>
@endforelse
</tbody></table></details>
@endforeach
@else
<p class="form-hint">Arsip nilai saat penugasan disimpan · hanya baca.</p>
@php $arsipGuru = $riwayat->where('periode',$pilihGuru)->flatMap(fn($h)=>json_decode($h->daftar,true) ?: [])->unique('key'); @endphp
@forelse ($arsipGuru as $a)
<details class="rekap-item"><summary>{{ $a['label'] }}</summary>
@if (array_key_exists('rekap',$a))
<table><thead><tr><th>Nama siswa</th><th>NIS</th><th>NISN</th><th>Nilai akhir</th></tr></thead><tbody>
@forelse ($a['rekap'] as $b)<tr><td>{{ $b['nama'] }}</td><td>{{ $b['nis'] ?? '—' }}</td><td>{{ $b['nisn'] ?? '—' }}</td><td>{{ $b['na'] ?? 'Belum dinilai' }}</td></tr>@empty<tr><td colspan="4">Belum ada siswa.</td></tr>@endforelse
</tbody></table>
@else<p>Arsip lama hanya berisi penugasan; nilai dapat diminta dari wali kelas.</p>@endif
</details>
@empty<p>Belum ada arsip penugasan.</p>@endforelse
@endif
<details class="rekap-item"><summary>Riwayat penugasan per semester</summary>
@if ($riwayat->isNotEmpty())
<label class="field">Pilih periode<select id="filter-periode"><option value="">Semua periode</option>
@foreach ($riwayat->pluck('periode')->unique() as $periode)
<option value="{{ $periode }}">{{ $periode }}</option>
@endforeach
</select></label>
@endif
@forelse ($riwayat as $h)
<p data-periode="{{ $h->periode }}"><strong>{{ $h->periode }} · {{ $h->disimpan }}</strong><br>{{ collect(json_decode($h->daftar,true))->pluck('label')->implode(', ') ?: 'Tidak ada tugas' }}</p>
@empty
<p>Belum ada riwayat.</p>
@endforelse
</details></div></section>
@endif
<script src="{{ asset('js/guru.js') }}"></script>
