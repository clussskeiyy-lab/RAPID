@extends('layout')
@section('title', 'Ganti kata sandi | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Ganti kata sandi</h1>
        <p>@if ($wajib) Demi keamanan, buat kata sandi baru sebelum melanjutkan. @else Gunakan kata sandi yang hanya Anda yang tahu. @endif</p>
    </div>
</div>

@if ($errors->any())<div class="flash flash-error" role="alert"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

<form method="post" action="{{ url('/sandi') }}" class="form-panel" autocomplete="off" data-loading-form>
    @csrf
    <div class="form-grid">
        <div class="field full"><label for="sandi_lama">Kata sandi saat ini</label><input id="sandi_lama" type="password" name="sandi_lama" required autocomplete="current-password"></div>
        <div class="field"><label for="sandi_baru">Kata sandi baru</label><input id="sandi_baru" type="password" name="sandi_baru" required minlength="{{ $min }}" autocomplete="new-password"></div>
        <div class="field"><label for="sandi_baru_ulang">Ulangi kata sandi baru</label><input id="sandi_baru_ulang" type="password" name="sandi_baru_ulang" required minlength="{{ $min }}" autocomplete="new-password"></div>
    </div>
    <p class="form-hint">Minimal {{ $min }} karakter, memuat huruf dan angka, dan tidak memuat username Anda.</p>
    <div class="form-actions"><button class="button button-primary" type="submit">Simpan kata sandi</button></div>
</form>
@endsection
