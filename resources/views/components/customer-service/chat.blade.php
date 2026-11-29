@props([
    'ticket' => null,
    'currentRole',
    'sendUrl' => '',
    'typingUrl' => '',
    'readUrl' => '',
    'markReadUrl' => '',
    'canSend' => false,
    'canAttach' => true,
    'context' => '',
    'messages' => [],
    'limits' => config('customer_service'),
    'id' => 'ticket-chat',
    'embedded' => false,
    'syncCursor' => '',
])

@php
            $media = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov'];
            $accept = fn ($extensions) => implode(',', array_map(fn ($ext) => '.'.$ext, $extensions));
        @endphp

<section x-data="{ openReceipt: false, receiptImage: '', receiptUser: '', receiptDate: '', isPdf: false, isVideo: false }"
    x-on:chat-attachment-preview="receiptImage = $event.detail.url; receiptUser = $event.detail.name; receiptDate = $event.detail.date; isPdf = $event.detail.type === 'pdf'; isVideo = $event.detail.type === 'video'; openReceipt = true"
    data-ticket-chat data-mark-read-url="{{ $markReadUrl }}" data-can-attach="{{ $canAttach ? 'true' : 'false' }}" data-empty="{{ $ticket ? 'false' : 'true' }}" data-current-role="{{ $currentRole }}" data-send-url="{{ $sendUrl }}" data-read-url="{{ $readUrl }}" data-can-send="{{ $canSend ? 'true' : 'false' }}" data-limits="{{ json_encode($limits) }}" class="relative bg-white rounded-2xl shadow-lg border border-gray-100 {{ $embedded ? 'h-full min-h-0 flex flex-col' : '' }}">
    <div data-chat-dropzone hidden aria-hidden="true" class="pointer-events-none absolute inset-0 z-50 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-indigo-500 bg-indigo-50/95 p-6 text-center">
        <svg aria-hidden="true" class="h-10 w-10 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7 9m5-5 5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" /></svg>
        <p class="text-lg font-semibold text-indigo-700">Drop files to attach</p>
        <p class="text-sm text-indigo-600">Add a message, then send them together.</p>
    </div>
    <input type="hidden" data-chat-typing-url value="{{ $typingUrl }}">
    <input type="hidden" data-message-action-modal value="{{ $id.'-message-action' }}">
    <input type="hidden" data-sync-cursor value="{{ $syncCursor }}">
    <input type="hidden" data-initial-messages value="{{ collect($messages)->map(fn ($message) => ($message['extension'] ?? '') === 'pdf' ? array_replace($message, ['filename' => 'PDF document']) : $message)->toJson() }}">
    <header class="flex shrink-0 items-start gap-2 border-b p-3 sm:gap-3 sm:p-5">
        @if($embedded)
            <button type="button" data-back-to-list aria-label="Back to conversations" title="Back to conversations" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-indigo-700 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500 md:hidden">
                <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5m7 7-7-7 7-7" />
                </svg>
            </button>
        @endif
        <h2 data-chat-subject class="min-w-0 flex-1 py-2 text-xl font-bold text-slate-900 break-words">{{ $ticket?->subject ?? 'Customer Service' }}</h2>
        <x-customer-service.ticket-status data-chat-status :status="$ticket?->status ?? ''" :hidden="!$ticket" class="mt-2" />
        @php($maintenanceCapability = $ticket ? app(\App\Services\MaintenanceService::class)->capabilities($ticket) : [])
        <button type="button" data-create-maintenance data-create-url="{{ $maintenanceCapability['create_url'] ?? '' }}" data-context-url="{{ $maintenanceCapability['context_url'] ?? '' }}" title="{{ $maintenanceCapability['reason'] ?? 'Create Maintenance' }}" @if(empty($maintenanceCapability['create_url'])) hidden @endif class="shrink-0 rounded-lg border border-indigo-200 px-3 py-2 text-sm text-indigo-700">Create Maintenance</button>
    </header>
    <p data-chat-context class="shrink-0 px-5 py-2 text-sm text-gray-600" @if(!$context) hidden @endif>{{ $context }}</p>
    <div class="relative {{ $embedded ? 'flex-1 min-h-0' : 'h-[55vh] min-h-64' }}">
    <div data-chat-messages aria-live="polite" class="{{ $embedded ? 'absolute inset-0' : 'h-full' }} overflow-y-auto overscroll-contain space-y-3 bg-gray-50 p-4 sm:p-6">
        @php($previousDate = null)
        @php($unreadMessages = collect($messages)->filter(fn ($message) => ($message['incoming'] ?? false) && ($message['status'] ?? null) === 'unread'))
        @php($messageGroups = collect($messages)->chunkWhile(fn ($message, $key, $chunk) => !empty($message['group_id']) && ($message['sender_type'] ?? '') !== 'system' && $message['group_id'] === ($chunk->last()['group_id'] ?? null)))
        @forelse($messageGroups as $messageGroup)
            @php($message = $messageGroup->first())
            @php($startsDay = ($message['date_key'] ?? null) && $previousDate !== $message['date_key'])
            @php($startsUnread = $unreadMessages->isNotEmpty() && $messageGroup->contains(fn ($part) => ($unreadMessages->first()['id'] ?? null) === ($part['id'] ?? null)))
            @if($startsDay)
                <div @if($startsUnread) data-unread-divider @endif class="flex items-center gap-3 py-2" role="separator" aria-label="{{ $message['date_label'] }}">
                    <span class="h-px flex-1 bg-indigo-100"></span>
                    <span data-message-date="{{ $message['date_key'] }}" class="text-xs font-medium text-indigo-700">{{ $message['date_label'] }}</span>
                    @if($startsUnread)
                        <span class="text-xs font-medium text-indigo-700">{{ $unreadMessages->count() }} unread messages</span>
                    @endif
                    <span class="h-px flex-1 bg-indigo-100"></span>
                </div>
                @php($previousDate = $message['date_key'])
            @endif
            @php($own = ($message['own'] ?? false))
            @if($startsUnread && !$startsDay)
                <div data-unread-divider class="flex items-center gap-3 py-2" role="separator">
                    <span class="h-px flex-1 bg-indigo-100"></span>
                    <span class="text-xs font-medium text-indigo-700">{{ $unreadMessages->count() }} unread messages</span>
                    <span class="h-px flex-1 bg-indigo-100"></span>
                </div>
            @endif
            @php($deletionNotice = $message['deletion_notice'] ?? false)
            @php($system = ($message['sender_type'] ?? '') === 'system' && !$deletionNotice)
            @php($attachmentCount = $messageGroup->filter(fn ($part) => !empty($part['attachment_url']))->count())
            @php($attachmentGridOpen = $attachmentCount > 0)
            @php($headerAction = $messageGroup->first(fn ($part) => empty($part['attachment_url'])) ?? $messageGroup->first())
            <div data-group-id="{{ $message['group_id'] ?? '' }}" data-group-message-ids="{{ json_encode($messageGroup->pluck('id')->values()->all()) }}" data-sent-at="{{ $message['sent_at'] ?? '' }}" data-date-key="{{ $message['date_key'] ?? '' }}" data-message-id="{{ $message['id'] ?? '' }}" data-incoming="{{ ($message['incoming'] ?? false) ? 'true' : 'false' }}" data-message-status="{{ $message['status'] ?? '' }}" class="flex {{ $system ? 'justify-center' : ($own ? 'justify-end' : 'justify-start') }}">
                <article class="rounded-2xl px-4 py-3 text-slate-900 {{ $system ? 'w-full max-w-2xl border border-indigo-100 bg-indigo-50' : ('max-w-[85%] '.($own ? 'bg-indigo-100' : 'bg-white border')) }}">
                    <div class="mb-1 flex items-center gap-1">
                        <p class="text-xs text-gray-500">{{ $own && !$deletionNotice ? 'You' : ($message['sender_label'] ?? 'Unverified sender') }} · {{ $message['created_at'] }}</p>
                        @if($canSend && !$system && !$deletionNotice && $headerAction)
                            <x-customer-service.message-actions :message="$headerAction" />
                        @endif
                    </div>
                    @if(!empty($message['reply_to']))
                        <blockquote data-message-quote data-reply-target="{{ $message['reply_to']['id'] }}" role="button" tabindex="0" aria-label="Go to replied message" aria-disabled="{{ !empty($message['reply_to']['deleted']) ? 'true' : 'false' }}" class="mb-2 cursor-pointer rounded-lg border-l-4 border-indigo-400 bg-indigo-50/80 px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <p class="font-semibold text-indigo-700">{{ ($message['reply_to']['own'] ?? false) ? 'You' : $message['reply_to']['sender_label'] }}</p>
                            <p class="line-clamp-2 break-words text-gray-600">{{ $message['reply_to']['text'] }}</p>
                        </blockquote>
                    @endif
                    @if($attachmentGridOpen)<div data-chat-attachment-grid class="chat-attachment-grid" style="--chat-attachment-columns: {{ min($attachmentCount, 4) }}">@endif
                    @foreach($messageGroup->sortBy(fn ($part) => empty($part['attachment_url'])) as $message)
                        @if(empty($message['attachment_url']) && $attachmentGridOpen)
                            </div>
                            @php($attachmentGridOpen = false)
                        @endif
                        @if($messageGroup->count() > 1 || !empty($message['attachment_url']))
                            <div class="relative {{ !empty($message['attachment_url']) ? 'chat-attachment-tile' : 'mt-2 space-y-2' }}" @if($message['id'] !== $messageGroup->first()['id']) data-message-id="{{ $message['id'] }}" data-group-id="{{ $message['group_id'] }}" data-incoming="{{ ($message['incoming'] ?? false) ? 'true' : 'false' }}" data-message-status="{{ $message['status'] ?? '' }}" data-sent-at="{{ $message['sent_at'] ?? '' }}" data-date-key="{{ $message['date_key'] ?? '' }}" @endif>
                        @endif
                        @if($message['attachment_url'])
                            @if($message['extension'] === 'pdf')
                                <x-customer-service.pdf-attachment :url="$message['attachment_url']" :filename="$message['filename'] ?? 'Attachment.pdf'" :modal-preview="true" :preview-date="$message['sent_at'] ?? ''" />
                            @elseif(in_array($message['extension'], ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                <a data-chat-attachment-preview data-preview-type="image" data-preview-name="{{ $message['filename'] ?? 'Image attachment' }}" data-preview-date="{{ $message['sent_at'] ?? '' }}" href="{{ $message['attachment_url'] }}" target="_blank" rel="noopener" aria-label="Open image preview" class="block"><img src="{{ $message['attachment_url'] }}" alt="Ticket attachment" loading="lazy" class="chat-attachment-thumbnail"></a>
                            @elseif(in_array($message['extension'], ['mp4', 'webm', 'mov']))
                                <a data-chat-attachment-preview data-preview-type="video" data-preview-name="{{ $message['filename'] ?? 'Video attachment' }}" data-preview-date="{{ $message['sent_at'] ?? '' }}" href="{{ $message['attachment_url'] }}" target="_blank" rel="noopener" aria-label="Open video preview" class="relative block">
                                    <video src="{{ $message['attachment_url'] }}" muted playsinline preload="metadata" class="chat-attachment-thumbnail"></video>
                                    <span class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-lg bg-black/20">
                                        <svg aria-hidden="true" class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7z" /></svg>
                                    </span>
                                </a>
                            @endif
                            @unless(in_array($message['extension'], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'webm', 'mov']))
                                <a href="{{ $message['attachment_url'] }}?download=1" class="inline-block mt-2 text-sm text-indigo-700 underline">Download {{ strtoupper($message['extension']) }} attachment</a>
                            @endunless
                        @elseif($system)
                            @php($noticeLines = explode("\n", $message['text']))
                            @php($noticeStatus = $message['maintenance_status'] ?? null)
                            @php($statusLine = $noticeStatus ? array_search('Status: '.ucfirst($noticeStatus), $noticeLines, true) : false)
                            <div class="space-y-1 text-sm break-words">
                                @foreach($noticeLines as $lineIndex => $line)
                                    @continue($lineIndex === $statusLine)
                                    <p @class(['flex flex-wrap items-center gap-2' => $lineIndex === 0])>
                                        @if($lineIndex === 0)
                                            <strong>{{ $line }}</strong>
                                            @if($noticeStatus)
                                                <x-customer-service.ticket-status :status="$noticeStatus" />
                                            @endif
                                        @elseif(preg_match('/^(Reference|Issue|Quantity|Lease|Status|Description):\s?(.*)$/', $line, $parts))
                                            <strong>{{ $parts[1] }}:</strong><span class="whitespace-pre-wrap">{{ ' '.$parts[2] }}</span>
                                        @else
                                            <span class="whitespace-pre-wrap">{{ $line }}</span>
                                        @endif
                                    </p>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm whitespace-pre-wrap break-words">{{ $message['text'] }}</p>
                            @if(!$deletionNotice && ($message['revision'] ?? 0) > 0)<span class="text-xs text-gray-500">Edited</span>@endif
                        @endif
                        @if(!empty($message['maintenance_evidence']))
                            <details class="mt-3 border-t border-indigo-100 pt-2">
                                <summary class="cursor-pointer text-sm font-semibold text-indigo-700">Completion evidence ({{ count($message['maintenance_evidence']) }})</summary>
                                <ul class="mt-2 space-y-2">
                                    @foreach($message['maintenance_evidence'] as $file)
                                        <li class="text-sm break-words">
                                            <a href="{{ $file['url'] }}" target="_blank" rel="noopener" class="text-indigo-700 underline">{{ $file['filename'] }}</a>
                                            <a href="{{ $file['url'] }}?download=1" class="ms-2 text-indigo-700 underline">Download</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                        @if($messageGroup->count() > 1 || !empty($message['attachment_url']))</div>@endif
                    @endforeach
                    @if($attachmentGridOpen)</div>@endif
                    @if($own && !$deletionNotice)
                        <p data-read-receipt class="mt-1 text-right text-xs text-gray-500">{{ $messageGroup->every(fn ($part) => ($part['status'] ?? null) === 'read') ? 'Read' : ($messageGroup->contains(fn ($part) => ($part['status'] ?? null) === 'unread') ? 'Unread' : 'Read status unknown') }}</p>
                    @endif
                </article>
            </div>
        @empty
            <p class="{{ !$ticket ? 'h-full flex items-center justify-center' : 'text-center' }} text-sm text-gray-500">{{ $ticket ? 'No messages yet.' : 'Select a conversation' }}</p>
        @endforelse
    </div>
    <button type="button" data-chat-bottom hidden title="Go to latest" aria-label="Go to latest message" class="absolute bottom-4 right-4 z-20 flex h-11 w-11 items-center justify-center rounded-full border border-indigo-100 bg-white text-indigo-600 shadow-lg hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500">
        <svg aria-hidden="true" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
    </button>
    </div>
    <div data-chat-typing hidden role="status" class="shrink-0 bg-gray-50 px-4 pb-2 sm:px-6">
        <span class="sr-only">{{ $currentRole === 'tenant' ? 'Management is typing' : 'Tenant is typing' }}</span>
        <span aria-hidden="true" class="chat-typing-dots inline-flex items-center gap-1 rounded-2xl border border-gray-200 bg-white px-3 py-2 text-indigo-500">
            <span></span><span></span><span></span>
        </span>
    </div>
    <p data-chat-error role="alert" class="px-5 text-sm whitespace-pre-line text-red-700"></p>
    <p data-chat-closed @if($canSend || !$ticket) hidden @endif class="border-t p-5 text-sm text-gray-600">This conversation is read-only. You can view messages and download attachments.</p>
    <form data-chat-form @if(!$canSend && $ticket) hidden @endif action="{{ $sendUrl }}" method="POST" enctype="multipart/form-data" class="shrink-0 border-t p-2">
        @csrf

        <div data-chat-reply-preview hidden class="mb-2 flex items-start gap-3 rounded-xl border-l-4 border-indigo-500 bg-indigo-50 px-3 py-2" aria-live="polite">
            <div class="min-w-0 flex-1">
                <p data-chat-reply-sender class="text-sm font-semibold text-indigo-700"></p>
                <p data-chat-reply-text class="line-clamp-2 break-words text-sm text-gray-600"></p>
            </div>
            <button type="button" data-chat-reply-cancel title="Cancel reply" aria-label="Cancel reply" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-500 hover:bg-indigo-100 focus-visible:ring-2 focus-visible:ring-indigo-500">
                <svg aria-hidden="true" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M6 18 18 6" /></svg>
            </button>
        </div>
        <p data-chat-preparing role="status" class="mb-2 empty:hidden text-sm text-indigo-700"></p>
        <div data-attachment-previews class="mb-2 flex max-h-24 gap-3 overflow-auto empty:hidden sm:max-h-36" aria-live="polite"></div>
        <div class="relative flex items-end gap-1 rounded-2xl border border-indigo-100 bg-white p-1 shadow-sm">
            <div data-chat-attachment-menu id="{{ $id }}-attachments" hidden class="absolute bottom-full left-0 z-50 mb-2 w-64 max-w-[calc(100vw-3rem)] rounded-2xl border border-indigo-100 bg-white p-2 shadow-xl" aria-label="Add attachments">
                <button type="button" data-chat-pick="document" class="block w-full rounded-xl p-3 text-left text-sm font-medium text-indigo-700 hover:bg-indigo-50 focus:bg-indigo-50">Document</button>
                <button type="button" data-chat-pick="media" class="block w-full rounded-xl p-3 text-left text-sm font-medium text-indigo-700 hover:bg-indigo-50 focus:bg-indigo-50">Photos &amp; Videos</button>
                <button type="button" data-chat-pick="camera" class="block w-full rounded-xl p-3 text-left text-sm font-medium text-indigo-700 hover:bg-indigo-50 focus:bg-indigo-50">Camera</button>
                <p class="border-t p-3 text-xs text-gray-500">JPEG and PNG photos are compressed when needed. Videos up to {{ $limits['types']['mp4']['max_kb'] / 1024 }} MB and documents up to {{ $limits['types']['pdf']['max_kb'] / 1024 }} MB each. Up to {{ $limits['max_files'] }} files, {{ $limits['max_total_kb'] / 1024 }} MB total.</p>
            </div>
            <button type="button" data-chat-attach @if(!$canAttach) hidden @endif @disabled(!$ticket) aria-label="Add attachments" aria-controls="{{ $id }}-attachments" aria-expanded="false" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-indigo-600 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:opacity-50">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21 11-8.5 8.5a6 6 0 0 1-8.5-8.5l9-9a4 4 0 0 1 5.7 5.7l-9 9a2 2 0 0 1-2.8-2.8L15 6"/></svg>
            </button>
            <label class="sr-only" for="{{ $id }}-message">Message</label>
            <textarea id="{{ $id }}-message" data-chat-draft @disabled(!$ticket) rows="1" maxlength="{{ $limits['max_text_length'] }}" placeholder="Write a message" class="min-w-0 flex-1 self-center min-h-7 max-h-24 resize-none overflow-y-auto border-0 bg-white px-1 py-1 text-base leading-5 placeholder:text-sm focus:ring-0"></textarea>
            <button type="submit" data-chat-send disabled aria-label="Send message" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-40">
                <span data-chat-send-icon><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z M22 2 11 13"/></svg></span>
                <span data-chat-loading hidden><svg aria-hidden="true" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><circle cx="12" cy="12" r="9" opacity=".25"/><path d="M12 3a9 9 0 0 1 9 9"/></svg></span>
            </button>
        </div>
        <input data-chat-files="document" @disabled(!$ticket) type="file" multiple hidden accept="{{ $accept(array_values(array_diff(array_keys($limits['types']), $media))) }}">
        <input data-chat-files="media" @disabled(!$ticket) type="file" multiple hidden accept="{{ $accept($media) }}">
        <input data-chat-files="camera" @disabled(!$ticket) type="file" hidden accept="image/*" capture="environment">
    </form>
    <x-modal :name="$id.'-message-action'" maxWidth="md" centered focusable>
        <x-form.form data-message-action-form :async="true" :autofocus="false" :preserveTextareaEnter="true" x-effect="if (!show) $dispatch('chat-message-action-closed')" class="p-6 space-y-4">
            <h3 data-message-action-title class="text-lg font-semibold text-slate-900">Edit message</h3>
            <div data-message-edit-fields>
                <x-form.input-label :for="$id.'-edit-message'" value="Message" />
                <x-form.textarea :id="$id.'-edit-message'" data-message-edit-text rows="4" :maxlength="$limits['max_text_length']" class="mt-1" />
            </div>
            <p data-message-delete-warning hidden class="text-sm text-gray-600">This will delete the selected message from the conversation.</p>
            <p data-message-action-error role="alert" class="text-sm whitespace-pre-line text-red-700"></p>
            <div class="flex justify-end gap-3">
                <x-form.secondary-button data-message-action-cancel>Cancel</x-form.secondary-button>
                <x-form.primary-button data-message-action-save loading="loading">Save</x-form.primary-button>
                <x-form.primary-button data-message-action-delete variant="danger" loading="loading" hidden>Delete</x-form.primary-button>
            </div>
        </x-form.form>
    </x-modal>
    <x-modals.receipt-preview-modal title="Attachment Preview" imageAlt="Chat attachment image" backLabel="Back to chat" />
</section>
