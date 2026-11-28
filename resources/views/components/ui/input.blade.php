@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => '',
])

<div>
    @if($label)
        <label for="{{ $attributes->get('id', $name) }}" class="block text-xs font-medium text-slate-700 mb-1">{{ $label }}</label>
    @endif
    <input
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        {{ $attributes->merge([
            'id' => $name,
            'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-none',
        ]) }}
    >
</div>
