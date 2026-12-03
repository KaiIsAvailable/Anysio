@props(['url'])

<div x-data="{ bulkEditLoading: false }" @pageshow.window="bulkEditLoading = false">
    <x-form.primary-button type="button" loading="bulkEditLoading"
        data-bulk-edit-url="{{ $url }}"
        @click="bulkEditLoading = true; window.location.assign($el.dataset.bulkEditUrl)">
        Bulk Edit
    </x-form.primary-button>
</div>
