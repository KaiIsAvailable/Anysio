---
book: staff
slug: add-a-property
title: Add a property, units and rooms
area: Properties
sort_order: 600
status: published
summary: Set up a new property, then the units and rooms inside it.
sections:
  - add-the-property: admin.properties.create
  - add-units: admin.units.create
  - add-rooms: admin.rooms.create
---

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
