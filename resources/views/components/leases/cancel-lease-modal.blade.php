{{-- One per page: the Cancel Lease confirmation. Open it with $dispatch('open-lease-confirm-modal', { actionUrl }). --}}
<x-modals.confirmation-modal id="lease-confirm-modal" title="Cancel Lease">
    <div x-data="{ targetAction: '', reason: '', loading: false }"
        @open-lease-confirm-modal.window="targetAction = $event.detail.actionUrl; reason = ''">
        <x-form.form x-bind:action="targetAction" method="POST" class="p-6">
            @csrf
            @method('PATCH')

            <div class="flex items-center gap-3 text-amber-600 bg-amber-50 p-4 rounded-xl border border-amber-100 mb-4">
                <p class="text-sm font-semibold text-gray-700">Are you sure you want to cancel this lease? This action cannot be undone.</p>
            </div>

            <div class="mb-4">
                <x-form.input-label for="cancellation-reason" value="Cancellation Reason" :required="true" />
                <x-form.textarea id="cancellation-reason" name="cancellation_reason" required x-model="reason" rows="3" maxlength="1000" class="mt-1"
                    @keydown.enter.stop="if ($event.ctrlKey && !$event.isComposing && $event.keyCode !== 229) { $event.preventDefault(); if (!loading) $el.form.requestSubmit(); }"></x-form.textarea>
            </div>

            <div class="flex justify-end gap-2">
                <x-form.secondary-button type="button" @click="$dispatch('close-lease-confirm-modal')">Cancel</x-form.secondary-button>
                <x-form.primary-button type="submit" variant="danger" loading="loading" x-bind:disabled="!reason.trim()">Confirm</x-form.primary-button>
            </div>
        </x-form.form>
    </div>
</x-modals.confirmation-modal>
