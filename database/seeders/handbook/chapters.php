<?php

/*
 * Starter handbook chapters. HandbookSeeder saves each one as a draft unless a chapter
 * with the same book and slug already exists. Check every chapter against the screen
 * before publishing it.
 */

return [
    // ------------------------------------------------------------------
    // Staff Manual
    // ------------------------------------------------------------------
    [
        'book' => 'staff', 'slug' => 'use-the-handbook', 'title' => 'Use the handbook', 'area' => 'Getting started', 'sort_order' => 100,
        'summary' => 'Find help for the page you are on, or search the whole handbook.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
The handbook explains how to do your work in Anysio, step by step.

## Open help for this page

1. Click the **book icon** in the top bar, next to the notifications bell.
2. A panel opens on the right, at the part of the handbook that explains the page you are on.
3. The page underneath stays as it is, so a form you have started keeps what you typed.

If no chapter explains the page yet, the panel shows a search instead.

## Search the handbook

1. Type a few words in **Search the whole handbook**, such as a button or document name.
2. Results show every part of a chapter that contains all your words.
3. Click a result to open it.

## Read a whole chapter

- In the panel, click **Open in Handbook** to open the chapter as a full page.
- Or click **Handbook** in the top menu to browse every chapter by area.
- Use the switch at the top to change between the **Staff Manual** and the **Management Guide**.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'record-a-payment', 'title' => 'Record a payment', 'area' => 'Billing', 'sort_order' => 200,
        'summary' => 'Record money a tenant has paid against an open invoice.',
        'sections' => [['heading' => 'find-the-invoice', 'routes' => ['admin.invoices.index']]], 'routes' => [],
        'body' => <<<'MD'
Recording a payment updates the invoice in Anysio. It does not collect money from the tenant.

## Find the invoice

1. In the top menu, open **Billing → Invoices**.
2. Search for the tenant name or the invoice number.

**Record Payment** appears only on invoices that still have a balance to pay.

![The Invoices list, with Record Payment on an unpaid invoice](invoices-list.png)

## Enter the payment

1. Click **Record Payment** on the invoice.
2. Choose the **Payment Method**.
3. Enter the **Amount Paid (RM)** and the **Payment Date**.
4. Fill in the reference the payment method asks for, such as the **Reference Number (Ref ID)** or **Cheque Number**.
5. Add **Remarks** if your team needs a note.
6. Check the **Payment Breakdown**, then click **Confirm Payment**.

If the amount is more than the balance, the extra goes to the tenant's wallet. Anysio may use it for the lease's other unpaid invoices.

![The Record Payment window with the payment breakdown and payment details](record-payment.png)

## Penalty and processing fee

If the invoice has a late penalty or a processing fee, the payment window shows it. Depending on your role, you can change or remove it before you confirm.

## Void an invoice

1. Click **Void** on the invoice.
2. Enter the **Reason for Voiding** and confirm.

A void invoice stays in the list, crossed out, so the history is kept.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'enter-water-meter-readings', 'title' => 'Enter water meter readings', 'area' => 'Billing', 'sort_order' => 220,
        'summary' => 'Record this month\'s water meter readings for every property, unit and room.',
        'sections' => [
            ['heading' => 'open-water-reading-entry', 'routes' => ['admin.utilities.index']],
            ['heading' => 'enter-the-readings', 'routes' => ['admin.utilities.readings']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Each month, enter the current reading of every water meter. Anysio uses the readings to work out usage and the water charge.

## Before you start

- Only locations with a water meter set up appear. Meters are set up in the **Water Meter** section of the property, unit or room form.
- Opening readings are part of the meter setup, not this page.

## Open Water Reading Entry

1. In the top menu, open **Billing → Utilities**.
2. Click **Enter Readings**.

![The Utilities page with the Enter Readings button](utilities.png)

## Enter the readings

1. Choose the **Billing month**. This is the invoice cycle the readings belong to.
2. Set the **Reading date**: the day the meters were actually read. It can fall in another month, but not in the future.
3. Optionally choose a **Property** to see only its meters.
4. Type each meter's **Current reading**. The two previous readings are shown for comparison and cannot be changed here.
5. Click **Save Readings**.

You can save some readings now and finish the rest another day. Blank meters stay incomplete. The progress bars show how many meters have a reading for the month.

![Water Reading Entry with the billing month, reading date and meter list](reading-entry.png)

## If you leave the page before saving

Your typing is kept in this browser tab as a draft, even after a refresh. It is not saved for others until you click **Save Readings**. **Discard draft** goes back to the saved values.

## When a reading looks wrong

A reading lower than the previous one can still be saved. Anysio leaves its usage and amount empty until the reading is corrected, or a meter replacement, reset or rollover is recorded in the meter setup. These readings are skipped when invoices are made.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'generate-water-invoices', 'title' => 'Generate water invoices', 'area' => 'Billing', 'sort_order' => 230,
        'summary' => 'Turn saved water readings into tenant invoices.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
After the readings for a billing month are saved, you can create the water invoices for the tenants.

## Preview the invoices

1. Open **Billing → Utilities → Enter Readings** and choose the **Billing month**.
2. Click **Preview Invoices**.
3. Check the list: the leases, tenants, meters, dates, usage and final amounts.

Readings that are incomplete or need review are left out of the preview.

![Preview Water Invoices with the invoices to generate and the readings left out](invoice-preview.png)

## Generate the invoices

1. When the preview is correct, click **Generate … Invoice(s)**.
2. The new invoices appear under **Billing → Invoices**.

Readings that already have an invoice show **Invoice generated**.

## Shared meters

When one meter is shared by several tenants, open the reading's **Charge details** first and approve how the charge is split. See [Utilities overview](handbook:management/overview-utilities).
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'create-a-lease', 'title' => 'Create a lease', 'area' => 'Leases', 'sort_order' => 300,
        'summary' => 'Start a new lease for a tenant on a property, unit or room.',
        'sections' => [
            ['heading' => 'open-the-lease-form', 'routes' => ['admin.leases.index']],
            ['heading' => 'fill-in-the-lease', 'routes' => ['admin.leases.create']],
        ],
        'routes' => [],
        'body' => <<<'MD'
A lease links a tenant to a property, unit or room for a period, with its rent and deposits.

## Before you start

- The tenant must already exist. If they are new, add them first: [Add a tenant](handbook:staff/add-a-tenant).
- The property, unit or room must already exist.

## Open the lease form

1. In the top menu, open **Leases**.
2. Click **Create Lease**.

![The Leases list with the Create Lease button](leases-list.png)

## Fill in the lease

1. **Select Tenant**.
2. **Select Properties Type**: whether the lease is for a whole property, a unit or a room.
3. Choose the **Property**, then the **Unit** and **Room** if they apply.
4. Enter the **Start Date** and **End Date**.
5. Choose the **Agreements Template** used to produce the tenancy agreement.

![The lease form with tenant, property, dates, template and charges](lease-form.png)

## Add charges and deposits

1. Under **Lease Charges & Deposits**, choose a **Charge Type** and enter the **Amount (RM)**.
2. Click **+ Add Charge Item** for each further charge, such as deposits.

## Save

Click **Create Lease**. Anysio creates the lease and its first invoices from the charges.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'renew-a-lease', 'title' => 'Renew a lease', 'area' => 'Leases', 'sort_order' => 310,
        'summary' => 'Continue a current lease with new dates.',
        'sections' => [['heading' => 'start-the-renewal', 'routes' => ['admin.leases.show']]], 'routes' => [],
        'body' => <<<'MD'
Renewing creates the next lease for the same tenant and place. The deposits already collected are brought forward.

## Start the renewal

1. Open **Leases** and click the lease.
2. Under **Lease Progression**, click **Renew Lease**.

**Renew Lease** is shown only for the current lease, and not after it is cancelled, checked out or refunded.

![The lease page with Renew Lease under Lease Progression](lease-progression.png)

## Fill in the new term

1. Enter the new **Start Date** and **End Date**.
2. Choose the **Agreements Template**.
3. Check **Previous Deposits & Charges**. These amounts are brought forward from the previous lease.
4. Add or change items under **Lease Charges & Deposits** if the new term is different.
5. Click **Process Renewal**.

![The Renew Lease window](renew-form.png)
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'check-out-a-tenant', 'title' => 'Check out a tenant', 'area' => 'Leases', 'sort_order' => 320,
        'summary' => 'End a lease and work out the deposit refund.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Checking out ends the lease and starts the refund of the deposit. The refund goes through draft, pending, approved and refunded.

## Start the checkout

1. Open **Leases** and click the lease.
2. Under **Lease Progression**, click **Check Out**. If a refund was already started, the button reads **Continue Refund** or **View Refund**.
3. Enter the **Check Out Date** and choose the **Refund Agreement Template**.

![The Check Out Lease window with the refund workflow and settlement items](checkout-form.png)

## Check the refund

The settlement shows:

- **Total Deposit Collected**;
- the tenant's wallet balance to refund;
- unpaid invoices, which are deducted automatically;
- **Custom Deductions & Charges** you add, such as cleaning or repairs.

The **Nett Refund Amount** is the deposit and wallet balance less all deductions.

Final charges after checkout are added with **Add Manual Invoice**, not automatic invoices.

## Move the refund forward

1. **Save as Draft** while you are still working on it.
2. **Confirm & Set as Pending** when it is ready for approval. A pending refund can be returned to draft with a reason.
3. **Approve Refund** once checked. After approval, invoices on this lease cannot be added or voided unless the approval is revoked.
4. After paying the tenant, choose the **Refund Bank Account**, enter the **Payment Reference** and click **Proceed to Refund**.

Recording the refund in Anysio does not transfer the money. Make the bank transfer yourself.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'reply-to-a-service-request', 'title' => 'Reply to a service request', 'area' => 'Operations', 'sort_order' => 400,
        'summary' => 'Answer a tenant\'s message and raise maintenance from it.',
        'sections' => [
            ['heading' => 'open-the-conversation', 'routes' => ['admin.maintenance.index']],
            ['heading' => 'reply', 'routes' => ['admin.maintenance.show']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Tenants send requests and problems as conversations. You reply in the same conversation.

## Open the conversation

1. In the top menu, open **Operations → Service Requests**. A dot shows unread messages.
2. Click the conversation.

## Reply

1. Type in **Write a message**.
2. To attach photos, videos or documents, use **Add attachments**, or drop files onto the conversation.
3. Click **Send message**.

To answer one message directly, reply to it; the reply shows which message it answers. You can edit or delete your own messages.

![A service request conversation with a reply typed in Write a message](conversation.png)

## Raise maintenance from the request

If the request needs repair work, click **Create Maintenance** in the conversation. The tenant's photos can be used as evidence. See [Create a maintenance work order](handbook:staff/create-a-work-order).
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'create-a-work-order', 'title' => 'Create a maintenance work order', 'area' => 'Operations', 'sort_order' => 410,
        'summary' => 'Record repair work, assign it to staff and mark it completed.',
        'sections' => [
            ['heading' => 'add-maintenance', 'routes' => ['admin.maintenance.work-orders.index']],
            ['heading' => 'open-a-work-order', 'routes' => ['admin.maintenance.work-orders.show']],
            ['heading' => 'edit-a-work-order', 'routes' => ['admin.maintenance.work-orders.edit']],
            ['heading' => 'assign-staff', 'routes' => ['admin.maintenance.work-orders.assignment']],
            ['heading' => 'mark-it-completed', 'routes' => ['admin.maintenance.work-orders.completion']],
        ],
        'routes' => [],
        'body' => <<<'MD'
A work order tracks one repair from report to completion. Its status goes from **PENDING** to **MAINTAINING** to **COMPLETED**.

## Add maintenance

1. In the top menu, open **Operations → Maintenance**.
2. Click **Add New Maintenance**.
3. **Select Property Type** and **Select Property** (and unit or room if asked).
4. Describe the problem in **Problem description**, and where it is in **Location within this property / unit / room**.
5. Add the items used, with their **Quantity**. Items come from **Fee Types**; if none are available, add one there first.
6. Save. The work order starts as **PENDING**.

Work orders raised from a service request also appear here.

![The Create Maintenance window](add-maintenance.png)

## Open a work order

Click a work order in the list. **Maintenance Details** shows the property, unit or room, the **Assigned Staff**, the **Reported Issue** with its **Problem Description**, and **Dates & Activity**: who did what and when.

The buttons at the top depend on the status: **Edit Maintenance** and **Assign Contractor** (or **Change Contractor**) while it is open, and **Complete** while it is **MAINTAINING**.

![The Maintenance Details page](work-order-details.png)

## Edit a work order

1. On **Maintenance Details**, click **Edit Maintenance**.
2. Change the **Item**, **Quantity**, **Problem description** or **Location details**.
3. Click **Update Maintenance**.

A completed work order, or one whose service request is closed, cannot be edited.

## Assign staff

1. Open the work order and choose **Assign Contractor**.
2. Choose the **Staff** member. If you are allowed, you can add a new staff member from here.
3. Click **Confirm Assignment**. The work order becomes **MAINTAINING**.

## Mark it completed

1. Open the work order and click **Complete** (in the list, the **Complete Maintenance** button).
2. Add evidence photos if you have them. For a work order from a service request, the evidence is shown to the tenant in the conversation.
3. Click **Confirm completed**.

A completed work order cannot be reopened or edited.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'add-a-tenant', 'title' => 'Add a tenant', 'area' => 'People', 'sort_order' => 500,
        'summary' => 'Create a tenant record and their portal login.',
        'sections' => [
            ['heading' => 'open-the-tenant-form', 'routes' => ['admin.tenants.index']],
            ['heading' => 'tenant-details', 'routes' => ['admin.tenants.create']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Add the tenant before you create their lease.

## Open the tenant form

1. In the top menu, open **People → Tenants**.
2. Click **Add New Tenant**.

## Tenant details

1. Choose the **Tenant Type**: an individual or a company.
2. Enter the **Full Name** and **Login Email Address**. If you do not know their email, click **Generate Random**.
3. Enter the **Tenant Phone**.
4. Under **Identity Document**, choose **IC (Malaysian)** or **Passport (Non-Malaysian)** and enter the number.

For a company, also fill in **Company Details** such as the company name and SSM numbers.

![The Create Tenant form](tenant-form.png)

## Bank account and emergency contacts

- **Bank Account** is used for deposit refunds.
- Add **Emergency Contacts** with a name, relationship and phone.

## Save

Click **Save Tenant**. The form lists anything that must be corrected first.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'add-an-owner', 'title' => 'Add an owner', 'area' => 'People', 'sort_order' => 510,
        'summary' => 'Create a property owner and their portal login.',
        'sections' => [
            ['heading' => 'open-the-owner-form', 'routes' => ['admin.owners.index']],
            ['heading' => 'owner-details', 'routes' => ['admin.owners.create']],
        ],
        'routes' => [],
        'body' => <<<'MD'
## Open the owner form

1. In the top menu, open **People → Owners**.
2. Click **Add New Owner**.

## Owner details

1. Enter the **Full Name** and **Email Address**. If you click **Generate Random**, a temporary password is also generated.
2. Enter the **IC Number** and **Primary Phone Number**.
3. Fill in the **Owner Address**, **Postcode**, **City** and **State**.
4. Click **Save Owner**.

An owner who is no longer active can be deactivated from the owner list and restored later.

![The Create New Owner form](owner-form.png)
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'add-a-property', 'title' => 'Add a property, units and rooms', 'area' => 'Properties', 'sort_order' => 600,
        'summary' => 'Set up a property and the units and rooms you rent out.',
        'sections' => [
            ['heading' => 'add-the-property', 'routes' => ['admin.properties.index', 'admin.properties.create']],
            ['heading' => 'add-units', 'routes' => ['admin.properties.show', 'admin.units.create']],
            ['heading' => 'add-rooms', 'routes' => ['admin.rooms.index', 'admin.rooms.create']],
        ],
        'routes' => [],
        'body' => <<<'MD'
A property can be rented whole, or split into units and rooms.

## Add the property

1. In the top menu, open **Properties**.
2. Click **Add New Property**.
3. Enter the **Property Name** and choose the **Property Type**.
4. Fill in the **Address**, **Postcode**, **City** and **State**.
5. Click **Save Property**.

![The Add Property form](property-form.png)

## Add units

1. Open the property and click **Add New Unit**.
2. Choose the **Primary Unit Owner** and enter the **Unit No.**, **Type**, **Block / Tower**, **Floor** and **Size (Sqft)**.
3. Enter the utility account numbers you have, such as **Electricity Acc No. (TNB)**.
4. Under **Any Rooms inside Unit?**, choose **Yes** to add rooms now, with their **Room Number** and **Room Type**.
5. Click **Create Unit**.

![The Add New Unit form opened from a property](unit-form.png)

## Add rooms

1. Click **Add New Room** on the unit, or open **Rooms**.
2. Choose the **Unit**, then enter the **Room Number**, **Room Type** and **Status**.
3. Optionally pick room assets from the asset library.

## Water meters

Where a location has its own water meter, fill in its **Water Meter** section so it appears in [Enter water meter readings](handbook:staff/enter-water-meter-readings).

## Many records at once

Use **Bulk Edit** on the list to add or change many records in one grid, or to import them from Excel.
MD,
    ],

    // ------------------------------------------------------------------
    // Management Guide
    // ------------------------------------------------------------------
    [
        'book' => 'management', 'slug' => 'overview-invoices', 'title' => 'Invoices overview', 'area' => 'Billing', 'sort_order' => 200,
        'summary' => 'How invoices are made, paid and corrected in Anysio.',
        'sections' => [], 'routes' => ['admin.invoices.*'],
        'body' => <<<'MD'
The Invoices module lists every invoice for your leases: rent, deposits, utilities and manual charges. Staff use it to follow up balances and record payments.

## Where invoices come from

- **Leases** create the first invoices and the recurring ones, based on the lease charges and the recurring invoice settings.
- **Utilities** create invoices from meter readings.
- Staff can add a **manual invoice** to a lease.

## Payments and balances

- Each payment recorded reduces the invoice balance.
- An overpayment is kept in the tenant's wallet.
- Step by step: [Record a payment](handbook:staff/record-a-payment).

## Pages

| Page | What it is for |
|---|---|
| Invoices list | Search, filter and act on invoices |
| Invoice | One invoice with its payments and receipts |
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-utilities', 'title' => 'Utilities overview', 'area' => 'Billing', 'sort_order' => 210,
        'summary' => 'How water meters, readings, tariffs and utility invoices fit together.',
        'sections' => [], 'routes' => ['admin.utilities.*'],
        'body' => <<<'MD'
Utilities turns monthly water meter readings into tenant invoices. Recording staff enter readings; reviewers check charges and generate invoices.

## How it fits together

1. **Meter setup**: a water meter is set up on a property, unit or room, with its opening reading.
2. **Readings**: staff enter the current reading each billing month. See [Enter water meter readings](handbook:staff/enter-water-meter-readings).
3. **Charges**: Anysio works out usage and the charge from the tariff assigned to the meter.
4. **Invoices**: reviewed charges become tenant invoices. See [Generate water invoices](handbook:staff/generate-water-invoices).

## Tariffs

Accounts without their own tariff use the published default domestic schedule. Editing the rates creates your own default; later edits save new versions, and saved charges keep the rates they were calculated with.

## Shared meters

A meter can be shared. The charge is then split between tenants by equal shares, occupancy days, percentages, submeter usage or manual amounts, and must be approved before invoicing.

## Who can do what

Utilities has its own permissions, separate from invoices, properties and leases. Reading entry, meter setup, history, invoice generation, charge management, corrections and tariffs are granted separately.

## Pages

| Page | What it is for |
|---|---|
| Utilities | All utility services by location |
| Water Reading Entry | Enter readings, preview and generate invoices |
| Water Tariffs | Rates and tariff assignment |
| Reading history | Past readings of a service |
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-leases', 'title' => 'Leases overview', 'area' => 'Leases', 'sort_order' => 300,
        'summary' => 'The life of a lease, from creation to checkout and refund.',
        'sections' => [], 'routes' => ['admin.leases.*'],
        'body' => <<<'MD'
A lease links a tenant to a property, unit or room for a period. It drives invoices, the tenancy agreement and, at the end, the deposit refund.

## The life of a lease

1. **Create**: tenant, place, dates, agreement template and charges. See [Create a lease](handbook:staff/create-a-lease).
2. **Invoices**: the lease creates its first invoices, and recurring invoices follow the recurring invoice settings.
3. **Agreement and stamping**: the agreement is produced from the template; the stamping certificate can be uploaded.
4. **Renew**: a new term with deposits brought forward. See [Renew a lease](handbook:staff/renew-a-lease).
5. **Check out**: the lease ends and the refund is settled. See [Check out a tenant](handbook:staff/check-out-a-tenant).

A lease can also be cancelled, with a reason.

## Refund stages

Draft → Pending → Approved → Refunded. While a refund is pending or approved, invoice changes on the lease are limited so the settlement stays correct.

## Pages

| Page | What it is for |
|---|---|
| Leases | All leases, with search and filters |
| Create Lease | A new lease |
| Lease | One lease: progression, financials, tenant, owner and payments |
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-operations', 'title' => 'Service requests and maintenance overview', 'area' => 'Operations', 'sort_order' => 400,
        'summary' => 'How tenant conversations and maintenance work orders connect.',
        'sections' => [], 'routes' => ['admin.maintenance.*'],
        'body' => <<<'MD'
Service Requests are the conversations with tenants. Maintenance tracks the repair work, whether it came from a conversation or was added by staff.

## How they connect

1. A tenant sends a request in their portal.
2. Staff reply in **Service Requests**. See [Reply to a service request](handbook:staff/reply-to-a-service-request).
3. If repair work is needed, staff create maintenance from the conversation.
4. The work order is assigned and completed in **Maintenance**. See [Create a maintenance work order](handbook:staff/create-a-work-order).
5. Completion evidence is shown to the tenant in the original conversation.

## Who can do what

Service Requests and Maintenance have separate permissions. Viewing, creating, editing, assigning and completing work orders are granted separately.

## Pages

| Page | What it is for |
|---|---|
| Service Requests | Tenant conversations |
| Maintenance | Work orders and their status |
| Maintenance history | Past work for a property, unit or room |
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-people', 'title' => 'People overview', 'area' => 'People', 'sort_order' => 500,
        'summary' => 'Tenants, owners and staff, and what each can see.',
        'sections' => [], 'routes' => ['admin.tenants.*', 'admin.owners.*', 'admin.staff.*'],
        'body' => <<<'MD'
People holds everyone your account works with.

## Tenants

Individuals or companies who rent. Each tenant has a portal login to see invoices and send service requests. See [Add a tenant](handbook:staff/add-a-tenant).

## Owners

Property owners. Owners have their own portal and dashboard. See [Add an owner](handbook:staff/add-an-owner).

## Staff

Your team members. What each staff member can do is set by their role, under the roles settings. A staff member can only do what both their role and your account's package allow.

## Bulk Edit

Tenants, owners and properties can be added or changed many at a time in **Bulk Edit**, including import from Excel.

## Pages

| Page | What it is for |
|---|---|
| Tenants | Tenant list, add, edit and details |
| Owners | Owner list, add, edit and deactivate |
| Staff | Staff list, add and edit |
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-properties', 'title' => 'Properties overview', 'area' => 'Properties', 'sort_order' => 600,
        'summary' => 'How properties, units and rooms are organised.',
        'sections' => [], 'routes' => ['admin.properties.*', 'admin.units.*', 'admin.rooms.*'],
        'body' => <<<'MD'
Properties is where the places you rent out are set up. Leases, utilities and maintenance all refer to these records.

## Property, unit, room

- A **property** is a building or house, with its address and type.
- A **unit** belongs to a property and has its own owner, floor, size and utility account numbers.
- A **room** belongs to a unit.

A lease can be for a whole property, a unit or a room.

## Assets and water meters

- Rooms and units can list their assets, such as furniture, from the asset library.
- A property, unit or room can have a water meter for utility billing.

See [Add a property, units and rooms](handbook:staff/add-a-property).

## Pages

| Page | What it is for |
|---|---|
| Properties | Property list and Bulk Edit |
| Property | Its units and their status |
| Rooms | Room list |
MD,
    ],

    [
        'book' => 'staff', 'slug' => 'update-your-profile', 'title' => 'Update your profile and password', 'area' => 'Getting started', 'sort_order' => 110,
        'summary' => 'Change your name, email, bank account or password.',
        'sections' => [['heading' => 'open-your-profile', 'routes' => ['profile.edit']]], 'routes' => [],
        'body' => <<<'MD'
Your profile holds your own sign-in details. Changes here affect only your account.

## Open your profile

1. Click your name at the top right.
2. Click **Profile**.

## Name and email

1. Under **Profile Information**, change the **Name** or **Email**.
2. Click **Save**.

If your email address is unverified, the page says so. Click the link to send the verification email again.

## Bank account

Under **Bank Account Information**, enter the **Bank Name**, **Bank Code**, **Account Holder Name** and **Account Number**, then click **Save**. Leave **Account Number** blank to keep the current one.

## Password

1. Under **Update Password**, enter your **Current Password**.
2. Enter the **New Password** and **Confirm Password**.
3. Click **Save**.

## Passkeys

A passkey lets you sign in with your device instead of your password. Open **Settings → System**, click **Enable Edit** next to **Passkeys**, then click **Add passkey**. If you cannot see it, ask your manager for the passkey permission.
MD,
    ],

    [
        'book' => 'staff', 'slug' => 'manage-agreement-templates', 'title' => 'Manage agreement templates', 'area' => 'Leases', 'sort_order' => 330,
        'summary' => 'Create and update the documents used for agreements, invoices, receipts and refunds.',
        'sections' => [
            ['heading' => 'open-the-templates', 'routes' => ['admin.document-templates.index']],
            ['heading' => 'create-a-template', 'routes' => ['admin.document-templates.create']],
            ['heading' => 'change-a-template', 'routes' => ['admin.document-templates.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Templates are the documents Anysio fills in for you, such as the tenancy agreement chosen when you create or renew a lease.

## Open the templates

1. In the top menu, open **Leases**.
2. Click **Agreement Templates**.

The list shows each template with its version and status. You can preview or print a template from here.

## Create a template

1. On **Document Templates**, start a new template.
2. Choose the **Owner** if asked, and enter the **Template Title** and **Version**.
3. Choose the **Category**: **Agreement**, **Invoice**, **Receipt** or **Refund**.
4. Write the document in the editor.
5. Click **Save Template**.

Each owner can have one active template per category. If one is already active, Anysio asks before saving: the new template becomes active and the old one is deactivated.

## Change a template

Editing a template creates a new version of it.

1. Open the template and click edit.
2. Make your changes and save.
MD,
    ],

    [
        'book' => 'staff', 'slug' => 'set-up-fee-types', 'title' => 'Set up fee types', 'area' => 'Billing', 'sort_order' => 240,
        'summary' => 'Choose which fees and items can be charged, and at what price.',
        'sections' => [['heading' => 'open-fee-types', 'routes' => ['admin.fee-types.index']]], 'routes' => [],
        'body' => <<<'MD'
Fee types are the charges and items you pick from elsewhere in Anysio: lease charges and deposits, invoice items, and the items used in maintenance.

## Open fee types

1. Click your name at the top right, then **Settings**.
2. Open the **Fee Types** tab.

Search by name, or filter by **Category**.

## Add a fee type

1. Click **Add Fee Type**.
2. Enter the name and choose the **Category**.
3. Enter the **Original Price (RM)** and the **Default Sell Price (RM)**.
4. Click **Save Fee Type**.

## Change prices or switch fees on and off

1. Change the **Sell Price**, or set a fee to **Active** or **Inactive**, directly in the list.
2. Click **Save Changes**.

**System** fees come with Anysio; **Custom** fees are the ones your account added. A fee marked **Disabled globally** cannot be used by any account. The late penalty fee is controlled by the **Late Payment Penalty** settings instead.

## Delete a fee type

Only unused custom fees can be deleted. A fee already used shows **In use — cannot delete**; make it **Inactive** instead.
MD,
    ],

    [
        'book' => 'management', 'slug' => 'overview-dashboard', 'title' => 'Dashboard overview', 'area' => 'Getting started', 'sort_order' => 100,
        'summary' => 'What the dashboard shows and where each panel leads.',
        'sections' => [], 'routes' => ['dashboard'],
        'body' => <<<'MD'
The dashboard is the first page after signing in. It collects the work that needs attention across your account.

## Getting started

A new account sees **Getting Started** steps: add your first tenant, owner and property, and set up an agreement template. Each step links to the page that does it.

## Panels

| Panel | What it shows |
|---|---|
| Leases Needing Attention | Current leases waiting for renewal or already ended, with the tenant's phone number and end date |
| Leases Pending Refund | Checked-out leases whose refund is not finished, with the refund status |
| Ongoing Maintenance | Work orders still pending or in progress |
| Overdue Invoices | Unpaid invoices past their due date; you can **Record Payment** or **Void** from here |
| Property, unit and room counts | **Total Count**, **Vacant**, **Occupied** and **Maintenance** |

## Who sees what

Each panel has its own permission under **Dashboard** in **Settings → Staff Role Permissions**, so staff may see only some panels.

Step by step: [Record a payment](handbook:staff/record-a-payment), [Check out a tenant](handbook:staff/check-out-a-tenant).
MD,
    ],

    [
        'book' => 'management', 'slug' => 'overview-settings', 'title' => 'Settings overview', 'area' => 'Administration', 'sort_order' => 700,
        'summary' => 'Account-wide rules for payments, leases, utilities, fees and staff access.',
        'sections' => [], 'routes' => ['admin.settings.*'],
        'body' => <<<'MD'
Settings apply to your whole account. Open them from your name at the top right, then **Settings**. You see only the tabs your role allows.

## Tabs

| Tab | What it controls |
|---|---|
| Payment | **Late Payment Penalty** (grace period, amount and maximum), **Processing Fee**, and the **Payment Collection & Wallet Policy**, such as auto-paying invoices from the tenant wallet |
| Lease | **Recurring Invoice Settings** (how often invoices are generated and the due date days) and the **Pending Renewal Notice Period** |
| Utility | Water meter prices and tariffs |
| Fee Types | The fees and items your account can charge — see [Set up fee types](handbook:staff/set-up-fee-types) |
| Staff Role Permissions | Staff roles and what each role can do |
| System | Notifications, early payment notices and your passkeys |

## Staff roles

Under **Staff Role Permissions**, click **Create New Role**, then choose the role's permissions module by module and click **Save Permissions**. A staff member can only do what both your account and their role allow.

MD,
    ],
    [
        'book' => 'staff', 'slug' => 'update-tenant-and-owner-details', 'title' => 'Update tenant and owner details', 'area' => 'People', 'sort_order' => 505,
        'summary' => 'Find a tenant or owner, check their records and change their details.',
        'sections' => [
            ['heading' => 'open-a-tenant', 'routes' => ['admin.tenants.show', 'admin.tenants.view-ic']],
            ['heading' => 'edit-a-tenant', 'routes' => ['admin.tenants.edit']],
            ['heading' => 'open-an-owner', 'routes' => ['admin.owners.show', 'admin.owners.company-certificate']],
            ['heading' => 'edit-an-owner', 'routes' => ['admin.owners.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Open a tenant or owner from their list to see everything recorded about them. To add a new one instead, see [Add a tenant](handbook:staff/add-a-tenant) or [Add an owner](handbook:staff/add-an-owner).

## Open a tenant

1. In the top menu, open **People → Tenants**.
2. Click the tenant's row. **Tenant Details** opens.

The page shows the tenant's details, **Emergency Contacts**, **Company Details** for a company, and **Bank Details**. Click **Preview IC / Passport Document** or **Preview SSM Certificate** to see an uploaded document.

**Lease Agreements** at the bottom lists the tenant's leases. Click a lease to open it.

![The Tenant Details page](tenant-details.png)

## Edit a tenant

1. On **Tenant Details**, click **Edit Tenant**.
2. Change the details. The form has the same parts as when the tenant was added: **User Details**, **Tenant Details**, **Company Details**, **Bank Account** and **Emergency Contacts**.
3. Click **Save Tenant**.

**Bank Account** is shown only if your role may change bank details.

## Remove a tenant

Click **Delete** on **Tenant Details** and confirm. The tenant is marked inactive; their records and leases are kept. A tenant who still has an active lease cannot be removed: end or check out the lease first.

## Open an owner

1. In the top menu, open **People → Owners**.
2. Click the owner's row. **Owner Details** opens.

The page shows the owner's identity and contact details, **Company Details**, **Bank Details**, and **Property / Unit / Room**: everything this owner owns. Click a property, unit or room to open it.

## Edit an owner

1. On **Owner Details**, click **Edit Owner**.
2. Change the details, including **Additional Phone Numbers**, **Company Information** and **Bank Account**.
3. Click **Save Owner**.

Click **Delete** on **Owner Details** to mark the owner inactive.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'update-a-property', 'title' => 'Update properties, units and rooms', 'area' => 'Properties', 'sort_order' => 605,
        'summary' => 'Open a property, unit or room, change its details and remove or restore rooms.',
        'sections' => [
            ['heading' => 'edit-a-property', 'routes' => ['admin.properties.edit']],
            ['heading' => 'open-a-unit', 'routes' => ['admin.units.show']],
            ['heading' => 'edit-a-unit', 'routes' => ['admin.units.edit']],
            ['heading' => 'open-a-room', 'routes' => ['admin.rooms.show']],
            ['heading' => 'edit-a-room', 'routes' => ['admin.rooms.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Properties hold units, and units hold rooms. Open a property from **Properties**, then click into its units and rooms. To set up a new one, see [Add a property, units and rooms](handbook:staff/add-a-property).

## Edit a property

1. Open the property and click **Edit Property**.
2. Change the **Property Details**: owners, **Property Name**, **Property Type** and address.
3. If the property has its own water meter, update it under **Water Meter**.
4. Click **Update Property**.

## Open a unit

Click a unit on its property's page. The unit page shows the unit's status and room counts, **Unit Address**, its **Water Meter**, and **Listing Rooms**: the rooms in this unit.

- **Add New Room** adds a room to this unit.
- **Maintenance History** shows the repairs recorded for this unit.
- In the room list, use **Edit** or **Delete** on a room. Deleting marks the room and its assets inactive; an inactive room shows **Restore** to bring it back.

![The unit page](unit-page.png)

## Edit a unit

1. On the unit page, click **Edit Unit**.
2. Change the details:
   - **Associations**: the property and **Primary Unit Owner**.
   - **Unit Information**: **Unit No.**, **Type**, **Block / Tower**, **Floor** (G for ground floor) and **Size (Sqft)**.
   - **Utilities & Status**: **Electricity Acc No. (TNB)** (12 digits), **Water Acc No. (Air Selangor/SAJ)** (16 digits) and **Status**.
3. Click **Update Unit**.

## Open a room

Click a room on its unit's page. **Room Details** shows the room's **Water Meter**, **Assets** with their condition, and **Leases** for this room. Use **Edit Room**, **Delete** or **Maintenance History** at the top.

## Edit a room

1. On **Room Details**, click **Edit Room**.
2. Change the **Room Number**, **Room Type** or **Status**.
3. Under **Room Assets (Update Quantities)**, change how many of each asset the room has.
4. Click **Update Room**.

The **Water Meter** part of property, unit and room forms appears only if your role may manage meters.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'manage-staff', 'title' => 'Manage staff', 'area' => 'People', 'sort_order' => 520,
        'summary' => 'Add team members, give them a role and change or remove their access.',
        'sections' => [
            ['heading' => 'add-a-staff-member', 'routes' => ['admin.staff.index', 'admin.staff.create']],
            ['heading' => 'open-a-staff-member', 'routes' => ['admin.staff.show']],
            ['heading' => 'edit-a-staff-member', 'routes' => ['admin.staff.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Staff are the team members who work in your account. What each one can do is set by their role.

## Add a staff member

1. In the top menu, open **People → Staff**.
2. Click **Add New Staff**.
3. Enter the **Full Name**, **Email Address**, **Phone Number**, **Password** and **Confirm Password**.
4. Choose the **Staff Position / Role**. If the role you need does not exist, click **Add New Role**, name it and choose its permissions.
5. Click **Create Staff**.

![The Staff list](staff-list.png)

## Open a staff member

Click a staff member's row. **Staff Details** shows their position, the date they joined, their manager and status.

## Edit a staff member

1. On **Staff Details** or in the list, choose to edit.
2. Change the **Full Name**, **Phone Number**, **Email Address** or **Staff Position / Role**.
3. Set **Account Status** to **Active** or **Inactive**. Inactive staff are no longer offered when assigning work orders.
4. Click **Save Changes**.

## Remove a staff member

Use **Delete** on the staff member and confirm. This deletes their login, and it cannot be undone. To keep their history, set them **Inactive** instead.

## Roles and permissions

Roles are managed in **Settings → Staff Role Permissions**. A staff member can only do what both your account and their role allow.
MD,
    ],
    [
        'book' => 'staff', 'slug' => 'set-up-water-tariffs', 'title' => 'Set up water tariffs', 'area' => 'Billing', 'sort_order' => 215,
        'summary' => 'Create the water rates your account charges and choose which meters use them.',
        'sections' => [], 'routes' => ['admin.utilities.tariffs'],
        'body' => <<<'MD'
A tariff is the price list used to turn water readings into charges. Open **Settings → Utility** to manage tariffs.

## Official provider tariffs

**Official Provider Tariffs** are reference schedules from the water provider. Only the platform Super Admin can publish them. They are for reference and are kept separate from what you charge.

## Create a custom tariff

**Custom Tariffs** are the charges your account bills to tenants.

1. Under **Custom Tariffs**, click **Create Custom Tariff**.
2. Enter the **Tariff Name**, **State**, **Customer Category** and **Rates Effective From**.
3. Choose the **Calculation Method**:
   - **Custom tiered / progressive blocks**: under **Meter Rate Blocks (RM / m3)**, click **Add Block** for each tier and enter its **Cumulative Upper Limit (m3)** and **Rate per m3 (RM)**. Leave the last block with no upper limit.
   - **Custom flat rate per m3**: one rate for all usage.
   - **Fixed monthly water charge**: the same amount every month.
   - **Actual provider bill for allocation**: share the real provider bill.
4. Choose the **Minimum Charge Policy** and, if needed, the **Minimum Monthly Charge (RM)**.
5. Tick **I confirm these landlord charges follow the tenancy billing policy.** Tick **Use this tariff as the account default for new charges.** if it should be the default.
6. Enter a **Reason / Change Note** and click **Save Tariff Version**.

![The custom tariff form](custom-tariffs.png)

## Change a tariff

Click **Edit / New Version** on the tariff. Saving creates a new version; charges already saved and invoices already issued are not recalculated. **Modification history** lists the earlier versions. Use **Disable** or **Enable** to control whether a tariff can be used.

## Assign a tariff to meters

1. Under **Assign Tariff to Properties / Meters**, choose the **Tariff**.
2. Choose **Properties (all current water meters)** or **Individual Meters**.
3. Enter the **Effective From** date and a **Reason**.
4. Click **Save Assignments**.

Existing invoices are not recalculated.

## Try a tariff

Use **Price Calculation Preview** to choose a tariff and enter readings to see the charge. It is a preview only; nothing is saved.
MD,
    ],
];
