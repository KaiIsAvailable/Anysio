@props(['pick' => false])

{{-- Expects Alpine state from createSearch(): query, hits, searching, searchFailed. --}}
<div x-show="query.trim() !== ''" x-cloak {{ $attributes }}>
    <p x-show="searching" class="py-3 text-sm text-gray-500">Searching…</p>
    <p x-show="!searching && searchFailed" class="py-3 text-sm text-red-600">The search did not work. Please try again.</p>
    <p x-show="!searching && !searchFailed && hits.length === 0" class="py-3 text-sm text-gray-500">No results. Try other words, such as the button or document name.</p>
    <ul x-show="!searching && hits.length" class="divide-y divide-gray-100">
        <template x-for="hit in hits" :key="hit.url">
            <li>
                @if($pick)
                    <button type="button" @click="pick(hit)" class="block w-full rounded-md px-2 py-2.5 text-left hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                @else
                    <a :href="hit.url" class="block rounded-md px-2 py-2.5 hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                @endif
                    <span class="block text-sm font-semibold text-gray-900" x-text="hit.section_title || hit.title"></span>
                    <span class="block text-xs text-gray-500" x-text="hit.book_label + ' · ' + (hit.section_title ? hit.title : hit.area)"></span>
                    <span class="mt-0.5 line-clamp-2 block text-xs text-gray-600" x-text="hit.snippet"></span>
                @if($pick)
                    </button>
                @else
                    </a>
                @endif
            </li>
        </template>
    </ul>
</div>
