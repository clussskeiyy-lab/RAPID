@php
    $active = $m[0] === '' ? ($currentPath === '' || $currentPath === '/') : (
        $m[0] === 'operator' ? request()->is('operator', 'operator/tugas', 'operator/mapel', 'operator/mapel/*') : request()->is($m[0], $m[0].'/*')
    );
@endphp
@include('partials.nav-link', ['navHref' => $m[0] === '' ? url('/') : url($m[0]), 'navLabel' => $m[1], 'navIcon' => $m[2], 'navActive' => $active])
