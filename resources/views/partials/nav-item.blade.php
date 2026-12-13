@php
                    $active = $m[0] === '' ? ($currentPath === '' || $currentPath === '/') : request()->is($m[0] . '*');
                @endphp
                <a href="{{ $m[0] === '' ? url('/') : url($m[0]) }}" class="nav-link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $m[2] }}"/></svg>
                    <span>{{ $m[1] }}</span>
                </a>
