<?php

// Getting started: dashboard and profile.

return [
    [
        'book' => 'staff', 'slug' => 'use-the-dashboard', 'title' => 'Use the dashboard', 'area' => 'Getting started', 'sort_order' => 105,
        'summary' => 'Act on renewals, refunds, maintenance and overdue invoices straight from the dashboard.',
        'sections' => [['heading' => 'start-from-the-dashboard', 'routes' => ['dashboard']]], 'routes' => [],
        'status' => 'published',
        'body' => <<<'MD'
The dashboard is the first page after you sign in. It lists the work waiting for you. You can finish most of it right there, without opening each module.

## Start from the dashboard

Work from top to bottom:

1. **Leases Needing Attention**: renew or check out the leases listed.
2. **Leases Pending Refund**: finish the refunds that are still open.
3. **Ongoing Maintenance**: assign contractors and close finished jobs.
4. **Overdue Invoices**: record the payments tenants have made.

You only see the panels your role allows. If a panel you need is missing, ask your administrator.

## Finish setting up a new account

If a yellow **Getting Started** box shows at the top, click each step in it:

- **Add your first tenant**
- **Add your first owner**
- **Add your first property**
- **Setup agreement template**

The box disappears when all four are done. You can then create your first lease.

## Find a record by month

1. Click the month filter next to a panel's title. It shows **All Months** at first.
2. Choose a month of this year. The list reloads straight away.
3. Choose **All Months** to see everything again.

Each list shows 5 rows. Use the page numbers under it to see more.

## Renew or check out a lease

In **Leases Needing Attention**:

1. Call the tenant on the **Phone Number** shown if you need to confirm their plans.
2. Click **Renew** to continue the lease with new dates, or **Check Out** if the tenant is leaving.
3. Fill in the lease window that opens, the same way as on the lease page.

Click the row to open the full lease instead. Step by step: [Renew a lease](handbook:staff/renew-a-lease), [Check out a tenant](handbook:staff/check-out-a-tenant).

## Continue a refund

In **Leases Pending Refund**, check the **Refund Status**:

- **Draft**: finish and submit the refund.
- **Pending Approval**: the refund is waiting for someone with approval rights.
- **Awaiting Payment**: transfer the refund to the tenant, then enter the **Payment Reference** and click **Proceed to Refund**.
- **Rejected**: correct the refund and submit it again.

Click **Continue Refund** to carry on in the check-out window from where it stopped.

## Handle ongoing maintenance

In **Ongoing Maintenance**:

- **PENDING** work orders: click **Assign Contractor**.
- **MAINTAINING** work orders: click **Change Contractor** if needed, or **Complete Maintenance** when the job is done.

Click the row to open the work order. Step by step: [Create a maintenance work order](handbook:staff/create-a-work-order).

## Follow up overdue invoices

In **Overdue Invoices**:

- When the tenant has paid, click **Record Payment**. See [Record a payment](handbook:staff/record-a-payment).
- If the invoice was made by mistake, click **Void**, enter the **Reason for Voiding** and click **Confirm Void**. A void cannot be undone.

Click the tenant name to open the tenant and find their contact details.

## Check occupancy

The **Properties**, **Units** and **Rooms** cards show the **Total Count** and how many are **Vacant**, **Occupied** or under **Maintenance**. Click **View Chart** to see them as a chart, and **View Stats** to go back.

How the dashboard decides what to list and count: [Dashboard overview](handbook:management/overview-dashboard).
MD,
    ],
    [
        'book' => 'management', 'slug' => 'overview-dashboard', 'title' => 'Dashboard overview', 'area' => 'Getting started', 'sort_order' => 100,
        'summary' => 'How the dashboard decides what to list and count, and how to control who sees it.',
        'sections' => [], 'routes' => ['dashboard'],
        'status' => 'published',
        'body' => <<<'MD'
The dashboard holds no data of its own. Each panel is a live view of another module, filtered to what needs attention today. This chapter explains the rules behind the panels. To work through them step by step, see [Use the dashboard](handbook:staff/use-the-dashboard).

## Rules behind each panel

| Panel | Module | Listed when | Leaves the list when |
|---|---|---|---|
| Leases Needing Attention | Leases | A current lease is flagged for renewal, or has ended | It is renewed, checked out or cancelled |
| Leases Pending Refund | Refunds | The lease's latest refund is Draft, Pending, Approved or Rejected | The refund reaches Processing, Paid or Cancelled |
| Ongoing Maintenance | Maintenance | A work order is Pending or Maintaining | It is completed |
| Overdue Invoices | Invoices | An invoice is fully unpaid and past its due date | It is paid, partly paid or voided |

Lists are sorted with the most urgent first: earliest end date, oldest work order, oldest due date.

## When a lease is flagged for renewal

Anysio checks every lease once a day:

- A current lease is flagged **PENDING ACTIONS** when its end date falls within the **Pending Renewal Notice Period** in **Settings**. If none is set, 90 days is used.
- A lease becomes **END** once its end date has passed and it has not been renewed or checked out.

To give staff more warning before leases end, lengthen the notice period. See [Settings overview](handbook:management/overview-settings).

## What the dashboard does not show

- **Partly paid invoices.** An invoice with part of its balance paid is not in Overdue Invoices, even after its due date. Follow these up in **Billing → Invoices**.
- **Refunds being paid out.** A refund leaves Leases Pending Refund at Processing, before the money reaches the tenant. Follow it on the lease.
- **Cleaning.** Places marked Cleaning are counted in the occupancy **Total Count** but have no figure of their own. So the total can be more than Vacant, Occupied and Maintenance added together.

## How occupancy is counted

- **Units** and **Rooms** are counted by their own status.
- A **Property** has no status of its own. It is counted under a status when at least one of its units has that status, so one property can be counted as both Vacant and Occupied.
- An owner account counts the properties and units it owns. An agent account counts its own and those of the owners it manages.

## Control who sees what

Grant the dashboard under **Dashboard** in **Settings → Staff Role Permissions**:

| Permission | Gives |
|---|---|
| Tab | The dashboard page. Without it, the user starts on another page they can open. |
| Lease list | Leases Needing Attention |
| Pending refund list | Leases Pending Refund |
| Ongoing maintenance list | Ongoing Maintenance. The user also needs to be able to open and view Maintenance. |
| Invoice list | Overdue Invoices |
| Property analysis, Unit analysis, Room analysis | The Properties, Units and Rooms cards |

A panel permission only shows the list. The buttons in it follow each module's own permissions:

- **Renew** and **Check Out** follow the Leases permissions.
- **Record Payment** and **Void** follow the Invoice permissions.
- **Assign Contractor** and **Complete Maintenance** follow the Maintenance permissions.

For example, a staff member can see overdue invoices to chase tenants without being able to record payments.

## A new account

A new account sees a **Getting Started** box until it has at least one tenant, owner, property and agreement template. These are the minimum records needed to create a lease.

## Super admin tools

A super admin also sees **Run Seeders** and **Run Migrations** at the top of the dashboard. They change the database of the site you are signed in to, including production. Use them only when you are deploying an update.

Related: [Invoices overview](handbook:management/overview-invoices), [Leases overview](handbook:management/overview-leases), [Service requests overview](handbook:management/overview-service-requests), [Maintenance overview](handbook:management/overview-maintenance), [Properties overview](handbook:management/overview-properties).
MD,
    ],
    [
        'status' => 'published',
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
];
