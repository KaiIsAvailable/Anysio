<?php

// Invoices module: invoice list, payments, voiding, fee types and owner auto invoices.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'find-an-invoice', 'title' => 'Find and check invoices', 'area' => 'Billing', 'sort_order' => 200,
        'summary' => 'Search invoices, read their status and open the invoice, receipt or statement.',
        'sections' => [['heading' => 'find-an-invoice', 'routes' => ['admin.invoices.index']]],
        'routes' => [],
        'body' => <<<'MD'
The Invoices page lists every invoice you can see: tenant invoices from leases and utilities, and owner charges.

## Find an invoice

1. In the top menu, open **Billing → Invoices**.
2. Search by invoice number, tenant or owner name, place, status, amount, remarks or date.
3. Click **Invoice No**, **Tenant Details** or **Status** to sort by it.

![The Invoices list](invoices-list.png)

## Read the list

- **Invoice No**: a label under it shows a **Late penalty** or **Processing fee** invoice.
- **Documents**: click the invoice number to open the invoice, or a receipt number to open the receipt. **View Payment Proof** opens a slip a tenant uploaded.
- **Tenant Details**: who pays, and for what. A lease invoice shows the tenant and the property, unit or room. An owner invoice shows the owner and **Owner charge:** with the place. Click either to open it.
- **Period** and **Due Date**.
- **Amount Details**: the **Total**, what is **Paid** and the **Balance**.
- **Status**: see below.
- **Actions**: **Record Payment** and **Void**, if your role allows.
- **Remarks**.

Under an invoice, **Related charges** lists the penalty or processing fee invoices that came from it. Under a penalty invoice, **Original invoice** links back.

## Status

| Status | Meaning |
|---|---|
| **UNPAID** | Nothing paid yet |
| **PARTIAL** | Part paid. The balance is still owed |
| **OVERDUE** | Past the due date with a balance |
| **PAID** | Fully paid |
| **VOID** | Cancelled. Kept for the record, crossed out |

## View the statement

Click **View Statement** at the top to see all invoices, payments and wallet movements, newest first. It shows the **Outstanding invoice balance** and the **Tenant Wallet balance**. Filter by date or type, or search an invoice number. Click a row for details.

A lease has its own statement on the lease page. See [Invoices on a lease](handbook:staff/bill-a-lease).

## Invoices on other pages

The tenant, owner, property, unit and room pages also list their invoices. A property, unit or room shows the invoices billed to that exact place, not those of its units or rooms.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'record-a-payment', 'title' => 'Record a payment', 'area' => 'Billing', 'sort_order' => 205,
        'summary' => 'Record money a tenant or owner has paid against an open invoice.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Recording a payment updates the invoice in Anysio. It does not collect money from anyone.

## Find the invoice

Open **Billing → Invoices**, or the **Payment Overview** on the lease page, and find the invoice. See [Find and check invoices](handbook:staff/find-an-invoice).

**Record Payment** appears only on invoices that are unpaid, part paid or overdue and still have a balance.

## Enter the payment

1. Click **Record Payment**.
2. Check the **Payment Breakdown**. If part was paid before, it shows the **Invoice total**, **Previously paid** and the **Remaining invoice balance**.
3. Enter the **Amount Paid (RM)** and the **Payment Date**. The date can't be in the future.
4. Choose the **Payment Method**. Fill in what it asks for:
   - **Cheque**: the **Cheque Number**
   - **Bank Transfer**, **e-Wallet / Digital Wallet** or **Digital Bank**: the **Reference Number (Ref ID)**
   - **Credit Card** or **Debit Card**: the **Last 4 Digits / Auth Code**
   - **Cash**: nothing
5. Add **Remarks** if your team needs a note.
6. Click **Confirm Payment**.

![The Record Payment window with the payment breakdown and payment details](record-payment.png)

## Pay from the wallet

If the payer has wallet credit, **Tenant Wallet Available** shows the balance. Tick **Apply Wallet** to use it. The window shows how much wallet is used and the balance left.

## More than the balance

If the amount paid is more than the balance, the extra goes to the payer's wallet. Depending on your settings, Anysio then uses it for other unpaid invoices on the same lease, oldest first, and shows a summary.

## Penalty and processing fee

- A late invoice may show a **late penalty**, with how it was calculated.
- Some payment methods add a **Processing Fee**.

Depending on your role, you can change the amount or remove it with the **×** button, and **Restore** it before you confirm. Each is saved as its own invoice, linked to the original.

## Receipt

Each payment creates a receipt. Open it from the **Documents** column.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'void-an-invoice', 'title' => 'Void an invoice', 'area' => 'Billing', 'sort_order' => 210,
        'summary' => 'Cancel an invoice that was wrong, and what happens to money already paid.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Void an invoice when it should not have been issued, for example the wrong amount or period. A void invoice can't be brought back. Issue a correct one afterwards.

## Void

1. Find the invoice on **Billing → Invoices** or on the lease page.
2. Click **Void**.
3. Enter the **Reason for Voiding**.
4. Click **Confirm Void**.

The invoice stays in the list as **VOID**, crossed out, so the history is kept.

## Money already paid

If any of the invoice was paid, that amount goes back to the payer's wallet. It can pay other invoices or be refunded at checkout.

## When you can't void

- An invoice that is already void.
- An invoice on a lease whose refund is approved. Revoke the approval first. See [Check out a tenant](handbook:staff/check-out-a-tenant).

To fix a utility invoice, use the correction on the utility charge instead. See [Generate water invoices](handbook:staff/generate-water-invoices).
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'set-up-fee-types', 'title' => 'Set up fee types', 'area' => 'Billing', 'sort_order' => 240,
        'summary' => 'Choose which fees and items can be charged, and at what price.',
        'sections' => [['heading' => 'open-fee-types', 'routes' => ['admin.fee-types.index']]], 'routes' => [],
        'body' => <<<'MD'
Fee types are the charges and items you pick from elsewhere in Anysio: lease charges and deposits, invoice items, owner charges and the items used in maintenance and checkout deductions.

## Open fee types

1. Click your name at the top right, then **Settings**.
2. Open the **Fee Types** tab.

Search by name, or choose a **Category**: **Rent**, **Deposit**, **Utility**, **Service**, **Penalty**, **Management**, **Invoice** or **Item**. You only see the categories your role allows.

## Add a fee type

1. Click **Add Fee Type**.
2. Enter the **Name** and choose the **Category**.
3. For an **Item**, enter the **Original Price (RM)** (your cost) and the **Default Sell Price (RM)**.
4. Click **Save Fee Type**.

You can also add a fee type with the **+** button while creating a lease, an invoice or a checkout deduction.

## Change fees

1. Click **Edit**.
2. Change a name or price, or switch a fee **Active** or **Inactive**.
3. Click **Save Changes**. The bar shows how many fee types changed. **Cancel** drops the changes.

**System** fees come with Anysio. **Custom** fees are the ones your account added. An item's new default price only applies to new entries.

## Delete a fee type

In **Edit**, only unused fees can be deleted. A fee that is in use can't be deleted and its category is locked. Make it **Inactive** instead.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'bill-owners-automatically', 'title' => 'Bill owners automatically', 'area' => 'Billing', 'sort_order' => 250,
        'summary' => 'Set monthly charges, such as a management fee, that are invoiced to owners.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Owner auto invoices bill the owner of each property, unit or room every month, for example a management fee or a maintenance fee.

## Open the setting

1. Click your name at the top right, then **Settings**.
2. Open the **Payment** tab and go to **Owner Auto Invoices**.
3. Click **Edit**.

## Add a charge

1. Make sure **Auto-generate Owner Invoices** is on.
2. Click **Add Charge**.
3. Under **Generate For**, choose **Property**, **Unit** or **Room**. You can choose more than one.
4. Choose the **Fee Type**.
5. Enter the **Price (RM)**.
6. Enter the **Day of Month**, from 1 to 28. For example 1 bills on the 1st of every month.
7. Click **Save Owner Auto Invoices**.

Click **Remove** to delete a charge.

## What happens

- On the chosen day, every active place of the chosen kinds gets an invoice billed to its owner. A room without its own owner is billed to the unit owner.
- Charges due on the same day for the same place go on one invoice.
- A place is never billed twice for the same fee type and date, even if the invoice was voided.
- The due date follows the **Due Date Days** in **Settings → Lease**.

Owner invoices show on **Billing → Invoices**, on the owner's page under **Outstanding Owner Invoices**, and on the place's invoice list. Record payments on them as usual. See [Record a payment](handbook:staff/record-a-payment).
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-invoices', 'title' => 'Invoices overview', 'area' => 'Billing', 'sort_order' => 200,
        'summary' => 'Where invoices come from, how they are paid and corrected, and the settings behind them.',
        'sections' => [], 'routes' => ['admin.invoices.*', 'admin.fee-types.*'],
        'body' => <<<'MD'
Every charge in Anysio is an invoice. Staff follow up balances and record payments; the settings decide what is created automatically.

## Where invoices come from

| Source | Billed to | How |
|---|---|---|
| Lease charges and deposits | Tenant | When the lease is created or renewed |
| Recurring rent and charges | Tenant | Automatically, or with **Auto Generate Invoice** on the lease |
| Manual invoice | Tenant | **Add Manual Invoice** on the lease |
| Water | Tenant, or the owner when the place has no lease | From meter readings in Utilities |
| Owner auto invoices | Owner | Monthly, from **Owner Auto Invoices** |
| Late penalty and processing fee | Tenant | When a late payment, or a payment by certain methods, is recorded |

Step by step: [Invoices on a lease](handbook:staff/bill-a-lease), [Bill owners automatically](handbook:staff/bill-owners-automatically), [Generate water invoices](handbook:staff/generate-water-invoices).

## Payments and the wallet

- Each payment reduces the balance and creates a receipt. See [Record a payment](handbook:staff/record-a-payment).
- Tenants and owners each have a **wallet**. Overpayments and money from voided invoices go there.
- **Auto-pay Invoices from User Wallet** (Settings → Payment) uses wallet credit to pay new invoices, and after an overpayment pays older unpaid invoices on the same lease, oldest first. Money held for a refund is protected.

## Corrections

- **Void** cancels a wrong invoice; any amount paid goes back to the wallet. See [Void an invoice](handbook:staff/void-an-invoice).
- Utility invoices are corrected from the utility charge.
- Once a checkout refund is approved, the lease's invoices are locked until the approval is revoked.

## Settings that shape invoices

In **Settings**:

- **Payment → Late Payment Penalty**: grace period, amount, frequency, maximum, and which fee categories it applies to.
- **Payment → Processing Fee**: an extra charge for chosen payment methods.
- **Payment → Payment Collection & Wallet Policy**: wallet auto-pay.
- **Payment → Owner Auto Invoices**.
- **Lease → Recurring Invoice Settings**: auto or manual recurring invoices, and **Due Date Days**.
- **Fee Types**: what can be charged. See [Set up fee types](handbook:staff/set-up-fee-types).

The look of invoices and receipts comes from document templates. See [Manage document templates](handbook:staff/manage-agreement-templates).

## Permissions

The **Invoice** module has: tab, view invoice, view receipt, view payment proof, void, and record payment (with edit or remove penalty and processing fee). **Fee types** has: view, create, edit, change status, delete, and one permission per category.
MD,
    ],
];
