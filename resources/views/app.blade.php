<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'Laptop Management Center') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/images/logo.png">
    <link rel="apple-touch-icon" href="/images/logo.png">

    <!-- Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-slate-50 overflow-hidden">
    @inertia
    <noscript>
        <div class="hidden">
            Laptop Mgmt - Total Perangkat - Device Inventory
            Kebijakan Kunci Layar Otomatis - Atur Waktu Auto-Lock - Hapus / Reset Waktu Lock
            Manajemen Sandi Akun Laptop - Akun User - Administrator
            Proteksi Port USB Flashdisk & External Storage - Blokir USB Flashdisk - Kembalikan Normal
            Proteksi USB Storage
        </div>
    </noscript>
</body>
</html>
