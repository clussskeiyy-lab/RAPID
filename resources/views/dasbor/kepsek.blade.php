@extends('layout')
@section('title', 'Dasbor Kepala Sekolah | RAPID')
@section('content')
@include('partials.banner-peran', ['bannerJenis'=>'operator','bannerLencana'=>'Kepala Sekolah','bannerJudul'=>'Pantauan sekolah','bannerSub'=>$sk['nama'].' · Semester '.$sk['semester'].' · '.$sk['tahun']])
<p class="catatan-kepsek">Ringkasan seluruh kelas di sekolah ini. Anda dapat membuka data setiap kelas dalam mode lihat (hanya baca).</p>

<section class="metric-strip" aria-label="Ringkasan sekolah">
    <div class="metric"><small>Total siswa</small><strong>{{ $siswa }}</strong><span>Di {{ count($baris) }} kelas · {{ $akun }} akun guru/wali</span></div>
    <div class="metric"><small>Rata-rata nilai sekolah</small><strong>{{ $rata === null ? '-' : number_format($rata, 1, ',', '.') }}</strong><span>Dihitung tertimbang jumlah siswa</span></div>
    <div class="metric"><small>Kemajuan input nilai</small><strong>{{ $progres }}%</strong><span>Rata-rata seluruh kelas</span></div>
    <div class="metric"><small>Siswa perlu perhatian</small><strong>{{ $perhatian }}</strong><span>Nilai di bawah KKTP atau sering alpa</span></div>
</section>

@if (count($sepi))
    <div class="notice spaced-top">Akun yang belum punya data siswa: <strong>{{ implode(', ', $sepi) }}</strong>.</div>
@endif

<section class="panel spaced-top">
    <div class="panel-header"><div><h2>Kondisi tiap kelas</h2><p>Satu baris untuk setiap kelas yang sudah berisi siswa.</p></div></div>
    <div class="panel-body">
        @if (count($baris))
            <div class="table-wrap"><table>
                <caption class="sr-only">Ringkasan seluruh kelas di sekolah</caption>
                <thead><tr><th scope="col">Kelas</th><th scope="col">Guru / wali kelas</th><th scope="col">Siswa</th><th scope="col">Rata-rata</th><th scope="col">Nilai terisi</th><th scope="col">Perlu perhatian</th><th scope="col">Data</th></tr></thead>
                <tbody>
                    @foreach ($baris as $b)
                        <tr>
                            <td><strong>Kelas {{ $b['kelas'] }}</strong></td>
                            <td>{{ $b['guru'] ?: $b['akun'] }}<br><small class="muted">{{ $b['peran'] }}</small></td>
                            <td>{{ $b['siswa'] }}</td>
                            <td>{{ $b['rata'] === null ? '-' : number_format($b['rata'], 1, ',', '.') }}</td>
                            <td><div class="bar" role="img" aria-label="{{ $b['progres'] }} persen"><i style="width:{{ $b['progres'] }}%"></i></div><small class="muted">{{ $b['progres'] }}%</small></td>
                            <td class="{{ $b['perhatian'] ? 'status-low' : '' }}">{{ $b['perhatian'] }} siswa</td>
                            <td><form method="post" action="{{ url('/pantau/lihat/' . $b['akun_id'] . '/' . $b['kelas']) }}">@csrf<button class="button button-secondary button-small" type="submit">Lihat data</button></form></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @else
            <p class="muted">Belum ada kelas yang berisi data siswa. Minta operator sekolah atau guru untuk melengkapi data.</p>
        @endif
    </div>
</section>
@endsection
