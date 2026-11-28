@props([
    'label',
    'value',
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-slate-200 p-5 shadow-sm']) }}>
    <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">{{ $label }}</div>
    <div class="text-2xl font-bold text-slate-900 mt-1">{{ $value }}</div>
    @if($hint)
        <div class="text-xs text-slate-400 mt-1">{{ $hint }}</div>
    @endif
</div>
