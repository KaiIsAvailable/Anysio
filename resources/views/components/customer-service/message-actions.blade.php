@props(['message', 'overlay' => false])

@if(!empty($message['delete_url']) || !empty($message['can_reply']))
    <details data-message-actions {{ $attributes->class(['shrink-0', 'relative' => !$overlay, 'absolute right-1 top-1 z-10 rounded-full bg-white/95 shadow-sm' => $overlay]) }}>
        <summary aria-label="Message actions" class="flex h-7 w-7 cursor-pointer list-none items-center justify-center rounded-full text-gray-500 hover:bg-white hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500 [&::-webkit-details-marker]:hidden">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </summary>
        <div class="absolute right-0 z-40 mt-1 flex w-max gap-1 rounded-xl border border-gray-100 bg-white p-1 shadow-lg">
            @if(!empty($message['can_reply']))
                <button type="button" data-message-action="reply" data-action-message-id="{{ $message['id'] }}" aria-label="Reply to message" title="Reply" class="flex h-11 w-11 items-center justify-center rounded-lg text-indigo-600 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 10-5 5 5 5M4 15h10a6 6 0 000-12h-2"></path></svg>
                </button>
            @endif
            @if(!empty($message['update_url']))
                <button type="button" data-message-action="edit" data-action-message-id="{{ $message['id'] }}" aria-label="Edit message" title="Edit" class="flex h-11 w-11 items-center justify-center rounded-lg text-gray-700 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </button>
            @endif
            @if(!empty($message['delete_url']))
            <button type="button" data-message-action="delete" data-action-message-id="{{ $message['id'] }}" aria-label="Delete message" title="Delete" class="flex h-11 w-11 items-center justify-center rounded-lg text-red-600 hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-500">
                <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            </button>
            @endif
        </div>
    </details>
@endif
