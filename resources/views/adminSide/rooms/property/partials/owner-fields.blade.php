@php($hasOwner = in_array(old('has_owner', $ownerId !== null), [true, 1, '1'], true) ? '1' : '0')

<div x-data="{ hasOwner: @js($hasOwner) }" class="space-y-4">
    <div>
        <x-form.input-label for="has_owner" value="Does this property have an owner?" class="mb-1" />
        <x-form.input-select
            name="has_owner"
            id="has_owner"
            :options="['0' => 'No', '1' => 'Yes']"
            :value="$hasOwner"
            @change="hasOwner = $event.detail.value"
        />
        <x-form.input-error :messages="$errors->get('has_owner')" class="mt-1" />
    </div>

    <div x-show="hasOwner == '1'" x-cloak>
        <x-form.input-label for="owner_selector" value="Primary Owner" class="mb-1" />
        <x-form.input-select
            name="owner_id"
            id="owner_selector"
            :options="$owners->pluck('name', 'id')->toArray()"
            :value="$ownerId"
            placeholder="Select Owner"
        />
        <x-form.input-error :messages="$errors->get('owner_id')" class="mt-1" />
        @if($owners->isEmpty())
            <p class="mt-2 text-sm text-red-500">No owner options available for your account.</p>
        @endif
        <div class="mt-4">
            <x-form.co-owner-select :owners="$owners" :record="$property ?? null" />
        </div>
    </div>
</div>
