@props(['cancelUrl', 'saveLabel'])

<x-form.sticky-actions>
    <a href="{{ $cancelUrl }}" class="bg-white hover:bg-gray-50 text-slate-900 font-bold py-2 px-6 rounded-lg shadow border border-gray-200 transition">
        Cancel
    </a>
    <x-form.primary-button loading="loading" class="py-2 px-6">
        {{ $saveLabel }}
    </x-form.primary-button>
</x-form.sticky-actions>
