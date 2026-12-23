@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-700 antialiased">
<div class="flex min-h-full">
    <div class="flex flex-1 flex-col justify-center px-6 py-12 lg:flex-none lg:px-20 xl:px-24">
        <div class="mx-auto w-full max-w-sm">
            <div class="flex items-center gap-2.5">
                <span class="flex size-10 items-center justify-center rounded-xl bg-indigo-600 text-white">
                    <x-icon name="support" class="size-6" />
                </span>
                <span class="text-xl font-semibold tracking-tight text-slate-900">{{ config('app.name') }}</span>
            </div>

            <div class="mt-10">
                <x-flash />
                {{ $slot }}
            </div>
        </div>
    </div>

    <div class="relative hidden flex-1 overflow-hidden bg-slate-900 lg:block">
        <div class="absolute inset-0 bg-gradient-to-br from-indigo-600 via-indigo-800 to-slate-900"></div>
        <div class="relative flex h-full flex-col justify-end p-16 text-white">
            <h2 class="max-w-lg text-3xl font-semibold tracking-tight">One place for every request across the organisation.</h2>
            <p class="mt-4 max-w-lg text-indigo-100">Raise an issue with IT, HR, Finance or any other department, track its progress in real time, and get notified the moment it's resolved.</p>
            <dl class="mt-10 grid max-w-lg grid-cols-3 gap-6 text-sm">
                <div><dt class="text-indigo-200">Raise</dt><dd class="mt-1 font-medium">Pick a department & describe the issue</dd></div>
                <div><dt class="text-indigo-200">Assign</dt><dd class="mt-1 font-medium">Heads route it to the right executive</dd></div>
                <div><dt class="text-indigo-200">Resolve</dt><dd class="mt-1 font-medium">Track SLAs & updates until it's done</dd></div>
            </dl>
        </div>
    </div>
</div>
</body>
</html>
