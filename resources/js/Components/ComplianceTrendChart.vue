<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    trend: {
        type: Object,
        default: () => ({ labels: [], series: [] }),
    },
    totalDevices: {
        type: Number,
        default: 0,
    },
    onlineDevices: {
        type: Number,
        default: 0,
    },
    scanningAll: {
        type: Boolean,
        default: false,
    },
    scanPendingCount: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['scan-all', 'stop-scan']);

const hoveredIndex = ref(null);
const hiddenSeries = ref(new Set());

const toggleSeries = (key) => {
    const next = new Set(hiddenSeries.value);
    if (next.has(key)) {
        next.delete(key);
    } else if (next.size < (props.trend?.series?.length || 6) - 1) {
        next.add(key);
    }
    hiddenSeries.value = next;
};

// SVG Chart Geometry (Wide Horizontal Enterprise Layout)
const svgW = 1040;
const svgH = 310;
const padLeft = 48;
const padRight = 56;
const padTop = 34;
const padBottom = 34;
const plotW = svgW - padLeft - padRight;
const plotH = svgH - padTop - padBottom;

const labels = computed(() => props.trend?.labels || []);
const seriesList = computed(() => props.trend?.series || []);
const visibleSeries = computed(() => seriesList.value.filter((s) => !hiddenSeries.value.has(s.key)));

const yAxisMax = computed(() => {
    let maxVal = props.totalDevices || 0;
    for (const s of seriesList.value) {
        for (const v of s.data || []) {
            if (v > maxVal) maxVal = v;
        }
    }
    if (maxVal <= 10) return 10;
    if (maxVal <= 50) return Math.ceil(maxVal / 10) * 10;
    if (maxVal <= 150) return Math.ceil(maxVal / 25) * 25;
    return Math.ceil((maxVal + 20) / 50) * 50;
});

const yTicks = computed(() => {
    const max = yAxisMax.value;
    let step = 50;
    if (max <= 10) step = 2;
    else if (max <= 50) step = 10;
    else if (max <= 150) step = 25;
    else if (max > 600) step = Math.ceil(max / 10 / 50) * 50;

    const ticks = [];
    for (let v = 0; v <= max; v += step) {
        ticks.push(v);
    }
    if (ticks[ticks.length - 1] !== max) {
        ticks.push(max);
    }
    return ticks;
});

const getX = (idx) => {
    const count = Math.max(1, labels.value.length - 1);
    return padLeft + (idx / count) * plotW;
};

const getY = (val) => {
    const ratio = Math.min(1, Math.max(0, (val || 0) / Math.max(1, yAxisMax.value)));
    return padTop + plotH - ratio * plotH;
};

// Smooth Catmull-Rom to Cubic Bezier SVG path builder
const buildSmoothPath = (points) => {
    if (!points || points.length === 0) return '';
    if (points.length === 1) return `M ${points[0].x} ${points[0].y}`;

    let d = `M ${points[0].x.toFixed(2)} ${points[0].y.toFixed(2)}`;
    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[Math.max(0, i - 1)];
        const p1 = points[i];
        const p2 = points[i + 1];
        const p3 = points[Math.min(points.length - 1, i + 2)];

        const cp1x = p1.x + (p2.x - p0.x) / 6;
        const cp1y = Math.min(padTop + plotH, Math.max(padTop, p1.y + (p2.y - p0.y) / 6));
        const cp2x = p2.x - (p3.x - p1.x) / 6;
        const cp2y = Math.min(padTop + plotH, Math.max(padTop, p2.y - (p3.y - p1.y) / 6));

        d += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`;
    }
    return d;
};

const renderedSeries = computed(() => {
    return visibleSeries.value.map((s) => {
        const pts = (s.data || []).map((val, idx) => ({
            x: getX(idx),
            y: getY(val),
            val,
        }));
        const linePath = buildSmoothPath(pts);
        const lastPt = pts[pts.length - 1] || { x: padLeft, y: padTop + plotH, val: 0 };
        const firstPt = pts[0] || { x: padLeft, y: padTop + plotH, val: 0 };
        const areaPath = pts.length > 0
            ? `${linePath} L ${lastPt.x.toFixed(2)} ${(padTop + plotH).toFixed(2)} L ${firstPt.x.toFixed(2)} ${(padTop + plotH).toFixed(2)} Z`
            : '';
        return {
            ...s,
            pts,
            linePath,
            areaPath,
            lastVal: lastPt.val,
            lastY: lastPt.y,
            lastX: lastPt.x,
        };
    });
});

// Anti-collision positioning for right-end value badges
const rightBadges = computed(() => {
    const items = renderedSeries.value.map((s) => ({
        key: s.key,
        name: s.name,
        color: s.color,
        val: s.lastVal,
        targetY: s.lastY,
        badgeY: s.lastY,
    }));

    items.sort((a, b) => a.targetY - b.targetY);

    const minGap = 21;
    for (let i = 1; i < items.length; i++) {
        if (items[i].badgeY - items[i - 1].badgeY < minGap) {
            items[i].badgeY = items[i - 1].badgeY + minGap;
        }
    }
    const maxBottom = padTop + plotH + 2;
    if (items.length > 0 && items[items.length - 1].badgeY > maxBottom) {
        items[items.length - 1].badgeY = maxBottom;
        for (let i = items.length - 2; i >= 0; i--) {
            if (items[i + 1].badgeY - items[i].badgeY < minGap) {
                items[i].badgeY = items[i + 1].badgeY - minGap;
            }
        }
    }
    return items;
});

const totalRefY = computed(() => getY(props.totalDevices));
</script>

<template>
    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
        <!-- Card Header: Top-Left Title/Subtitle + Top-Right Scan Live Button -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-5">
            <div>
                <h3 class="text-base font-bold text-slate-900 tracking-tight">
                    Grafik Penerapan Kebijakan Keamanan Pada Laptop
                </h3>
                <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                    Pantau status pemasangan Password, Wallpaper, Jadwal Restart &amp; Shutdown, Auto Lock, dan Block USB pada setiap laptop.
                </p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <template v-if="scanPendingCount > 0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        Memindai: {{ scanPendingCount }} sisa
                    </span>
                    <button
                        @click="emit('stop-scan')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                    >
                        <span>Stop Scan</span>
                    </button>
                </template>
                <button
                    v-else
                    @click="emit('scan-all')"
                    :disabled="scanningAll || onlineDevices === 0"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                >
                    <svg :class="['w-3.5 h-3.5', scanningAll ? 'animate-spin' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>{{ scanningAll ? 'Memindai...' : 'Scan Live (Online)' }}</span>
                </button>
            </div>
        </div>

        <!-- Wide Responsive SVG Chart -->
        <div class="relative w-full">
            <svg
                :viewBox="`0 0 ${svgW} ${svgH}`"
                class="w-full h-auto overflow-visible select-none"
                @mouseleave="hoveredIndex = null"
            >
                <defs>
                    <linearGradient
                        v-for="s in renderedSeries"
                        :key="`grad-${s.key}`"
                        :id="`area-grad-${s.key}`"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop offset="0%" :stop-color="s.color" stop-opacity="0.24" />
                        <stop offset="100%" :stop-color="s.color" stop-opacity="0.02" />
                    </linearGradient>
                </defs>

                <!-- Horizontal Gridlines & Y-Axis Labels -->
                <g v-for="tick in yTicks" :key="`y-${tick}`">
                    <line
                        :x1="padLeft"
                        :x2="svgW - padRight"
                        :y1="getY(tick)"
                        :y2="getY(tick)"
                        stroke="#e2e8f0"
                        stroke-width="1"
                    />
                    <text
                        :x="padLeft - 10"
                        :y="getY(tick) + 4"
                        text-anchor="end"
                        class="fill-slate-500 text-[11px] font-medium"
                    >
                        {{ tick }}
                    </text>
                </g>

                <!-- Vertical Gridlines & X-Axis Date Labels -->
                <g v-for="(lbl, idx) in labels" :key="`x-${idx}`">
                    <line
                        :x1="getX(idx)"
                        :x2="getX(idx)"
                        :y1="padTop"
                        :y2="padTop + plotH"
                        stroke="#f1f5f9"
                        stroke-width="1"
                    />
                    <text
                        :x="getX(idx)"
                        :y="padTop + plotH + 20"
                        text-anchor="middle"
                        class="fill-slate-600 text-[11px] font-medium"
                    >
                        {{ lbl }}
                    </text>
                </g>

                <!-- Total Laptop Dashed Reference Line & Pill Badge -->
                <g>
                    <line
                        :x1="padLeft"
                        :x2="svgW - padRight"
                        :y1="totalRefY"
                        :y2="totalRefY"
                        stroke="#64748b"
                        stroke-width="1.5"
                        stroke-dasharray="6 4"
                    />
                    <circle
                        :cx="svgW - padRight"
                        :cy="totalRefY"
                        r="4"
                        fill="#475569"
                        stroke="#ffffff"
                        stroke-width="1.5"
                    />
                    <rect
                        :x="svgW - padRight - 112"
                        :y="Math.max(4, totalRefY - 26)"
                        width="114"
                        height="20"
                        rx="6"
                        fill="#475569"
                    />
                    <text
                        :x="svgW - padRight - 55"
                        :y="Math.max(17, totalRefY - 12.5)"
                        text-anchor="middle"
                        class="fill-white text-[10px] font-bold"
                    >
                        Total Laptop: {{ totalDevices }}
                    </text>
                </g>

                <!-- Translucent Area Fills -->
                <path
                    v-for="s in renderedSeries"
                    :key="`area-${s.key}`"
                    :d="s.areaPath"
                    :fill="`url(#area-grad-${s.key})`"
                />

                <!-- Smooth Multi-Series Lines -->
                <path
                    v-for="s in renderedSeries"
                    :key="`line-${s.key}`"
                    :d="s.linePath"
                    fill="none"
                    :stroke="s.color"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />

                <!-- Right-End Dots & Rounded Value Badges -->
                <g v-for="s in renderedSeries" :key="`dot-${s.key}`">
                    <circle
                        :cx="s.lastX"
                        :cy="s.lastY"
                        r="4"
                        :fill="s.color"
                        stroke="#ffffff"
                        stroke-width="1.5"
                    />
                </g>
                <g v-for="b in rightBadges" :key="`badge-${b.key}`">
                    <rect
                        :x="svgW - padRight + 8"
                        :y="b.badgeY - 9.5"
                        width="38"
                        height="19"
                        rx="5"
                        :fill="b.color"
                    />
                    <text
                        :x="svgW - padRight + 27"
                        :y="b.badgeY + 3.5"
                        text-anchor="middle"
                        class="fill-white text-[10.5px] font-bold"
                    >
                        {{ b.val }}
                    </text>
                </g>

                <!-- Interactive Hover Crosshair & Invisible Hit Columns -->
                <line
                    v-if="hoveredIndex !== null"
                    :x1="getX(hoveredIndex)"
                    :x2="getX(hoveredIndex)"
                    :y1="padTop"
                    :y2="padTop + plotH"
                    stroke="#94a3b8"
                    stroke-width="1"
                    stroke-dasharray="3 3"
                />
                <g v-if="hoveredIndex !== null">
                    <circle
                        v-for="s in renderedSeries"
                        :key="`hover-${s.key}`"
                        :cx="s.pts[hoveredIndex]?.x"
                        :cy="s.pts[hoveredIndex]?.y"
                        r="4.5"
                        :fill="s.color"
                        stroke="#ffffff"
                        stroke-width="2"
                    />
                </g>
                <rect
                    v-for="(_, idx) in labels"
                    :key="`hit-${idx}`"
                    :x="getX(idx) - plotW / Math.max(2, labels.length * 2)"
                    :y="padTop"
                    :width="plotW / Math.max(1, labels.length)"
                    :height="plotH"
                    fill="transparent"
                    class="cursor-crosshair"
                    @mouseenter="hoveredIndex = idx"
                />
            </svg>

            <!-- Hover Tooltip -->
            <div
                v-if="hoveredIndex !== null && labels[hoveredIndex]"
                class="pointer-events-none absolute top-2 left-14 z-10 rounded-xl border border-slate-200 bg-white/95 backdrop-blur-xs px-3.5 py-2.5 shadow-lg text-xs"
            >
                <div class="font-bold text-slate-900 mb-1.5">{{ labels[hoveredIndex] }}</div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-1">
                    <div v-for="s in renderedSeries" :key="`tip-${s.key}`" class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5 text-slate-600">
                            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: s.color }"></span>
                            {{ s.name }}
                        </span>
                        <span class="font-bold text-slate-900">{{ s.data[hoveredIndex] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Horizontal Legend -->
        <div class="mt-3 pt-2 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs">
            <button
                v-for="s in seriesList"
                :key="`leg-${s.key}`"
                @click="toggleSeries(s.key)"
                type="button"
                :class="[
                    'inline-flex items-center gap-1.5 font-medium transition cursor-pointer',
                    hiddenSeries.has(s.key) ? 'opacity-40 line-through' : 'text-slate-700 hover:text-slate-900'
                ]"
            >
                <span class="w-3 h-1 rounded-full" :style="{ backgroundColor: s.color }"></span>
                <span>{{ s.name }}</span>
            </button>
        </div>
    </div>
</template>
