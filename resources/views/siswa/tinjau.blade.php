@extends('layout')
@section('title','Periksa impor siswa | RAPID')
@section('content')
<header class="page-heading"><div><h1>Periksa data siswa</h1><p>{{ sekolah()['nama'] }} · Kelas {{ sekolah()['kelas'] }} · {{ count($siap) }} siap ditambahkan · {{ count($galat) }} dilewati</p></div></header>
<p class="notice">Hanya baris berstatus Siap yang akan disimpan. Data lama tetap dipertahankan. Periksa kembali nomor induk dan kelas tujuan.</p>
<div class="table-wrap"><table><thead><tr><th>Baris</th><th>Nama</th><th>Status</th><th>NIS</th><th>NISN</th><th>L/P</th><th>Agama</th><th>Tempat lahir</th><th>Tanggal lahir</th></tr></thead>
<tbody>@foreach ($data as $n=>$r)
<tr><td>{{ $n }}</td><td>{{ $r['nama'] }}</td><td>{{ $galat[$n] ?? 'Siap' }}</td><td>{{ $r['nis'] }}</td><td>{{ $r['nisn'] }}</td><td>{{ $r['jk'] }}</td><td>{{ $r['agama'] }}</td><td>{{ $r['tempat_lahir'] }}</td><td>{{ $siap[$n]['tgl_lahir'] ?? $r['tgl_lahir'] }}</td></tr>
@endforeach</tbody></table></div>
<form class="toolbar" method="post" action="{{ url('/siswa/impor/simpan') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<a class="button button-secondary" href="{{ url('/siswa') }}">Batal</a>
@if ($siap)<button class="button button-primary">Simpan {{ count($siap) }} siswa</button>@endif
</form>
@endsection
