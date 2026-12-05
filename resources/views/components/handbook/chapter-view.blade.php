@props(['chapter'])

{{-- Shared by the reader page and the admin preview. The HTML is sanitised on the server. --}}
<article {{ $attributes }}>
    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ $chapter['book_label'] }} · {{ $chapter['area'] }}</p>
    <h2 class="mt-1 text-2xl font-bold text-gray-900">{{ $chapter['title'] }}</h2>
    @if(!empty($chapter['summary']))
        <p class="mt-2 text-sm text-gray-600">{{ $chapter['summary'] }}</p>
    @endif
    <div class="handbook-prose mt-6">{!! $chapter['html'] !!}</div>
</article>
