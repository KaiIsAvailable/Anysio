<?php

// Leases module: lease list and page, create, invoices on a lease, stamping, renew, check out, cancel and agreement templates.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'create-a-lease', 'title' => 'Create a lease', 'area' => 'Leases', 'sort_order' => 300,
        'summary' => 'Start a new lease for a tenant on a property, unit or room.',
        'sections' => [['heading' => 'fill-in-the-lease', 'routes' => ['admin.leases.create']]],
        'routes' => [],
        'body' => <<<'MD'
A lease links a tenant to a property, unit or room for a period, with its rent, charges and deposits.

## Before you start

- The tenant must already exist. If they are new, add them first: [Add a tenant](handbook:staff/add-a-tenant).
- The property, unit or room must already exist and be free for the dates.
- Your package may limit the number of active leases. The **Leases** page shows **Active Leases** against your limit, and warns when the limit is reached.

## Open the lease form

1. In the top menu, open **Leases**.
2. Click **Create Lease**. The **Lease Controller** page opens.

![The Leases list with the Create Lease button](leases-list.png)

## Fill in the lease

1. **Select Tenant**.
2. **Select Properties Type**: whether the lease is for a whole property, a unit or a room.
3. **Select Property**, then **Select Unit** and **Select Room** if they apply.
4. Enter the **Start Date** and **End Date**.
5. Choose the **Agreements Template**. Click **Preview Template** to see the agreement filled in with this lease before you save.

![The lease form with tenant, place, dates, template and charges](lease-form.png)

## Add charges and deposits

1. Under **Lease Charges & Deposits**, choose a **Charge Type** and enter the **Amount (RM)**.
2. Click **+ Add Charge Item** for each further charge, such as the deposit, utility deposit or a service fee.

The charge types come from [Fee types](handbook:staff/set-up-fee-types). To hide a charge type you don't use, make it **Inactive** there.

## Save

Click **Create Lease**. Anysio creates the lease and the first invoices from its charges. The place is marked as occupied.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'find-and-open-a-lease', 'title' => 'Find and open a lease', 'area' => 'Leases', 'sort_order' => 302,
        'summary' => 'Search and filter leases, read their status, and use the lease page.',
        'sections' => [
            ['heading' => 'find-a-lease', 'routes' => ['admin.leases.index']],
            ['heading' => 'open-a-lease', 'routes' => ['admin.leases.show']],
        ],
        'routes' => [],
        'body' => <<<'MD'
## Find a lease

1. In the top menu, open **Leases**.
2. Type a tenant, unit or property name in the search box and click **Search**.
3. For more, click **Filters**. You can filter by **Tenant**, **Owner**, **Pending Renewal**, **Property / Unit / Room**, **Leaseable Name**, **Status**, **Stamping Status**, **Charges (RM)** and **Lease Duration**. Click **Apply Filters**, or **Reset** to clear them.
4. Click a column title, such as **Tenant**, **Duration** or **Status**, to sort by it.

Click a property, unit, room, owner or tenant name in the list to open that record.

## Read the status

| Status | Meaning |
|---|---|
| **CURRENT** | The lease is running |
| **PENDING ACTION** | The lease ends soon. Renew it or check the tenant out |
| **END** | The end date has passed and nothing was done yet |
| **CHECK OUT** | The tenant has checked out. The refund stage shows below it |
| **CANCELLED** | The lease was cancelled |

The **Stamping** column shows **View Cert** when the stamping certificate is uploaded, **Pending Stamping** when it is still needed, and **NO STAMPING NEEDED** for ended leases.

The **ACTIONS** menu on each row has the same actions as the lease page: **Upload Stamping**, **View Agreement**, **View Refund Statement**, **Renew Lease**, **Check Out Lease** and **Cancel Lease**. You only see the ones your role allows.

## Open a lease

Click the lease row. The lease page shows:

- **Lease Progression**: every term of this tenancy, newest first, with its dates and status. Click a term to show its details. The buttons above it are **RENEW LEASE**, **CHECK OUT** and **CANCEL LEASE**.
- **Lease Profile**: the place, with **VIEW AGREEMENT**, **VIEW REFUND STATEMENT** and **UPLOAD STAMPING**.
- **Financials & Term**: the **Term Type**, **Total Rent** and **Duration**.
- **Tenant Details**: the name, IC and the tenant's **Wallet Amount**.
- **Owner & Compliance**: the owner and whether the lease is stamped.
- **Property Address**.
- **Additional Charges Breakdown**: each lease charge with its amount and **Next Billing Date**.
- **Payment Overview**: the invoices of this lease. See [Invoices on a lease](handbook:staff/bill-a-lease).

Click **Back to Lease List** to return.

## Agreement

Click **VIEW AGREEMENT** to see the tenancy agreement filled in from the lease. You can print it from the preview.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'bill-a-lease', 'title' => 'Invoices on a lease', 'area' => 'Leases', 'sort_order' => 304,
        'summary' => 'Generate recurring invoices, add a manual invoice and view the statement of one lease.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
The **Payment Overview** on the lease page lists the invoices of the lease. To record a payment or void an invoice there, see [Record a payment](handbook:staff/record-a-payment).

## Generate recurring invoices

Recurring invoices, such as monthly rent, are made from the lease charges.

- If **Settings → Lease → Recurring Invoice Settings** is on **Auto**, Anysio creates them for you on schedule.
- Otherwise, click **Auto Generate Invoice**. Anysio adds every recurring invoice still missing for the rest of the lease term, and tells you how many it made.

Recurring invoices stop after checkout.

## Add a manual invoice

Use this for a one-off charge, such as a repair or a final charge after checkout.

1. Click **Add Manual Invoice**.
2. Choose the **Billing Month** and the **Due Date**.
3. Under **Invoice Items**, choose a fee type and enter the amount. Add a description if useful, such as meter reading notes.
4. Click **Add Charge Item** for more lines. The **Total** updates as you go.
5. Save the invoice.

If the fee type you need doesn't exist, click the **+** next to the list to add one, if your role allows.

After a refund is completed, a manual invoice is only allowed as a **Post-refund adjustment**, with a reason.

## Missing charge invoice

If a lease charge has no valid invoice, for example because it was voided, a small button appears next to it under **Additional Charges Breakdown**. Click it to create the invoice again. It never creates a second invoice for a charge that already has one.

## View the statement

Click **View Statement** to see every invoice, payment and wallet movement of this lease, newest first, with the outstanding balance and the tenant's wallet balance. You can filter by date and type.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'upload-a-stamping-certificate', 'title' => 'Upload a stamping certificate', 'area' => 'Leases', 'sort_order' => 306,
        'summary' => 'Record the LHDN stamping of a tenancy agreement and view the certificate.',
        'sections' => [['heading' => 'view-the-certificate', 'routes' => ['admin.leases.view-cert']]],
        'routes' => [],
        'body' => <<<'MD'
Once the tenancy agreement is stamped with LHDN, upload the certificate so the lease shows as stamped.

## Upload the certificate

1. Open the lease and click **UPLOAD STAMPING**. You can also use **ACTIONS → Upload Stamping** on the Leases list.
2. Enter the **Adjudication No (Reference)**, for example J1234567890.
3. Click the box to choose the **Certificate (PDF)**. Click **Remove File** to choose another.
4. Click **Upload Now**.

**Owner & Compliance** now shows **Stamped** with the reference number.

## View the certificate

On the Leases list, click **View Cert** in the **Stamping** column. The certificate opens in the page.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'renew-a-lease', 'title' => 'Renew a lease', 'area' => 'Leases', 'sort_order' => 310,
        'summary' => 'Continue a current lease with new dates.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Renewing creates the next term for the same tenant and place. The deposits already collected are brought forward.

Leases that end soon show **PENDING ACTION** on the Leases list. How early depends on **Settings → Lease → Pending Renewal Settings**.

## Start the renewal

1. Open **Leases** and click the lease.
2. Under **Lease Progression**, click **RENEW LEASE**. You can also use **ACTIONS → Renew Lease** on the Leases list.

**RENEW LEASE** is shown only for the current term, and not after it is cancelled, checked out or refunded.

![The lease page with Renew Lease under Lease Progression](lease-progression.png)

## Fill in the new term

1. Enter the new **Start Date** and **End Date**.
2. Choose the **Agreements Template**.
3. Check **Previous Deposits & Charges**. These amounts are brought forward from the previous term.
4. Add or change items under **Lease Charges & Deposits** if the new term is different.
5. Click **Process Renewal**.

The new term appears at the top of **Lease Progression** as **CURRENT**.

![The Renew Lease window](renew-form.png)
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'check-out-a-tenant', 'title' => 'Check out a tenant', 'area' => 'Leases', 'sort_order' => 320,
        'summary' => 'End a lease and settle the deposit refund.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Checking out ends the lease and settles the deposit refund. The refund moves through **Draft**, **Pending**, **Approved** and **Refunded**. Each step may need a different role.

## Start the checkout

1. Open **Leases** and click the lease.
2. Under **Lease Progression**, click **CHECK OUT**. If a refund was already started, the button reads **CONTINUE REFUND** or **VIEW REFUND**.
3. Enter the **Check Out Date**.
4. Choose the **Refund Agreement Template**. Click **Preview Refund Template** to check it.

![The Check Out Lease window with the refund workflow and settlement items](checkout-form.png)

## Check the settlement

The **Refund Settlement Items** show:

- **Total Deposit Collected**;
- the **Wallet Balance to Refund**, if the tenant has wallet credit;
- **Auto-Detected Unpaid Invoices**, which are deducted;
- **Custom Deductions & Charges** you add with **+ Add Deduction Item**, such as cleaning or a repair. Choose the item and quantity. Click **+ Add Fee Type** if the item doesn't exist yet.

The **Nett Refund Amount** is the deposit and wallet balance less all deductions.

Deductions can only be changed while the refund is a draft. Final charges after checkout are added with **Add Manual Invoice** while the refund is a draft. See [Invoices on a lease](handbook:staff/bill-a-lease).

## Move the refund forward

1. **Save as Draft** while you are still working on it.
2. **Confirm & Set as Pending** when it is ready for approval.
3. The approver clicks **Approve Refund**, or **Return to Draft** with a reason.
4. After approval, invoices on this lease can't be added or voided. **Revoke Approval** (with a reason) reopens it.
5. Pay the tenant from your bank. Then choose the **Refund Bank Account**, enter the **Payment Reference** and click **Proceed to Refund**.

When the refund is complete the window shows **Refund Completed**. A work order is created for each deduction item at this point, so the repair can be tracked in Maintenance.

Recording the refund in Anysio does not transfer the money. Make the bank transfer yourself.

## Refund statement

Click **VIEW REFUND STATEMENT** on the lease to see or print the settlement for the tenant.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'cancel-a-lease', 'title' => 'Cancel a lease', 'area' => 'Leases', 'sort_order' => 325,
        'summary' => 'Cancel a lease that was created by mistake or will not go ahead.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Cancel a lease only when the tenancy does not go ahead, for example it was created by mistake. When a tenant leaves, use [Check out a tenant](handbook:staff/check-out-a-tenant) instead.

## Before you cancel

- A lease that has checked out can't be cancelled.
- A lease with unpaid invoices can't be cancelled. Record the payments or void the invoices first.

## Cancel

1. Open the lease and click **CANCEL LEASE**. You can also use **ACTIONS → Cancel Lease** on the Leases list.
2. Enter the **Cancellation Reason**.
3. Click **Confirm**.

The lease shows as **CANCELLED** and the place becomes vacant again. This can't be undone.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'manage-agreement-templates', 'title' => 'Manage document templates', 'area' => 'Leases', 'sort_order' => 330,
        'summary' => 'Create and update the documents used for agreements, invoices, receipts and refunds.',
        'sections' => [
            ['heading' => 'open-the-templates', 'routes' => ['admin.document-templates.index', 'admin.document-templates.show']],
            ['heading' => 'create-a-template', 'routes' => ['admin.document-templates.create']],
            ['heading' => 'change-a-template', 'routes' => ['admin.document-templates.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Templates are the documents Anysio fills in for you: the tenancy **Agreement** chosen on a lease, and the **Invoice**, **Receipt** and **Refund** documents.

## Open the templates

1. In the top menu, open **Leases**.
2. Click **Agreement Templates**. The **Document Templates** page opens.

Use the tabs to show **All Templates** or one category. Each template shows its versions, which one is **(Active)**, the owner and when it was last changed.

- Click a template to preview it. Click a version number to preview that version.
- Click the printer icon to print it.

## Create a template

1. Click **Create New Template**.
2. Choose the **Owner** if asked, and enter the **Template Title** and **Version**.
3. Choose the **Category**.
4. Design the document in the editor. Use the variables to bring in lease, tenant and owner details.
5. Click **Save Template**.

Each owner has one active template per category. If one is already active, Anysio asks first: **Confirm & Deactivate** makes the new one active and the old one inactive.

## Change a template

Editing never changes a template that is already in use. It saves a new version.

1. Click the pencil icon on the template.
2. Make your changes.
3. Enter a **new version number**, such as 1.1.0. Each version number can be used once.
4. Click **Save New Version**.

Leases and invoices keep the version they were created with. Only new ones use the new version.

## Choose the active version

Open the preview and use the active switch to make that version the one used for new documents.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-leases', 'title' => 'Leases overview', 'area' => 'Leases', 'sort_order' => 300,
        'summary' => 'The life of a lease, its statuses, the settings behind it and who can do what.',
        'sections' => [], 'routes' => ['admin.leases.*', 'admin.document-templates.*'],
        'body' => <<<'MD'
A lease links a tenant to a property, unit or room for a period. It drives the invoices, the tenancy agreement and, at the end, the deposit refund.

## The life of a lease

1. **Create**: tenant, place, dates, agreement template and charges. See [Create a lease](handbook:staff/create-a-lease).
2. **Invoice**: the lease creates its first invoices. Recurring invoices follow the recurring invoice setting. See [Invoices on a lease](handbook:staff/bill-a-lease).
3. **Stamp**: upload the LHDN stamping certificate. See [Upload a stamping certificate](handbook:staff/upload-a-stamping-certificate).
4. **Renew**: a new term with deposits brought forward. See [Renew a lease](handbook:staff/renew-a-lease).
5. **Check out**: the lease ends and the refund is settled. See [Check out a tenant](handbook:staff/check-out-a-tenant).

A lease that should never have started is cancelled instead. See [Cancel a lease](handbook:staff/cancel-a-lease).

## Statuses

| Status | How it is set |
|---|---|
| CURRENT | When the lease is created or renewed |
| PENDING ACTION | Automatically, a set number of days before the end date |
| END | Automatically, the day after the end date, if nobody renewed or checked out |
| CHECK OUT | When the checkout refund is first saved |
| CANCELLED | When the lease is cancelled |

## Refund stages

Draft → Pending → Approved → Refunded. Approval locks the lease's invoices so the settlement stays correct. Separate permissions control saving drafts, setting pending, approving, returning to draft, revoking approval and paying out, so one person can prepare and another approve.

## Settings that shape leases

In **Settings**:

- **Lease → Recurring Invoice Settings**: **Auto** creates recurring invoices on schedule. Otherwise staff click **Auto Generate Invoice** on each lease. The **Due Date Days** give tenants time to pay.
- **Lease → Pending Renewal Settings**: how long before the end date a lease shows **PENDING ACTION**.
- **Payment → Late Payment Penalty** and **Processing Fee**: added when payments are recorded late or by certain methods.

Your package limits the number of active leases.

## Documents

Agreements, invoices, receipts and refund statements come from document templates. Editing a template creates a new version; existing leases keep theirs. See [Manage document templates](handbook:staff/manage-agreement-templates).

## Permissions

The **Leases** module has: tab, show, lease controller (create), agreement template, upload stamping, view agreement, renew lease, check out lease (with its refund steps), cancel lease, auto generate invoice and add manual invoice. **Document template** has: create, preview, print, edit and set active document.
MD,
    ],
];
