@props(['files'])
@forelse($files as $file)
    <label class="block min-w-0 cursor-pointer rounded-lg border border-slate-200 bg-white p-1 focus-within:ring-2 focus-within:ring-indigo-500" title="{{ $file['name'] }}">
        <div class="relative aspect-square overflow-hidden rounded-lg bg-slate-50">
            @if(in_array($file['extension'], ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy" class="h-full w-full rounded-lg object-cover">
            @elseif(in_array($file['extension'], ['mp4', 'webm', 'mov']))
                <video src="{{ $file['url'] }}" muted playsinline preload="metadata" class="h-full w-full rounded-lg object-cover"></video>
                <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-black/20"><svg aria-hidden="true" class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7z" /></svg></span>
            @elseif($file['extension'] === 'pdf')
                <x-customer-service.pdf-attachment :url="$file['url']" :filename="$file['name']" :selectable="true" />
            @else
                <div class="flex h-full flex-col items-center justify-center gap-1 p-2 text-indigo-700">
                    <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z M14 2v6h6" /></svg>
                    <span class="text-xs font-semibold">{{ strtoupper($file['extension']) ?: 'File' }}</span>
                    <span class="w-full truncate text-center text-xs text-slate-500">{{ $file['name'] }}</span>
                </div>
            @endif
            <span class="absolute bottom-2 left-2 flex rounded bg-white/90 p-1 shadow-sm">
                <x-form.checkbox name="source_message_ids[]" :value="$file['id']" :aria-label="'Select '.$file['name']" />
            </span>
        </div>
    </label>
@empty
    <p class="col-span-4 text-sm text-gray-500">No chat attachments available.</p>
@endforelse
