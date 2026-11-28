@props([
    'color' => 'slate',
])

@php
    $colors = [
        'indigo' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
        'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
        'slate' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];
    $classes = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ' . ($colors[$color] ?? $colors['slate']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
