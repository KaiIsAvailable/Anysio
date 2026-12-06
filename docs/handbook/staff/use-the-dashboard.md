---
# Handbook chapter fields (same as database/seeders/handbook/chapters.php)
book: staff
slug: use-the-dashboard
title: Use the dashboard
area: Getting started
sort_order: 105
summary: Act on renewals, refunds, maintenance and overdue invoices straight from the dashboard.
sections:
  - heading: start-from-the-dashboard
    routes: [dashboard]
routes: []
status: published
---
The dashboard is the first page after you sign in. It lists the work waiting for you. You can finish most of it right there, without opening each module.

## Start from the dashboard

Work from top to bottom:

1. **Leases Needing Attention**: renew or check out the leases listed.
2. **Leases Pending Refund**: finish the refunds that are still open.
3. **Ongoing Maintenance**: assign contractors and close finished jobs.
4. **Overdue Invoices**: record the payments tenants have made.

You only see the panels your role allows, and the page widens them to fill the space of any hidden ones. If a panel you need is missing, ask your administrator.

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
