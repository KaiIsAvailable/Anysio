<?php

// Properties module: properties, units, rooms, bulk edit and the asset library.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'add-a-property', 'title' => 'Add a property, units and rooms', 'area' => 'Properties', 'sort_order' => 600,
        'summary' => 'Set up a new property, then the units and rooms inside it.',
        'sections' => [
            ['heading' => 'add-the-property', 'routes' => ['admin.properties.create']],
            ['heading' => 'add-units', 'routes' => ['admin.units.create']],
            ['heading' => 'add-rooms', 'routes' => ['admin.rooms.create']],
        ],
        'routes' => [],
        'body' => <<<'MD'
A property can be rented whole, or split into units, and units into rooms. Set up the property first, then its units, then the rooms in each unit.

To add many records at once, use [Bulk edit properties, units and rooms](handbook:staff/bulk-edit-properties) instead.

## Add the property

1. In the top menu, open **Properties** and click **Add New Property**.
2. Under **Property Details**, choose the owner:
   - If you sign in as an owner, you are the owner automatically. You can add **Co-owners**.
   - Otherwise, answer **Does this property have an owner?** If **Yes**, choose the **Primary Owner** and any **Co-owners**.
3. Enter the **Property Name** and choose the **Property Type**.
4. Fill in the **Address**, **Postcode** (5 digits), **City** and **State**.
5. If the property has its own water meter, fill in the **Water Meter** section. See [Water meters](#water-meters).
6. Click **Save Property**.

![The Add Property form](property-form.png)

## Add units

1. Open the property and click **Add New Unit**.
2. Under **Associations**, check the **Property**, then choose the **Primary Unit Owner** and any **Co-owners**.
3. Under **Unit Information**, enter the **Unit No.** and **Block / Tower**. **Type**, **Floor** (G for ground floor, or a floor number) and **Size (Sqft)** are optional.
4. Under **Unit Address**, enter the unit's own address if it differs from the property's.
5. Under **Utilities & Status**, enter the account numbers you have: **Electricity Acc No. (TNB)**, **Water Acc No. (Air Selangor/SAJ)** and **Indah Water Acc No. (IWK)**. Choose the **Status**.
6. To add rooms now, set **Any Rooms inside Unit?** to **Yes**, enter the **Total Number of Rooms** (up to 10), then a **Room Number** and **Room Type** for each.
7. To record furniture in the common area, set **Add Assets for this Unit?** to **Yes**, tick the assets and set how many. Choose the owner first: the asset list belongs to the owner.
8. Click **Create Unit**.

![The Add New Unit form opened from a property](unit-form.png)

## Add rooms

1. Open the unit and click **Add New Room**.
2. The **Unit** is filled in for you. Enter the **Room Number** and **Room Type**.
3. Under **Room Assets (Asset Library)**, tick the assets in the room and set how many.
4. Click **Save**.

A room uses the property's address.

## Water meters

The **Water Meter** section appears on property, unit and room forms if your role may manage meters. Fill it in only for the place where the meter is.

1. Set **Has physical water meter?** to **Yes**.
2. Enter the **Physical Meter Number**: the number on the meter, not the water account number. Leave it blank if you don't know it.
3. Enter the **Opening Reading (m³)** and **Opening Reading Date**. Zero is a valid reading.

The meter then appears in [Enter water meter readings](handbook:staff/enter-water-meter-readings).
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'update-a-property', 'title' => 'Update properties, units and rooms', 'area' => 'Properties', 'sort_order' => 605,
        'summary' => 'Find a property, open its units and rooms, change their details or remove them.',
        'sections' => [
            ['heading' => 'find-a-property', 'routes' => ['admin.properties.index']],
            ['heading' => 'open-a-property', 'routes' => ['admin.properties.show']],
            ['heading' => 'edit-a-property', 'routes' => ['admin.properties.edit']],
            ['heading' => 'open-a-unit', 'routes' => ['admin.units.show']],
            ['heading' => 'edit-a-unit', 'routes' => ['admin.units.edit']],
            ['heading' => 'open-a-room', 'routes' => ['admin.rooms.show', 'admin.rooms.index']],
            ['heading' => 'edit-a-room', 'routes' => ['admin.rooms.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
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
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'bulk-edit-properties', 'title' => 'Bulk edit properties, units and rooms', 'area' => 'Properties', 'sort_order' => 610,
        'summary' => 'Add, change or remove many properties, units and rooms in one spreadsheet.',
        'sections' => [['heading' => 'open-bulk-edit', 'routes' => ['admin.properties.bulk-edit']]],
        'routes' => [],
        'body' => <<<'MD'
**Bulk Edit** shows your properties, units and rooms as a spreadsheet. You can add, change and remove many records, then save them all together.

## Open Bulk Edit

1. In the top menu, open **Properties**.
2. Click **Bulk Edit**.

The page has three tabs, **Properties**, **Units** and **Rooms**. Each tab shows how many rows it has. Records load 50 at a time as you scroll.

## Change records

- Click a cell and type. Use the arrow keys to move between cells.
- Columns marked as required must be filled in for every new or changed row.
- The **Action** column shows **New**, **Edited** or **Remove** for each changed row.
- The counter above the grid shows how many rows are new, edited and marked for removal.

A yellow cell means the same data was found in another record. Check it before you save.

## Add records

Type into the empty row at the bottom of a tab. A new row appears under it each time.

Add in this order:

1. **Properties** tab: **Property Name**, **Owner**, **Type** and address.
2. **Units** tab: choose the **Property**, then the **Unit No.**, owner, details, address and utility accounts. A new property you just typed can be chosen straight away. Leave the owner as **Use property owner** to use the property's owner.
3. **Rooms** tab: choose the **Property / Unit**, then the **Room No.** and **Room Type**.

If your role may manage meters, each tab also has **Water Meter** columns.

## Remove records

Click **Remove** on a row. Click **Undo** to keep it after all. Removing a property also removes its units and rooms when you save.

## Search the grid

Type in the search box to show only matching rows. Rows hidden by the search keep their unsaved changes.

## Save

1. Click **Save All Changes**.
2. A window shows the progress. Your changes are saved together: if one row fails, nothing is saved and the errors are shown in the grid.
3. You can click **Continue in background** and keep working. You'll see a message when the save finishes.

To throw away everything you changed, click **Discard Changes**.

Up to 1,000 changed rows can be saved at once.

## If you leave the page

Your unsaved changes are kept as a draft in this browser tab. Open **Bulk Edit** again in the same tab to carry on.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'manage-the-asset-library', 'title' => 'Manage the asset library', 'area' => 'Properties', 'sort_order' => 620,
        'summary' => 'Keep the list of furniture and fittings that units and rooms can pick from.',
        'sections' => [
            ['heading' => 'find-an-asset', 'routes' => ['admin.roomAsset.index']],
            ['heading' => 'add-assets', 'routes' => ['admin.roomAsset.create']],
            ['heading' => 'edit-an-asset', 'routes' => ['admin.roomAsset.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
The asset library is the list of items, such as a fridge or a bed, that each owner's units and rooms can pick from. Each owner has their own list.

## Find an asset

The **Asset Library** page lists every asset with who created it, its category and status. Search by asset name or category.

## Add assets

1. Click **Create New Asset**.
2. Under **Select Owner**, choose who the assets belong to.
3. Add the items:
   - Click **Batch Select** to pick items from the **Standard Asset Library**, then click **Add Selected Items**. Items the owner already has show **Already Exists**.
   - Or click **+ Custom** and enter an **Asset Name** and **Category**.
4. Click **Save to User Library**.

## Edit an asset

1. Click the pencil icon on the asset.
2. Change the **Asset Name** or **Category**.
3. Click **Save Changes**.

Click the bin icon to delete an asset, and the restore icon to bring it back.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-properties', 'title' => 'Properties overview', 'area' => 'Properties', 'sort_order' => 600,
        'summary' => 'How properties, units and rooms fit together, and the rules for owners, status and removal.',
        'sections' => [], 'routes' => ['admin.properties.*', 'admin.units.*', 'admin.rooms.*', 'admin.roomAsset.*'],
        'body' => <<<'MD'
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
MD,
    ],
];
