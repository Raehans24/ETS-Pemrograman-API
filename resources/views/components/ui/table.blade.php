@props([
    'headers' => [],
    'paginator' => null,
    'compact' => false,
])

<div class="overflow-x-auto">
    <table class="w-full text-left {{ $compact ? 'text-xs' : 'text-sm' }}">
        @if(!empty($headers))
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                <tr>
                    @foreach($headers as $header)
                        <th class="px-5 py-3">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-slate-100">
            {{ $slot }}
        </tbody>
    </table>
</div>

@if($paginator && $paginator->hasPages())
    <div class="px-5 py-3 border-t border-slate-200">{{ $paginator->links() }}</div>
@endif
