<?php

namespace App\Http\Controllers;

use App\Models\{Ticket, TicketMsg, User};
use App\Services\TenantCustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Gate};
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TenantTicketController extends Controller
{
    public function unread(TenantCustomerService $service)
    {
        abort_unless(Gate::allows('is-tenant') || $service->canUseMaintenance($this->actor()), 403);

        return response()->json(['unread_count' => $service->totalUnreadMessages($this->actor())])
            ->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, TenantCustomerService $service)
    {
        abort_unless(Gate::allows('is-tenant') || $service->canUseMaintenance($this->actor()), 403);
        if ($request->boolean('sync')) return $this->sync($request, $service);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'ticket' => ['nullable', 'string', 'max:26']]);
        $selectedTicket = isset($data['ticket']) ? Ticket::findOrFail($data['ticket']) : null;
        if ($selectedTicket) $service->authorize($selectedTicket, $this->actor());
        $canCreate = Gate::allows('is-tenant');
        $routePrefix = $canCreate ? 'tenants.customerService' : 'admin.maintenance';
        $search = trim($data['search'] ?? '');
        $tickets = $service->visibleTickets($this->actor())->with(['receiver', 'sender', 'lease.leasable'])
            ->withMax('messages', 'created_at')
            ->when($search !== '', fn ($q) => $q->where('subject', 'like', '%'.$search.'%'))
            ->orderByRaw('COALESCE(messages_max_created_at, tickets.created_at) DESC')
            ->orderByDesc('tickets.id')->paginate(15)->withQueryString();
        $tickets->each(fn ($ticket) => $ticket->setAttribute('unread_count', $service->unreadCount($ticket, $this->actor())));
        $complaintLeases = $canCreate ? $service->validLeases($this->actor())->with('leasable')->orderBy('end_date')->orderBy('id')->get() : collect();
        $recipient = $service->recipient($complaintLeases);
        $creationReason = $recipient['reason'];
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('tenantSide.customerService.table', compact('tickets', 'canCreate', 'routePrefix'))->render(),
                'creation_reason' => $creationReason,
            ]);
        }
        if (!$selectedTicket) {
            $selectedTicket = $tickets->first();
        }
        $chatHtml = $selectedTicket ? $this->chatHtml($selectedTicket, $request, $service) : '';
        $maintenance = app(\App\Services\MaintenanceService::class);
        $itemOptions = !$canCreate && Gate::allows('maintenance.tab') && Gate::allows('maintenance.create') && $maintenance->ready() ? $maintenance->itemOptions() : [];
        return view('tenantSide.customerService.index', compact('tickets', 'creationReason', 'search', 'selectedTicket', 'chatHtml', 'complaintLeases', 'canCreate', 'routePrefix', 'itemOptions'));
    }

    public function store(Request $request, TenantCustomerService $service)
    {
        abort_unless(Gate::allows('is-tenant'), 403);
        $data = $request->validate(['subject' => ['required', 'string', 'max:255'], 'lease_id' => ['nullable', 'string', 'max:26']]);
        if (trim($data['subject']) === '') {
            throw ValidationException::withMessages(['subject' => 'Please enter a subject.']);
        }
        $items = $service->validateCreate($request);
        $uploaded = [];
        try {
            $ticket = DB::transaction(function () use ($request, $service, $data, $items, &$uploaded) {
                $lease = $service->selectLease($this->actor(), $data['lease_id'] ?? null);
                $recipient = $service->recipient(collect([$lease]));
                if ($recipient['reason']) {
                    throw ValidationException::withMessages(['subject' => $recipient['reason']]);
                }
                $ticket = Ticket::create([
                    'sender_id' => Auth::id(),
                    'receive_id' => $recipient['owner_id'],
                    'lease_id' => $lease->id,
                    'category' => 'complain',
                    'subject' => $data['subject'],
                    'status' => 'pending',
                ]);
                $service->append($ticket, $items, $uploaded, $this->actor(), newTicket: true);
                return $ticket;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($uploaded);
            throw $e;
        }
        return response()->json($this->conversation($ticket, $service), 201);
    }

    public function show(Request $request, Ticket $ticket, TenantCustomerService $service)
    {
        $service->authorize($ticket, $this->actor());
        $conversation = $this->conversation($ticket, $service);
        if ($request->expectsJson()) {
            if ($request->boolean('fragment')) $conversation['html'] = $this->chatHtml($ticket, $request, $service, $conversation);
            return response()->json($conversation);
        }
        return redirect()->route($this->routePrefix().'.index', ['ticket' => $ticket->id]);
    }

    private function chatHtml(Ticket $ticket, Request $request, TenantCustomerService $service, ?array $conversation = null): string
    {
        $conversation ??= $this->conversation($ticket, $service);
        $messages = $conversation['messages'];
        $syncCursor = $conversation['cursor'];
        $currentRole = $this->actor()->role;
        $routePrefix = $this->routePrefix();
        $canSend = $service->canReply($ticket, $this->actor());
        $canAttach = Gate::any(['is-tenant', 'owner-admin', 'is-owner', 'service request.reply']);
        return view('tenantSide.customerService.conversation', compact('ticket', 'messages', 'currentRole', 'canSend', 'routePrefix', 'canAttach', 'syncCursor'))->render();
    }

    public function reply(Request $request, Ticket $ticket, TenantCustomerService $service)
    {
        $service->authorize($ticket, $this->actor());
        abort_if($service->isClosed($ticket), 403, 'This ticket is closed and cannot receive messages.');
        abort_unless($service->canReply($ticket, $this->actor()), 403, 'You do not have permission to reply or upload attachments.');
        $reply = $request->validate(['reply_to_id' => ['nullable', 'string', 'size:26']]);
        $items = $service->validateBatch($request);
        $uploaded = [];
        try {
            DB::transaction(function () use ($request, $ticket, $service, $items, $reply, &$uploaded) {
                $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
                $service->authorize($locked, $this->actor());
                abort_if($service->isClosed($locked), 403, 'This ticket is closed and cannot receive messages.');
                abort_unless($service->canReply($locked, $this->actor()), 403, 'You do not have permission to reply or upload attachments.');
                $replyToId = $reply['reply_to_id'] ?? null;
                if ($replyToId) {
                    $target = $locked->messages()->whereKey($replyToId)->lockForUpdate()->first();
                    if (!$target || $target->sender_type === 'system') {
                        throw ValidationException::withMessages(['reply_to_id' => 'The message you are replying to is unavailable. Cancel the reply or choose another message.']);
                    }
                    if ($target->group_id) {
                        $group = $locked->messages()->where('group_id', $target->group_id)->where('sender_type', '!=', 'system')->orderBy('created_at')->orderBy('id')->get();
                        $replyToId = ($group->first(fn ($part) => !$service->attachmentPath($part)) ?? $group->first())->id;
                    }
                }
                $service->append($locked, $items, $uploaded, $this->actor(), replyToId: $replyToId);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($uploaded);
            throw $e;
        }
        $service->clearTyping($ticket, $this->actor());
        return response()->json($this->conversation($ticket->fresh(), $service, null, false));
    }

    public function typing(Ticket $ticket, TenantCustomerService $service)
    {
        abort_unless($service->canReply($ticket, $this->actor()), 403);
        $service->markTyping($ticket, $this->actor());
        return response()->noContent();
    }

    public function updateMessage(Request $request, Ticket $ticket, TicketMsg $message, TenantCustomerService $service)
    {
        $service->authorize($ticket, $this->actor());
        // Use the same validation as a new text message, including reserved file paths.
        $items = $service->validateBatch($request);
        abort_unless(count($items) === 1 && $items[0]['type'] === 'text', 422, 'Only text messages can be edited.');
        DB::transaction(function () use ($ticket, $message, $service, $items) {
            $locked = $this->mutableMessage($ticket, $message, $service);
            abort_if($service->attachmentPath($locked), 422, 'Attachments cannot be edited.');
            if ($locked->message !== $items[0]['text']) {
                $locked->message = $items[0]['text'];
                $locked->revision = ($locked->revision ?? 0) + 1;
                $locked->save();
            }
        });
        return response()->json($this->conversation($ticket->fresh(), $service, null, false));
    }

    public function deleteMessage(Request $request, Ticket $ticket, TicketMsg $message, TenantCustomerService $service)
    {
        $paths = DB::transaction(function () use ($ticket, $message, $service) {
            $locked = $this->mutableMessage($ticket, $message, $service);
            $parts = $locked->group_id
                ? $locked->ticket->messages()->where('group_id', $locked->group_id)->with('creationAudits')->orderBy('created_at')->orderBy('id')->lockForUpdate()->get()
                : collect([$locked]);
            foreach ($parts as $part) {
                $part->setRelation('ticket', $locked->ticket);
                abort_unless($part->sender_type !== 'system' && $part->authorId() === $this->actor()->id, 403, 'You can only change your own messages.');
            }
            // Keep the first row's original ID and sent time so the placeholder sorts in the same position.
            $notice = $parts->first();
            $paths = [];
            foreach ($parts as $part) {
                if ($path = $service->attachmentPath($part)) $paths[] = $path;
                if (!$part->is($notice)) $part->delete();
            }
            $name = trim(preg_replace('/\s+/u', ' ', (string) $this->actor()->name) ?? '');
            $notice->fill([
                'sender_type' => 'system',
                'message' => "1 message deleted\nDeleted by: ".($name !== '' ? $name : 'Unknown user'),
                'group_id' => null,
                'reply_to_id' => null,
            ]);
            $notice->status = 'read';
            $notice->read_at = null;
            $notice->read_by = null;
            $notice->revision = ($notice->revision ?? 0) + 1;
            $notice->save();
            return $paths;
        });
        // Work-order evidence has its own preserved copy and remains available.
        if ($paths) {
            try {
                Storage::disk('local')->delete($paths);
            } catch (\Throwable $error) {
                report($error); // The deleted message can no longer authorize file access.
            }
        }
        return response()->json($this->conversation($ticket->fresh(), $service, null, false));
    }

    private function mutableMessage(Ticket $ticket, TicketMsg $message, TenantCustomerService $service): TicketMsg
    {
        $lockedTicket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
        $service->authorize($lockedTicket, $this->actor());
        abort_unless($service->canReply($lockedTicket, $this->actor()), 403, 'This conversation is read-only.');
        $locked = $lockedTicket->messages()->whereKey($message->id)->with('creationAudits')->lockForUpdate()->firstOrFail();
        $locked->setRelation('ticket', $lockedTicket);
        abort_unless($locked->sender_type !== 'system' && $locked->authorId() === $this->actor()->id, 403, 'You can only change your own messages.');
        return $locked;
    }

    public function markRead(Request $request, Ticket $ticket, TenantCustomerService $service)
    {
        $service->authorize($ticket, $this->actor());
        $data = $request->validate([
            'message_ids' => ['required', 'array', 'min:1', 'max:500'],
            'message_ids.*' => ['required', 'string', 'size:26', 'distinct'],
        ]);
        $receipts = DB::transaction(function () use ($ticket, $request, $service, $data) {
            // Serialize readers and recheck access inside the transaction.
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $service->authorize($locked, $this->actor());
            $messages = $locked->messages()->whereIn('id', $data['message_ids'])
                ->with('creationAudits')->orderBy('id')->lockForUpdate()->get();
            $receipts = [];
            foreach ($messages as $message) {
                if (!$service->isIncoming($message, $locked, $this->actor())) continue;
                if ($message->status === 'unread' && !$message->read_at && !$message->read_by) {
                    $message->status = 'read';
                    $message->read_by = Auth::id();
                    $message->read_at = now();
                    $message->save();
                }
                if ($message->status === 'read') $receipts[] = ['id' => $message->id, 'status' => 'read'];
            }
            app(\App\Services\NotificationService::class)->ticketMessagesRead($locked, $this->actor(), array_column($receipts, 'id'));
            return $receipts;
        });
        return response()->json([
            'messages' => $receipts,
            'ticket_id' => $ticket->id,
            'unread_count' => $service->unreadCount($ticket, $this->actor()),
        ]);
    }

    private function saveSnapshot(?string $ticket, array $messages, array $list = []): string
    {
        $token = (string) \Illuminate\Support\Str::uuid();
        // Immutable snapshots tolerate lost responses and commits out of ULID order.
        \Illuminate\Support\Facades\Cache::put('ticket-sync:'.$this->actor()->id.':'.$token,
            compact('ticket', 'messages', 'list'), now()->addMinutes(2));
        return $token;
    }

    private function sync(Request $request, TenantCustomerService $service)
    {
        $data = $request->validate([
            'ticket' => ['nullable', 'string', 'max:26'], 'cursor' => ['nullable', 'uuid'],
            'search' => ['nullable', 'string', 'max:255'], 'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $ticket = !empty($data['ticket']) ? Ticket::findOrFail($data['ticket']) : null;
        if ($ticket) $service->authorize($ticket, $this->actor());
        $previous = empty($data['cursor']) ? [] : \Illuminate\Support\Facades\Cache::get(
            'ticket-sync:'.$this->actor()->id.':'.$data['cursor'], []);
        $known = ($previous['ticket'] ?? null) === $ticket?->id ? ($previous['messages'] ?? []) : [];
        // Fetch bodies only for new or edited messages; receipts remain metadata.
        $states = $ticket ? $ticket->messages()->get(['id', 'status', 'revision'])
            ->mapWithKeys(fn ($message) => [$message->id => [$message->status, $message->revision ?? 0]])->all() : [];
        $newIds = array_keys(array_filter($states, fn ($state, $id) => !isset($known[$id])
            || !is_array($known[$id]) || $known[$id][1] !== $state[1], ARRAY_FILTER_USE_BOTH));
        $messages = $ticket && $newIds ? $ticket->messages()->whereIn('id', $newIds)
            ->with('creationAudits')->orderBy('created_at')->orderBy('id')->get() : collect();
        $conversation = $ticket ? $this->conversation($ticket, $service, $messages, false) : ['messages' => []];
        $receipts = [];
        foreach ($states as $id => $status) {
            if (array_key_exists($id, $known) && ($known[$id][0] ?? null) !== $status[0]) $receipts[] = ['id' => $id, 'status' => $status[0]];
        }
        $search = trim($data['search'] ?? '');
        $tickets = $service->visibleTickets($this->actor())->with(['receiver', 'sender', 'lease.leasable'])
            ->withMax('messages', 'created_at')
            ->when($search !== '', fn ($q) => $q->where('subject', 'like', '%'.$search.'%'))
            ->orderByRaw('COALESCE(messages_max_created_at, tickets.created_at) DESC')->orderByDesc('tickets.id')
            ->paginate(15)->appends($request->except(['sync', 'cursor']));
        $service->loadUnreadCounts($tickets->getCollection(), $this->actor());
        $canCreate = Gate::allows('is-tenant');
        $routePrefix = $this->routePrefix();
        $list = ['search' => $search, 'page' => $tickets->currentPage(), 'total' => $tickets->total(),
            'rows' => $tickets->map(fn ($row) => [$row->id, $row->subject, $row->status, $row->unread_count,
                $row->messages_max_created_at, $canCreate ? '' : $row->sourceLabel()])->all()];
        $conversation['receipts'] = $receipts;
        $conversation['deleted_ids'] = array_keys(array_diff_key($known, $states));
        // Full IDs are only needed to reconcile a lost/expired snapshot.
        if (!$known) $conversation['message_ids'] = array_keys($states);
        else unset($conversation['message_ids']);
        $conversation['list_html'] = $list === ($previous['list'] ?? []) ? null
            : view('tenantSide.customerService.table', compact('tickets', 'canCreate', 'routePrefix'))->render();
        $conversation['cursor'] = $this->saveSnapshot($ticket?->id, $states, $list);
        // Bound cache growth even for database cache stores which retain expired
        // rows. A lost response falls back to a deduplicated resync, never a gap.
        if (!empty($data['cursor'])) \Illuminate\Support\Facades\Cache::forget('ticket-sync:'.$this->actor()->id.':'.$data['cursor']);
        return response()->json($conversation)->header('Cache-Control', 'no-store');
    }

    private function actor(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) abort(403);
        return $user;
    }

    private function routePrefix(): string
    {
        return Gate::allows('is-tenant') ? 'tenants.customerService' : 'admin.maintenance';
    }

    private function conversation(Ticket $ticket, TenantCustomerService $service, $messages = null, bool $snapshot = true): array
    {
        $messages ??= $ticket->messages()->with('creationAudits')->orderBy('created_at')->orderBy('id')->get();
        $replyIds = $messages->pluck('reply_to_id')->filter()->unique();
        $replyTargets = $messages->whereIn('id', $replyIds)->keyBy('id');
        $missingReplyIds = $replyIds->diff($replyTargets->keys());
        if ($missingReplyIds->isNotEmpty()) {
            $replyTargets = $replyTargets->concat($ticket->messages()->whereIn('id', $missingReplyIds)->with('creationAudits')->get())->keyBy('id');
        }
        $groupIds = $replyTargets->pluck('group_id')->filter()->unique();
        $replyGroups = $groupIds->isEmpty() ? collect() : $ticket->messages()->whereIn('group_id', $groupIds)
            ->where('sender_type', '!=', 'system')->orderBy('created_at')->orderBy('id')->get()->groupBy('group_id');
        $withTargets = $messages->concat($replyTargets->values())->unique('id');
        $withTargets->each(fn ($message) => $message->setRelation('ticket', $ticket));
        $authorIds = $withTargets->mapWithKeys(fn ($message) => [$message->id => $message->authorId()]);
        $senderNames = $authorIds->filter()->isEmpty() ? collect()
            : User::whereIn('id', $authorIds->filter()->unique())->pluck('name', 'id');
        $routePrefix = $this->routePrefix();
        $notices = app(\App\Services\MaintenanceService::class)->conversationNotices($ticket, $messages);
        $incomingIds = array_fill_keys($service->incomingIds($messages, $ticket, $this->actor()), true);
        $canSend = $service->canReply($ticket, $this->actor());
        return [
            'cursor' => $snapshot ? $this->saveSnapshot($ticket->id, $messages->mapWithKeys(fn ($message) => [$message->id => [$message->status, $message->revision ?? 0]])->all()) : null,
            'message_ids' => $messages->pluck('id')->all(),
            'opposite_typing' => $service->oppositeSideIsTyping($ticket, $this->actor()),
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'status_badge_class' => get_status_badge($ticket->status),
                'closed' => $service->isClosed($ticket),
                'can_send' => $canSend,
                'maintenance' => app(\App\Services\MaintenanceService::class)->capabilities($ticket),
                'context' => $routePrefix === 'tenants.customerService' ? '' : $ticket->sourceLabel(),
                'reply_url' => route($routePrefix.'.reply', $ticket),
                'show_url' => route($routePrefix.'.show', $ticket),
                'mark_read_url' => route($routePrefix.'.markRead', $ticket),
                'typing_url' => route($routePrefix.'.typing', $ticket),
                'index_url' => route($routePrefix.'.index', ['ticket' => $ticket->id]),
            ],
            'messages' => $messages->map(function ($message) use ($ticket, $service, $routePrefix, $incomingIds, $authorIds, $senderNames, $notices, $canSend, $replyTargets, $replyGroups) {
                $attachment = $service->attachmentPath($message);
                $deletedBy = $message->sender_type === 'system' && !$message->maintenance_id
                    && str_starts_with($message->message, "1 message deleted\nDeleted by: ")
                    ? substr($message->message, strlen("1 message deleted\nDeleted by: ")) : null;
                $target = $replyTargets->get($message->reply_to_id);
                // Resolve quotes only inside this ticket, even if old data contains a bad reference.
                $targetAvailable = $target && $target->sender_type !== 'system';
                $local = $message->created_at?->copy()->setTimezone('Asia/Kuala_Lumpur');
                $today = now('Asia/Kuala_Lumpur')->startOfDay();
                $dateLabel = !$local ? null : ($local->isSameDay($today) ? 'Today' : ($local->isSameDay($today->copy()->subDay()) ? 'Yesterday' : $local->format('d M Y')));
                return [
                    'id' => $message->id,
                    'group_id' => $message->group_id,
                    'revision' => $message->revision ?? 0,
                    'can_reply' => $canSend && $message->sender_type !== 'system',
                    'reply_to' => $message->reply_to_id ? [
                        'id' => $message->reply_to_id,
                        'deleted' => !$targetAvailable,
                        'own' => $targetAvailable && $authorIds->get($target->id) === Auth::id(),
                        'sender_label' => $targetAvailable ? ($senderNames->get($authorIds->get($target->id)) ?: 'Unverified sender') : 'Deleted message',
                        'text' => $targetAvailable ? $service->replyExcerpt($target, $replyGroups->get($target->group_id)) : 'This message is no longer available.',
                    ] : null,
                    'update_url' => $authorIds->get($message->id) === Auth::id() && $canSend && !$attachment && $message->sender_type !== 'system'
                        ? route($routePrefix.'.messages.update', [$ticket, $message]) : null,
                    'delete_url' => $authorIds->get($message->id) === Auth::id() && $canSend && $message->sender_type !== 'system'
                        ? route($routePrefix.'.messages.destroy', [$ticket, $message]) : null,
                    'own' => $deletedBy !== null
                        ? $message->creationAudits->contains('user_id', Auth::id())
                        : $authorIds->get($message->id) === Auth::id(),
                    'incoming' => $deletedBy === null && isset($incomingIds[$message->id]),
                    'status' => $message->status,
                    'read_at' => $message->read_at?->toIso8601String(),
                    'read_by' => $message->read_by,
                    'sender_type' => $message->sender_type,
                    'deletion_notice' => $deletedBy !== null,
                    'sender_label' => $deletedBy ?? ($message->sender_type === 'system' ? 'System' : ($senderNames->get($authorIds->get($message->id)) ?: 'Unverified sender')),
                    'text' => $deletedBy !== null ? 'Message deleted' : ($attachment ? null : ($notices[$message->id]['text'] ?? $message->message)),
                    'maintenance_evidence' => $notices[$message->id]['evidence'] ?? [],
                    'maintenance_status' => $notices[$message->id]['status'] ?? null,
                    'maintenance_status_class' => isset($notices[$message->id]['status']) ? get_status_badge($notices[$message->id]['status']) : null,
                    'attachment_url' => $attachment ? route($routePrefix.'.attachment', [$ticket, $message]) : null,
                    'extension' => $attachment ? strtolower(pathinfo($attachment, PATHINFO_EXTENSION)) : null,
                    'filename' => $attachment ? basename($attachment) : null,
                    'sent_at' => $local?->toIso8601String(),
                    'date_key' => $local?->format('Y-m-d'),
                    'date_label' => $dateLabel,
                    'created_at' => ($deletedBy !== null ? $message->updated_at?->copy()->setTimezone('Asia/Kuala_Lumpur') : $local)?->format('H:i'),
                ];
            })->values()->all(),
        ];
    }
}
