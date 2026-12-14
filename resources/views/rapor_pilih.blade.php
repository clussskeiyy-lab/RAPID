@extends('layout')
@section('title', ($arsip ? 'Arsip siswa' : 'Cetak rapor').' | RAPID')
@section('content')
<div class="page-heading"><div><h1>{{ $arsip ? 'Arsip siswa' : 'Cetak rapor siswa' }}</h1>
<p>{{ $arsip ? 'Riwayat siswa tidak aktif, lulus dan rapor semester sebelumnya.' : 'Pilih satu atau beberapa siswa untuk pratinjau sebelum mencetak.' }}</p></div></div>
@php
    $alamat = $ctx['operator'] ? '/operator/arsip-siswa' : ($arsip ? '/siswa/arsip' : '/rapor');
    $labelStatus = ['aktif'=>'Aktif','nonaktif'=>'Tidak aktif','lulus'=>'Lulus'];
@endphp
<form method="get" action="{{ url($alamat) }}" class="toolbar no-print">
    @if ($ctx['operator'])
    <label class="field grow">Akun wali kelas<select name="wali" onchange="if(this.form.elements.periode)this.form.elements.periode.disabled=true;this.form.submit()">
        @foreach ($ctx['akunWali'] as $a)<option value="{{ $a->id }}" @selected($ctx['wali']==$a->id)>{{ $a->nama }}</option>@endforeach
    </select></label>
    @endif
    @if ($ctx['periodeList'])
    <label class="field grow">Tahun ajaran / semester<select name="periode">
        @foreach ($ctx['periodeList'] as $p=>$info)<option value="{{ $p }}" @selected($p===$ctx['periode'])>{{ $p }}{{ $info['aktif'] ? ' (aktif)' : ' (arsip)' }}</option>@endforeach
    </select></label>
    @endif
    @if ($arsip)<label class="field">Kelas<select name="kelas">@for ($i=1;$i<=6;$i++)<option value="{{ $i }}" @selected($ctx['kelas']===$i)>{{ $i }}</option>@endfor</select></label>@endif
    <label class="field">Status<select name="status_siswa">@foreach (['semua'=>'Semua','aktif'=>'Aktif','arsip'=>'Tidak aktif / lulus','nonaktif'=>'Tidak aktif','lulus'=>'Lulus'] as $k=>$v)<option value="{{ $k }}" @selected($ctx['status']===$k)>{{ $v }}</option>@endforeach</select></label>
    <button class="button button-secondary">Tampilkan</button>
</form>
@if (count($ctx['periodeList']) <= 1)<p class="form-hint">Semester lain akan muncul setelah operator mengganti periode dan arsip tersedia. Data yang belum pernah disimpan tidak ditampilkan.</p>@endif
@if (!$ctx['operator'])<p class="no-print"><a class="text-link" href="{{ url($arsip ? '/rapor' : '/siswa/arsip') }}">{{ $arsip ? 'Kembali ke cetak rapor' : 'Buka arsip siswa' }}</a></p>@endif
@if (count($siswa))
<form method="get" action="{{ url($ctx['operator'] ? '/operator/arsip-siswa/cetak' : '/rapor/pilihan') }}" id="form-cetak">
    <input type="hidden" name="periode" value="{{ $ctx['periode'] }}">
    @if ($arsip)<input type="hidden" name="arsip" value="1"><input type="hidden" name="kelas" value="{{ $ctx['kelas'] }}">@endif
    @if ($ctx['operator'])<input type="hidden" name="wali" value="{{ $ctx['wali'] }}">@endif
    <div class="toolbar no-print"><button class="button button-primary" type="submit" id="btn-cetak">Pratinjau rapor pilihan</button><button class="button button-secondary" type="submit" name="cover" value="1">Cetak ulang cover & identitas pilihan</button><button class="button button-secondary" type="button" id="hapus-pilih">Kosongkan pilihan</button></div>
    <div class="table-wrap"><table><thead><tr><th><input type="checkbox" id="semua-siswa" aria-label="Pilih semua"></th><th>No.</th><th>Nama siswa</th><th>NIS</th><th>NISN</th><th>Status pada periode</th><th>Aksi</th></tr></thead><tbody>
    @foreach ($siswa as $s)
        <tr><td><input type="checkbox" name="siswa[]" value="{{ $s['id'] }}" aria-label="Pilih {{ $s['nama'] }}"></td><td>{{ $loop->iteration }}</td><td>{{ $s['nama'] }}</td><td>{{ $s['nis'] ?: '—' }}</td><td>{{ $s['nisn'] ?: '—' }}</td><td>{{ $labelStatus[$s['status_siswa']] ?? 'Aktif' }}</td>
        <td><a class="button button-secondary button-small" href="{{ url($ctx['operator'] ? '/operator/arsip-siswa/cetak' : '/rapor/pilihan').'?'.http_build_query(['siswa'=>[$s['id']],'periode'=>$ctx['periode'],'arsip'=>(int)$arsip,'kelas'=>$ctx['kelas'],'wali'=>$ctx['wali']]) }}">Pratinjau</a>
        @if ($arsip && !$ctx['operator'] && !$ctx['historis'] && $ctx['kelas'] === (int)session('kelas') && !modeLihat())<a class="text-link" href="{{ url('/siswa/'.$s['id'].'/edit') }}">Edit status</a>@endif</td></tr>
    @endforeach
    </tbody></table></div>
</form>
<style>#form-cetak input[type=checkbox]{width:18px;height:18px;min-height:0;accent-color:#2563eb;vertical-align:middle}</style>
<script>(()=>{const f=document.getElementById('form-cetak'), a=document.getElementById('semua-siswa'), c=[...f.querySelectorAll('input[name="siswa[]"]')], b=document.getElementById('btn-cetak');function sync(){const n=c.filter(x=>x.checked).length;b.disabled=!n;b.textContent='Pratinjau rapor pilihan ('+n+')';a.checked=n===c.length;a.indeterminate=n>0&&n<c.length;}a.addEventListener('change',()=>{c.forEach(x=>x.checked=a.checked);sync()});c.forEach(x=>x.addEventListener('change',sync));document.getElementById('hapus-pilih').addEventListener('click',()=>{c.forEach(x=>x.checked=false);sync()});sync()})();</script>
@else
<div class="empty-state"><strong>Tidak ada siswa pada pilihan ini.</strong><p>Ubah kelas, periode, atau status siswa.</p></div>
@endif
@endsection
