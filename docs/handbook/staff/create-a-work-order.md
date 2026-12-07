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
2. Search by item, reference or property, or filter by status.

Each row shows the work order number and item, the property, unit or room, the location, the **Source**, the **Assigned Staff**, the status and the date. The **Source** tells you where it came from:

- **Customer Service**: raised from a tenant's service request;
- **Checkout Refund**: a deduction item from a completed checkout;
- **Manual**: added by staff.

The icons on the right edit, assign or complete the work order.

## Add maintenance

1. Click **Add New Maintenance**.
2. **Select Property Type** and **Select Property** (and the unit or room if asked). A lease is not needed.
3. Choose the **Item** and **Quantity**. Items come from **Fee Types**. Click **Add Item** to add a new one if your role allows.
4. Describe the problem in **Problem description**, and where it is in **Location within this property / unit / room**.
5. Add **Evidence (optional)**: photos, videos or documents.
6. Click **Create Maintenance**. The work order starts as **PENDING**.

From a service request, use **Create Maintenance** in the conversation instead. You can reuse the tenant's files as evidence.

![The Create Maintenance window](add-maintenance.png)

## Open a work order

Click the item name. **Maintenance Details** shows the status and since when, the property, unit or room and the location, the **Assigned Staff** and their phone, the **Reported Issue** with its evidence, and **Dates & Activity**: who did what and when.

The buttons at the top depend on the status: **Edit Maintenance**, **Assign Contractor** or **Change Contractor** while it is open, and **Complete** while it is **MAINTAINING**.

![The Maintenance Details page](work-order-details.png)

## Edit a work order

1. Click **Edit Maintenance**.
2. Change the **Quantity**, **Problem description** or **Location details**. The place and item can't be changed.
3. Remove or add evidence files. Removals apply when you save; **Undo removal** keeps a file.
4. Click **Update Maintenance**.

A completed work order, or one whose conversation is closed, can't be edited.

## Assign staff

1. Click **Assign Contractor** (or **Change Contractor**).
2. Choose the **Staff** member. External contractors are added as staff first. Click **Add New Staff** to add one here, if your role allows.
3. Click **Confirm Assignment**. The work order becomes **MAINTAINING**.

Only active staff can be chosen.

## Mark it completed

1. Click **Complete**.
2. Add evidence if you have it. For a work order from a service request, the evidence is shown to the tenant in the conversation.
3. Click **Confirm completed**.

A completed work order can't be reopened or edited.

## Maintenance history

Click **Maintenance History** on the Maintenance page to see all work orders with their activity and evidence. The property, unit and room pages have the same button, showing only that place.
