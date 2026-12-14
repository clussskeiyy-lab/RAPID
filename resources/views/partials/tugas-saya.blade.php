@php
    $rom = $tugas->unique(fn($t)=>$t->wali_id.'-'.$t->kelas);
    $total = $tugas->sum('jumlah_aktif');
    $persen = $total ? round(100*$tugas->sum('dinilai_aktif')/$total) : 0;
    $riwayat = \App\Services\AkunService::pusat()->table('arsip_tugas')
        ->where('sekolah_id',akun()['sekolah_pusat_id'])->where('guru_id',session('akun_id'))->latest('id')->get();
@endphp
<section id="kelas-saya" class="panel spaced">
<div class="panel-header"><h2>{{ \App\Services\Penugasan::periode(sekolah()) }}</h2><span class="badge-peran">Semester aktif</span></div>
<div class="panel-body">
<div class="angka-guru">
@foreach (['Rombel'=>$rom->count(),'Mata pelajaran'=>$tugas->pluck('mapel')->unique()->count(),'Siswa'=>$rom->sum('jumlah_aktif'),'Sudah dinilai'=>$persen.'%'] as $label=>$angka)
<div><strong>{{ $angka }}</strong>{{ $label }}</div>
@endforeach
</div>
<p class="form-hint">Progres dihitung dari jumlah siswa yang sudah memiliki nilai akhir per mata pelajaran.</p>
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
<td>{{ $t->dinilai_aktif }} / {{ $t->jumlah_aktif }}</td><td><progress value="{{ $t->persen }}" max="100"></progress> {{ $t->persen }}%</td>
<td><a class="button button-primary button-small" href="{{ url('/mengajar/'.$t->id) }}">{{ $t->diserahkan ? 'Lihat nilai' : 'Isi nilai' }}</a> @if($t->diserahkan)<small>Diserahkan</small>@else<form method="post" action="{{ url('/mengajar/'.$t->id.'/serah') }}" style="display:inline">@csrf<input type="hidden" name="periode" value="{{ \App\Services\Penugasan::periode(sekolah()) }}"><button class="button button-secondary button-small" name="aksi" value="kirim" @disabled(!$t->jumlah_aktif || $t->dinilai_aktif!==$t->jumlah_aktif)>Serahkan nilai</button></form>@endif</td></tr>
@endforeach
</tbody></table></div>
<p id="kosong-guru" hidden>Tidak ada tugas yang cocok. Coba atur ulang filter.</p>
@else
<p>Belum ada tugas mengajar. Hubungi operator sekolah untuk menambahkan kelas.</p>
@endif
</div></section>
<section id="rekap-guru" class="panel spaced"><div class="panel-header"><h2>Rekap nilai</h2></div><div class="panel-body">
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
<script src="{{ asset('js/guru.js') }}"></script>
