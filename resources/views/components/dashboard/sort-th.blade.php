{{--
    Sortable dashboard heading. Each section sorts with its own "{prefix}_sort" value,
    so sorting one list never changes another. Clicks go A-Z, Z-A, then back to the
    default order. Sorting returns the list to page 1 and keeps every other filter.
--}}
@props(['name', 'field', 'prefix', 'section'])
@php
    $param = $prefix.'_sort';
    $current = \App\Support\TableSort::parse(request()->query($param), [$field]);
    $direction = $current[1] ?? null;
    $next = match ($direction) {
        null => $field.'_asc',
        'asc' => $field.'_desc',
        default => null,
    };
    $query = collect(request()->query())->except([$param, $prefix.'_page'])
        ->when($next, fn ($query) => $query->put($param, $next))->all();
    $url = request()->url().($query ? '?'.http_build_query($query) : '').'#'.$section;
@endphp
<th {{ $attributes->has('class') ? $attributes : $attributes->merge(['class' => 'py-3 px-4']) }} @if($direction) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="inline-flex items-center gap-1 hover:text-indigo-600 {{ $direction ? 'text-indigo-600' : '' }}" title="Sort by {{ $name }}">
        <span>{{ $name }}</span>
        @if($direction === 'asc')
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
        @elseif($direction === 'desc')
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        @else
            <svg class="h-3.5 w-3.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
        @endif
    </a>
</th>
