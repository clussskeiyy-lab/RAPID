@extends('layout')
@section('title', 'Buku Induk | RAPID')
@section('content')
<div id="pindah" class="page-heading">
    <div>
        <h1>Buku induk peserta didik</h1>
        <p>Lengkapi data buku induk per siswa, lalu cetak sampul dan identitasnya atau surat keterangan pindah sekolah.</p>
    </div>
    <div class="page-heading-actions"><a class="button button-primary" href="{{ url('/buku-induk/cetak') }}">Cetak seluruh buku induk</a></div>
</div>
@if (count($siswa))
<div class="table-wrap">
    <table>
        <caption class="sr-only">Daftar siswa untuk buku induk</caption>
        <thead><tr><th scope="col">No.</th><th scope="col">Nama</th><th scope="col">NIS / NISN</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
            @foreach ($siswa as $i => $s)
                <tr>
                    <td>{{ $i + 1 }}</td><td><strong>{{ $s['nama'] }}</strong></td><td>{{ $s['nis'] ?: '-' }} / {{ $s['nisn'] ?: '-' }}</td>
                    <td class="row-actions">
                        <a class="text-link" href="{{ url('/buku-induk/' . $s['id']) }}">Isi data</a>
                        <a class="text-link" href="{{ url('/buku-induk/' . $s['id'] . '/cetak') }}">Cetak</a>
                        <a class="text-link" href="{{ url('/pindah/' . $s['id']) }}">Pindah sekolah</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<div class="empty-state"><strong>Belum ada siswa</strong><p>Tambahkan siswa pada kelas ini.</p><a class="button button-primary" href="{{ url('/siswa') }}">Data siswa</a></div>
@endif
@endsection
