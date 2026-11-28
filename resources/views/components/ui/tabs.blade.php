@props([
    'tabs' => [],
])

<div class="flex flex-wrap gap-2">
    @foreach($tabs as $key => $label)
        <button
            type="button"
            data-tab-target="{{ $key }}"
            class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 cursor-pointer {{ $loop->first ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600' }}">
            {{ $label }}
        </button>
    @endforeach
</div>
