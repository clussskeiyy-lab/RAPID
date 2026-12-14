@extends('layout')
@section('title', 'Guru Mapel | RAPID')
@section('content')
@php $judulGuru=['kelas'=>'Kelas mengajar saya','input'=>'Input nilai','rekap'=>'Rekap nilai','profil'=>'Profil saya'][$bagian]; @endphp
@include('partials.banner-peran', ['bannerJenis'=>'guru','bannerJudul'=>'Guru Mata Pelajaran','bannerSub'=>'Mata pelajaran sesuai penugasan operator'])
<header class="page-heading"><div><h1>{{ $judulGuru }}</h1><p>{{ $bagian==='profil' ? 'Kelola informasi akun Anda.' : 'Penugasan sesuai kelas dan mata pelajaran yang diberikan operator.' }}</p></div></header>
@if ($bagian==='kelas' || $bagian==='input')
<section class="panel spaced"><div class="panel-header"><h2>{{ $aktif }}</h2><span class="badge-peran">Semester aktif</span></div><div class="panel-body">
@if ($bagian==='kelas')
<div class="angka-guru">@foreach (['Rombel'=>$tugas->unique(fn($t)=>$t->wali_id.'-'.$t->kelas)->count(),'Mata pelajaran'=>$tugas->pluck('mapel')->unique()->count(),'Penugasan'=>$tugas->count()] as $label=>$angka)<div><strong>{{ $angka }}</strong>{{ $label }}</div>@endforeach</div>
@endif
@if ($tugas->isNotEmpty())
<div class="toolbar">@foreach (['mapel'=>'Mata pelajaran','kelas'=>'Tingkat','rombel'=>'Rombel'] as $kol=>$judul)<label class="field grow">{{ $judul }}<select data-filter="{{ $kol }}"><option value="">Semua</option>@foreach ($tugas->pluck($kol)->unique()->sort() as $isi)@if (strlen((string)$isi))<option value="{{ $isi }}">{{ $isi }}</option>@endif @endforeach</select></label>@endforeach<button class="button button-secondary" type="button" id="reset-guru">Atur ulang</button></div>
<div class="table-wrap"><table><thead><tr><th>Kelas</th><th>Mata pelajaran</th><th>Wali kelas</th><th>Progres nilai</th><th>Tindakan</th></tr></thead><tbody>
@foreach ($tugas as $t)<tr data-tugas data-mapel="{{ $t->mapel }}" data-kelas="{{ $t->kelas }}" data-rombel="{{ $t->rombel }}"><td><strong>{{ $t->kelas }}{{ $t->rombel }}</strong></td><td>{{ $t->mapel }}</td><td>{{ $t->wali }}</td><td>{{ $t->dinilai_aktif }} / {{ $t->jumlah_aktif }}</td><td><a class="button button-primary button-small" href="{{ url('/mengajar/'.$t->id) }}">{{ $t->diserahkan ? 'Lihat nilai' : 'Isi nilai' }}</a> <a class="button button-secondary button-small" href="{{ url('/kurikulum/tugas/'.$t->id) }}">Kurikulum &amp; TP</a> @if($t->diserahkan)<small>Diserahkan</small>@else<form method="post" action="{{ url('/mengajar/'.$t->id.'/serah') }}" style="display:inline">@csrf<input type="hidden" name="periode" value="{{ $aktif }}"><button class="button button-secondary button-small" name="aksi" value="kirim" @disabled(!$t->jumlah_aktif || $t->dinilai_aktif!==$t->jumlah_aktif)>Serahkan nilai</button></form>@if(!$t->jumlah_aktif || $t->dinilai_aktif!==$t->jumlah_aktif)<small>Lengkapi nilai siswa aktif.</small>@endif @endif</td></tr>@endforeach
</tbody></table></div><p id="kosong-guru" hidden>Tidak ada tugas yang cocok.</p>
@else <p>Belum ada tugas mengajar. Hubungi operator sekolah.</p> @endif
</div></section>
<script src="{{ asset('js/guru.js') }}"></script>
@elseif ($bagian==='rekap')
<form method="get" action="{{ url('/') }}" class="toolbar"><input type="hidden" name="bagian" value="rekap"><label class="field grow">Tahun ajaran / semester<select name="periode">@foreach ($periodeList as $p)<option value="{{ $p }}" @selected($p===$periode)>{{ $p }}</option>@endforeach</select></label><button class="button button-secondary">Tampilkan</button><button type="button" class="button button-primary" onclick="window.print()">Cetak rekap</button></form>
<section class="panel spaced"><div class="panel-header"><h2>Rekap nilai · {{ $periode }}</h2></div><div class="panel-body">
@if ($periode===$aktif)
@forelse ($tugas as $t)
<details class="rekap-item"><summary>{{ $t->kelas }}{{ $t->rombel }} · {{ $t->mapel }} · {{ $t->wali }}</summary><table><thead><tr><th>Nama siswa</th><th>Nilai akhir</th></tr></thead><tbody>@forelse ($t->rekap as $baris)<tr><td>{{ $baris['nama'] }}</td><td>{{ $baris['na'] ?? 'Belum dinilai' }}</td></tr>@empty<tr><td colspan="2">Belum ada siswa.</td></tr>@endforelse</tbody></table></details>
@empty <p>Belum ada tugas mengajar.</p> @endforelse
@else
@forelse ((array)json_decode($riwayat->daftar ?? '[]',true) as $t)
<details class="rekap-item"><summary>{{ $t['label'] ?? 'Penugasan' }}</summary>
@if (is_array($t['rekap'] ?? null))<table><thead><tr><th>Nama siswa</th><th>Nilai akhir</th></tr></thead><tbody>@forelse ($t['rekap'] as $baris)<tr><td>{{ $baris['nama'] }}</td><td>{{ $baris['na'] ?? 'Belum dinilai' }}</td></tr>@empty<tr><td colspan="2">Tidak ada siswa pada periode ini.</td></tr>@endforelse</tbody></table>@else<p>Arsip lama hanya menyimpan penugasan, belum menyimpan salinan nilai.</p>@endif</details>
@empty <p>Tidak ada riwayat pada periode ini.</p> @endforelse
@endif
</div></section>
@else
<section class="panel spaced"><div class="panel-body"><div class="form-grid"><div><strong>Nama</strong><p>{{ akun()['nama'] }}</p></div><div><strong>Username</strong><p>{{ akun()['username'] }}</p></div><div><strong>NIP</strong><p>{{ akun()['nip'] ?? '—' }}</p></div></div><a class="button button-secondary" href="{{ url('/sandi') }}">Ganti kata sandi</a></div></section>
@endif
@endsection
