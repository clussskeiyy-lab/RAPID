@extends('layout')
@section('title','Kurikulum & Pembelajaran | RAPID')
@section('content')
<div class="page-heading"><div><h1>Kurikulum & Pembelajaran</h1><p>{{ $periode }} · {{ $kur->nama ?? 'Kurikulum sekolah belum diaktifkan' }}</p></div>@if($t)<a class="button button-secondary" href="{{ url('/mengajar/'.$t->id).($agama?'?agama='.urlencode($agama):'') }}">Buka input nilai</a>@endif</div>
<section class="panel spaced"><div class="panel-header"><h2>Penugasan mengajar</h2></div><div class="panel-body">
@if($tugas->isEmpty())<p>Belum ada mata pelajaran yang ditugaskan. Hubungi operator.</p>@else
<form class="toolbar" method="get" action="{{ url('/kurikulum') }}"><label class="field grow">Mata pelajaran & rombel<select name="tugas" required><option value="">Pilih penugasan</option>@foreach($tugas as $item)<option value="{{ $item->id }}" @selected($t && $t->id==$item->id)>{{ $item->mapel }} · Kelas {{ $item->kelas }}{{ $item->rombel }} · {{ $item->wali }}</option>@endforeach</select></label><button class="button button-primary">Buka pembelajaran</button></form>
@endif
</div></section>
@if($t)
@if($terkunci)<div class="notice">Mode baca: nilai sudah diserahkan atau rapor sedang diperiksa/final. Minta wali kelas/operator membuka kembali sebelum mengubah pembelajaran.</div>@endif
<section class="panel spaced"><div class="panel-header"><h2>{{ $m->nama }} · Kelas {{ $t->kelas }}{{ $t->rombel }}</h2><span class="badge-peran">Fase {{ $fase }}</span></div><div class="panel-body">
@if($agamaList)<form method="get" class="toolbar" action="{{ url('/kurikulum/tugas/'.$t->id) }}"><label class="field grow">Agama<select name="agama">@foreach($agamaList as $a)<option @selected($agama===$a)>{{ $a }}</option>@endforeach</select></label><button class="button button-secondary">Tampilkan</button></form>@endif
<h3>Referensi capaian pembelajaran (CP)</h3>
@if($cp)<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $cp->isi }}</p><p><strong>Sumber:</strong> {{ $cp->sumber }} · Referensi #{{ $cp->id }}</p>@else<p>Belum ada CP yang disetujui untuk fase dan mapel ini. Hubungi operator atau ajukan sumber resmi. RAPID tidak mengisi teks CP contoh sebagai CP resmi.</p>@endif
<p>CP resmi bersifat hanya baca. Guru dapat mengajukan referensi yang perlu diperbarui.</p>
@if($kur && !$terkunci)<details class="form-disclosure"><summary>Usulkan pembaruan CP</summary><form class="disclosure-content" method="post" action="{{ url('/kurikulum/tugas/'.$t->id) }}">@csrf @include('kurikulum.hidden',['aksi'=>'usulan'])
<label class="field">Isi CP dari sumber resmi<textarea name="isi" rows="5" maxlength="30000" required></textarea></label><label class="field">Sumber dokumen / nomor keputusan / tautan<input name="sumber" maxlength="500" required></label><div class="form-actions"><button class="button button-primary">Kirim usulan</button></div></form></details>@endif
@if($usulan->isNotEmpty())<details class="form-disclosure"><summary>Riwayat usulan saya ({{ $usulan->count() }})</summary><div class="disclosure-content">@foreach($usulan as $u)<p><strong>#{{ $u->id }} · {{ ucfirst($u->status) }}</strong> — {{ $u->sumber }}</p>@endforeach</div></details>@endif
</div></section>
<section class="panel spaced"><div class="panel-header"><h2>Analisis CP & alur tujuan pembelajaran (ATP)</h2></div><div class="panel-body">
@if($rencana && $rencana->cp_id && $rencana->cp_id!=($cp->id??null))<div class="notice">Analisis sebelumnya mengacu pada referensi CP #{{ $rencana->cp_id }}. Tinjau kembali sebelum menyimpan.</div>@endif
<form method="post" action="{{ url('/kurikulum/tugas/'.$t->id) }}">@csrf @include('kurikulum.hidden',['aksi'=>'rencana'])
<label class="field">Analisis CP<textarea name="analisis" rows="4" maxlength="12000" @disabled($terkunci) placeholder="Uraikan kompetensi dan kebutuhan pembelajaran.">{{ old('analisis',$rencana->analisis??'') }}</textarea></label>
<label class="field">ATP (urutan TP)<textarea name="atp" rows="6" maxlength="16000" @disabled($terkunci) placeholder="1. TP1 …&#10;2. TP2 …">{{ old('atp',$rencana->atp??'') }}</textarea></label>
<p>ATP berupa urutan rencana pembelajaran. Kolom penilaian diatur pada TP dan lingkup materi di bawah.</p>@unless($terkunci)<div class="form-actions"><button class="button button-primary">Simpan analisis & ATP</button></div>@endunless</form>
</div></section>
<section class="panel spaced"><div class="panel-header"><h2>KKTP mata pelajaran</h2></div><div class="panel-body"><form method="post" action="{{ url('/kurikulum/tugas/'.$t->id) }}" class="toolbar">@csrf @include('kurikulum.hidden',['aksi'=>'kktp'])<label class="field">KKTP (0–100)<input type="number" name="kktp" min="0" max="100" value="{{ $m->kktp }}" required @disabled($terkunci)></label>@unless($terkunci)<button class="button button-primary">Simpan KKTP</button>@endunless</form><p>KKTP berlaku untuk seluruh mata pelajaran pada rombel ini, termasuk semua agama jika mapel agama.</p></div></section>
<section class="panel spaced"><div class="panel-header"><h2>Tujuan pembelajaran & lingkup materi</h2></div><div class="panel-body">
<p>Perubahan langsung muncul di lembar input nilai dan wali kelas. ID kolom dan nilai lama dipertahankan. Jangan mengganti makna TP yang sudah dinilai tanpa memeriksa kembali nilai terkait.</p>
@foreach(['F'=>'Tujuan pembelajaran formatif (TP)','S'=>'Lingkup materi sumatif'] as $jenis=>$judul)
<details class="form-disclosure spaced" @if($jenis===old('jenis','F')) open @endif><summary>{{ $judul }}</summary><form class="disclosure-content" method="post" action="{{ url('/kurikulum/tugas/'.$t->id) }}">@csrf @include('kurikulum.hidden',['aksi'=>'tp'])<input type="hidden" name="jenis" value="{{ $jenis }}">
<div class="table-wrap"><table><thead><tr><th>Kolom</th>@if($jenis==='F')<th>Kode</th><th>Lingkup materi</th>@endif<th>{{ $jenis==='F'?'Tujuan pembelajaran':'Lingkup materi' }}</th></tr></thead><tbody>
@foreach(array_unique(array_merge(range(1,\App\Support\KolomTp::batas($jenis)),array_keys($kolom[$jenis]))) as $slot)
@php $row=$kolom[$jenis][$slot]??null; $readonly=$terkunci||($m->is_agama && $row && $row->agama===null); @endphp
<tr><th>{{ $slot }}</th>@if($jenis==='F')<td><input aria-label="Kode TP {{ $slot }}" name="baris[{{ $slot }}][kode]" maxlength="40" value="{{ $row->kode??'' }}" placeholder="TP{{ $slot }}" @disabled($readonly)></td><td><input aria-label="Lingkup materi {{ $slot }}" name="baris[{{ $slot }}][lingkup]" maxlength="500" value="{{ $row->lingkup??'' }}" @disabled($readonly)></td>@endif
<td><textarea aria-label="{{ $judul }} {{ $slot }}" name="baris[{{ $slot }}][nama]" rows="2" maxlength="1500" @disabled($readonly) @required($row && !$readonly)>{{ $row->nama??'' }}</textarea>@if($m->is_agama && $row && $row->agama===null)<small>TP umum — hanya wali kelas dapat mengubah</small>@endif</td></tr>
@endforeach
</tbody></table></div>@unless($terkunci)<div class="form-actions"><button class="button button-primary">Simpan {{ $jenis==='F'?'TP':'lingkup materi' }}</button></div>@endunless</form></details>
@endforeach
</div></section>
@if(!$terkunci && $salin->isNotEmpty())<section class="panel spaced"><div class="panel-header"><h2>Salin TP antarrombel</h2></div><div class="panel-body"><p>Salin seluruh TP dan lingkup materi (termasuk seluruh kelompok agama, bila ada) ke rombel setingkat dengan mapel sama. Hanya rombel yang belum memiliki TP atau nilai dapat menerima salinan. Nilai siswa tidak ikut disalin.</p><form class="toolbar" method="post" action="{{ url('/kurikulum/tugas/'.$t->id) }}">@csrf @include('kurikulum.hidden',['aksi'=>'salin'])<label class="field grow">Rombel tujuan<select name="tujuan" required><option value="">Pilih rombel</option>@foreach($salin as $x)<option value="{{ $x->id }}">{{ $x->kelas }}{{ $x->rombel }} · {{ $x->wali }}</option>@endforeach</select></label><button class="button button-secondary">Salin TP</button></form></div></section>@endif
@endif
@endsection
