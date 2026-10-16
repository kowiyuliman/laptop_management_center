<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Laptop Management Center</title>
    <link rel="icon" type="image/png" href="/images/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full flex items-center justify-center p-6 bg-radial from-slate-900 via-slate-950 to-black">

    <div class="w-full max-w-md">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-slate-800/90 border border-slate-700/80 items-center justify-center p-2.5 shadow-xl shadow-blue-500/20 mb-4 overflow-hidden">
                <img src="/images/logo.png" alt="Laptop Management Center" class="w-full h-full object-contain">
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Laptop Management Center</h1>
            <p class="text-sm text-slate-400 mt-1">Enterprise Configuration & Remote Deployment</p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-800/80 backdrop-blur-md border border-slate-700/80 rounded-2xl p-8 shadow-2xl">
            <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Corporate Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'superadmin@lmc.local') }}" required autofocus
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Password</label>
                    <input type="password" id="password" name="password" value="password" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-900 border-slate-700 text-blue-600 focus:ring-0">
                        <span>Remember session</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm transition shadow-lg shadow-blue-600/30">
                    Sign In to Dashboard
                </button>
            </form>

            <!-- Quick Demo Accounts -->
            <div class="mt-8 pt-6 border-t border-slate-700/60 text-center">
                <p class="text-xs font-medium text-slate-400 mb-3">Quick Fill Demo Roles:</p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="setCreds('superadmin@lmc.local')" class="px-2 py-1.5 bg-slate-700/60 hover:bg-slate-700 rounded-lg text-[11px] text-slate-300 transition font-medium border border-slate-600/40">
                        Super Admin
                    </button>
                    <button type="button" onclick="setCreds('itadmin@lmc.local')" class="px-2 py-1.5 bg-slate-700/60 hover:bg-slate-700 rounded-lg text-[11px] text-slate-300 transition font-medium border border-slate-600/40">
                        IT Admin
                    </button>
                    <button type="button" onclick="setCreds('auditor@lmc.local')" class="px-2 py-1.5 bg-slate-700/60 hover:bg-slate-700 rounded-lg text-[11px] text-slate-300 transition font-medium border border-slate-600/40">
                        Auditor
                    </button>
                </div>
            </div>
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            Laptop Management Center &copy; 2026 · Target 500 Windows Laptops
        </p>
    </div>

    <script>
        function setCreds(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>

