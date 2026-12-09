---
book: staff
slug: create-a-work-order
title: Create and follow a work order
area: Operations
sort_order: 410
status: published
summary: Record a repair, assign it to staff, mark it completed and look up past work.
sections:
  - find-a-work-order: admin.maintenance.work-orders.index
  - open-a-work-order: admin.maintenance.work-orders.show
  - edit-a-work-order: admin.maintenance.work-orders.edit
  - assign-staff: admin.maintenance.work-orders.assignment
  - mark-it-completed: admin.maintenance.work-orders.completion
  - maintenance-history: admin.maintenance.history.index, admin.maintenance.history
---

A work order tracks one repair or cleaning job from report to completion. Its status goes from **PENDING** to **MAINTAINING** to **COMPLETED**.

## Find a work order

1. In the top menu, open **Operations → Maintenance**.
2. Search by item, reference, property, or an outsider customer's name or phone, or filter by status.

Each row shows the work order number and item, the property, unit or room (or the customer, marked **Outsider**), the location, the **Source**, the **Assigned Staff**, the status and the date. The **Source** tells you where it came from:

- **Customer Service**: raised from a tenant's service request;
- **Checkout Refund**: a deduction item from a completed checkout;
- **Manual**: added by staff.

The icons on the right edit, assign or complete the work order.

## Add maintenance

1. Click **Add New Maintenance**.
2. In **Maintenance For**, choose who the job is for. It starts on **Managed Property**.
   - **Managed Property**: a property, unit or room you manage. **Select Property Type** and **Select Property** (and the unit or room if asked). A lease is not needed.
   - **Outsider**: someone whose place you do not manage asked you to do a job, for example fix a light bulb. Enter the **Customer Name**, **Customer Phone** (numbers only) and **Customer Address**.
3. Choose the **Item** and **Quantity**. Items come from **Fee Types**. Click **Add Item** to add a new one if your role allows.
4. Describe the problem in **Problem description**, and where it is in **Exact location (for example, bedroom ceiling)**.
5. Add **Evidence (optional)**: photos, videos or documents.
6. Click **Create Maintenance**. The work order starts as **PENDING**.

From a service request, use **Create Maintenance** in the conversation instead. You can reuse the tenant's files as evidence.

![The Create Maintenance window](add-maintenance.png)

## Open a work order

Click the item name. **Maintenance Details** shows the status and since when, the property, unit or room (or the **Outsider Customer** with their phone and address) and the location, the **Assigned Staff** and their phone, the **Reported Issue** with its evidence, and **Dates & Activity**: who did what and when.

The buttons at the top depend on the status: **Edit Maintenance**, **Assign Contractor** or **Change Contractor** while it is open, and **Complete** while it is **MAINTAINING**.

![The Maintenance Details page](work-order-details.png)

## Edit a work order

1. Click **Edit Maintenance**.
2. Change the **Quantity**, **Problem description** or **Location details**. For an outsider job you can also change the **Customer Name**, **Customer Phone** and **Customer Address**. The place and item can't be changed, and a job can't be switched between **Managed Property** and **Outsider**.
3. Remove or add evidence files. Removals apply when you save; **Undo removal** keeps a file.
4. Click **Update Maintenance**.

A completed work order, or one whose conversation is closed, can't be edited.

## Assign staff

1. Click **Assign Contractor** (or **Change Contractor**).
2. Choose the **Staff** member. Each name shows the staff member's role in brackets, for example **Ahmad Faiz (Technician)**, so you can pick the right person for the job. External contractors are added as staff first. Click **Add New Staff** to add one here, if your role allows.
3. Click **Confirm Assignment**. The work order becomes **MAINTAINING**.

Only active staff can be chosen.

## Mark it completed

1. Click **Complete**.
2. Add evidence if you have it. For a work order from a service request, the evidence is shown to the tenant in the conversation.
3. Choose **Who Pays** for the job:
   - for a property, unit or room you manage, choose **Owner** or **Tenant**;
   - an **Outsider** job is always paid by the outsider, so it is filled in for you;
   - a job from a **Checkout Refund** is always paid by the tenant, because it was taken from their deposit.
4. Click **Confirm completed**.

**Who Pays** then shows on **Maintenance Details**.

A completed work order can't be reopened or edited.

## Maintenance history

Click **Maintenance History** on the Maintenance page to see all work orders with their activity and evidence. The property, unit and room pages have the same button, showing only that place.
