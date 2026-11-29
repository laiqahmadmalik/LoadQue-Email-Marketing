<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', config('branding.name'))</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

    @stack('styles')
</head>

<body>

<div class="app-layout">

    @include('components.sidebar', [
        'activePage' => trim($__env->yieldContent('active-page'))
    ])

    <main class="main-content">

        <header class="topbar">
            <h2>@yield('page-title')</h2>

            <div class="topbar-actions">
                <div class="profile">
                    {{ Auth::user()->name }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        @yield('content')

    </main>

</div>

@stack('scripts')

</body>
</html>
