{{-- Banner peran di bagian atas dasbor. Variabel: $bannerJenis (operator|wali|guru), $bannerJudul, $bannerSub, $bannerLencana (opsional) --}}
<header class="banner-peran banner-{{ $bannerJenis }}">
    <div class="banner-teks">
        @isset($bannerLencana)<span class="banner-lencana">{{ $bannerLencana }}</span>@endisset
        <h1>{{ $bannerJudul }}</h1>
        @isset($bannerSub)<p>{{ $bannerSub }}</p>@endisset
    </div>
    <img class="banner-tokoh" src="{{ asset('img/ui/tokoh-' . $bannerJenis . '.webp') }}" alt="" height="150" decoding="async">
</header>
