@extends('layouts.app')

@section('content')
<div class="space-y-8">

    <!-- KPI Metric Cards (PRD Section 2A) -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <!-- Total Devices -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Perangkat</p>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($totalDevices) }}</h3>
                
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
        </div>

        <!-- Online Devices -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Online</p>
                <h3 class="text-3xl font-extrabold text-emerald-600 mt-2">{{ number_format($onlineDevices) }}</h3>
                <p class="text-xs text-slate-500 mt-1">{{ $onlinePercentage }}% dari total inventaris</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.828a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z"/></svg>
            </div>
        </div>

        <!-- Deployments Succeeded -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Berhasil</p>
                <h3 class="text-3xl font-extrabold text-blue-600 mt-2">{{ number_format($succeededDeployments) }}</h3>
                <p class="text-xs text-slate-400 mt-1">Deployment Sukses 100%</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- Gagal / Tertunda -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Gagal / Tertunda</p>
                <h3 class="text-3xl font-extrabold text-amber-600 mt-2">{{ number_format($failedDeployments) }}</h3>
                <p class="text-xs text-slate-400 mt-1">Perlu Dipantau / Dicoba Ulang</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
        </div>
    </div>

    <!-- MeshCentral Integration Status Card (PRD line 71) -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white p-6 rounded-2xl shadow-sm border border-slate-700/60 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center text-blue-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>
            </div>
            <div>
                <h4 class="font-bold text-base flex items-center gap-2">
                    <span>MeshCentral Infrastructure Transport</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                        Operational ({{ strtoupper(config('meshcentral.driver')) }})
                    </span>
                </h4>
                <p class="text-xs text-slate-300 mt-1">
                    Sinkronisasi Terakhir: <strong class="text-white">{{ $lastSync ? $lastSync->finished_at?->diffForHumans() ?? 'Sedang Berjalan' : 'Belum Pernah' }}</strong> 
                    · Terproses: <strong class="text-white">{{ $lastSync?->records_processed ?? 0 }} laptop</strong>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('devices.index') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold transition">
                Buka Device Inventory &rarr;
            </a>
        </div>
    </div>

    <!-- Two Column: Recent Deployments & Audit Log -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Recent Deployments (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Deployment Terbaru</h3>
                    <p class="text-xs text-slate-500">Status pekerjaan konfigurasi massal pada laptop Windows</p>
                </div>
                <a href="{{ route('deployments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat Semua &rarr;</a>
            </div>

            @if ($deployments->isEmpty())
                <div class="text-center py-12 text-slate-400 text-sm">
                    Belum ada deployment yang dijalankan. Mulai melalui 
                    <a href="{{ route('wallpapers.index') }}" class="text-blue-600 font-semibold underline">Wallpaper Center</a> atau 
                    <a href="{{ route('power-profiles.index') }}" class="text-blue-600 font-semibold underline">Power & Sleep</a>.
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($deployments as $dep)
                        <div class="p-4 rounded-xl border border-slate-200/70 hover:border-blue-300 transition bg-slate-50/50">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $dep->type === 'wallpaper' ? 'bg-purple-100 text-purple-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ str_replace('_', ' ', $dep->type) }}
                                    </span>
                                    <h4 class="font-semibold text-sm text-slate-900">{{ $dep->title }}</h4>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase 
                                    @if($dep->status === 'succeeded') bg-emerald-100 text-emerald-800
                                    @elseif($dep->status === 'failed') bg-rose-100 text-rose-800
                                    @elseif($dep->status === 'partial') bg-amber-100 text-amber-800
                                    @else bg-blue-100 text-blue-800 @endif">
                                    {{ $dep->status }}
                                </span>
                            </div>

                            <!-- Progress Bar -->
                            <div class="space-y-1.5">
                                <div class="flex justify-between text-xs text-slate-500 font-medium">
                                    <span>Target: {{ $dep->target_count }} laptop</span>
                                    <span>{{ $dep->succeeded_count }} Sukses · {{ $dep->failed_count }} Gagal ({{ $dep->success_rate }}%)</span>
                                </div>
                                <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                                    <div class="bg-blue-600 h-full rounded-full transition-all duration-500" style="width: {{ $dep->success_rate }}%"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between mt-3 pt-2 text-[11px] text-slate-400 border-t border-slate-200/50">
                                <span>Dibuat: {{ $dep->created_at->format('d M Y, H:i') }} oleh {{ $dep->creator?->name ?? 'Admin' }}</span>
                                <a href="{{ route('deployments.show', $dep->id) }}" class="text-blue-600 font-semibold hover:underline">Monitor Rinci &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recent Audit Trail (1 Col) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Audit Aktivitas</h3>
                    <p class="text-xs text-slate-500">Jejak perubahan dan persetujuan</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Audit &rarr;</a>
            </div>

            <div class="flow-root">
                <ul class="-mb-8">
                    @foreach ($recentAudits as $index => $audit)
                        <li>
                            <div class="relative pb-6">
                                @if (!$loop->last)
                                    <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-slate-200" aria-hidden="true"></span>
                                @endif
                                <div class="relative flex items-start space-x-3">
                                    <div class="h-8 w-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600 text-xs font-bold">
                                        {{ substr($audit->action, 0, 1) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div>
                                            <p class="text-xs font-semibold text-slate-900">{{ $audit->action }}</p>
                                            <p class="text-[11px] text-slate-500">Oleh {{ $audit->user?->name ?? 'System' }}</p>
                                        </div>
                                        <div class="mt-1 text-[11px] text-slate-400">
                                            {{ $audit->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

    </div>

</div>
@endsection

