@extends('layout')
@section('title', 'Data Siswa | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Data siswa</h1>
        <p>Kelola identitas siswa yang akan digunakan pada input nilai dan penyusunan rapor.</p>
    </div>
    <div class="page-heading-actions">
        <span class="context-chip">{{ count($siswa) }} siswa terdaftar</span>
    </div>
</div>

@php $periodePilih = request()->attributes->get('pilih_periode'); @endphp
@include('partials.pilih-periode')
@php $bisaEdit = !modeLihat() && !request()->attributes->has('arsip_periode'); @endphp
@if ($bisaEdit)
<details class="form-disclosure" id="impor-siswa">
<summary>Impor siswa dari Excel</summary>
<div class="disclosure-content">
<p>Tujuan kelas <strong>{{ sekolah()['kelas'] }}</strong>. Gunakan lembar IDENTITAS SISWA dari Excel sekolah atau isi templat mulai baris 2. Isi nama, L/P dan minimal satu nomor induk. Format NIS dan NISN sebagai teks agar angka nol di awal tetap ada.</p>
<form method="post" action="{{ url('/siswa/impor') }}" enctype="multipart/form-data" class="toolbar">@csrf
<a class="button button-secondary" href="{{ url('/siswa/templat') }}">Unduh templat</a>
<label class="field grow">Excel .xlsx atau .xlsm · maksimal 12 MB<input type="file" name="berkas" accept=".xlsx,.xlsm" required></label>
<button class="button button-primary">Periksa data</button>
</form></div></details>
<details class="form-disclosure" @if (!count($siswa)) open @endif>
    <summary>Tambah data siswa</summary>
    <div class="disclosure-content">
        <form method="post" action="{{ url('/siswa') }}" data-loading-form>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="new-nis">NIS</label>
                    <input id="new-nis" name="nis" autocomplete="off" placeholder="Nomor induk siswa">
                </div>
                <div class="field">
                    <label for="new-nisn">NISN</label>
                    <input id="new-nisn" name="nisn" inputmode="numeric" autocomplete="off" placeholder="Nomor induk nasional">
                </div>
                <div class="field">
                    <label for="new-nama">Nama lengkap</label>
                    <input id="new-nama" name="nama" required autocomplete="name" placeholder="Nama sesuai data sekolah">
                </div>
                <div class="field">
                    <label for="new-panggilan">Nama panggilan (dipakai pada deskripsi rapor)</label>
                    <input id="new-panggilan" name="panggilan" placeholder="Contoh: Risky">
                </div>
                <div class="field">
                    <label for="new-jk">Jenis kelamin</label>
                    <select id="new-jk" name="jk"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
                </div>
                <div class="field">
                    <label for="new-agama">Agama</label>
                    <select id="new-agama" name="agama">
                        @foreach (['Islam','Kristen','Katolik','Hindu','Budha','Konghucu'] as $agama)
                            <option value="{{ $agama }}">{{ $agama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Simpan data siswa</button>
            </div>
        </form>
    </div>
</details>
@endif

@if (count($siswa))
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Data siswa yang terdaftar</caption>
            <thead>
                <tr>
                    <th scope="col">No.</th><th scope="col">NIS</th><th scope="col">NISN</th><th scope="col">Nama lengkap</th><th scope="col">Jenis kelamin</th><th scope="col">Agama</th><th scope="col">Status</th><th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswa as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $s['nis'] ?: 'Belum diisi' }}</td>
                        <td>{{ $s['nisn'] ?: 'Belum diisi' }}</td>
                        <td><strong>{{ $s['nama'] }}</strong>@if (!$s['nis'] || !$s['nisn'])<small class="muted"> · Identitas belum lengkap</small>@endif</td>
                        <td>{{ $s['jk'] === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                        <td>{{ $s['agama'] }}</td><td>{{ ['aktif'=>'Aktif','nonaktif'=>'Tidak aktif','lulus'=>'Lulus'][$s['status_siswa']] }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="button button-secondary button-small" href="{{ url('/rapor/'.$s['id']).'?'.http_build_query(['periode'=>$periodePilih]) }}">Rapor</a>
                                @if ($bisaEdit)
                                <a class="button button-secondary button-small" href="{{ url('/siswa/' . $s['id'] . '/edit') }}">Edit</a>
                                @if ($s['status_siswa'] === 'aktif')<form method="post" action="{{ url('/siswa/' . $s['id'] . '/hapus') }}" data-loading-form onsubmit="return confirm('Nonaktifkan siswa ini? Nilai tetap tersimpan.')">
                                    @csrf
                                    <button class="button button-danger button-small" type="submit">Nonaktifkan</button>
                                </form>@endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty-state">
        <strong>Daftar siswa masih kosong</strong>
        <p>Tidak ada siswa yang sesuai dengan kelas, periode, dan status yang dipilih.</p>
    </div>
@endif
@endsection
