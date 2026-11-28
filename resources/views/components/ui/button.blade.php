@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm',
        'secondary' => 'bg-slate-800 hover:bg-slate-900 text-white shadow-sm',
        'success' => 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm',
        'ghost' => 'bg-slate-100 hover:bg-slate-200 text-slate-700',
    ];
    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs rounded-lg',
        'md' => 'px-4 py-2 text-sm rounded-lg',
    ];
    $classes = 'inline-flex items-center justify-center gap-1.5 font-semibold transition cursor-pointer disabled:opacity-50 '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md']);
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</button>
