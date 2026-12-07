---
book: management
slug: overview-dashboard
title: Dashboard overview
area: Getting started
sort_order: 100
status: published
summary: How the dashboard decides what to list and count, and how to control who sees it.
routes: dashboard
---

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

The page adjusts to what a role can see. With both lists and cards, the lists take the left and the cards the right. With only lists, the lists use the full width. With only cards, the Properties, Units and Rooms cards sit side by side across the page.

## A new account

A new account sees a **Getting Started** box until it has at least one tenant, owner, property and agreement template. These are the minimum records needed to create a lease.

## Super admin tools

A super admin also sees **Run Seeders** and **Run Migrations** at the top of the dashboard. They change the database of the site you are signed in to, including production. Use them only when you are deploying an update. **Run Migrations** brings the database up to date, then reloads the Handbook chapters and the What's New updates from their files. Published What's New updates are never changed.

Related: [Invoices overview](handbook:management/overview-invoices), [Leases overview](handbook:management/overview-leases), [Service requests overview](handbook:management/overview-service-requests), [Maintenance overview](handbook:management/overview-maintenance), [Properties overview](handbook:management/overview-properties).
