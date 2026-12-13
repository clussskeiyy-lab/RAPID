@extends('layout')
@section('title', 'Dasbor Wali Kelas | RAPID')
@section('content')
@include('partials.kelas-utama')
@include('partials.menu-excel')


@if ($pengajar->isNotEmpty())
<section class="panel"><div class="panel-header"><div><h2>Guru yang mengisi nilai kelas ini</h2><p>Nilai yang mereka simpan masuk ke leger kelas.</p></div><a class="text-link" href="{{ url('/leger') }}">Buka leger</a></div>
<div class="panel-body">@foreach ($pengajar as $nama)<div class="rank-baris">{{ $nama }}</div>@endforeach</div></section>
@endif
<div class="kelas-kesiapan">
    <section class="panel">
        <div class="panel-header"><div><h2>Kesiapan rapor</h2><p>Yang masih perlu dilengkapi sebelum rapor dicetak.</p></div></div>
        <div class="panel-body">
            @php $cek = [['Nilai semua mata pelajaran', $lengkap, '/nilai'], ['Catatan guru', $catatan, '/catatan?lembar=saran']]; if ($sk['semester'] == 2) $cek[] = [kls() === 6 ? 'Kelulusan' : 'Kenaikan kelas', $keputusan, '/catatan?lembar=keputusan']; @endphp
            @foreach ($cek as $c)
                @php $p = $siswa ? round($c[1] * 100 / $siswa) : 0; @endphp
                <div class="cek-baris">
                    <div><strong>{{ $c[0] }}</strong><small>{{ $c[1] }} dari {{ $siswa }} siswa</small></div>
                    <div class="bar" role="img" aria-label="{{ $p }} persen"><i style="width:{{ $p }}%"></i></div>
                    @unless ($lihat)<a class="text-link" href="{{ url($c[2]) }}">Lengkapi</a>@endunless
                </div>
            @endforeach
        </div>
    </section>

</div>
<details class="opsional"><summary>Peringkat dan siswa yang perlu perhatian</summary>
    <section class="panel">
        <div class="panel-header"><div><h2>Peringkat tertinggi</h2><p>Tiga siswa dengan nilai rapor tertinggi.</p></div><a class="text-link" href="{{ url('/leger') }}">Leger</a></div>
        <div class="panel-body">
            @forelse ($top as $t)
                <div class="rank-baris"><span class="rank-no">{{ $t['rank'] }}</span><strong>{{ $t['nama'] }}</strong><span class="muted">rata-rata {{ number_format($t['rata'], 1, ',', '.') }}</span></div>
            @empty
                <p class="muted">Belum ada nilai yang bisa diperingkat.</p>
            @endforelse
        </div>
    </section>
<section class="panel spaced-top">
    <div class="panel-header"><div><h2>Siswa yang perlu perhatian</h2><p>Nilai rapor di bawah KKTP atau alpa tiga hari atau lebih.</p></div></div>
    <div class="panel-body">
        @if (count($perhatian))
            <div class="table-wrap"><table>
                <caption class="sr-only">Daftar siswa yang perlu perhatian</caption>
                <thead><tr><th scope="col">Nama siswa</th><th scope="col">Alasan</th><th scope="col">Rapor</th></tr></thead>
                <tbody>@foreach (array_slice($perhatian, 0, 10) as $p)
                    <tr><td><strong>{{ $p['nama'] }}</strong></td><td>{{ $p['alasan'] }}</td><td><a class="text-link" href="{{ url('/rapor/' . $p['id']) }}">Buka rapor</a></td></tr>
                @endforeach</tbody>
            </table></div>
        @else
            <p class="muted">Tidak ada siswa yang perlu perhatian khusus saat ini.</p>
        @endif
    </div>
</section>
</details>
@if (!session('kelola_akun_id') && peranAktor() === 'Wali Kelas')
<h2>Kelas mengajar saya</h2>
@include('partials.tugas-saya')
@endif
@if (!$lihat)
<section class="panel spaced-top">
    <div class="panel-header"><div><h2>Kemajuan per mata pelajaran</h2><p>Klik mata pelajaran untuk mengisi nilainya.</p></div><a class="text-link" href="{{ url('/mapel') }}">Atur KKTP</a></div>
    <div class="panel-body">
        <div class="table-wrap"><table>
            <caption class="sr-only">Kemajuan penilaian per mata pelajaran</caption>
            <thead><tr><th scope="col">Mata pelajaran</th><th scope="col">TP formatif</th><th scope="col">TP sumatif</th><th scope="col">Siswa dinilai</th><th scope="col">Rata-rata</th><th scope="col">Di bawah KKTP</th><th scope="col">Kemajuan</th></tr></thead>
            <tbody>
                @foreach ($perMapel as $m)
                    @php $p = $siswa ? round($m['dinilai'] * 100 / $siswa) : 0; @endphp
                    <tr>
                        <td><a class="text-link" href="{{ url('/nilai?mapel=' . $m['id']) }}"><strong>{{ $m['nama'] }}</strong></a></td>
                        <td>{{ $m['tpF'] }}</td><td>{{ $m['tpS'] }}</td><td>{{ $m['dinilai'] }} / {{ $siswa }}</td>
                        <td>{{ $m['rata'] === null ? '-' : number_format($m['rata'], 1, ',', '.') }}</td>
                        <td class="{{ $m['bawah'] ? 'status-low' : '' }}">{{ $m['bawah'] }} siswa</td>
                        <td><div class="bar" role="img" aria-label="{{ $p }} persen"><i style="width:{{ $p }}%"></i></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
</section>

@endif
@endsection
