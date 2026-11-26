@props(['existingFiles' => collect()])
<div class="space-y-2">
    <x-form.input-label value="Evidence (optional)" />
    <x-form.file-input multiple data-maintenance-files data-upload-limits="{{ json_encode(config('customer_service')) }}" accept="{{ implode(',', array_map(fn ($ext) => '.'.$ext, array_keys(config('customer_service.types')))) }}" />
    <p class="text-xs text-gray-500">Up to {{ config('customer_service.max_files') }} files, {{ config('customer_service.max_total_kb') / 1024 }} MB total. JPEG and PNG photos are compressed when needed. Videos up to {{ config('customer_service.types.mp4.max_kb') / 1024 }} MB and documents up to {{ config('customer_service.types.pdf.max_kb') / 1024 }} MB each.</p>
    <p data-maintenance-preparing role="status" class="empty:hidden text-sm text-indigo-700"></p>
    @if($existingFiles->isNotEmpty())
        <p class="text-xs text-gray-500">Saved evidence. To replace a file, mark it for removal and upload its replacement. Changes apply when you save.</p>
    @endif
        <div class="grid grid-cols-3 gap-3">
            @foreach($existingFiles as $file)
                <div class="space-y-2" x-data="{ removed: @js(in_array($file->id, old('remove_attachment_ids', []))) }">
                    <input type="hidden" name="remove_attachment_ids[]" value="{{ $file->id }}" :disabled="!removed">
                    <div class="relative">
                        <div :class="{ 'opacity-50': removed }"><x-maintenance.evidence :file="$file" :compact="true" /></div>
                        <button type="button" x-on:click="removed = true" :disabled="loading" x-show="!removed"
                            class="absolute right-3 top-3 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-white text-xl leading-none text-gray-700 shadow-sm ring-1 ring-gray-200 hover:bg-red-50 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:cursor-not-allowed disabled:opacity-50"
                            aria-label="Remove {{ $file->filename }}" title="Remove file">&times;</button>
                    </div>
                    <button type="button" x-on:click="removed = false" :disabled="loading" x-show="removed" x-cloak class="text-sm text-red-700 underline disabled:opacity-50">Undo removal</button>
                    <p x-show="removed" x-cloak class="text-xs text-gray-500">Marked for removal when saved.</p>
                </div>
            @endforeach
            <div data-maintenance-files-list class="contents"></div>
        </div>
</div>
