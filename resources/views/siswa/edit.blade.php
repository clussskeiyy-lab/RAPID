@extends('layout')
@section('title', 'Edit Siswa | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Edit data siswa</h1>
        <p>Perbarui identitas siswa. Perubahan akan digunakan pada daftar nilai dan rapor.</p>
    </div>
    <a class="button button-secondary" href="{{ url('/siswa') }}">Kembali ke data siswa</a>
</div>

<div class="form-panel">
    <form method="post" action="{{ url('/siswa/' . $s['id']) }}" data-loading-form>
        @csrf
        <div class="field"><label for="status-siswa">Status siswa</label><select name="status_siswa" id="status-siswa">
        @foreach (['aktif'=>'Aktif','nonaktif'=>'Tidak aktif','lulus'=>'Lulus'] as $key=>$label)
            @if ($key!=='lulus' || ($s['status_siswa']??'')==='lulus')<option value="{{ $key }}" @selected(($s['status_siswa'] ?? 'aktif')===$key)>{{ $label }}</option>@endif
        @endforeach
        </select><p class="form-hint">Siswa yang naik kelas tetap aktif. Tidak aktif atau lulus masuk Arsip siswa.</p></div>
        @php
            $grup = [
                'Identitas peserta didik' => [
                    ['nis', 'NIS'], ['nisn', 'NISN'], ['nama', 'Nama lengkap', 'full'], ['panggilan', 'Nama panggilan'],
                    ['tempat_lahir', 'Tempat lahir'], ['tgl_lahir', 'Tanggal lahir', 'date'], ['pendidikan_sebelumnya', 'Pendidikan sebelumnya'],
                    ['alamat', 'Alamat peserta didik', 'full'],
                ],
                'Orang tua' => [
                    ['ayah', 'Nama ayah'], ['ibu', 'Nama ibu'], ['kerja_ayah', 'Pekerjaan ayah'], ['kerja_ibu', 'Pekerjaan ibu'],
                    ['ortu_jalan', 'Alamat orang tua: jalan', 'full'], ['ortu_kel', 'Kelurahan / Desa'], ['ortu_kec', 'Kecamatan'],
                    ['ortu_kab', 'Kabupaten / Kota'], ['ortu_prov', 'Provinsi'],
                ],
                'Wali peserta didik (bila ada)' => [
                    ['wali_nama', 'Nama wali'], ['wali_kerja', 'Pekerjaan wali'], ['wali_alamat', 'Alamat wali', 'full'],
                ],
            ];
        @endphp
        @foreach ($grup as $judul => $kolom)
            <h2 class="form-group-title">{{ $judul }}</h2>
            <div class="form-grid">
                @foreach ($kolom as $k)
                    <div class="field {{ ($k[2] ?? '') === 'full' ? 'full' : '' }}">
                        <label for="e-{{ $k[0] }}">{{ $k[1] }}</label>
                        <input id="e-{{ $k[0] }}" name="{{ $k[0] }}" type="{{ ($k[2] ?? '') === 'date' ? 'date' : 'text' }}" value="{{ $s[$k[0]] ?? '' }}" @if ($k[0] === 'nama') required @endif>
                    </div>
                    @if ($k[0] === 'nama')
                    @endif
                @endforeach
                @if ($judul === 'Identitas peserta didik')
                    <div class="field">
                        <label for="edit-jk">Jenis kelamin</label>
                        <select id="edit-jk" name="jk">
                            <option value="L" {{ $s['jk'] === 'L' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="P" {{ $s['jk'] === 'P' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="edit-agama">Agama</label>
                        <select id="edit-agama" name="agama">
                            @foreach (['Islam','Kristen','Katolik','Hindu','Budha','Konghucu'] as $agama)
                                <option value="{{ $agama }}" {{ $s['agama'] === $agama ? 'selected' : '' }}>{{ $agama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        @endforeach
        <div class="form-actions">
            <button class="button button-primary" type="submit">Simpan perubahan</button>
            <a class="button button-secondary" href="{{ url('/siswa') }}">Batal</a>
        </div>
    </form>
</div>
@endsection
