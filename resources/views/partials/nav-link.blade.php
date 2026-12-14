<a href="{{ $navHref }}" class="nav-link {{ $navActive ? 'is-active' : '' }}" @if($navActive) aria-current="page" @endif>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $navIcon }}"/></svg>
    <span>{{ $navLabel }}</span>
</a>
