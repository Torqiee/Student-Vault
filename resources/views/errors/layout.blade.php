<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('status') · StudentVault</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-5xl flex-col px-4 py-6 sm:px-8">
        <header>
            <a href="{{ url('/') }}" class="inline-flex items-center rounded-lg text-lg font-bold tracking-tight text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-700 focus:ring-offset-4" aria-label="StudentVault home">
                StudentVault
            </a>
        </header>
        <main class="flex flex-1 items-center justify-center py-10 sm:py-16">
            <div class="w-full max-w-xl rounded-xl border border-slate-200 bg-white px-6 py-10 text-center shadow-sm sm:px-10">
                <p class="text-sm font-semibold text-primary-700">Error @yield('status')</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">@yield('headline')</h1>
                <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-slate-500">@yield('message')</p>
                <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-700 focus:ring-offset-2">{{ auth()->check() ? 'Go to dashboard' : 'Log in' }}</a>
                    <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-700 focus:ring-offset-2">Back to home</a>
                </div>
            </div>
        </main>
        <footer class="text-center text-xs text-slate-400">StudentVault</footer>
    </div>
</body>
</html>
