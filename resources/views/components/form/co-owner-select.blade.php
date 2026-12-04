@props(['owners', 'record' => null])

<div>
    <x-form.input-label for="co_owner_ids" value="Co-owners" class="mb-1" />
    <x-form.input-select
        id="co_owner_ids"
        name="co_owner_ids"
        :options="$owners->pluck('name', 'id')->all()"
        :value="$record?->coOwnerIds() ?? []"
        placeholder="Select additional owners"
        multiple
    />
    <x-form.input-error :messages="array_merge($errors->get('co_owner_ids'), ...array_values($errors->get('co_owner_ids.*')))" class="mt-1" />
</div>
