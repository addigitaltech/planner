<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'AD Smart Project Planner' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
<header class="sticky top-0 z-20 flex items-center gap-3 border-b bg-white px-4 py-2">
    <a href="{{ route('home') }}" class="flex items-center gap-2"><img src="{{ asset('images/logo.png') }}" alt="AD Digital Tech" class="h-9"><span class="font-bold text-blue-700">Smart Project Planner</span></a>
    <nav class="ml-auto hidden gap-5 text-sm text-slate-600 sm:flex"><a href="{{ route('home') }}#how">How it works</a><a href="{{ route('home') }}#faq">FAQ</a><a href="https://addigitaltech.com.ng">Contact</a></nav>
</header>
{{ $slot }}
@livewireScripts
</body>
</html>
