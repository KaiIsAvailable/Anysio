<div class="flex min-w-72 items-center">
    <div class="flex shrink-0 items-center border-r border-gray-200 bg-slate-50" aria-label="Choose owner slot">
        <button type="button" @click="row.activeOwnerIndex--" :disabled="row.activeOwnerIndex === 0"
            class="h-[38px] w-6 text-indigo-600 hover:bg-indigo-50 disabled:text-gray-300" aria-label="Previous owner">&lsaquo;</button>
        <span class="min-w-10 text-center text-[11px] text-indigo-600" aria-live="polite"
            x-text="(row.activeOwnerIndex + 1) + '/' + (row.coOwnerIds.length + 1)"></span>
        <button type="button" @click="row.activeOwnerIndex++" :disabled="row.activeOwnerIndex >= row.coOwnerIds.length"
            class="h-[38px] w-6 text-indigo-600 hover:bg-indigo-50 disabled:text-gray-300" aria-label="Next owner">&rsaquo;</button>
    </div>
    <template x-if="row.activeOwnerIndex === 0">
        <div class="min-w-0 flex-1">
            <x-form.input-select lazy-options :options="$ownerColumn['options']" :placeholder="$ownerColumn['placeholder']"
                x-model="row.ownerIdSelection" disabled-when="isCellDisabled(row, 'ownerId')" aria-label="Primary owner"
                @change="if ($event.detail && row.ownerId !== ($event.detail.value ?? '')) { row.ownerId = $event.detail.value ?? ''; markChanged(row, 'ownerId'); }" />
        </div>
    </template>
    <template x-for="ownerIndex in (row.activeOwnerIndex ? [row.activeOwnerIndex - 1] : [])" :key="ownerIndex">
        <div class="min-w-0 flex-1">
            <x-form.input-select lazy-options :options="array_filter($ownerColumn['options'], fn ($id) => $id !== '', ARRAY_FILTER_USE_KEY)"
                placeholder="Choose co-owner" x-model="row.coOwnerSelections[ownerIndex]" disabled-when="isCellDisabled(row, 'ownerId')"
                aria-label="Co-owner" @change="if ($event.detail) setCoOwner(row, ownerIndex, $event.detail.value ?? '')" />
        </div>
    </template>
    <button type="button" x-cloak x-show="row.activeOwnerIndex > 0" @click="removeCoOwner(row)" :disabled="isCellDisabled(row, 'ownerId')"
        class="h-[38px] w-8 shrink-0 text-lg text-red-600 hover:bg-red-50 disabled:text-gray-300" aria-label="Remove co-owner" title="Remove co-owner">&times;</button>
    <button type="button" @click="addCoOwner(row)" :disabled="isCellDisabled(row, 'ownerId') || (row.coOwnerIds.length >= 20 && row.coOwnerIds.every(Boolean))"
        class="h-[38px] w-8 shrink-0 text-lg text-indigo-600 hover:bg-indigo-50 disabled:text-gray-300" aria-label="Add co-owner" title="Add co-owner">+</button>
</div>
