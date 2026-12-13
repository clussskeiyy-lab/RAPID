@extends('layout')
@section('title', 'Operator Sekolah | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Operator sekolah</h1>
        <p>Akun {{ $sekolah->nama }}. Buat akun sesuai peran, lalu pilih kelas dan mapel melalui <a href="{{ url('/operator/tugas') }}">Pembagian tugas mengajar</a>.</p>
    </div>
</div>

@if ($errors->any())<div class="flash flash-error" role="alert"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

@if (collect($siap)->contains(fn ($x) => !$x[1]))
<section class="panel spaced-bottom" aria-labelledby="h-siap">
    <div class="panel-header"><div><h2 id="h-siap">Persiapan sekolah</h2><p>Langkah yang masih perlu diselesaikan sebelum rapor dicetak.</p></div></div>
    <div class="panel-body">
        @foreach ($siap as $x)
            <div class="cek-baris"><div><strong>{{ $x[1] ? '✓' : '•' }} {{ $x[0] }}</strong>@unless ($x[1])<small>{{ $x[2] }}</small>@endunless</div></div>
        @endforeach
    </div>
</section>
@endif

<div class="table-wrap">
    <table class="tabel-akun">
        <caption class="sr-only">Daftar akun di {{ $sekolah->nama }}</caption>
        <thead><tr><th scope="col">Akun</th><th scope="col">Peran</th><th scope="col">Data</th><th scope="col">Kelola data akun</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
            @foreach ($akun as $a)
                <tr class="{{ $a['aktif'] ? '' : 'nonaktif' }}">
                    <td><strong>{{ $a['nama'] }}</strong><br><small class="muted">{{ $a['username'] }}{{ (int)$a['id'] === $saya ? ' · akun Anda' : '' }}{{ $a['aktif'] ? '' : ' · nonaktif' }}</small></td>
                    <td class="peran-akun">
                        <strong>{{ $a['label_peran'] }}</strong>
                    </td>
                    <td>@forelse ($a['ringkas'] as $kls => $n)<span class="context-chip">Kelas {{ $a['peran'] === 'Wali Kelas' ? \App\Services\Penugasan::labelKelas((int)$kls, $a['rombel'][$kls] ?? '') : $kls }}: {{ $n }} siswa</span> @empty <span class="muted">Belum ada siswa</span>@endforelse</td>
                    <td>
                        <div class="aksi-sejajar">
                        @if (in_array($a['peran'], \App\Services\Penugasan::GURU) && $a['aktif'])
                            <a class="button button-secondary button-small" href="{{ url('/operator/tugas?guru='.$a['id']) }}">Atur tugas</a>
                        @endif
                        @if ($a['peran'] === 'Wali Kelas' || $a['ringkas'])
                        <form method="post" action="{{ url('/operator/kelola/'  . $a['id']) }}" class="inline-kelola">
                            @csrf
                            <button class="button button-primary button-small" type="submit">Buka data</button>
                        </form>
                        @endif
                        </div>
                    </td>
                    <td>
                        <details class="aksi-akun">
                            <summary>Ubah</summary>
                            <form method="post" action="{{ url('/operator/akun/' . $a['id']) }}" class="form-akun" data-peran="{{ $a['peran'] }}" onsubmit="return this.peran.value === this.dataset.peran || confirm('Mengubah peran akan menghapus pembagian tugas akun ini. Lanjutkan?')">
                                @csrf
                                <label class="field">NIP (opsional)<input name="nip" maxlength="40" value="{{ $a['nip'] ?? '' }}"></label><div class="field"><label for="n-{{ $a['id'] }}">Nama</label><input id="n-{{ $a['id'] }}" name="nama" value="{{ $a['nama'] }}" required></div>
                                @if ((int)$a['id'] !== $saya)
                                    <div class="field"><label for="p-{{ $a['id'] }}">Peran</label><select id="p-{{ $a['id'] }}" name="peran">@foreach ($peran as $p)<option {{ $a['peran'] === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach</select></div>
                                    <label class="check"><input type="checkbox" name="aktif" value="1" {{ $a['aktif'] ? 'checked' : '' }}> Akun aktif (boleh masuk)</label>
                                @else
                                    <input type="hidden" name="peran" value="Operator Sekolah">
                                @endif
                                <div class="field"><label for="pw-{{ $a['id'] }}">Kata sandi baru (kosongkan bila tidak diganti)</label><input id="pw-{{ $a['id'] }}" name="password" type="password" minlength="{{ config('rapor.sandi_min', 10) }}" autocomplete="new-password"></div>
                                <div class="form-actions"><button class="button button-primary button-small" type="submit">Simpan</button></div>
                            </form>
                            @if ((int)$a['id'] !== $saya)
                                <form method="post" action="{{ url('/operator/akun/' . $a['id'] . '/hapus') }}" onsubmit="return confirm('Hapus akun {{ addslashes($a['nama']) }} beserta SELURUH datanya (siswa, nilai, rapor)? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf<button class="button button-danger button-small" type="submit">Hapus akun dan datanya</button>
                                </form>
                            @endif
                        </details>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<form method="post" action="{{ url('/operator/akun') }}" class="form-panel spaced-top" data-loading-form autocomplete="off">
    @csrf
    <h2 class="form-group-title">Buat akun baru di {{ $sekolah->nama }}</h2>
    <div class="form-grid">
        <label class="field">NIP (opsional)<input name="nip" maxlength="40" value="{{ old('nip') }}"></label><div class="field"><label for="a-nama">Nama lengkap</label><input id="a-nama" name="nama" value="{{ old('nama') }}" required></div>
        <div class="field"><label for="a-peran">Peran</label><select id="a-peran" name="peran">@foreach ($peran as $p)<option {{ old('peran') === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach</select></div>
        <div class="field"><label for="a-user">Username</label><input id="a-user" name="username" value="{{ old('username') }}" required minlength="4" autocomplete="off"></div>
        <div class="field"><label for="a-pass">Kata sandi</label><input id="a-pass" name="password" type="password" required minlength="{{ config('rapor.sandi_min', 10) }}" autocomplete="new-password"></div>
    </div>
    <p class="form-hint">Akun baru langsung mendapat database sendiri dengan profil sekolah yang sama seperti akun Anda. Kata sandi minimal {{ config('rapor.sandi_min', 10) }} karakter dengan huruf dan angka. Pemilik akun diminta menggantinya saat pertama masuk.</p>
    <div class="form-actions"><button class="button button-primary" type="submit">Buat akun</button></div>
</form>

<details class="form-disclosure spaced">
    <summary>Riwayat perubahan ({{ count($audit) }} terakhir)</summary>
    <div class="disclosure-content">
        @if ($audit)
        <div class="table-wrap"><table>
            <caption class="sr-only">Riwayat perubahan data di {{ $sekolah->nama }}</caption>
            <thead><tr><th scope="col">Waktu</th><th scope="col">Akun</th><th scope="col">Kegiatan</th><th scope="col">Rincian</th></tr></thead>
            <tbody>@foreach ($audit as $l)
                <tr><td>{{ $l['created_at'] }}</td><td>{{ $l['nama'] ?? '-' }}<br><small class="muted">{{ $l['peran'] ?? '' }}</small></td><td>{{ $l['aksi'] }}</td><td><small>{{ $l['rincian'] }}</small></td></tr>
            @endforeach</tbody>
        </table></div>
        @else
            <p class="muted">Belum ada perubahan yang tercatat.</p>
        @endif
    </div>
</details>
@endsection
