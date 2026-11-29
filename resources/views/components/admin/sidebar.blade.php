@props(['groups'])

{{-- $counts comes from a view composer in AppServiceProvider. --}}

{{-- Fixed sidebar from 992 px; Bootstrap offcanvas (opened with data-bs-* attributes) below. --}}
<aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="admin-sidebar" aria-label="Admin navigation">
    <div class="offcanvas-header d-lg-none">
        <span class="text-white fw-semibold">Menu</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="Close menu"></button>
    </div>

    <div class="offcanvas-body">
        <a class="admin-brand" href="{{ route('manage.portfolios.index') }}">
            <img src="{{ asset('favicon.svg') }}" alt="" width="32" height="32">
            <span>{{ config('site.name') }}<small>Admin</small></span>
        </a>

        @foreach ($groups as $group => $items)
            <nav aria-label="{{ $group }}">
                <p class="admin-nav-label">{{ $group }}</p>
                <ul class="admin-nav">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" @if (request()->routeIs(...$item['active'])) aria-current="page" @endif>
                                <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                                @if (($counts[$item['count'] ?? ''] ?? 0) > 0)
                                    <span class="nav-count"><span class="visually-hidden">(</span>{{ $counts[$item['count']] }}<span class="visually-hidden"> waiting)</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endforeach

        <div class="admin-sidebar-footer">
            <p class="admin-user mb-1">Signed in as {{ auth()->user()->email }}</p>
            <ul class="admin-nav">
                <li><a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>View site<span class="visually-hidden"> (opens in new tab)</span></a></li>
                <li>
                    {{-- Sign out changes state, so it is a POST form with a CSRF token, not a link. --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</aside>
