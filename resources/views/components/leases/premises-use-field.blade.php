{{--
    "Use of Premises" field on Create Lease and Renew Lease.
    Shown only when Settings > Lease > Agreement Fields turns it on AND the template chosen
    in the agreement select (inputId) uses the premises_use variable. When hidden the input is
    disabled, so nothing is sent: a renewal keeps the current use.
--}}
@props(['templates', 'inputId' => 'document_id'])

@php
    $premisesUseEnabled = app(\App\Services\SettingService::class)->premisesUseEnabled(get_effective_user());
    $templateService = app(\App\Services\DocumentTemplateService::class);
    $premisesTemplateIds = $premisesUseEnabled
        ? collect($templates)
            ->filter(fn ($template) => in_array('premises_use', $templateService->extractVariableNames((string) $template->html_template), true))
            ->map(fn ($template) => (string) $template->id)
            ->values()
        : collect();
@endphp

@if($premisesUseEnabled)
    <div class="mt-4"
         x-data="{
            templateIds: @js($premisesTemplateIds),
            show: false,
            sync() {
                const selected = document.getElementById(@js($inputId))?.value || '';
                this.show = this.templateIds.includes(String(selected));
            }
         }"
         x-init="$nextTick(() => sync())"
         @change.window="if ($event.target?.id === @js($inputId)) sync()"
         x-show="show"
         x-cloak>
        <x-form.input-label for="premises_use" value="Use of Premises" class="mb-1" />
        <x-form.text-input name="premises_use" id="premises_use" maxlength="255" value="{{ old('premises_use') }}"
            placeholder="e.g. Residential, Retail shop, Fish farming" class="w-full"
            data-locked x-bind:disabled="!show" />
        <p class="mt-1 text-xs text-gray-500">The chosen agreement shows this. On a renewal, leave it empty to keep the current use.</p>
        <x-form.input-error :messages="$errors->get('premises_use')" class="mt-1" />
    </div>
@endif
