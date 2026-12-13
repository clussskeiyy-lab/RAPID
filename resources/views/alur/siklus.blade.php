@extends('layout')
@section('title','Kenaikan kelas & kelulusan | RAPID')
@section('content')
<header class="page-heading"><div><h1>Kenaikan kelas & kelulusan</h1><p>Periode aktif: {{ $periode }}</p></div></header>
<div class="notice">Selesaikan finalisasi rapor seluruh kelas berisi siswa. Atur rombel tujuan di Pembagian tugas terlebih dahulu. Sebelum membuka periode baru, buat cadangan dan pastikan pengguna lain keluar.</div>
@if((int)$sk['semester']===2)
<section class="panel spaced"><div class="panel-header"><h2>Kelulusan kelas 6</h2></div><div class="panel-body">
@forelse($lulus as $key=>$daftar)
<h3>Kelas 6{{ $kelas[$key]['rombel'] }} — {{ $kelas[$key]['nama'] }}</h3><p>{{ count($daftar) }} siswa diputuskan lulus oleh wali kelas.</p>
@if(count($daftar))<details><summary>Lihat nama siswa</summary><ul>@foreach($daftar as $s)<li>{{ $s->nama }}</li>@endforeach</ul></details>
<form method="post" action="{{ url('/operator/siklus/lulus') }}">@csrf<input type="hidden" name="target" value="{{ $key }}"><div class="siklus-konfirmasi"><label class="check"><input type="checkbox" name="konfirmasi" value="1" required><span>Konfirmasi kelulusan sesuai keputusan sekolah</span></label><div class="form-actions"><button type="submit" class="button button-primary" @disabled($status[$key]!=='final')>Proses {{ count($daftar) }} siswa ke arsip alumni</button></div></div></form>@endif
@empty<p>Belum ada rombel kelas 6.</p>@endforelse
</div></section>@endif
<form method="post" action="{{ url('/operator/siklus') }}" onsubmit="return confirm('Buka periode berikutnya? Arsip lama tetap disimpan.')">@csrf<input type="hidden" name="periode" value="{{ $periode }}">
<section class="panel spaced"><div class="panel-header"><h2>Buka {{ (int)$sk['semester']===2?'tahun ajaran baru':'semester genap' }}</h2></div><div class="panel-body">
<div class="table-wrap"><table><thead><tr><th>Rombel sekarang</th><th>Aktif</th><th>Rapor</th>@if((int)$sk['semester']===2)<th>Tujuan siswa naik kelas</th>@endif</tr></thead><tbody>
@foreach($kelas as $key=>$k)@if($k['jumlah'])<tr><td>{{ $k['kelas'] }}{{ $k['rombel'] }} · {{ $k['nama'] }}</td><td>{{ $k['jumlah'] }}</td><td>{{ $status[$key] }}</td>@if((int)$sk['semester']===2)<td>@if($k['kelas']<6)<select name="tujuan[{{ $key }}]"><option value="">Pilih rombel tujuan</option>@foreach($kelas as $tk=>$t)@if($t['kelas']===$k['kelas']+1 && $t['aktif'])<option value="{{ $tk }}">{{ $t['kelas'] }}{{ $t['rombel'] }} · {{ $t['nama'] }}</option>@endif @endforeach</select>@else Arsip alumni / tetap kelas 6 @endif</td>@endif</tr>@endif @endforeach
</tbody></table></div>
<details><summary>Mutasi / pindah rombel per siswa (opsional, berlaku periode berikutnya)</summary>
@foreach($kelas as $key=>$k)@if($k['jumlah'])<details><summary>{{ $k['kelas'] }}{{ $k['rombel'] }} · {{ $k['nama'] }}</summary>
<div class="table-wrap"><table><thead><tr><th>Siswa</th><th>Rombel khusus</th></tr></thead><tbody>@foreach($murid[$key] as $s)
@php $tingkat=((int)$sk['semester']===2 && $s->naik==='Ya')?$k['kelas']+1:$k['kelas']; @endphp
@if($tingkat<=6)<tr><td>{{ $s->nama }}</td><td><select name="mutasi[{{ $key }}][{{ $s->id }}]"><option value="">Ikuti tujuan kelas</option>@foreach($kelas as $tk=>$t)@if($t['kelas']===$tingkat && $t['aktif'])<option value="{{ $tk }}">{{ $t['kelas'] }}{{ $t['rombel'] }} · {{ $t['nama'] }}</option>@endif @endforeach</select></td></tr>@endif
@endforeach</tbody></table></div></details>@endif @endforeach</details><p>Siswa yang tidak naik tetap di rombel asal. Nilai, absensi, dan catatan semester baru dimulai kosong. Penugasan guru per rombel dipertahankan. TP dan lingkup materi rombel disalin seperti periode sebelumnya; periksa kesesuaiannya sebelum mengajar.</p><div class="siklus-konfirmasi">
    <label class="check"><input type="checkbox" name="salin_kurikulum" value="1" checked><span>Salin referensi kurikulum/CP aktif dan rencana ATP ke periode baru <small>(kurikulum dan CP perlu ditinjau kembali oleh kepala sekolah)</small></span></label>
    <label class="check"><input type="checkbox" name="konfirmasi" value="1" required><span>Sudah membuat cadangan dan memeriksa seluruh data</span></label>
    <div class="form-actions"><button type="submit" class="button button-primary">Buka periode berikutnya</button></div>
</div>
</div></section></form>
@endsection
