---
book: management
slug: overview-properties
title: Properties overview
area: Properties
sort_order: 600
status: published
summary: How properties, units and rooms fit together, and the rules for owners, status and removal.
routes: admin.properties.*, admin.units.*, admin.rooms.*, admin.roomAsset.*
---

Properties is where the places you rent out are set up. Leases, invoices, utilities and maintenance all point to these records.

Step by step: [Add a property, units and rooms](handbook:staff/add-a-property), [Update properties, units and rooms](handbook:staff/update-a-property), [Bulk edit properties, units and rooms](handbook:staff/bulk-edit-properties).

## Property, unit, room

| Level | Belongs to | Holds |
|---|---|---|
| Property | An owner, or no owner | Name, type, address |
| Unit | A property | Unit number, block, floor, size, its own address, TNB, water and Indah Water accounts |
| Room | A unit | Room number, type |

A lease can be for a whole property, a unit or a room. Unit numbers must be unique within a property, and room numbers within a unit.

## Owners

- A property or unit has one **primary owner** and can have **co-owners**.
- An owner account that adds a property becomes its owner automatically.
- In Bulk Edit, a new unit uses the property's owner unless another one is chosen. A unit needs its own owner if the property has none.
- Rooms take their owner from their unit.

## Status

Units and rooms are **Vacant**, **Occupied** or **Maintenance**. A property has no status of its own: its status and counts summarise its units. The property list and the dashboard use these counts.

## Removing

Nothing is deleted for good:

- Removing a property marks it and all its units and rooms **Removed**. Restoring sets them all back to **Vacant**.
- Removing a unit marks it and its rooms Removed. A unit can't be restored while its property is removed.
- Removing a room makes the room and its assets inactive.

Leases, invoices and history stay attached to removed records.

## Linked records

- **Invoices**: each property, unit and room page lists the owner charges billed to that place and the invoices of leases on that exact place. A property's list doesn't include its units' invoices.
- **Water meters**: a meter belongs to the place it's set on. See [Utilities overview](handbook:management/overview-utilities).
- **Maintenance History**: each page opens the repairs recorded for that place.
- **Assets**: units and rooms pick their assets from the owner's [asset library](handbook:staff/manage-the-asset-library).

## Bulk Edit

Bulk Edit saves properties first, then units, then rooms, all in one go. If any row fails, nothing is saved. Saving runs in the background, so a large batch doesn't hold up the page. Up to 1,000 changed rows can be saved at once.

## Permissions

Set under **Settings → Staff Role Permissions**:

| Module | Actions |
|---|---|
| Property | Tab, create, edit, bulk edit, delete, show unit, view room assets |
| Unit | Create, edit, delete, show room |
| Room | Create, edit, delete, show |

**Bulk Edit** also needs create or edit permission. The **Water Meter** fields need the Utilities **manage meters** permission. Each staff member only sees the properties of their own management account.
