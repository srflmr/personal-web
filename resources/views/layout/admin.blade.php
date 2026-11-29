<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Admin pages stay out of search engines. --}}
    <meta name="robots" content="noindex, nofollow">
    {{-- Read by scripts that send requests with fetch(), such as the article preview. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | {{ config('site.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    {{-- Before the stylesheets and without defer, so the saved theme applies before the first paint. --}}
    <script src="{{ asset('js/theme.js') }}"></script>

    {{-- Pinned versions with Subresource Integrity; update the hash together with the version. --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-nWN3KqaaVcbEsCjLSV+2jMjh62Iny/+mN3srM8TZeM8N6aj7eDl5wwYggjAJ4/sJ" crossorigin="anonymous">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="admin">
    @auth
        <a href="#main-content" class="skip-link visually-hidden-focusable position-absolute top-0 start-0 m-2 px-3 py-2 bg-body rounded-2 shadow-sm">Skip to main content</a>

        <div class="admin-shell">
            <x-admin.sidebar :groups="config('site.admin_navigation')" />

            <main class="admin-main" id="main-content">
                @yield('content')
            </main>
        </div>

        {{-- Confirmation dialogs sit at the end of the page, outside scrolling tables. --}}
        @stack('modals')
    @else
        {{-- Signed out: only the sign-in page uses this layout. --}}
        <main id="main-content">
            @yield('content')
        </main>
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
