@extends('layout')
@section('title','Cadangan data | RAPID')
@section('content')
<header class="page-heading"><div><h1>Cadangan & pemulihan</h1><p>Cadangkan seluruh database sekolah dan arsip periode. Berkas berisi data pribadi; simpan dengan aman.</p></div></header>
<form method="post" action="{{ url('/operator/cadangan') }}">@csrf<button class="button button-primary">Buat cadangan sekarang</button></form>
<div class="table-wrap"><table><thead><tr><th>Cadangan</th><th>Ukuran</th><th>Unduh</th></tr></thead><tbody>@foreach($files as $f)<tr><td>{{ basename($f) }}</td><td>{{ number_format(filesize($f)/1024,1) }} KB</td><td><a href="{{ url('/operator/cadangan/'.basename($f)) }}">Unduh ZIP</a></td></tr>@endforeach</tbody></table></div>
<section class="panel spaced"><div class="panel-header"><h2>Pulihkan data (offline)</h2></div><div class="panel-body"><p>Untuk keamanan, pemulihan hanya melalui terminal setelah server RAPID dihentikan. Buat salinan folder RAPID terlebih dahulu. Jalankan:</p><pre>php pulihkan.php "C:\lokasi\cadangan-YYYYMMDD-HHMMSS.zip"</pre><p>Program memeriksa integritas SQLite dan menyimpan database saat ini ke folder pemulihan sebelum mengganti data. Jangan unggah ZIP cadangan ke situs publik.</p></div></section>
@endsection
