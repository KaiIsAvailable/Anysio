<?php

// Service requests module: tenant conversations.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'reply-to-a-service-request', 'title' => 'Reply to a service request', 'area' => 'Operations', 'sort_order' => 400,
        'summary' => 'Find a tenant\'s conversation, reply with messages and files, and raise maintenance from it.',
        'sections' => [
            ['heading' => 'open-the-conversation', 'routes' => ['admin.maintenance.index', 'admin.maintenance.show']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Tenants send requests and complaints from their portal as conversations. You reply in the same conversation.

## Open the conversation

1. In the top menu, open **Operations → Service Requests**. A number shows unread messages.
2. Under **Conversations**, search by subject if needed.
3. Click the conversation. Each one shows its status and the time of the latest message.

The conversation opens on the right, with the lease it belongs to. New messages since your last visit are marked as unread.

## Reply

1. Type in **Write a message**.
2. To attach files, click the attach button and choose **Document**, **Photos & Videos** or **Camera**. You can also drop files onto the conversation. Add a message, then send them together.
3. Click **Send message**.

Limits: up to 10 files and 100 MB in total; photos up to 2 MB (large JPEG and PNG photos are compressed), videos up to 50 MB and documents up to 10 MB each.

![A service request conversation with a reply typed in Write a message](conversation.png)

## Reply to, edit or delete a message

Open the message's menu:

- **Reply** quotes that message. Click the quote later to jump back to it.
- **Edit** and **Delete** work on your own messages.

Click an image, video or PDF to preview it.

## Raise maintenance from the request

If the request needs repair or cleaning work, click **Create Maintenance** at the top of the conversation. See [Create and follow a work order](handbook:staff/create-a-work-order).

- One conversation can have one work order.
- The conversation's status then follows the work order: **PENDING**, **MAINTAINING**, **COMPLETED**.
- Completion evidence is shown to the tenant in the conversation.

A completed or closed conversation is read-only. You can still read it and download attachments.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-service-requests', 'title' => 'Service requests overview', 'area' => 'Operations', 'sort_order' => 400,
        'summary' => 'How tenants contact you, how conversations connect to maintenance, and who can reply.',
        'sections' => [], 'routes' => ['admin.maintenance.index', 'admin.maintenance.show'],
        'body' => <<<'MD'
Service Requests is the inbox for tenant conversations. Tenants open a conversation from their portal about a current lease; staff reply and, when work is needed, turn it into a maintenance work order.

Step by step: [Reply to a service request](handbook:staff/reply-to-a-service-request).

## Who sees a conversation

A tenant's conversation goes to the management account that runs their lease. Staff of that account see it if their role allows.

## Statuses

| Status | Meaning |
|---|---|
| PENDING | New, or a work order is waiting to be assigned |
| MAINTAINING | The work order is assigned |
| COMPLETED | The work order is done. The conversation is read-only |

## From request to repair

1. The tenant describes the problem, with photos or videos.
2. Staff reply and agree what is needed.
3. Staff click **Create Maintenance**. The tenant's files can be used as evidence.
4. The work order is assigned and completed in Maintenance. Completion evidence is posted back to the tenant.

See [Maintenance overview](handbook:management/overview-maintenance).

## Notifications

Unread counts show in the menu. Staff and tenants can also get push notifications on their devices, set in their own settings.

## Permissions

The **Service request** module has: tab and reply. Creating maintenance from a conversation also needs the Maintenance tab and create permissions.
MD,
    ],
];
