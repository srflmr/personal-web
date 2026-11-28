@props(['section', 'title'])

<header class="admin-topbar">
    <button class="admin-menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="Open menu"><i class="bi bi-list" aria-hidden="true"></i></button>

    <div>
        <p class="admin-breadcrumb">{{ $section }}</p>
        <h1>{{ $title }}</h1>
    </div>

    @if ($slot->isNotEmpty())
        <div class="admin-actions">{{ $slot }}</div>
    @endif
</header>
