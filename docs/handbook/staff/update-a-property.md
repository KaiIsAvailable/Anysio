---
book: staff
slug: update-a-property
title: Update properties, units and rooms
area: Properties
sort_order: 605
status: published
summary: Find a property, open its units and rooms, change their details or remove them.
sections:
  - find-a-property: admin.properties.index
  - open-a-property: admin.properties.show
  - edit-a-property: admin.properties.edit
  - open-a-unit: admin.units.show
  - edit-a-unit: admin.units.edit
  - open-a-room: admin.rooms.show, admin.rooms.index
  - edit-a-room: admin.rooms.edit
---

Properties hold units, and units hold rooms. Open a property from **Properties**, then click into its units and rooms.

## Find a property

1. In the top menu, open **Properties**.
2. Type in the search box to find a property by its name, owner, unit, room or date.
3. Click a column title, such as **Property Name** or **Created**, to sort by it.
4. Click a row to open the property.

The **Status** column shows the property's status and how many of its units are **Vacant**, **Occupied** or under **Maintenance**.

## Open a property

The property page shows:

- **Property Details**: the name, owner, type, address, created date and water meter.
- **Listing Units**: every unit, with its owner, unit info, utility accounts and status. Search it by unit, owner, utility account or room.
- **Invoices**: the invoices billed for this property.

At the top, **Edit Property** changes the property, **Add New Unit** adds a unit and **Maintenance History** lists the repairs recorded for it.

## Edit a property

1. On the property page, click **Edit Property**. You can also click the pencil icon on the **Properties** list.
2. Change the owner, **Property Name**, **Property Type**, address or **Water Meter**.
3. Click **Update Property**.

## Open a unit

Click a unit on its property's page. The unit page shows **Unit Details**: its status, room counts, type, block, floor, size, owner, utility accounts, **Unit Address** and water meter.

Below that, **Listing Rooms** lists the rooms in the unit with their type, status and assets. **Invoices** lists the unit's invoices.

![The unit page](unit-page.png)

## Edit a unit

1. On the unit page, click **Edit Unit**.
2. Change the details:
   - **Associations**: the **Property**, **Primary Unit Owner** and **Co-owners**.
   - **Unit Information**: **Unit No.**, **Type**, **Block / Tower**, **Floor** and **Size (Sqft)**.
   - **Unit Address**.
   - **Utilities & Status**: **Electricity Acc No. (TNB)**, **Water Acc No. (Air Selangor/SAJ)** and **Status**.
3. Click **Update Unit**.

## Open a room

Click a room on its unit's page. **Room Details** shows:

- the room number, type, owner, address and water meter
- **Assets**: each asset with its condition, last maintenance and remark
- **Leases**: every lease for this room
- **Invoices**: the room's invoices

At the top, use **Edit Room**, **Delete** or **Maintenance History**.

## Edit a room

1. On **Room Details**, click **Edit Room**.
2. Change the **Room Number**, **Room Type** or **Status**.
3. Under **Room Assets (Update Quantities)**, change how many of each asset the room has.
4. Click **Update Room**.

## Remove and restore

Removing keeps the records and their history. It only marks them **Removed**.

- **Property**: click the bin icon on the **Properties** list and confirm. The property and all its units and rooms are marked Removed. Click the restore icon to bring it back. Everything under it returns as **Vacant**.
- **Unit**: click the bin icon in **Listing Units**. The unit and its rooms are marked Removed. **Restore Unit** sets them back to Vacant.
- **Room**: click the bin icon in **Listing Rooms**, or **Delete** on the room. The room and its assets become inactive. **Restore** brings them back.
