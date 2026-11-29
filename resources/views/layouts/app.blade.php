<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <meta name="description" content="Turn your real business information into a website you can review, edit and publish.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded focus:bg-white focus:p-2">Skip to content</a>

<header class="border-b border-slate-200 bg-white" x-data="{ open: false }">
    <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3" aria-label="Main">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-slate-900">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-teal-700 text-sm font-bold text-white" aria-hidden="true">Ai</span>
            AI Builds My Website
        </a>
        <button type="button" class="btn-secondary sm:hidden" @click="open = !open" :aria-expanded="open" aria-controls="menu">Menu</button>
        <div id="menu" class="w-full flex-col gap-2 sm:flex sm:w-auto sm:flex-row sm:items-center" :class="open ? 'flex' : 'hidden'">
            @auth
                <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-link w-full text-left">Log out</button></form>
            @else
                @if (request()->routeIs('home'))
                    <a class="nav-link" href="#how">How it works</a>
                    <a class="nav-link" href="#examples">Examples</a>
                @endif
                <a class="nav-link" href="{{ route('login') }}">Log in</a>
                <a class="btn-primary" href="{{ route('register') }}">Build My Website</a>
            @endauth
        </div>
    </nav>
</header>

<main id="main" class="flex-1">@yield('content')</main>

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-slate-600">
        <p>AI Builds My Website. An independent project, not affiliated with Google or any other third party. AI-written text must be checked before publishing.</p>
    </div>
</footer>

@if (session('toast'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 7000)" x-show="show" role="status"
         class="fixed bottom-4 right-4 z-40 flex max-w-sm items-start gap-3 rounded-lg bg-slate-900 px-4 py-3 text-sm text-white shadow-lg">
        <span>{{ session('toast') }}</span>
        <button type="button" @click="show = false" aria-label="Dismiss message">✕</button>
    </div>
@endif

<dialog id="confirm-dialog" class="m-auto w-[min(26rem,92vw)] rounded-xl p-6 shadow-xl backdrop:bg-slate-900/50" aria-labelledby="confirm-title">
    <h2 id="confirm-title" class="text-lg font-semibold">Please confirm</h2>
    <p id="confirm-message" class="mt-2 text-sm text-slate-600"></p>
    <form method="dialog" class="mt-5 flex justify-end gap-2">
        <button class="btn-secondary" value="cancel">Cancel</button>
        <button class="btn-danger" value="ok">Confirm</button>
    </form>
</dialog>

<div id="loading" class="fixed inset-0 z-50 hidden place-items-center bg-white/80 p-4" role="alert" aria-live="assertive">
    <div class="card max-w-sm text-center">
        <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-teal-700" aria-hidden="true"></div>
        <p id="loading-message" class="mt-4 font-medium"></p>
        <p class="mt-1 text-sm text-slate-600">This can take a few minutes. Keep this page open.</p>
    </div>
</div>
</body>
</html>
