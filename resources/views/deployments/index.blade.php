@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Actions -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Deployment Center</h1>
            <p class="text-xs text-slate-500">Pantau dan kendalikan pekerjaan konfigurasi massal pada target 500 laptop</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('wallpapers.index') }}" class="px-4 py-2 bg-purple-600 hover:bg-purple-500 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                + Deploy Wallpaper
            </a>
            <a href="{{ route('power-profiles.index') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                + Deploy Power Profile
            </a>
        </div>
    </div>

    <!-- Deployments Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">ID & Judul Tugas</th>
                        <th class="py-3 px-6">Tipe</th>
                        <th class="py-3 px-6">Status Job</th>
                        <th class="py-3 px-6">Progress Keberhasilan</th>
                        <th class="py-3 px-6">Target Laptop</th>
                        <th class="py-3 px-6">Dibuat Oleh</th>
                        <th class="py-3 px-6">Waktu Dibuat</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($deployments as $dep)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6 font-semibold text-slate-900">
                                <a href="{{ route('deployments.show', $dep->id) }}" class="hover:text-blue-600">
                                    {{ $dep->title ?: "Deployment #{$dep->id}" }}
                                </a>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase 
                                    @if($dep->type === 'wallpaper') bg-purple-100 text-purple-700
                                    @elseif($dep->type === 'password') bg-indigo-100 text-indigo-700
                                    @else bg-amber-100 text-amber-700 @endif">
                                    {{ str_replace('_', ' ', $dep->type) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase 
                                    @if($dep->status === 'succeeded') bg-emerald-100 text-emerald-800
                                    @elseif($dep->status === 'failed') bg-rose-100 text-rose-800
                                    @elseif($dep->status === 'partial') bg-amber-100 text-amber-800
                                    @elseif($dep->status === 'cancelled') bg-slate-200 text-slate-700
                                    @elseif($dep->status === 'running') bg-blue-100 text-blue-800 animate-pulse
                                    @else bg-blue-50 text-blue-700 @endif">
                                    {{ $dep->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <div class="w-36 space-y-1">
                                    <div class="flex justify-between text-[11px] text-slate-500 font-medium">
                                        <span>{{ $dep->succeeded_count }}/{{ $dep->target_count }}</span>
                                        <span>{{ $dep->success_rate }}%</span>
                                    </div>
                                    <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-blue-600 h-full rounded-full transition-all" style="width: {{ $dep->success_rate }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-6 text-slate-600">
                                {{ $dep->target_count }} perangkat ({{ $dep->target_type }})
                            </td>
                            <td class="py-3.5 px-6 text-slate-600">
                                {{ $dep->creator?->name ?? 'Admin' }}
                            </td>
                            <td class="py-3.5 px-6 text-slate-400">
                                {{ $dep->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                @if(in_array($dep->status, ['queued', 'running']))
                                    <form action="{{ route('deployments.cancel', $dep->id) }}" method="POST" class="inline mr-1" onsubmit="return confirm('Batalkan deployment ini?');">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg font-semibold transition text-xs">
                                            Cancel
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('deployments.show', $dep->id) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white rounded-lg text-slate-700 font-semibold transition text-xs inline-block">
                                    Monitor &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                Belum ada pekerjaan deployment yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $deployments->links() }}
        </div>
    </div>

</div>
@endsection

